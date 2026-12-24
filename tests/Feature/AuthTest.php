<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/words')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('auth/Login'));
    }

    public function test_a_user_can_register(): void
    {
        $this->post('/register', ['name' => 'Anna', 'email' => 'Anna@Example.com', 'password' => 'long-enough'])
            ->assertRedirect('/words');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'anna@example.com']);
    }

    public function test_registration_is_validated(): void
    {
        User::factory()->create(['email' => 'anna@example.com']);

        $this->post('/register', ['name' => '', 'email' => 'ANNA@example.com', 'password' => 'short'])
            ->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertGuest();
    }

    public function test_a_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/words');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_a_wrong_password_is_refused_and_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $ignored) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_password_can_be_reset(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user): bool {
            $this->get("/reset-password/{$mail->token}?email={$user->email}")->assertOk();
            $this->post('/reset-password', ['token' => $mail->token, 'email' => $user->email, 'password' => 'new-password'])
                ->assertRedirect('/login');

            return true;
        });

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }
}
