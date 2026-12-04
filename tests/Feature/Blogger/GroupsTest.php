<?php

namespace Tests\Feature\Blogger;

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GroupsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_group_editor_routes(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);

        $this
            ->get(route('blogger.groups.content.create'))
            ->assertRedirect(route('login'));

        $this
            ->get(route('blogger.groups.content.edit', $group))
            ->assertRedirect(route('login'));
    }

    public function test_blogger_can_view_group_creation_editor(): void
    {
        $user = User::factory()->create(['role' => 'blogger']);

        $this
            ->actingAs($user)
            ->get(route('blogger.groups.content.create'))
            ->assertSuccessful()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/blogger/GroupEditor')
                ->where('isEdit', false)
                ->where('group', null),
            );
    }

    public function test_group_owner_can_view_editor_with_group_props(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Editor Group',
            'allow_registration' => true,
        ]);

        $this
            ->actingAs($owner)
            ->get(route('blogger.groups.content.edit', $group))
            ->assertSuccessful()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/blogger/GroupEditor')
                ->where('isEdit', true)
                ->where('group.id', $group->id)
                ->where('group.name', 'Editor Group')
                ->where('group.allow_registration', true)
                ->missing('group.theme'),
            );
    }

    public function test_user_without_create_permission_cannot_view_group_creation_editor(): void
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->get(route('blogger.groups.content.create'))
            ->assertForbidden();
    }

    public function test_non_owner_cannot_view_group_editor(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $otherUser = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);

        $this
            ->actingAs($otherUser)
            ->get(route('blogger.groups.content.edit', $group))
            ->assertForbidden();
    }

    public function test_group_member_cannot_view_group_editor(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $member = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $group->members()->attach($member->id, ['role' => 'member']);

        $this
            ->actingAs($member)
            ->get(route('blogger.groups.content.edit', $group))
            ->assertForbidden();
    }

    public function test_group_list_includes_edit_permission_from_policy(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $contributor = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $group->members()->attach($contributor->id, ['role' => 'contributor']);

        $this
            ->actingAs($owner)
            ->get(route('blogger.groups.content.index'))
            ->assertInertia(fn(Assert $page) => $page
                ->where('groups.0.can_edit', true),
            );

        $this
            ->actingAs($contributor)
            ->get(route('blogger.groups.content.index'))
            ->assertInertia(fn(Assert $page) => $page
                ->where('groups.0.can_edit', false),
            );
    }

    public function test_maintainers_can_edit_multiple_groups_without_a_membership_query_per_group(): void
    {
        $maintainer = User::factory()->create(['role' => 'blogger']);
        $membershipQueryCount = 0;

        foreach (range(1, 4) as $index) {
            $group = Group::factory()->create([
                'user_id' => User::factory()->create()->id,
                'name' => "Maintained group $index",
            ]);
            $group->members()->attach($maintainer->id, ['role' => 'maintainer']);
        }

        $memberOnlyGroup = Group::factory()->create(['user_id' => User::factory()->create()->id]);
        $memberOnlyGroup->members()->attach($maintainer->id, ['role' => 'member']);

        DB::listen(function (QueryExecuted $query) use (&$membershipQueryCount): void {
            if (str_contains($query->sql, 'group_user')) {
                $membershipQueryCount++;
            }
        });

        $this
            ->actingAs($maintainer)
            ->get(route('blogger.groups.content.index'))
            ->assertSuccessful()
            ->assertInertia(fn(Assert $page) => $page
                ->has('groups', 4)
                ->where('groups.0.can_edit', true),
            );

        expect($membershipQueryCount)->toBe(3);
    }

    public function test_can_create_group_without_explicit_slug(): void
    {
        $user = User::factory()->create(['role' => 'blogger']);

        $response = $this->actingAs($user)->post(route('blogger.groups.content.store'), [
            'name' => 'A-Team',
            'content' => 'This is a team',
            'footer' => 'This is the footer',
            'is_published' => false,
            'locale' => 'pl',
            'sidebar' => 40,
            'page_size' => 5,
            'theme' => ['light' => [], 'dark' => []],
        ]);

        $response
            ->assertRedirect(route('blogger.groups.content.index'))
            ->assertInertiaFlash('success', __('groups.messages.group_created'));
        $this->assertDatabaseHas('groups', [
            'name' => 'A-Team',
            'slug' => 'a-team',
            'allow_registration' => false,
        ]);
    }

    public function test_group_creation_validation_errors_are_preserved(): void
    {
        $user = User::factory()->create(['role' => 'blogger']);

        $this
            ->actingAs($user)
            ->from(route('blogger.groups.content.create'))
            ->post(route('blogger.groups.content.store'), [
                'name' => '',
            ])
            ->assertRedirect(route('blogger.groups.content.create'))
            ->assertSessionHasErrors(['name']);
    }

    public function test_can_update_group(): void
    {
        $user = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create([
            'user_id' => $user->id,
            'name' => 'Old Name',
            'slug' => 'old-name',
        ]);

        $response = $this->actingAs($user)->put(route('blogger.groups.content.update', $group), [
            'name' => 'New Name',
            'content' => 'Updated content',
            'footer' => 'Updated footer',
            'is_published' => true,
            'allow_registration' => true,
            'locale' => 'pl',
            'sidebar' => 20,
            'page_size' => 10,
            'theme' => ['light' => [], 'dark' => []],
        ]);

        $response
            ->assertRedirect()
            ->assertInertiaFlash('success', __('groups.messages.group_updated'));
        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'name' => 'New Name',
            'slug' => 'old-name', // Slug should generally stay the same for SEO
            'allow_registration' => true,
        ]);
    }
}
