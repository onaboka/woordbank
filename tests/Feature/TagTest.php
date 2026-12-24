<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use App\Models\Word;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_start_with_the_default_tags(): void
    {
        $this->post('/register', ['name' => 'Anna', 'email' => 'anna@example.com', 'password' => 'long-enough']);

        $this->assertSame(Tag::DEFAULTS, User::sole()->tags()->orderBy('name')->pluck('name')->all());
    }

    public function test_a_user_can_create_rename_and_remove_tags(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/tags', ['name' => 'Food'])->assertSessionHasNoErrors();
        $this->post('/tags', ['name' => 'food'])->assertSessionHasErrors('name');
        $tag = $user->tags()->sole();
        $word = Word::factory()->for($user)->create();
        $word->tags()->attach($tag);

        $this->put("/tags/{$tag->id}", ['name' => 'FOOD'])->assertSessionHasNoErrors();
        $this->assertSame('FOOD', $tag->fresh()->name);

        $this->delete("/tags/{$tag->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($tag);
        $this->assertModelExists($word);
    }

    public function test_a_user_cannot_change_tags_of_another_user(): void
    {
        $tag = User::factory()->create()->tags()->create(['name' => 'Private']);
        $this->actingAs(User::factory()->create());

        $this->put("/tags/{$tag->id}", ['name' => 'Mine'])->assertNotFound();
        $this->delete("/tags/{$tag->id}")->assertNotFound();
        $this->assertSame('Private', $tag->fresh()->name);
    }
}
