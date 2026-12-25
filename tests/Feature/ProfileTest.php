<?php

namespace Tests\Feature;

use App\Enums\NativeLanguage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    /** @param array<string, mixed> $changes */
    private function data(User $user, array $changes = []): array
    {
        return [...['name' => $user->name, 'email' => $user->email, 'birth_date' => null, 'native_language' => null], ...$changes];
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('me.png', base64_decode(self::PNG));
    }

    public function test_guests_cannot_open_a_profile_or_a_photo(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->get('/profile/photo')->assertRedirect('/login');
    }

    public function test_a_user_sees_and_changes_the_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/profile', $this->data($user, [
            'name' => 'Anna de Vries', 'birth_date' => '1990-05-17', 'native_language' => 'uk',
        ]))->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->assertSame(NativeLanguage::Ukrainian, $user->fresh()->native_language);
        $this->get('/profile')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Profile')
            ->where('profile', [
                'name' => 'Anna de Vries', 'email' => $user->email, 'birth_date' => '1990-05-17', 'native_language' => 'uk',
            ])
            ->where('user.name', 'Anna de Vries')
            ->where('user.photo', null));

        $this->put('/profile', $this->data($user, ['birth_date' => '', 'native_language' => '']))->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->birth_date);
        $this->assertNull($user->fresh()->native_language);
    }

    public function test_profile_data_is_validated(): void
    {
        $other = User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();

        $this->actingAs($user)->put('/profile', [
            'name' => '', 'email' => 'Taken@example.com', 'birth_date' => today()->addDay()->format('Y-m-d'),
            'native_language' => 'xx', 'current_password' => 'password',
        ])->assertSessionHasErrors(['name', 'email', 'birth_date', 'native_language']);

        $this->put('/profile', $this->data($user, ['birth_date' => '2001-02-30']))->assertSessionHasErrors('birth_date');
        $this->put('/profile', $this->data($user, ['email' => ['a']]))->assertSessionHasErrors('email');
        $this->assertSame('taken@example.com', $other->fresh()->email);
    }

    public function test_a_new_email_needs_the_password(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);
        $this->actingAs($user);

        $this->put('/profile', $this->data($user, ['email' => 'new@example.com']))->assertSessionHasErrors('current_password');
        $this->put('/profile', $this->data($user, ['email' => 'new@example.com', 'current_password' => 'wrong']))
            ->assertSessionHasErrors('current_password');
        $this->assertSame('old@example.com', $user->fresh()->email);

        $this->put('/profile', $this->data($user, ['email' => 'New@example.com', 'current_password' => 'password']))
            ->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_a_photo_can_be_added_changed_and_removed(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile/photo')->assertNotFound();

        $this->post('/profile/photo', ['photo' => $this->png()])->assertSessionHasNoErrors();
        $first = $user->fresh()->photo_path;
        Storage::assertExists($first);
        $this->get('/profile/photo')->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->post('/profile/photo', ['photo' => $this->png()])->assertSessionHasNoErrors();
        Storage::assertMissing($first);
        $this->assertCount(1, Storage::allFiles('photos'));

        // Another user gets only their own photo.
        $this->actingAs(User::factory()->create())->get('/profile/photo')->assertNotFound();

        $this->actingAs($user->fresh())->delete('/profile/photo')->assertSessionHas('status');
        $this->assertNull($user->fresh()->photo_path);
        $this->assertCount(0, Storage::allFiles('photos'));
    }

    public function test_only_real_photos_are_accepted(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());

        $this->post('/profile/photo', ['photo' => UploadedFile::fake()->createWithContent('me.png', '<?php echo 1;')])
            ->assertSessionHasErrors('photo');
        $this->post('/profile/photo', ['photo' => UploadedFile::fake()->createWithContent('me.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')])
            ->assertSessionHasErrors('photo');
        $this->post('/profile/photo', [])->assertSessionHasErrors('photo');
        $this->assertCount(0, Storage::allFiles());
    }
}
