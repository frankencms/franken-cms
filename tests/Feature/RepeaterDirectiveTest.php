<?php

use FrankenCms\Models\Page;
use FrankenCms\Services\CurrentPageService;
use Illuminate\Support\Facades\Blade;

function renderRepeater(array $items, string $body): string
{
    $page = Page::factory()->create(['post_content' => ['custom_fields' => ['list' => ['items' => $items]]]]);

    app(CurrentPageService::class)->setPage($page);

    return Blade::render("@frankenRepeater('list.items', ['schema' => []]){$body}@endFrankenRepeater");
}

it('gives each repeater item to the template as $franken', function () {
    $html = renderRepeater(
        [['title' => 'One'], ['title' => 'Two & more']],
        '<li>{{ $franken->title }}</li>'
    );

    expect($html)->toContain('<li>One</li>')->toContain('<li>Two &amp; more</li>');
});

it('treats repeater fields without a value as empty', function () {
    $html = renderRepeater(
        [['title' => 'One']],
        '<li>{{ $franken->icon ?? "default" }}|{{ $franken->description }}|{{ empty($franken->link) ? "no link" : "link" }}|{{ empty($franken->title) ? "no title" : "title" }}</li>'
    );

    expect($html)->toContain('<li>default||no link|title</li>');
});

it('gives nested repeater values as arrays', function () {
    $html = renderRepeater(
        [['title' => 'One', 'items' => [['name' => 'A'], ['name' => 'B']]]],
        '@foreach ($franken->items as $child)<i>{{ $child["name"] }}</i>@endforeach'
    );

    expect($html)->toContain('<i>A</i><i>B</i>');
});

it('still supports $item in repeater blocks', function () {
    $html = renderRepeater([['title' => 'One']], '<li>{{ $item->get("title") }}</li>');

    expect($html)->toContain('<li>One</li>');
});
