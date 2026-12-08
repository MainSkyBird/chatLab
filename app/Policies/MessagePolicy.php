<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MessagePolicy
{
    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Message $message): bool
    {
        return $message->user_id === $user->id && $message->chat->users()->wherePivot('user_id', $user->id)->exists();
    }

    public function update(User $user, Message $message): bool
    {
        return $message->user_id === $user->id && $message->chat->users()->wherePivot('user_id', $user->id)->exists();
    }
}
