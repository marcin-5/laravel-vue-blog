<?php

use App\Models\Blog;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('lists only blogs the current user can update for theme management', function () {
    $user = User::factory()->create(['role' => 'blogger']);
    $blog = Blog::factory()->create([
        'user_id' => $user->id,
        'name' => 'Owned blog',
        'theme' => ['light' => ['--background' => '#ffffff']],
    ]);
    Blog::factory()->create([
        'user_id' => User::factory()->create()->id,
        'name' => 'Other blog',
    ]);

    $this
        ->actingAs($user)
        ->get(route('blogger.blogs.theme.index'))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->component('app/blogger/ThemeManagement')
            ->where('entityType', 'blog')
            ->has('entities', 1)
            ->where('entities.0.id', $blog->id)
            ->where('entities.0.name', 'Owned blog')
            ->where('entities.0.theme.light.--background', '#ffffff'),
        );
});

it('lists only owned or maintainable groups for theme management', function () {
    $user = User::factory()->create(['role' => 'blogger']);
    $ownedGroup = Group::factory()->create(['user_id' => $user->id, 'name' => 'Owned group']);
    $maintainableGroup = Group::factory()->create([
        'user_id' => User::factory()->create()->id,
        'name' => 'Maintainable group',
    ]);
    $memberOnlyGroup = Group::factory()->create([
        'user_id' => User::factory()->create()->id,
        'name' => 'Member only group',
    ]);
    Group::factory()->create([
        'user_id' => User::factory()->create()->id,
        'name' => 'Other group',
    ]);

    $maintainableGroup->members()->attach($user->id, ['role' => GroupMember::ROLE_MAINTAINER]);
    $memberOnlyGroup->members()->attach($user->id, ['role' => GroupMember::ROLE_MEMBER]);

    $this
        ->actingAs($user)
        ->get(route('blogger.groups.theme.index'))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->component('app/blogger/ThemeManagement')
            ->where('entityType', 'group')
            ->has('entities', 2)
            ->where('entities.0.id', $maintainableGroup->id)
            ->where('entities.1.id', $ownedGroup->id),
        );
});

it('checks maintainer access to multiple group themes with a fixed number of membership queries', function () {
    $maintainer = User::factory()->create(['role' => 'blogger']);
    $memberOnlyGroup = Group::factory()->create([
        'user_id' => User::factory()->create()->id,
        'name' => 'Member only group',
    ]);
    $memberOnlyGroup->members()->attach($maintainer->id, ['role' => GroupMember::ROLE_MEMBER]);

    foreach (range(1, 4) as $index) {
        $group = Group::factory()->create([
            'user_id' => User::factory()->create()->id,
            'name' => "Maintained group $index",
        ]);
        $group->members()->attach($maintainer->id, ['role' => GroupMember::ROLE_MAINTAINER]);
    }

    $membershipQueryCount = 0;
    DB::listen(function (QueryExecuted $query) use (&$membershipQueryCount): void {
        if (str_contains($query->sql, 'group_user')) {
            $membershipQueryCount++;
        }
    });

    $this
        ->actingAs($maintainer)
        ->get(route('blogger.groups.theme.index'))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('entityType', 'group')
            ->has('entities', 4)
            ->where('entities.0.id', fn(int $id) => $id !== $memberOnlyGroup->id),
        );

    expect($membershipQueryCount)->toBe(3);
});

it('updates only the selected blog theme', function () {
    $user = User::factory()->create(['role' => 'blogger']);
    $blog = Blog::factory()->create([
        'user_id' => $user->id,
        'name' => 'Unchanged blog name',
        'theme' => ['light' => ['--background' => '#ffffff']],
    ]);
    $theme = ['light' => ['--background' => '#eeeeee'], 'dark' => ['--background' => '#111111']];

    $this
        ->actingAs($user)
        ->from(route('blogger.blogs.theme.index', ['entity_id' => $blog->id]))
        ->patch(route('blogs.update', $blog), ['theme' => $theme])
        ->assertRedirect(route('blogger.blogs.theme.index', ['entity_id' => $blog->id]))
        ->assertSessionHas('success', __('blogs.messages.blog_updated'))
        ->assertInertiaFlash('success', __('blogs.messages.blog_updated'));

    expect($blog->refresh()->theme)
        ->toBe($theme)
        ->and($blog->name)->toBe('Unchanged blog name');
});

it('updates only the selected group theme', function () {
    $user = User::factory()->create(['role' => 'blogger']);
    $group = Group::factory()->create([
        'user_id' => $user->id,
        'name' => 'Unchanged group name',
        'theme' => ['light' => ['--background' => '#ffffff']],
    ]);
    $theme = ['light' => ['--background' => '#eeeeee'], 'dark' => ['--background' => '#111111']];

    $this
        ->actingAs($user)
        ->from(route('blogger.groups.theme.index', ['entity_id' => $group->id]))
        ->patch(route('blogger.groups.content.update', $group), ['theme' => $theme])
        ->assertRedirect(route('blogger.groups.theme.index', ['entity_id' => $group->id]))
        ->assertSessionHas('success', __('groups.messages.group_updated'))
        ->assertInertiaFlash('success', __('groups.messages.group_updated'));

    expect($group->refresh()->theme)
        ->toBe($theme)
        ->and($group->name)->toBe('Unchanged group name');
});

