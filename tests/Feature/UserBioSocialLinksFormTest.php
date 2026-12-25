<?php

use Filament\Forms\Components\Repeater;
use FrankenCms\Filament\Resources\UserBio\Pages\CreateUserBio;
use FrankenCms\Models\UserBio;
use FrankenCms\Tests\Support\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->undoRepeaterFake = Repeater::fake();
    $this->user = User::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => 'password']);
});

afterEach(fn () => ($this->undoRepeaterFake)());

it('saves links for platforms with different value types', function () {
    $links = [
        ['platform' => 'github', 'value' => 'jane'],
        ['platform' => 'email', 'value' => 'jane@example.com'],
        ['platform' => 'website', 'value' => 'https://example.com'],
    ];

    Livewire::test(CreateUserBio::class)
        ->fillForm(['user_id' => $this->user->id, 'social_links' => $links])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(UserBio::sole()->getSocialLinks()->pluck('url')->all())
        ->toBe(['https://github.com/jane', 'mailto:jane@example.com', 'https://example.com']);
});

it('validates a link against its selected platform', function () {
    Livewire::test(CreateUserBio::class)
        ->fillForm([
            'user_id'      => $this->user->id,
            'social_links' => [['platform' => 'website', 'value' => 'example']],
        ])
        ->call('create')
        ->assertHasFormErrors(['social_links.0.value']);
});
