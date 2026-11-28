<?php

use App\Models\User;

test('authenticated users can save font preferences on their own account', function () {
    $user = User::factory()->create();
    $anotherUser = User::factory()->create([
        'font_nav' => 'var(--font-bitter)',
        'font_body' => 'var(--font-manuale)',
    ]);

    $response = $this
        ->actingAs($user)
        ->patch('/settings/appearance', [
            'font_nav' => 'var(--font-inter)',
            'font_body' => 'var(--font-literata)',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/settings/appearance');

    expect($user->fresh()->font_nav)->toBe('var(--font-inter)')
        ->and($user->fresh()->font_body)->toBe('var(--font-literata)')
        ->and($anotherUser->fresh()->font_nav)->toBe('var(--font-bitter)')
        ->and($anotherUser->fresh()->font_body)->toBe('var(--font-manuale)');
});

test('new users have unset font preferences to use the css defaults', function () {
    $user = User::factory()->create();

    expect($user->font_nav)->toBeNull()
        ->and($user->font_body)->toBeNull();
});

test('guests cannot update font preferences', function () {
    $this->patch('/settings/appearance', [
        'font_nav' => 'var(--font-inter)',
    ])->assertRedirect('/login');
});

test('unsupported font values are rejected', function (string $field) {
    $user = User::factory()->create([
        $field => 'var(--font-recursive)',
    ]);

    $this
        ->actingAs($user)
        ->from('/settings/appearance')
        ->patch('/settings/appearance', [
            $field => 'url(https://example.com/font.woff2)',
        ])
        ->assertSessionHasErrors($field)
        ->assertRedirect('/settings/appearance');

    expect($user->fresh()->{$field})->toBe('var(--font-recursive)');
})->with(['font_nav', 'font_body']);

test('a font preference can be reset to the css default', function () {
    $user = User::factory()->create([
        'font_nav' => 'var(--font-inter)',
    ]);

    $this
        ->actingAs($user)
        ->patch('/settings/appearance', [
            'font_nav' => null,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/settings/appearance');

    expect($user->fresh()->font_nav)->toBeNull();
});
