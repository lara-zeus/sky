<?php

use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Panel;
use Filament\Support\SupportServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use LaraZeus\Sky\Classes\BoltParser;
use LaraZeus\Sky\Classes\RenderNavItem;
use LaraZeus\Sky\Filament\Fields\NavigationSelect;
use LaraZeus\Sky\Models\Library;
use LaraZeus\Sky\Models\Navigation;
use LaraZeus\Sky\Models\Post;
use LaraZeus\Sky\SkyPlugin;

use function Pest\Laravel\artisan;

beforeEach(function (): void {
    app()->register(SupportServiceProvider::class);

    $panel = Panel::make()->id('admin')->default()->plugin(SkyPlugin::make());
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    if (! class_exists('CreatePostsTable')) {
        include_once __DIR__ . '/../database/migrations/create_posts_table.php.stub';
    }

    if (! Schema::hasTable('posts')) {
        (new CreatePostsTable)->up();
    }

    if (! Schema::hasTable('libraries')) {
        $libraryMigration = include __DIR__ . '/../database/migrations/create_library_table.php.stub';
        $libraryMigration->up();
    }

    if (! Schema::hasTable('navigations')) {
        $navMigration = include __DIR__ . '/../database/migrations/create_navigations_table.php.stub';
        $navMigration->up();
    }

    if (! Schema::hasTable('tags')) {
        Schema::create('tags', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->json('slug');
            $table->string('type')->nullable();
            $table->integer('order_column')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('taggables')) {
        Schema::create('taggables', function (Blueprint $table): void {
            $table->foreignId('tag_id');
            $table->morphs('taggable');
            $table->unique(['tag_id', 'taggable_id', 'taggable_type']);
        });
    }
});

it('covers SkyPlugin Configuration getters and setters', function (): void {
    $plugin = SkyPlugin::make()
        ->postResource(false)
        ->pageResource(false)
        ->faqResource(false)
        ->libraryResource(false)
        ->tagResource(false)
        ->navigationResource(false)
        ->libraryTypes(['PDF' => 'PDF'])
        ->tagTypes(['custom' => 'Custom'])
        ->itemType('Custom Link', [TextInput::make('custom')])
        ->withExtraFields([TextInput::make('extra')]);

    expect($plugin->hasPostResource())->toBeFalse()
        ->and($plugin->hasPageResource())->toBeFalse()
        ->and($plugin->hasFaqResource())->toBeFalse()
        ->and($plugin->hasLibraryResource())->toBeFalse()
        ->and($plugin->hasTagResource())->toBeFalse()
        ->and($plugin->hasNavigationResource())->toBeFalse()
        ->and($plugin->getLibraryTypes())->toBe(['PDF' => 'PDF'])
        ->and($plugin->getTagTypes())->toBe(['custom' => 'Custom'])
        ->and($plugin->getExtraFields())->toHaveCount(1)
        ->and($plugin->getItemTypes())->toHaveKeys(['external-link', 'custom-link']);
});

it('covers RenderNavItem for page, post, library, and external links', function (): void {
    $page = Post::create([
        'user_id' => 1,
        'title' => 'Nav Page',
        'slug' => 'nav-page',
        'content' => 'Page body',
        'post_type' => 'page',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    $post = Post::create([
        'user_id' => 1,
        'title' => 'Nav Post',
        'slug' => 'nav-post',
        'content' => 'Post body',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    $library = Library::create([
        'slug' => 'nav-lib',
        'title' => 'Nav Lib',
        'type' => 'FILE',
    ]);
    $library->syncTagsWithType(['guides'], 'library');
    $tag = $library->tags()->first();

    $pageHtml = RenderNavItem::render(['type' => 'page-link', 'label' => 'Page', 'data' => ['page_id' => $page->id]], 'nav-link');
    $postHtml = RenderNavItem::render(['type' => 'post-link', 'label' => 'Post', 'data' => ['post_id' => $post->id]], 'nav-link');
    $libHtml = RenderNavItem::render(['type' => 'library-link', 'label' => 'Lib', 'data' => ['library_id' => $tag->id]], 'nav-link');
    $extHtml = RenderNavItem::render(['type' => 'external-link', 'label' => 'Ext', 'data' => ['url' => 'https://example.com', 'target' => '_blank']], 'nav-link');

    expect($pageHtml)->toContain(route('page', $page))
        ->and($postHtml)->toContain(route('post', $post))
        ->and($libHtml)->toContain(route('library.tag', $tag->slug))
        ->and($extHtml)->toContain('https://example.com')->toContain('_blank');
});

it('covers BoltParser and NavigationSelect', function (): void {
    $parser = new BoltParser;
    expect($parser('<p>Hello</p>'))->toBe('<p>Hello</p>');

    Navigation::create([
        'name' => 'Header',
        'handle' => 'header',
        'items' => [],
    ]);

    $select = NavigationSelect::make('nav');
    expect($select->getOptionValueProperty())->toBe('id');
    expect($select->getOptions())->toContain('Header');
});

it('covers console commands', function (): void {
    Post::create([
        'user_id' => 1,
        'title' => 'Legacy Post',
        'slug' => 'legacy-post',
        'description' => 'Legacy desc',
        'content' => 'Legacy content',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    artisan('sky:migrate')->assertSuccessful();

    try {
        artisan('sky:publish')->assertSuccessful();
        artisan('sky:install')
            ->expectsConfirmation('Do you want to run the migration now?', 'no')
            ->assertSuccessful();
    } finally {
        File::deleteDirectory(resource_path('views/vendor'));
        File::deleteDirectory(public_path('vendor'));
        File::delete([
            config_path('zeus.php'),
            config_path('zeus-sky.php'),
            ...File::glob(database_path('migrations/*.php')),
        ]);
    }

    $editorPath = 'app/Zeus/Editor/MyCustomEditor.php';
    File::delete($editorPath);

    artisan('make:zeus-editor', ['plugin' => 'Vendor\\Pkg\\MyCustomEditor'])
        ->assertSuccessful();

    expect(File::exists($editorPath))->toBeTrue();
    File::deleteDirectory('app');
});
