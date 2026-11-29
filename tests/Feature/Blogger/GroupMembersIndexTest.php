<?php

namespace Tests\Feature\Blogger;

use App\Http\Requests\Blogger\GroupMembersIndexRequest;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GroupMembersIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('blogger.groups.members.index'))
            ->assertRedirect(route('login'));
    }

    public function test_index_request_normalizes_invalid_filters_to_defaults(): void
    {
        $validated = $this->validatedIndexRequestFilters([
            'per_page' => 0,
            'sort_by' => ['role'],
            'sort_dir' => ['desc'],
        ]);

        expect($validated)->toMatchArray([
            'per_page' => 10,
            'sort_by' => 'email',
            'sort_dir' => 'asc',
        ]);
    }

    public function test_index_request_preserves_all_and_allowed_sorting_filters(): void
    {
        $validated = $this->validatedIndexRequestFilters([
            'per_page' => 'all',
            'sort_by' => 'joined_at',
            'sort_dir' => 'desc',
        ]);

        expect($validated)->toMatchArray([
            'per_page' => 'all',
            'sort_by' => 'joined_at',
            'sort_dir' => 'desc',
        ]);
    }

    public function test_index_request_caps_numeric_page_sizes_at_500(): void
    {
        $validated = $this->validatedIndexRequestFilters([
            'per_page' => 501,
        ]);

        expect($validated['per_page'])->toBe(500);
    }

    public function test_blogger_receives_only_their_groups_and_members(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $otherOwner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $otherGroup = Group::factory()->create(['user_id' => $otherOwner->id]);
        $member = User::factory()->create(['email' => 'member@example.com']);
        $otherMember = User::factory()->create(['email' => 'other@example.com']);

        $group->members()->attach($member->id, ['role' => GroupMember::ROLE_MEMBER]);
        $otherGroup->members()->attach($otherMember->id, ['role' => GroupMember::ROLE_MEMBER]);

        $this->actingAs($owner)
            ->get(route('blogger.groups.members.index', ['owner_id' => $otherOwner->id]))
            ->assertSuccessful()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/blogger/GroupMembers')
                ->where('isAdmin', false)
                ->where('filters.owner_id', $owner->id)
                ->has('groups', 1)
                ->where('groups.0.id', $group->id)
                ->has('members', 1)
                ->where('members.0.email', $member->email)
                ->where('members.0.group_id', $group->id)
                ->has('owners', 0),
            );
    }

    public function test_blogger_receives_an_empty_result_and_normalized_filters_for_malformed_query_parameters(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->get(route('blogger.groups.members.index', [
                'group_id' => $group->id,
                'per_page' => ['25'],
                'sort_by' => ['role'],
                'sort_dir' => ['desc'],
            ]))
            ->assertSuccessful()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/blogger/GroupMembers')
                ->where('filters.group_id', $group->id)
                ->where('filters.per_page', 10)
                ->where('filters.sort_by', 'email')
                ->where('filters.sort_dir', 'asc')
                ->has('members', 0)
                ->where('pagination.total', 0),
            );
    }

    public function test_blogger_receives_the_default_page_size_when_zero_is_requested(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $members = User::factory()->count(11)->create();
        $group->members()->attach($members->pluck('id')->all(), ['role' => GroupMember::ROLE_MEMBER]);

        $this->actingAs($owner)
            ->get(route('blogger.groups.members.index', ['per_page' => 0]))
            ->assertSuccessful()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/blogger/GroupMembers')
                ->where('filters.per_page', 10)
                ->where('filters.sort_by', 'email')
                ->where('filters.sort_dir', 'asc')
                ->has('members', 10)
                ->where('pagination.last_page', 2)
                ->where('pagination.nextUrl', function (string $url): bool {
                    expect($url)
                        ->toContain('per_page=10')
                        ->toContain('sort_by=email')
                        ->toContain('sort_dir=asc');

                    return true;
                }),
            );
    }

    public function test_blogger_can_request_all_members(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $members = User::factory()->count(2)->create();
        $group->members()->attach($members->pluck('id')->all(), ['role' => GroupMember::ROLE_MEMBER]);

        $this->actingAs($owner)
            ->get(route('blogger.groups.members.index', ['per_page' => 'all']))
            ->assertSuccessful()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/blogger/GroupMembers')
                ->where('filters.per_page', 'all')
                ->has('members', 2)
                ->where('pagination.last_page', 1),
            );
    }

    public function test_blogger_can_request_all_members_across_pages_with_a_500_member_limit(): void
    {
        $owner = User::factory()->create(['role' => 'blogger']);
        $group = Group::factory()->create(['user_id' => $owner->id]);
        $members = User::factory()->count(501)->create();
        $group->members()->attach($members->pluck('id')->all(), ['role' => GroupMember::ROLE_MEMBER]);

        $this->actingAs($owner)
            ->get(route('blogger.groups.members.index', ['per_page' => 'all']))
            ->assertSuccessful()
            ->assertInertia(fn(Assert $page) => $page
                ->where('filters.per_page', 'all')
                ->has('members', 500)
                ->where('pagination.current_page', 1)
                ->where('pagination.last_page', 2)
                ->where('pagination.nextUrl', fn(string $url) => str_contains($url, 'page=2')
                    && str_contains($url, 'per_page=all')),
            );

        $this->get(route('blogger.groups.members.index', ['per_page' => 'all', 'page' => 2]))
            ->assertSuccessful()
            ->assertInertia(fn(Assert $page) => $page
                ->where('filters.per_page', 'all')
                ->has('members', 1)
                ->where('pagination.current_page', 2)
                ->where('pagination.last_page', 2),
            );
    }

    public function test_admin_can_filter_by_owner_group_sorting_and_pagination(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'blogger', 'name' => 'Owner A']);
        $otherOwner = User::factory()->create(['role' => 'blogger', 'name' => 'Owner B']);
        $group = Group::factory()->create(['user_id' => $otherOwner->id]);
        $ignoredGroup = Group::factory()->create(['user_id' => $owner->id]);
        $alpha = User::factory()->create(['name' => 'Alpha Member']);
        $beta = User::factory()->create(['name' => 'Beta Member']);
        $ignoredMember = User::factory()->create(['name' => 'Ignored Member']);

        $group->members()->attach($alpha->id, ['role' => GroupMember::ROLE_MEMBER]);
        $group->members()->attach($beta->id, ['role' => GroupMember::ROLE_MODERATOR]);
        $ignoredGroup->members()->attach($ignoredMember->id, ['role' => GroupMember::ROLE_MEMBER]);

        $this->actingAs($admin)
            ->get(route('blogger.groups.members.index', [
                'owner_id' => $otherOwner->id,
                'group_id' => $group->id,
                'per_page' => 1,
                'sort_by' => 'name',
                'sort_dir' => 'desc',
            ]))
            ->assertSuccessful()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/blogger/GroupMembers')
                ->where('isAdmin', true)
                ->where('filters.owner_id', $otherOwner->id)
                ->where('filters.group_id', $group->id)
                ->where('filters.per_page', '1')
                ->where('filters.sort_by', 'name')
                ->where('filters.sort_dir', 'desc')
                ->has('owners', 2)
                ->where('owners.0.id', $owner->id)
                ->where('owners.1.id', $otherOwner->id)
                ->has('groups', 1)
                ->where('groups.0.id', $group->id)
                ->has('members', 1)
                ->where('members.0.name', $beta->name)
                ->where('pagination.total', 2)
                ->where('pagination.last_page', 2)
                ->where('pagination.nextUrl', fn(string $url) => str_contains($url, 'owner_id=' . $otherOwner->id)
                    && str_contains($url, 'group_id=' . $group->id)
                    && str_contains($url, 'per_page=1')
                    && str_contains($url, 'sort_by=name')
                    && str_contains($url, 'sort_dir=desc')
                    && str_contains($url, 'page=2')),
            );
    }

    private function validatedIndexRequestFilters(array $query): array
    {
        $request = GroupMembersIndexRequest::create('/', 'GET', $query);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn(): User => new User);
        $request->validateResolved();

        return $request->validated();
    }
}
