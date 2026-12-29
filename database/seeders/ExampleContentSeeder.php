<?php

declare(strict_types=1);

namespace FrankenCms\Database\Seeders;

use DOMDocument;
use DOMNode;
use FrankenCms\Enums\PostStatus;
use FrankenCms\Models\Menu;
use FrankenCms\Models\Page;
use FrankenCms\Models\Post;
use FrankenCms\Models\Taxonomy;
use FrankenCms\Models\Term;
use FrankenCms\Settings\ReadingSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ExampleContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🧟 Igor: Starting to build example content, Master...');

        // Create taxonomies and terms
        $categories = $this->createTaxonomiesAndTerms();

        // Create pages
        $this->createPages();

        // Use them as the homepage and the posts page
        $this->selectReadingPages();

        // Create blog posts
        $this->createBlogPosts($categories);

        // Create menu
        $this->createMainMenu();

        $this->command->info('👨‍⚕️ Dr. Frankenstein: Magnificent! The example content is ALIVE!');
    }

    protected function createTaxonomiesAndTerms(): array
    {
        $this->command->info('🔧 Creating categories and tags...');

        // Get or create category taxonomy
        $categoryTaxonomy = Taxonomy::firstOrCreate(
            ['name' => 'category'],
            [
                'slug'     => 'category',
                'singular' => 'Category',
                'plural'   => 'Categories',
            ]
        );

        // Get or create tag taxonomy
        $tagTaxonomy = Taxonomy::firstOrCreate(
            ['name' => 'tag'],
            [
                'slug'     => 'tag',
                'singular' => 'Tag',
                'plural'   => 'Tags',
            ]
        );

        // Create example categories
        $categories = [
            'News'              => 'Latest updates and announcements',
            'Tutorials'         => 'Step-by-step guides and how-tos',
            'Behind the Scenes' => 'A peek into our laboratory',
        ];

        $createdCategories = [];
        foreach ($categories as $name => $description) {
            $category = Term::firstOrCreate(
                [
                    'taxonomy_id' => $categoryTaxonomy->id,
                    'slug'        => Str::slug($name),
                ],
                [
                    'name'        => $name,
                    'description' => $description,
                ]
            );
            $createdCategories[$name] = $category;
        }

        // Create example tags
        $tags = ['FrankenCMS', 'Laravel', 'FilamentPHP', 'Gothic', 'Monster'];
        foreach ($tags as $name) {
            Term::firstOrCreate(
                [
                    'taxonomy_id' => $tagTaxonomy->id,
                    'slug'        => Str::slug($name),
                ],
                [
                    'name'        => $name,
                    'description' => null,
                ]
            );
        }

        return $createdCategories;
    }

    protected function createPages(): void
    {
        $this->command->info('📄 Creating example pages...');

        $user = config('franken-cms.models.user')::first();

        // Home Page
        Page::firstOrCreate(
            [
                'post_type' => 'page',
                'post_slug' => 'home',
            ],
            [
                'post_title'   => 'Home',
                'post_content' => [
                    'custom_fields' => [
                        'hero' => [
                            'title'              => 'Welcome to FrankenCMS',
                            'subtitle'           => 'A modern content management system built with Laravel and FilamentPHP',
                            'primary_cta_url'    => '#features',
                            'primary_cta_text'   => 'Get Started',
                            'secondary_cta_url'  => '/about',
                            'secondary_cta_text' => 'Learn More',
                        ],
                        'features' => [
                            'title'    => 'Features',
                            'subtitle' => 'Everything you need to build amazing content-driven websites',
                            'items'    => [
                                [
                                    'icon'        => '📝',
                                    'title'       => 'Posts and Pages',
                                    'description' => 'Write, schedule and publish content from a Filament admin panel.',
                                ],
                                [
                                    'icon'        => '🧩',
                                    'title'       => 'Editable Templates',
                                    'description' => 'Add a directive to a Blade template and its field appears in the page editor.',
                                ],
                                [
                                    'icon'        => '🧭',
                                    'title'       => 'Menus and Categories',
                                    'description' => 'Organise your site with menus, categories and tags.',
                                ],
                            ],
                        ],
                        'cta' => [
                            'title'       => 'Ready to bring your site to life?',
                            'description' => 'Edit this page in the admin panel to make it your own.',
                            'button_url'  => '/contact',
                            'button_text' => 'Contact Us',
                        ],
                    ],
                ],
                'post_status'       => PostStatus::PUBLISH->value,
                'post_published_at' => now(),
                'post_author_id'    => $user?->id,
                'route_name'        => 'home',
            ]
        )->setMeta('template', 'page-home');

        // About Page
        Page::firstOrCreate(
            [
                'post_type' => 'page',
                'post_slug' => 'about',
            ],
            [
                'post_title'   => 'About',
                'post_content' => [
                    'custom_fields' => [
                        'header' => [
                            'title'    => 'About FrankenCMS',
                            'subtitle' => 'Building the future of content management, one feature at a time',
                        ],
                        'mission' => [
                            'title'   => 'Our Mission',
                            'content' => $this->htmlToTiptap('<p>FrankenCMS is a modern content management system built on Laravel and FilamentPHP. We believe that managing content should be intuitive, powerful, and enjoyable.</p><p>Our mission is to provide developers and content creators with a CMS that combines the flexibility of Laravel with the elegance of FilamentPHP, creating an unmatched content management experience.</p>'),
                        ],
                        'story' => [
                            'title'   => 'Our Story',
                            'content' => $this->htmlToTiptap('<p>FrankenCMS was born from a simple idea: content management doesn\'t have to be complicated. We saw developers struggling with bloated CMSs that were either too restrictive or too complex.</p><p>By combining Laravel\'s robust framework with FilamentPHP\'s beautiful admin interface, we created a CMS that\'s both powerful and delightful to use.</p>'),
                        ],
                        'values' => [
                            'title' => 'Our Values',
                            'items' => [
                                [
                                    'icon'        => '🎯',
                                    'title'       => 'Simplicity',
                                    'description' => 'Managing content should be easy to learn and quick to do.',
                                ],
                                [
                                    'icon'        => '🔧',
                                    'title'       => 'Flexibility',
                                    'description' => 'Your templates decide how the site looks and what can be edited.',
                                ],
                                [
                                    'icon'        => '⚡',
                                    'title'       => 'Craftsmanship',
                                    'description' => 'Good tools are assembled with care, one part at a time.',
                                ],
                            ],
                        ],
                        'team' => [
                            'title'    => 'Meet the Team',
                            'subtitle' => 'The minds behind the monster',
                            'members'  => [
                                [
                                    'name' => 'Dr. Frankenstein',
                                    'role' => 'Founder',
                                ],
                                [
                                    'name' => 'Igor',
                                    'role' => 'Laboratory Assistant',
                                ],
                            ],
                        ],
                        'cta' => [
                            'title'       => 'Want to know more?',
                            'description' => 'Send us a message and Igor will deliver it to the laboratory.',
                            'button_url'  => '/contact',
                            'button_text' => 'Get in Touch',
                        ],
                    ],
                ],
                'post_status'       => PostStatus::PUBLISH->value,
                'post_published_at' => now(),
                'post_author_id'    => $user?->id,
            ]
        )->setMeta('template', 'page-about');

        // Contact Page
        Page::firstOrCreate(
            [
                'post_type' => 'page',
                'post_slug' => 'contact',
            ],
            [
                'post_title'        => 'Contact',
                'post_content'      => null,
                'post_status'       => PostStatus::PUBLISH->value,
                'post_published_at' => now(),
                'post_author_id'    => $user?->id,
            ]
        )->setMeta('template', 'page-contact');

        // Blog Index Page
        Page::firstOrCreate(
            [
                'post_type' => 'page',
                'post_slug' => 'blog',
            ],
            [
                'post_title'        => 'Blog',
                'post_content'      => null,
                'post_status'       => PostStatus::PUBLISH->value,
                'post_published_at' => now(),
                'post_author_id'    => $user?->id,
            ]
        )->setMeta('template', 'page-blog');
    }

    /**
     * Without these settings "/" shows the setup page and "/blog" has no posts to list.
     * Choices the site already made are kept.
     */
    protected function selectReadingPages(): void
    {
        $settings = app(ReadingSettings::class);

        $settings->home_page ??= 'home';
        $settings->post_page ??= 'blog';

        $settings->save();
    }

    protected function createBlogPosts(array $categories): void
    {
        $this->command->info('✍️  Creating example blog posts...');

        $user = config('franken-cms.models.user')::first();

        $posts = [
            [
                'title'    => 'Welcome to FrankenCMS!',
                'content'  => $this->htmlToTiptap('<h2>It\'s Alive!</h2><p>Welcome to FrankenCMS, a modern WordPress alternative built with the power of Laravel and FilamentPHP. Like Dr. Frankenstein\'s creation, we\'ve assembled the best parts from the Laravel ecosystem to create something truly magnificent.</p><h3>Why FrankenCMS?</h3><p>We believe content management should be powerful, flexible, and fun. FrankenCMS brings together the elegance of Laravel with the user-friendly admin interface of Filament to create a CMS that developers and content creators both love.</p>'),
                'category' => 'News',
            ],
            [
                'title'    => 'Getting Started with FrankenCMS',
                'content'  => $this->htmlToTiptap('<h2>Your First Steps</h2><p>Getting started with FrankenCMS is frighteningly easy! Simply install the package via Composer and run our theatrical installer.</p><h3>Installation</h3><pre><code>composer require frankencms/franken-cms\nphp artisan franken-cms:install</code></pre><p>Igor will guide you through the installation process with help from Dr. Frankenstein himself!</p>'),
                'category' => 'Tutorials',
            ],
            [
                'title'    => 'Behind the Laboratory Doors',
                'content'  => $this->htmlToTiptap('<h2>A Peek Inside</h2><p>Ever wondered what happens in our laboratory? The creation of FrankenCMS was no accident. It took careful planning, countless experiments, and more than a few lightning storms to bring this project to life.</p><p>We started with a simple question: What if WordPress was built with modern PHP? The answer became FrankenCMS.</p>'),
                'category' => 'Behind the Scenes',
            ],
        ];

        foreach ($posts as $index => $postData) {
            $post = Post::firstOrCreate(
                [
                    'post_type' => 'post',
                    'post_slug' => Str::slug($postData['title']),
                ],
                [
                    'post_title'        => $postData['title'],
                    'post_content'      => $postData['content'],
                    'post_status'       => PostStatus::PUBLISH->value,
                    'post_published_at' => now()->subDays(count($posts) - $index),
                    'post_author_id'    => $user?->id,
                ]
            );

            // Attach category
            if (isset($categories[$postData['category']])) {
                $post->terms()->syncWithoutDetaching([$categories[$postData['category']]->id]);
            }

            // Attach some tags
            $tagTaxonomy = Taxonomy::where('name', 'tag')->first();
            if ($tagTaxonomy) {
                $tags = Term::where('taxonomy_id', $tagTaxonomy->id)->limit(2)->get();
                $post->terms()->syncWithoutDetaching($tags->pluck('id'));
            }
        }
    }

    protected function createMainMenu(): void
    {
        $this->command->info('🔗 Creating main navigation menu...');

        // Create or get main menu
        $mainMenu = Menu::firstOrCreate(
            ['slug' => 'main-navigation'],
            [
                'name' => 'Main Navigation',
            ]
        );

        // Get pages
        $homePage = Page::where('post_slug', 'home')->first();
        $aboutPage = Page::where('post_slug', 'about')->first();
        $blogPage = Page::where('post_slug', 'blog')->first();
        $contactPage = Page::where('post_slug', 'contact')->first();

        // Create menu structure
        $menuItems = [
            [
                'label'         => 'Home',
                'linkable_type' => Page::class,
                'linkable_id'   => $homePage?->id,
                'url'           => $homePage?->url,
                'sort_order'    => 0,
                'parent_id'     => null,
            ],
            [
                'label'         => 'About',
                'linkable_type' => Page::class,
                'linkable_id'   => $aboutPage?->id,
                'url'           => $aboutPage?->url,
                'sort_order'    => 1,
                'parent_id'     => null,
            ],
            [
                'label'         => 'Blog',
                'linkable_type' => Page::class,
                'linkable_id'   => $blogPage?->id,
                'url'           => $blogPage?->url,
                'sort_order'    => 2,
                'parent_id'     => null,
            ],
            [
                'label'         => 'Contact',
                'linkable_type' => Page::class,
                'linkable_id'   => $contactPage?->id,
                'url'           => $contactPage?->url,
                'sort_order'    => 3,
                'parent_id'     => null,
            ],
        ];

        foreach ($menuItems as $item) {
            $mainMenu->allMenuItems()->firstOrCreate(
                [
                    'label'      => $item['label'],
                    'sort_order' => $item['sort_order'],
                ],
                $item
            );
        }
    }

    /**
     * Convert simple HTML to Tiptap JSON format
     */
    protected function htmlToTiptap(string $html): array
    {
        // Use DOMDocument to parse HTML
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $content = [];

        foreach ($dom->childNodes as $node) {
            $converted = $this->convertNodeToTiptap($node);
            if ($converted) {
                $content[] = $converted;
            }
        }

        return [
            'type'    => 'doc',
            'content' => $content,
        ];
    }

    /**
     * Convert a DOM node to Tiptap node format
     */
    protected function convertNodeToTiptap(DOMNode $node): ?array
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = trim($node->textContent);

            return $text ? ['type' => 'text', 'text' => $text] : null;
        }

        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return null;
        }

        $nodeName = strtolower($node->nodeName);

        // Handle headings
        if (in_array($nodeName, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'])) {
            return [
                'type'    => 'heading',
                'attrs'   => ['level' => (int) substr($nodeName, 1)],
                'content' => $this->convertChildNodes($node),
            ];
        }

        // Handle paragraphs
        if ($nodeName === 'p') {
            return [
                'type'    => 'paragraph',
                'content' => $this->convertChildNodes($node),
            ];
        }

        // Handle code blocks
        if ($nodeName === 'pre') {
            $codeNode = $node->firstChild;
            $text = $codeNode ? $codeNode->textContent : $node->textContent;

            return [
                'type'    => 'codeBlock',
                'content' => [
                    ['type' => 'text', 'text' => $text],
                ],
            ];
        }

        // Handle inline code
        if ($nodeName === 'code') {
            return [
                'type'  => 'text',
                'text'  => $node->textContent,
                'marks' => [
                    ['type' => 'code'],
                ],
            ];
        }

        // Handle strong/bold
        if (in_array($nodeName, ['strong', 'b'])) {
            $content = $this->convertChildNodes($node);
            foreach ($content as &$item) {
                if ($item['type'] === 'text') {
                    $item['marks'] = array_merge($item['marks'] ?? [], [['type' => 'bold']]);
                }
            }

            return count($content) === 1 ? $content[0] : ['type' => 'paragraph', 'content' => $content];
        }

        // Handle emphasis/italic
        if (in_array($nodeName, ['em', 'i'])) {
            $content = $this->convertChildNodes($node);
            foreach ($content as &$item) {
                if ($item['type'] === 'text') {
                    $item['marks'] = array_merge($item['marks'] ?? [], [['type' => 'italic']]);
                }
            }

            return count($content) === 1 ? $content[0] : ['type' => 'paragraph', 'content' => $content];
        }

        // Default: treat as paragraph with child nodes
        $children = $this->convertChildNodes($node);

        return $children ? [
            'type'    => 'paragraph',
            'content' => $children,
        ] : null;
    }

    /**
     * Convert all child nodes
     */
    protected function convertChildNodes(DOMNode $node): array
    {
        $content = [];

        foreach ($node->childNodes as $child) {
            $converted = $this->convertNodeToTiptap($child);
            if ($converted) {
                $content[] = $converted;
            }
        }

        return $content;
    }
}
