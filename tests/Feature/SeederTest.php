<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_can_be_loaded_twice_without_doubles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'demo@example.com')->sole();
        $this->assertSame(20, $user->words()->count());
        $this->assertSame(0, $user->words()->doesntHave('sentences')->count());
        $this->assertSame(2, $user->notes()->count());
        $this->assertSame(6, $user->tags()->count());

        $this->post('/login', ['email' => 'demo@example.com', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_demo_data_keeps_what_is_already_there(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::where('email', 'demo@example.com')->sole();
        $user->words()->sameAs('nl', 'huis')->sole()->forceFill(['translation' => 'мой дом', 'box' => 4])->save();
        $own = $user->words()->create(['language' => 'en', 'word' => 'umbrella', 'translation' => 'зонт']);

        $this->seed(DatabaseSeeder::class);

        $this->assertModelExists($own);
        $huis = $user->words()->sameAs('nl', 'huis')->sole();
        $this->assertSame('мой дом', $huis->translation);
        $this->assertSame(4, $huis->box);
    }
}
