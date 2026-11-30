<?php

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders markdown content and footer to html on group landing page', function () {
    $user = User::factory()->create();
    $group = Group::factory()->create([
        'user_id' => $user->id,
        'slug' => 'test-group',
        'content' => '# Hello World',
        'footer' => '*Regards*, Team',
        'theme' => [
            'light' => ['--background' => '#ffffff'],
            'dark' => ['--background' => '#111111'],
        ],
    ]);

    $this->actingAs($user)
        ->get(route('group.landing', $group->slug))
        ->assertOk()
        ->assertInertia(fn($page) => $page
            ->component('app/group/Landing')
            ->where('theme.light.--background', '#ffffff')
            ->where('theme.dark.--background', '#111111')
            ->where('group.content', '<h1>Hello World</h1>')
            ->where('group.footer', '<p><em>Regards</em>, Team</p>'),
        );
});

it('keeps group model content links in the current window', function () {
    $user = User::factory()->create();
    $group = Group::factory()->create([
        'user_id' => $user->id,
        'slug' => 'same-window-group',
        'content' => '[Group link](https://example.com)',
    ]);

    $this->actingAs($user)
        ->get(route('group.landing', $group->slug))
        ->assertOk()
        ->assertInertia(fn($page) => $page
            ->where('group.content', fn(string $html) => str_contains($html, '<a')
                && !str_contains($html, 'target="_blank"')),
        );
});
