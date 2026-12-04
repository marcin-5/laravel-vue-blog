<?php

namespace App\Services;

use App\Models\Blog;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;

class PostSourceAuthorizer
{
    public function canCreateForSource(User $user, Blog|Group $source): bool
    {
        if ($source instanceof Blog) {
            return $source->user_id === $user->id;
        }

        return $source->user_id === $user->id
            || $source->members()
                ->where('users.id', $user->id)
                ->wherePivot('role', GroupMember::ROLE_CONTRIBUTOR)
                ->exists();
    }
}
