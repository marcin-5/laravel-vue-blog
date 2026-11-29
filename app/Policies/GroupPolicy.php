<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isBlogger() || $user->hasAbility('contribute_groups');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Group $group): bool
    {
        // Właściciel, admin lub członek grupy
        return $user->isAdmin()
            || $group->user_id === $user->id
            || $group->members()->where('user_id', $user->id)->exists();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isBlogger() || $user->hasAbility('manage_groups');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Group $group): bool
    {
        return $user->isAdmin()
            || $group->user_id === $user->id
            || $user->hasAbility('manage-group')
            || in_array($group->id, $user->maintainedGroupIds(), true);
    }

    public function manageMember(User $user, Group $group, User $member): bool
    {
        return $this->update($user, $group)
            && $group->members()->whereKey($member->getKey())->exists();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Group $group): bool
    {
        return $user->isAdmin()
            || $group->user_id === $user->id
            || $user->hasAbility('manage-group', $group);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Group $group): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Group $group): bool
    {
        return false;
    }
}
