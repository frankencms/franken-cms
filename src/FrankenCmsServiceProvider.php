<?php

namespace FrankenCms;

use BladeUI\Icons\Factory;
use Composer\InstalledVersions;
use Exception;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use FrankenCms\Commands\GenerateSitemapCommand;
use FrankenCms\Commands\InstallCommand;
use FrankenCms\Commands\MigrateMenuLinksCommand;
use FrankenCms\Directives\Providers;
use FrankenCms\Directives\Providers\MenuDirectiveProvider;
use FrankenCms\Directives\Providers\SocialLinksDirectiveProvider;
use FrankenCms\Http\Middleware\AddSeoDefaults;
use FrankenCms\Http\Middleware\SetCurrentPage;
use FrankenCms\Listeners\ClearFeedCacheListener;
use FrankenCms\Listeners\ClearMenuCacheListener;
use FrankenCms\Listeners\ClearRobotsCacheListener;
use FrankenCms\Listeners\ClearSitemapCacheListener;
use FrankenCms\Listeners\RegeneratePostImagesListener;
use FrankenCms\Livewire\BlogPostWizard;
use FrankenCms\Models\Menu;
use FrankenCms\Models\Post;
use FrankenCms\Models\Taxonomy;
use FrankenCms\Models\Term;
use FrankenCms\Models\UserBio;
use FrankenCms\Observers\PostObserver;
use FrankenCms\OgImage\OgImageFeature;
use FrankenCms\Prompts\PromptManager;
use FrankenCms\Registries\FieldTypeRegistry;
use FrankenCms\Registries\SettingsTabRegistry;
use FrankenCms\Services\AiFeatureDetector;
use FrankenCms\Services\AiImageService;
use FrankenCms\Services\AiModelService;
use FrankenCms\Services\AiService;
use FrankenCms\Services\BladeFormDirectiveProcessor;
use FrankenCms\Services\BladeFormDirectiveRegistry;
use FrankenCms\Services\BreadcrumbService;
use FrankenCms\Services\CurrentPageService;
use FrankenCms\Services\DirectiveRenderer;
use FrankenCms\Services\FeedService;
use FrankenCms\Services\FieldTypeManager;
use FrankenCms\Services\FilamentFieldSchemaBuilder;
use FrankenCms\Services\MenuService;
use FrankenCms\Services\PageRouteService;
use FrankenCms\Services\PostService;
use FrankenCms\Services\RobotsService;
use FrankenCms\Services\RouteSitemapService;
use FrankenCms\Services\SeoService;
use FrankenCms\Services\SettingsTabService;
use FrankenCms\Services\SitemapService;
use FrankenCms\Services\SocialLinksService;
use FrankenCms\Services\TemplateFieldExtractor;
use FrankenCms\Services\TemplateFieldRenderer;
use FrankenCms\Services\TemplateResolver;
use FrankenCms\Settings\StackSettings;
use FrankenCms\View\Components\Breadcrumbs;
use FrankenCms\View\Components\CmsField;
use FrankenCms\View\Components\CmsPost;
use FrankenCms\View\Components\OgImage as OgImageComponent;
use FrankenCms\View\Composers\FrankenFieldComposer;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Spatie\LaravelSettings\Events\SettingsSaved;
use Spatie\OgImage\Facades\OgImage;

class FrankenCmsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('franken-cms')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigrations([
                '00_create_settings_table',
                '01_create_general_settings',
                '02_create_reading_settings',
                '03_create_media_settings',
                '04_create_permalink_settings',
                '05_create_seo_settings',
                '06_create_posts_table',
                '07_create_usermeta_table',
                '08_create_taxonomies_table',
                '09_create_terms_table',
                '10_create_termables_table',
                '11_seed_default_taxonomies',
                '12_create_media_table',
                '13_create_menus_table',
                '14_create_postmeta_table',
                '15_create_site_settings_media_table',
                '16_create_robots_settings',
                '17_create_sitemap_settings',
                '18_create_stack_settings',
                '19_create_ai_settings',
                '20_create_user_bios_table',
                '21_add_post_slug_unique_index',
                '22_remove_ai_api_key_setting',
                '23_add_ai_featured_image_settings',
                '24_rename_ai_engine_settings',
                '25_add_sitemap_include_app_routes',
            ])
            ->hasTranslations()
            ->hasRoutes('web')
            ->hasCommands([
                InstallCommand::class,
                GenerateSitemapCommand::class,
                MigrateMenuLinksCommand::class,
            ]);
    }

    public function packageRegistered(): void
    {
        // Load helpers file
        require_once __DIR__ . '/helpers.php';

        // Register the settings tab registry as a singleton
        $this->app->singleton(SettingsTabRegistry::class);

        // Register the settings tab service
        $this->app->singleton(SettingsTabService::class, function ($app) {
            return new SettingsTabService($app->make(SettingsTabRegistry::class));
        });

        // Register the menu service
        $this->app->singleton(MenuService::class);

        // Register the blade form directive registry
        $this->app->singleton(BladeFormDirectiveRegistry::class);

        // Register the blade form directive processor
        $this->app->singleton(BladeFormDirectiveProcessor::class);

        // Register the page route service
        $this->app->singleton(PageRouteService::class);

        // Register field type system
        $this->app->singleton(FieldTypeRegistry::class);
        $this->app->singleton(DirectiveRenderer::class);
        $this->app->singleton(FieldTypeManager::class);
        $this->app->singleton(TemplateFieldRenderer::class);
        $this->app->singleton(TemplateFieldExtractor::class);
        $this->app->singleton(FilamentFieldSchemaBuilder::class);

        // Register robots, sitemap, feed, and social links services
        $this->app->singleton(RobotsService::class);
        $this->app->singleton(SitemapService::class);
        $this->app->singleton(RouteSitemapService::class);
        $this->app->singleton(FeedService::class);
        $this->app->singleton(SocialLinksService::class);

        // Register the SEO service
        $this->app->singleton(SeoService::class);

        // Register AI services (only if the laravel/ai SDK is installed)
        if (AiFeatureDetector::isInstalled()) {
            $this->app->singleton(PromptManager::class);
            $this->app->singleton(AiService::class);
            $this->app->singleton(AiModelService::class);
            $this->app->singleton(AiImageService::class);
        }

        // Register SVG Icons
        $this->callAfterResolving(Factory::class, function (Factory $factory) {
            $factory->add('frankencms', [
                'path'   => __DIR__ . '/../resources/svg',
                'prefix' => 'frankencms', // <x-frankencms-camera/>
            ]);
        });

    }

    public function packageBooted(): void
    {
        // Per-route sitemap overrides, stored in the action array: survives
        // route:cache and never leaks into parameter binding like defaults()
        RoutingRoute::macro('sitemap', function (?float $priority = null, ?string $changeFrequency = null) {
            /** @var RoutingRoute $this */
            $this->setAction(array_merge($this->getAction(), [
                'sitemap' => [
                    'include'          => true,
                    'priority'         => $priority,
                    'change_frequency' => $changeFrequency,
                ],
            ]));

            return $this;
        });

        RoutingRoute::macro('skipSitemap', function () {
            /** @var RoutingRoute $this */
            $this->setAction(array_merge($this->getAction(), [
                'sitemap' => ['include' => false],
            ]));

            return $this;
        });

        $this->app->singleton(CurrentPageService::class);
        $this->app->singleton(PostService::class);

        // Register middlewares to web group
        $router = $this->app['router'];
        // SetCurrentPage must run before AddSeoDefaults so the SEO service can access the current page
        $router->pushMiddlewareToGroup('web', SetCurrentPage::class);
        $router->pushMiddlewareToGroup('web', AddSeoDefaults::class);

        // Dynamically register bio relationship on the configured user model
        $this->registerUserBioRelationship();

        // Register model observers
        Post::observe(PostObserver::class);

        // Register event listeners
        Event::listen(SettingsSaved::class, ClearSitemapCacheListener::class);
        Event::listen(SettingsSaved::class, ClearFeedCacheListener::class);
        Event::listen(SettingsSaved::class, ClearRobotsCacheListener::class);
        Event::listen(SettingsSaved::class, ClearMenuCacheListener::class);
        Event::listen(SettingsSaved::class, RegeneratePostImagesListener::class);

        Blade::component('cms-field', CmsField::class);
        Blade::component('cms-post', CmsPost::class);
        Blade::component('breadcrumbs', Breadcrumbs::class);
        Blade::component('franken-og-image', OgImageComponent::class);

        // Register breadcrumbs
        $this->registerBreadcrumbs();

        // Register view composer to pre-populate CMS fields
        $this->registerCmsFieldComposer();

        // Register view composer to inject custom code stacks
        $this->registerStackInjection();

        // Register theme components directory
        // This allows themes to have their own self-contained components
        $this->registerThemeComponents();

        // Register Cloudflare Browser Rendering for spatie/laravel-og-image, if configured
        $this->registerOgImageRendering();

        // Register custom blade directives
        $this->registerBladeDirectives();
        $this->registerFieldTypes();

        // Initialize the blade form directive registry
        $this->app->make(BladeFormDirectiveRegistry::class);

        // Register the default tabs
        $settingsTabService = $this->app->make(SettingsTabService::class);
        $settingsTabService->registerDefaultTabs();

        // Register AI modal in Filament render hooks
        $this->registerAiModal();

        // Register Livewire components after Livewire is booted
        $this->app->booted(function () {
            $this->registerLivewireComponents();
        });

        $this->registerAboutInfo();

        FilamentAsset::register([
            Js::make(
                id: 'enhanced-image',
                path: __DIR__ . '/../resources/dist/filament/rich-content-plugins/enhanced-image.js'
            )
                ->loadedOnRequest(),

            Css::make(
                id: 'filament-focal-point-picker',
                path: __DIR__ . '/../resources/dist/filament-focal-point-picker.css'
            )
                ->loadedOnRequest(),

            Css::make(
                id: 'filament-enhanced-image',
                path: __DIR__ . '/../resources/dist/filament-enhanced-image.css'
            ),

        ], 'frankencms/franken-cms');

    }

    private function registerUserBioRelationship(): void
    {
        $userModel = config('franken-cms.models.user');

        if (! $userModel || ! class_exists($userModel)) {
            return;
        }

        // Only register if the model doesn't already have a bio() method (e.g. via HasBio trait)
        if (! method_exists($userModel, 'bio')) {
            $userModel::resolveRelationUsing('bio', function ($user) {
                return $user->hasOne(UserBio::class);
            });
        }
    }

    private function registerLivewireComponents(): void
    {
        // Register the BlogPostWizard Livewire component (only if the laravel/ai SDK is installed)
        if (AiFeatureDetector::isInstalled()) {
            Livewire::component(
                'blog-post-wizard',
                BlogPostWizard::class
            );
        }

        // Theme templates written as single-file components (<?php new class extends Component ...)
        // render as Livewire page components; plain Blade templates are ignored by Livewire's finder
        if (config('franken-cms.livewire.page_components', true)) {
            Livewire::addNamespace(
                TemplateResolver::LIVEWIRE_NAMESPACE,
                viewPath: resource_path('views/' . config('franken-cms.theme_folder', 'theme'))
            );
        }
    }

    private function registerThemeComponents(): void
    {
        $themeFolder = config('franken-cms.theme_folder', 'theme');
        $componentsPath = resource_path("views/{$themeFolder}/components");

        // Only register if the components directory exists
        if (is_dir($componentsPath)) {
            Blade::anonymousComponentPath(
                $componentsPath,
                'theme'
            );
        }
    }

    private function registerOgImageRendering(): void
    {
        if (! OgImageFeature::isInstalled()) {
            return;
        }

        $cloudflare = config('franken-cms.og_image.cloudflare');

        if (! empty($cloudflare['api_token']) && ! empty($cloudflare['account_id'])) {
            OgImage::useCloudflare(
                apiToken: $cloudflare['api_token'],
                accountId: $cloudflare['account_id'],
            );
        }
    }

    private function registerBladeDirectives(): void
    {
        // Register menu directives using provider
        $menuProvider = new MenuDirectiveProvider;
        $menuProvider->register();

        // Register social links directives using provider
        $socialLinksProvider = new SocialLinksDirectiveProvider;
        $socialLinksProvider->register();

        // Expose the social-links icon views as components, e.g. <x-franken-social-icon::github class="size-4" />
        Blade::anonymousComponentNamespace('social-links::icons', SocialLinksService::ICON_PREFIX);

        // Those views read their classes from $classes and set no fill of their own
        View::composer('social-links::icons.*', function (ViewContract $view): void {
            $data = $view->getData();

            if (! array_key_exists('classes', $data)) {
                $view->with('classes', ['fill-current', $data['class'] ?? '']);
            }
        });

        // <a href="{{ $url }}" @frankenNavigate($url)> adds wire:navigate when enabled
        Blade::directive('frankenNavigate', function (string $expression) {
            return "<?php echo franken_navigate({$expression}); ?>";
        });
    }

    private function registerFieldTypes(): void
    {
        $registry = $this->app->make(FieldTypeRegistry::class);

        // Register all field type providers
        $providers = [
            new Providers\TextDirectiveProvider,
            new Providers\TextareaDirectiveProvider,
            new Providers\EmailDirectiveProvider,
            new Providers\UrlDirectiveProvider,
            new Providers\NumberDirectiveProvider,
            new Providers\SelectDirectiveProvider,
            new Providers\FileDirectiveProvider,
            new Providers\ImageDirectiveProvider,
            new Providers\RepeaterDirectiveProvider,
            new Providers\RichEditorDirectiveProvider,
            new Providers\ToggleDirectiveProvider,
            new Providers\CheckboxDirectiveProvider,
            new Providers\TagsDirectiveProvider,
        ];

        foreach ($providers as $provider) {
            // Register field type in registry
            $registry->register($provider->getFieldType());

            // Register Blade directives
            $provider->register();
        }
    }

    private function registerCmsFieldComposer(): void
    {
        $themeFolder = config('franken-cms.theme_folder', 'theme');
        View::composer($themeFolder . '.*', FrankenFieldComposer::class);
    }

    private function registerStackInjection(): void
    {
        // Use a singleton to ensure stacks are only injected once per request
        $this->app->singleton('franken-cms.stacks-injected', function () {
            return false;
        });

        // Register a view composer to inject custom code stacks
        View::composer('*', function ($view) {
            // Only inject stacks for front-end views (not admin panel)
            if (request()->route() && str_starts_with(request()->route()->getName() ?? '', 'filament.')) {
                return;
            }

            // Guard against multiple injections per request
            if ($this->app->make('franken-cms.stacks-injected')) {
                return;
            }
            $this->app->instance('franken-cms.stacks-injected', true);

            try {
                $stackSettings = app(StackSettings::class);
                $stacksByName = $stackSettings->getEnabledStacksByName();

                foreach ($stacksByName as $stackName => $codeBlocks) {
                    foreach ($codeBlocks as $code) {
                        $view->getFactory()->startPush($stackName, $code . PHP_EOL);
                    }
                }
            } catch (Exception $e) {
                // Silently fail if settings aren't available yet
                // This can happen during installation or migrations
            }
        });
    }

    private function registerAboutInfo(): void
    {

        if ($this->app->runningInConsole()) {
            if (class_exists(AboutCommand::class) && class_exists(InstalledVersions::class)) {

                AboutCommand::add('🧟 FRANKEN CMS - Alive & Well', fn () => [

                    'Version'          => InstalledVersions::getPrettyVersion('frankencms/franken-cms') ?? 'Unknown',
                    'Theme'            => config('franken-cms.theme_folder', 'theme'),
                    'Theme Components' => function (): string {
                        $themeFolder = config('franken-cms.theme_folder', 'theme');
                        $componentsPath = resource_path("views/{$themeFolder}/components");

                        if (is_dir($componentsPath)) {
                            $components = glob($componentsPath . '/*.blade.php');
                            $count = count($components);

                            if ($count > 0) {
                                $names = collect($components)
                                    ->map(fn ($path) => basename($path, '.blade.php'))
                                    ->take(5)
                                    ->join(', ');
                                $extra = $count > 5 ? ' (+' . ($count - 5) . ' more)' : '';
                                return "<fg=green;options=bold>{$count} registered:</> {$names}{$extra}";
                            }
                            return '<fg=yellow>No components found</>';
                        }

                        return '<fg=gray>Not configured</>';
                    },
                    'Settings Tabs' => function (): string {
                        try {
                            $registry = app(SettingsTabRegistry::class);
                            $tabs = $registry->getTabs();
                            $count = count($tabs);

                            if ($count > 0) {
                                $tabNames = collect($tabs)->keys()->take(3)->join(', ');
                                $extra = $count > 3 ? ' (+' . ($count - 3) . ' more)' : '';
                                return "<fg=green;options=bold>{$count} tab(s):</> {$tabNames}{$extra}";
                            }
                            return '<fg=yellow>None registered</>';
                        } catch (Exception $e) {
                            return '<fg=gray>N/A</>';
                        }
                    },
                    'Content Stats' => function (): string {
                        try {
                            $published = Post::where('status', 'published')->count();
                            $draft = Post::where('status', 'draft')->count();
                            $pages = Post::where('type', 'page')->count();

                            $parts = [];
                            if ($published > 0) {
                                $parts[] = "<fg=green>{$published} published</>";
                            }
                            if ($draft > 0) {
                                $parts[] = "<fg=yellow>{$draft} draft</>";
                            }
                            if ($pages > 0) {
                                $parts[] = "<fg=cyan>{$pages} pages</>";
                            }

                            return $parts ? implode(' • ', $parts) : '<fg=gray>No content</>';
                        } catch (Exception $e) {
                            return '<fg=gray>N/A</>';
                        }
                    },
                    'Taxonomies' => function (): string {
                        try {
                            $taxonomies = Taxonomy::count();
                            $terms = Term::count();

                            if ($taxonomies > 0 || $terms > 0) {
                                return "<fg=green;options=bold>{$taxonomies} taxonomies</> with <fg=green;options=bold>{$terms} terms</>";
                            }
                            return '<fg=yellow>None configured</>';
                        } catch (Exception $e) {
                            return '<fg=gray>N/A</>';
                        }
                    },

                    'Menus' => function (): string {
                        try {
                            $menus = Menu::all();
                            $count = $menus->count();

                            if ($count > 0) {
                                $names = $menus->pluck('slug')->take(3)->join(', ');
                                $extra = $count > 3 ? ' (+' . ($count - 3) . ' more)' : '';
                                return "<fg=green;options=bold>{$count} menu(s):</> {$names}{$extra}";
                            }
                            return '<fg=yellow>No menus</>';
                        } catch (Exception $e) {
                            return '<fg=gray>N/A</>';
                        }
                    },
                    'Custom Blade Directives' => '<fg=green;options=bold>@menu</>, <fg=green;options=bold>@frankenText</>, <fg=green;options=bold>@frankenRepeater</>',
                    'Filament Components'     => function (): string {
                        $components = [
                            'Enhanced Image Editor',
                            'Focal Point Picker',
                            'Featured Image Picker',
                        ];
                        return '<fg=cyan>' . implode('</>, <fg=cyan>', $components) . '</>';
                    },
                    'Blade Components' => '<fg=cyan><x-cms-field /></>, <fg=cyan><x-cms-post /></>',

                    'Routes Cached' => fn () => app()->routesAreCached()
                        ? '<fg=green;options=bold>YES</>'
                        : '<fg=yellow;options=bold>NO</>',
                    'Config Cached' => fn () => app()->configurationIsCached()
                        ? '<fg=green;options=bold>YES</>'
                        : '<fg=yellow;options=bold>NO</>',
                    'Theme Path' => function (): string {
                        $themeFolder = config('franken-cms.theme_folder', 'theme');
                        $themePath = resource_path("views/{$themeFolder}");

                        if (is_dir($themePath)) {
                            return "<fg=green;options=bold>✓</> {$themePath}";
                        }
                        return "<fg=red;options=bold>✗</> {$themePath} <fg=red>(missing)</>";
                    },
                    'Installed Plugins' => function (): string {
                        // If you have a plugin system, list them here
                        // For now, return a placeholder
                        return '<fg=gray>Coming soon...</>';
                    },
                ]);

                //                AboutCommand::add('Franken CMS 🧟', [
                //                    'Version' => InstalledVersions::getPrettyVersion('frankencms/franken-cms'),
                //                    //                    'Plugins' => collect()
                //                    //                        ->join(', '),
                //                    //                    'XXXX' => function (): string {
                //                    //                        $publishedViewPaths = collect(array_keys(config('master-forms.components')))
                //                    //                            ->filter(fn (string $form): bool => is_dir(resource_path("views/vendor/{$form}")));
                //                    //
                //                    //                        if (! $publishedViewPaths->count()) {
                //                    //                            return '<fg=green;options=bold>NOT PUBLISHED</>';
                //                    //                        }
                //                    //
                //                    //                        return "<fg=red;options=bold>PUBLISHED:</> {$publishedViewPaths->join(', ')}";
                //                    //                    },
                //                ]);

            }
        }

    }

    private function registerAiModal(): void
    {
        // Only register if the laravel/ai SDK is installed
        if (! AiFeatureDetector::isInstalled()) {
            return;
        }

        // Register the blog post wizard modal
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn (): string => view('franken-cms::filament.components.blog-post-wizard-wrapper')->render()
        );
    }

    private function registerBreadcrumbs(): void
    {
        // Check if breadcrumbs are enabled
        if (! config('franken-cms.breadcrumbs.enabled', true)) {
            return;
        }

        // Register automatic CMS breadcrumbs
        $breadcrumbService = $this->app->make(BreadcrumbService::class);
        $breadcrumbService->registerBreadcrumbs();

        // Note: User-defined breadcrumbs from routes/breadcrumbs.php are automatically
        // loaded by the daikazu/breadcrumbs ServiceProvider (via its definition_file
        // config), so we don't need to load them here. Users can reference our
        // breadcrumbs using $trail->parent('franken-cms.home') in their definitions.
    }
}