it('provides the requested blog and its theme in the initial page props', function () {
    $user = User::factory()->create(['role' => 'blogger']);
    $firstBlog = Blog::factory()->create(['user_id' => $user->id, 'name' => 'A Blog']);
    $selectedBlog = Blog::factory()->create([
        'user_id' => $user->id,
        'name' => 'B Blog',
        'theme' => ['light' => ['--custom-color' => 'color-mix(in srgb, red, blue)']],
    ]);

    $this
        ->actingAs($user)
        ->get(route('blogger.blogs.theme.index', ['entity_id' => $selectedBlog->id]))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('selectedEntity.id', $selectedBlog->id)
            ->where('selectedEntity.theme.light.--custom-color', 'color-mix(in srgb, red, blue)')
            ->where('entities.0.id', $firstBlog->id),
        );
});

it('falls back to the first manageable blog for an unknown requested id', function () {
    $user = User::factory()->create(['role' => 'blogger']);
    $firstBlog = Blog::factory()->create(['user_id' => $user->id, 'name' => 'A Blog']);
    Blog::factory()->create(['user_id' => $user->id, 'name' => 'B Blog']);

    $this
        ->actingAs($user)
        ->get(route('blogger.blogs.theme.index', ['entity_id' => 999999]))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('selectedEntity.id', $firstBlog->id)
            ->where('selectedEntity.theme', $firstBlog->theme),
        );
});

it('falls back to the first manageable group when the requested group is unauthorized', function () {
    $user = User::factory()->create(['role' => 'blogger']);
    $otherOwner = User::factory()->create(['role' => 'blogger']);
    $firstGroup = Group::factory()->create(['user_id' => $user->id, 'name' => 'A Group']);
    $unauthorizedGroup = Group::factory()->create(['user_id' => $otherOwner->id, 'name' => 'B Group']);
    $unauthorizedGroup->members()->attach($user->id, ['role' => GroupMember::ROLE_MEMBER]);

    $this
        ->actingAs($user)
        ->get(route('blogger.groups.theme.index', ['entity_id' => $unauthorizedGroup->id]))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('selectedEntity.id', $firstGroup->id)
            ->where('selectedEntity.theme', $firstGroup->theme)
            ->has('entities', 1),
        );
});

it('provides the requested group and its theme in the initial page props', function () {
    $user = User::factory()->create(['role' => 'blogger']);
    $firstGroup = Group::factory()->create(['user_id' => $user->id, 'name' => 'A Group']);
    $selectedGroup = Group::factory()->create([
        'user_id' => $user->id,
        'name' => 'B Group',
        'theme' => ['dark' => ['--custom-color' => 'color-mix(in srgb, black, white)']],
    ]);

    $this
        ->actingAs($user)
        ->get(route('blogger.groups.theme.index', ['entity_id' => $selectedGroup->id]))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('selectedEntity.id', $selectedGroup->id)
            ->where('selectedEntity.theme.dark.--custom-color', 'color-mix(in srgb, black, white)')
            ->where('entities.0.id', $firstGroup->id),
        );
});

it(
    'rejects invalid theme payloads for blogs and groups without changing the saved theme',
    function (string $entityType, array $theme, string $errorKey) {
        $user = User::factory()->create(['role' => 'blogger']);
        $originalTheme = ['light' => ['--background' => '#ffffff']];

        if ($entityType === 'blog') {
            $entity = Blog::factory()->create(['user_id' => $user->id, 'theme' => $originalTheme]);
            $updateRoute = 'blogs.update';
            $themeManagementRoute = 'blogger.blogs.theme.index';
        } else {
            $entity = Group::factory()->create(['user_id' => $user->id, 'theme' => $originalTheme]);
            $updateRoute = 'blogger.groups.content.update';
            $themeManagementRoute = 'blogger.groups.theme.index';
        }

        $this
            ->actingAs($user)
            ->from(route($themeManagementRoute, ['entity_id' => $entity->id]))
            ->patch(route($updateRoute, $entity), ['theme' => $theme])
            ->assertRedirect(route($themeManagementRoute, ['entity_id' => $entity->id]))
            ->assertSessionHasErrors($errorKey);

        expect($entity->refresh()->theme)->toBe($originalTheme);
    },
)->with([
    'blog rejects unknown variants' => ['blog', ['custom' => ['--background' => '#ffffff']], 'theme'],
    'group rejects unknown variants' => ['group', ['custom' => ['--background' => '#ffffff']], 'theme'],
    'blog rejects non-array variants' => ['blog', ['light' => '#ffffff'], 'theme.light'],
    'group rejects non-array variants' => ['group', ['light' => '#ffffff'], 'theme.light'],
    'blog rejects non-string css values' => [
        'blog',
        ['light' => ['--background' => ['#ffffff']]],
        'theme.light.--background',
    ],
    'group rejects non-string css values' => [
        'group',
        ['light' => ['--background' => ['#ffffff']]],
        'theme.light.--background',
    ],
]);

it('does not allow users to update themes they cannot manage', function () {
    $user = User::factory()->create(['role' => 'blogger']);
    $owner = User::factory()->create(['role' => 'blogger']);
    $originalTheme = ['light' => ['--background' => '#ffffff']];
    $blog = Blog::factory()->create(['user_id' => $owner->id, 'theme' => $originalTheme]);
    $group = Group::factory()->create(['user_id' => $owner->id, 'theme' => $originalTheme]);
    $group->members()->attach($user->id, ['role' => GroupMember::ROLE_MEMBER]);

    $this
        ->actingAs($user)
        ->patch(route('blogs.update', $blog), ['theme' => ['light' => ['--background' => '#000000']]])
        ->assertForbidden();

    $this
        ->actingAs($user)
        ->patch(route('blogger.groups.content.update', $group), ['theme' => ['light' => ['--background' => '#000000']]])
        ->assertForbidden();

    expect($blog->refresh()->theme)
        ->toBe($originalTheme)
        ->and($group->refresh()->theme)->toBe($originalTheme);
});
