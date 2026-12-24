<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Users may do everything with their own records and nothing with others.
 * Other people's records look like they do not exist (404).
 */
abstract class OwnerPolicy
{
    public function view(User $user, Model $record): Response
    {
        return $this->owns($user, $record);
    }

    public function update(User $user, Model $record): Response
    {
        return $this->owns($user, $record);
    }

    public function delete(User $user, Model $record): Response
    {
        return $this->owns($user, $record);
    }

    private function owns(User $user, Model $record): Response
    {
        return $record->getAttribute('user_id') === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
