<?php

namespace Tests\Feature\Blogger;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use JsonException;
use Tests\TestCase;

class GroupMembersStoreTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @throws JsonException
     */
    public function test_owner_can_add_member(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $userToAdd = User::factory()->create();

        $response = $this->actingAs($owner)->post(route('blogger.groups.members.store', $group), [
            'email' => $userToAdd->email,
            'role' => GroupMember::ROLE_MEMBER,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('group_user', [
            'group_id' => $group->id,
            'user_id' => $userToAdd->id,
            'role' => GroupMember::ROLE_MEMBER,
        ]);
    }

    public function test_non_owner_cannot_add_member(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $otherUser = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $userToAdd = User::factory()->create();

        $response = $this->actingAs($otherUser)->post(route('blogger.groups.members.store', $group), [
            'email' => $userToAdd->email,
            'role' => GroupMember::ROLE_MEMBER,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('group_user', [
            'group_id' => $group->id,
            'user_id' => $userToAdd->id,
        ]);
    }

    /**
     * @throws JsonException
     */
    public function test_admin_can_add_member_to_any_group(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $admin = User::factory()->create(['role' => 'admin']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $userToAdd = User::factory()->create();

        $response = $this->actingAs($admin)->post(route('blogger.groups.members.store', $group), [
            'email' => $userToAdd->email,
            'role' => GroupMember::ROLE_MEMBER,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('group_user', [
            'group_id' => $group->id,
            'user_id' => $userToAdd->id,
        ]);
    }

    public function test_store_requires_an_email(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($owner)->post(route('blogger.groups.members.store', $group), [
            'role' => GroupMember::ROLE_MEMBER,
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_store_rejects_an_unknown_email(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($owner)->post(route('blogger.groups.members.store', $group), [
            'email' => 'missing@example.com',
            'role' => GroupMember::ROLE_MEMBER,
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_store_rejects_an_invalid_role(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $userToAdd = User::factory()->create();

        $response = $this->actingAs($owner)->post(route('blogger.groups.members.store', $group), [
            'email' => $userToAdd->email,
            'role' => 'invalid-role',
        ]);

        $response->assertSessionHasErrors(['role']);
        $this->assertDatabaseMissing('group_user', [
            'group_id' => $group->id,
            'user_id' => $userToAdd->id,
        ]);
    }

    public function test_store_rejects_a_missing_role(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $userToAdd = User::factory()->create();

        $response = $this->actingAs($owner)->post(route('blogger.groups.members.store', $group), [
            'email' => $userToAdd->email,
        ]);

        $response->assertSessionHasErrors(['role']);
        $this->assertDatabaseMissing('group_user', [
            'group_id' => $group->id,
            'user_id' => $userToAdd->id,
        ]);
    }

    public function test_store_rejects_a_null_role(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $userToAdd = User::factory()->create();

        $response = $this->actingAs($owner)->post(route('blogger.groups.members.store', $group), [
            'email' => $userToAdd->email,
            'role' => null,
        ]);

        $response->assertSessionHasErrors(['role']);
        $this->assertDatabaseMissing('group_user', [
            'group_id' => $group->id,
            'user_id' => $userToAdd->id,
        ]);
    }

    public function test_store_rejects_an_existing_member_without_changing_their_role(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => GroupMember::ROLE_CONTRIBUTOR]);

        $response = $this->actingAs($owner)->post(route('blogger.groups.members.store', $group), [
            'email' => $member->email,
            'role' => GroupMember::ROLE_MAINTAINER,
        ]);

        $response->assertSessionHasErrors([
            'email' => 'The selected user is already a member of this group.',
        ]);
        $this->assertDatabaseHas('group_user', [
            'group_id' => $group->id,
            'user_id' => $member->id,
            'role' => GroupMember::ROLE_CONTRIBUTOR,
        ]);
    }

    public function test_update_rejects_an_invalid_role(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => GroupMember::ROLE_MEMBER]);

        $response = $this->actingAs($owner)->patch(route('blogger.groups.members.update', [$group, $member]), [
            'role' => 'invalid-role',
        ]);

        $response->assertSessionHasErrors(['role']);
        $this->assertDatabaseHas('group_user', [
            'group_id' => $group->id,
            'user_id' => $member->id,
            'role' => GroupMember::ROLE_MEMBER,
        ]);
    }

    public function test_owner_can_update_member_role(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => GroupMember::ROLE_MEMBER]);

        $response = $this->actingAs($owner)->patch(route('blogger.groups.members.update', [$group, $member]), [
            'role' => GroupMember::ROLE_MODERATOR,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('group_user', [
            'group_id' => $group->id,
            'user_id' => $member->id,
            'role' => GroupMember::ROLE_MODERATOR,
        ]);
    }

    public function test_admin_can_update_member_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => GroupMember::ROLE_MEMBER]);

        $response = $this->actingAs($admin)->patch(route('blogger.groups.members.update', [$group, $member]), [
            'role' => GroupMember::ROLE_MODERATOR,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('group_user', [
            'group_id' => $group->id,
            'user_id' => $member->id,
            'role' => GroupMember::ROLE_MODERATOR,
        ]);
    }

    public function test_owner_can_remove_member(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => GroupMember::ROLE_MEMBER]);

        $response = $this->actingAs($owner)->delete(route('blogger.groups.members.destroy', [$group, $member]));

        $response->assertRedirect();
        $this->assertDatabaseMissing('group_user', [
            'group_id' => $group->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_admin_can_remove_member(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => GroupMember::ROLE_MEMBER]);

        $response = $this->actingAs($admin)->delete(route('blogger.groups.members.destroy', [$group, $member]));

        $response->assertRedirect();
        $this->assertDatabaseMissing('group_user', [
            'group_id' => $group->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_owner_cannot_update_a_user_who_is_not_a_member_of_the_group(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $otherOwner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $otherGroup = Group::factory()->create(['user_id' => $otherOwner->id]);
        $member = User::factory()->create();
        $otherGroup->members()->attach($member->id, ['role' => GroupMember::ROLE_MEMBER]);

        $response = $this->actingAs($owner)->patch(route('blogger.groups.members.update', [$group, $member]), [
            'role' => GroupMember::ROLE_MODERATOR,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('group_user', [
            'group_id' => $group->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('group_user', [
            'group_id' => $otherGroup->id,
            'user_id' => $member->id,
            'role' => GroupMember::ROLE_MEMBER,
        ]);
    }

    public function test_owner_cannot_remove_a_user_who_is_not_a_member_of_the_group(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $otherOwner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $otherGroup = Group::factory()->create(['user_id' => $otherOwner->id]);
        $member = User::factory()->create();
        $otherGroup->members()->attach($member->id, ['role' => GroupMember::ROLE_MEMBER]);

        $response = $this->actingAs($owner)->delete(route('blogger.groups.members.destroy', [$group, $member]));

        $response->assertForbidden();
        $this->assertDatabaseMissing('group_user', [
            'group_id' => $group->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('group_user', [
            'group_id' => $otherGroup->id,
            'user_id' => $member->id,
            'role' => GroupMember::ROLE_MEMBER,
        ]);
    }

    public function test_unauthorized_user_cannot_update_or_remove_member(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $otherUser = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => GroupMember::ROLE_MEMBER]);

        $responseUpdate = $this->actingAs($otherUser)->patch(route('blogger.groups.members.update', [$group, $member]),
            [
                'role' => GroupMember::ROLE_MODERATOR,
            ]);
        $responseUpdate->assertForbidden();

        $responseDelete = $this->actingAs($otherUser)->delete(
            route('blogger.groups.members.destroy', [$group, $member]),
        );
        $responseDelete->assertForbidden();
    }
}
