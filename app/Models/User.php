<?php

namespace App\Models;

use App\Enums\NativeLanguage;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'birth_date', 'native_language'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Optional profile fields are empty until the user fills them in. */
    protected $attributes = ['birth_date' => null, 'native_language' => null, 'photo_path' => null];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'native_language' => NativeLanguage::class,
        ];
    }

    public function words(): HasMany
    {
        return $this->hasMany(Word::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function practiceRounds(): HasMany
    {
        return $this->hasMany(PracticeRound::class);
    }

    /** The address changes with every new photo, so the browser never shows an old one. */
    public function photoUrl(): ?string
    {
        return $this->photo_path ? '/profile/photo?v='.substr(md5($this->photo_path), 0, 8) : null;
    }

    public function addDefaultTags(): void
    {
        $this->tags()->createMany(array_map(fn (string $name) => ['name' => $name], Tag::DEFAULTS));
    }
}
