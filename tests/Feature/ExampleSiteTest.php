<?php

use Filament\Forms\Components\Repeater;
use FrankenCms\Database\Seeders\ExampleContentSeeder;
use FrankenCms\Models\Menu;
use FrankenCms\Models\Page;
use FrankenCms\Models\Post;
use FrankenCms\Services\FilamentFieldSchemaBuilder;
use FrankenCms\Services\TemplateFieldExtractor;
use FrankenCms\Settings\ReadingSettings;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;

/*
 * Installs what `franken-cms:install` offers (the example theme and content)
 * and checks that a visitor can load every page of it.
 */
beforeEach(function () {
    $this->withoutVite();

    Config::set('franken-cms.theme_folder', 'theme');

    $this->themePath = resource_path('views/theme');

    if (File::isDirectory($this->themePath)) {
        throw new RuntimeException("Refusing to overwrite an existing theme at {$this->themePath}");
    }

    File::copyDirectory(__DIR__ . '/../../stubs/theme', $this->themePath);
    $this->themeCopied = true;

    // The provider registers these at boot, which was before the theme was copied
    Blade::anonymousComponentPath("{$this->themePath}/components", 'theme');
});

afterEach(function () {
    if ($this->themeCopied ?? false) {
        File::deleteDirectory($this->themePath);
    }
});

function seedExampleContent(): void
{
    test()->artisan('db:seed', ['--class' => ExampleContentSeeder::class])->assertSuccessful();
}

it('serves every example page and post', function () {
    seedExampleContent();

    $this->get('/')->assertOk()->assertSee('Welcome to FrankenCMS');
    $this->get('/about')->assertOk()->assertSee('Our Mission');
    $this->get('/contact')->assertOk();
    $this->get('/blog')->assertOk()->assertSee('Behind the Laboratory Doors');
    $this->get('/category/news')->assertOk()->assertSee('Welcome to FrankenCMS!');

    $slugs = Post::pluck('post_slug');

    expect($slugs)->toHaveCount(3);

    foreach ($slugs as $slug) {
        $this->get("/blog/{$slug}")->assertOk();
    }
});

it('uses the example button links without printing them on the page', function () {
    seedExampleContent();

    $this->get('/')
        ->assertSee('href="#features"', false)
        ->assertSee('id="features"', false)
        ->assertDontSeeText('#features')
        ->assertDontSeeText('/about')
        ->assertSeeInOrder(['href="/about"', 'Learn More'], false);
});

it('fills in every field of the example pages', function (string $url, array $texts) {
    seedExampleContent();

    // Empty fields are printed as [% field.name %]
    $this->get($url)->assertOk()->assertDontSee('[%', false)->assertSee($texts);
})->with([
    'home'    => ['/', ['Editable Templates', 'Contact Us']],
    'about'   => ['/about', ['Craftsmanship', 'Igor', 'Get in Touch']],
    'contact' => ['/contact', []],
    'blog'    => ['/blog', []],
]);

it('selects the example home and blog pages in the reading settings', function () {
    seedExampleContent();

    $settings = app(ReadingSettings::class)->refresh();

    expect($settings->home_page)->toBe('home')
        ->and($settings->post_page)->toBe('blog');
});

it('keeps reading settings that were already chosen', function () {
    Page::factory()->create(['post_slug' => 'start']);
    Page::factory()->create(['post_slug' => 'journal']);

    $settings = app(ReadingSettings::class);
    $settings->home_page = 'start';
    $settings->post_page = 'journal';
    $settings->save();

    seedExampleContent();

    $settings = app(ReadingSettings::class)->refresh();

    expect($settings->home_page)->toBe('start')
        ->and($settings->post_page)->toBe('journal');
});

it('links the example menu to pages that load', function () {
    seedExampleContent();

    $items = Menu::where('slug', 'main-navigation')->firstOrFail()->allMenuItems()->orderBy('sort_order')->get();

    expect($items)->toHaveCount(4);

    expect($items->map->getUrl()->all())->toBe([url('/'), url('/about'), url('/blog'), url('/contact')]);

    foreach ($items as $item) {
        $this->get($item->getUrl())->assertOk();
    }
});

it('can create the example content twice without duplicating it', function () {
    seedExampleContent();
    seedExampleContent();

    expect(Page::count())->toBe(4)
        ->and(Post::count())->toBe(3)
        ->and(Menu::where('slug', 'main-navigation')->firstOrFail()->allMenuItems()->count())->toBe(4);
});

it('builds admin fields for every example template', function () {
    $extractor = app(TemplateFieldExtractor::class);
    $builder = app(FilamentFieldSchemaBuilder::class);
    $repeaters = 0;

    foreach (File::glob("{$this->themePath}/*.blade.php") as $template) {
        $fields = $extractor->parseTemplate($template);

        foreach ($builder->buildFields(array_values($fields)) as $component) {
            $repeaters += $component instanceof Repeater ? 1 : 0;
        }
    }

    expect($repeaters)->toBe(3);
});
