<?php

use FrankenCms\Models\Post;
use FrankenCms\Services\ContentResolver;
use FrankenCms\Settings\ReadingSettings;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(function () {
    // Set required settings
    $readingSettings = app(ReadingSettings::class);
    $readingSettings->post_page = 'blog';
    $readingSettings->save();
});

it('resolvePost does not return draft posts', function () {
    Post::withoutGlobalScopes()->insert([
        'post_title'        => 'Draft Post', 'post_slug' => 'draft-post', 'post_status' => 'draft',
        'post_published_at' => now()->subDay(), 'post_type' => 'post',
        'created_at'        => now(), 'updated_at' => now(),
    ]);

    $resolver = app(ContentResolver::class);

    $resolver->resolvePost('draft-post');
})->throws(NotFoundHttpException::class);

it('resolvePost does not return future-scheduled posts', function () {
    Post::withoutGlobalScopes()->insert([
        'post_title'        => 'Future Post', 'post_slug' => 'future-post', 'post_status' => 'published',
        'post_published_at' => now()->addWeek(), 'post_type' => 'post',
        'created_at'        => now(), 'updated_at' => now(),
    ]);

    $resolver = app(ContentResolver::class);

    $resolver->resolvePost('future-post');
})->throws(NotFoundHttpException::class);

it('resolvePost returns published posts with past date', function () {
    Post::withoutGlobalScopes()->insert([
        'post_title'        => 'Live Post', 'post_slug' => 'live-post', 'post_status' => 'published',
        'post_published_at' => now()->subDay(), 'post_type' => 'post',
        'created_at'        => now(), 'updated_at' => now(),
    ]);

    $resolver = app(ContentResolver::class);
    $post = $resolver->resolvePost('live-post');

    expect($post->post_slug)->toBe('live-post');
});

it('isPostPath matches exact segment boundaries', function () {
    $resolver = app(ContentResolver::class);

    expect($resolver->isPostPath('blog'))->toBeTrue()
        ->and($resolver->isPostPath('blog/my-post'))->toBeTrue()
        ->and($resolver->isPostPath('blogging-tips'))->toBeFalse()
        ->and($resolver->isPostPath('blogger'))->toBeFalse();
});

it('extractSlugFromPostPath extracts slug correctly', function () {
    $resolver = app(ContentResolver::class);

    expect($resolver->extractSlugFromPostPath('blog/my-post'))->toBe('my-post')
        ->and($resolver->extractSlugFromPostPath('blog/2024/01/my-post'))->toBe('2024/01/my-post');
});

describe('page paths', function () {
    beforeEach(function () {
        $this->viewPath = sys_get_temp_dir() . '/franken-resolver-' . uniqid();
        File::ensureDirectoryExists($this->viewPath . '/resolver-theme');
        File::put($this->viewPath . '/resolver-theme/page-home.blade.php', 'Page {{ $page->id }}');
        View::addLocation($this->viewPath);
        config()->set('franken-cms.theme_folder', 'resolver-theme');

        $this->insertContent = fn (array $attributes): int => Post::withoutGlobalScopes()->insertGetId([
            'post_title'        => 'Content',
            'post_status'       => 'published',
            'post_type'         => 'page',
            'post_published_at' => now()->subDay(),
            'created_at'        => now(),
            'updated_at'        => now(),
            ...$attributes,
        ]);
    });

    afterEach(fn () => File::deleteDirectory($this->viewPath));

    it('returns a 404 for a post requested without the blog prefix', function () {
        ($this->insertContent)(['post_slug' => 'live-post', 'post_type' => 'post']);

        $this->get('/live-post')->assertNotFound();
    });

    it('returns a 404 for a post requested beneath a page', function () {
        $pageId = ($this->insertContent)(['post_slug' => 'about']);
        ($this->insertContent)(['post_slug' => 'live-post', 'post_type' => 'post', 'parent_id' => $pageId]);

        $this->get('/about/live-post')->assertNotFound();
    });

    it('resolves the page when a post shares its slug', function () {
        ($this->insertContent)(['post_slug' => 'shared', 'post_type' => 'post']);
        $pageId = ($this->insertContent)(['post_slug' => 'shared']);

        $this->get('/shared')->assertOk()->assertSee("Page {$pageId}");
    });

    it('still resolves nested pages', function () {
        $parentId = ($this->insertContent)(['post_slug' => 'about']);
        $childId = ($this->insertContent)(['post_slug' => 'team', 'parent_id' => $parentId]);

        $this->get('/about/team')->assertOk()->assertSee("Page {$childId}");
    });
});
