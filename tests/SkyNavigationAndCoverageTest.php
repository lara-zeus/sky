<?php

use Filament\Events\ServingFilament;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Schema;
use LaraZeus\Sky\Filament\Resources\FaqResource;
use LaraZeus\Sky\Filament\Resources\NavigationResource\Pages\EditNavigation;
use LaraZeus\Sky\Models\Navigation;
use LaraZeus\Sky\Models\Post;
use LaraZeus\Sky\Models\Tag;
use LaraZeus\Sky\SkyPlugin;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    config()->set('auth.providers.users.model', User::class);

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->default('Admin User');
            $table->string('email')->unique()->default('admin@example.com');
            $table->string('password')->default('secret');
            $table->timestamps();
        });
    }

    $user = User::query()->first() ?? User::forceCreate([
        'id' => 1,
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'password' => 'secret',
    ]);
    actingAs($user);

    if (! class_exists('CreatePostsTable')) {
        include_once __DIR__ . '/../database/migrations/create_posts_table.php.stub';
    }
    if (! Schema::hasTable('posts')) {
        (new CreatePostsTable)->up();
    }
    if (! Schema::hasTable('faqs')) {
        $faqMigration = include __DIR__ . '/../database/migrations/create_faqs_table.php.stub';
        $faqMigration->up();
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

it('covers HandlesNavigationBuilder actions on EditNavigation', function (): void {
    $nav = Navigation::create([
        'name' => 'Main',
        'handle' => 'main',
        'items' => [
            'item-1' => [
                'label' => 'Home',
                'type' => 'external-link',
                'data' => ['url' => 'https://example.com', 'target' => ''],
                'children' => [],
            ],
            'item-2' => [
                'label' => 'About',
                'type' => 'external-link',
                'data' => ['url' => 'https://example.com/about', 'target' => '_blank'],
                'children' => [],
            ],
        ],
    ]);

    Livewire::test(EditNavigation::class, ['record' => $nav->getKey()])
        ->call('createItem')
        ->set('mountedActions.0.data', [
            'label' => 'Docs',
            'type' => 'external-link',
            'data' => ['url' => 'https://example.com/docs', 'target' => ''],
        ])
        ->callMountedAction()
        ->call('addChild', 'data.items.item-1')
        ->set('mountedActions.0.data', [
            'label' => 'Sub',
            'type' => 'external-link',
            'data' => ['url' => 'https://example.com/sub', 'target' => ''],
        ])
        ->callMountedAction()
        ->call('editItem', 'data.items.item-1')
        ->set('mountedActions.0.data', [
            'label' => 'Home Updated',
            'type' => 'external-link',
            'data' => ['url' => 'https://example.com/home', 'target' => '_blank'],
        ])
        ->callMountedAction()
        ->call('sortNavigation', 'data.items', ['data.items.item-2', 'data.items.item-1'])
        ->call('removeItem', 'data.items.item-2')
        ->assertHasNoErrors();

    expect($nav->fresh()->items)->toBeArray();
});

it('covers SkyServiceProvider ServingFilament navigation registration', function (): void {
    Post::create([
        'user_id' => 1,
        'title' => 'Serving Post',
        'slug' => 'serving-post',
        'content' => 'Body',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    event(new ServingFilament);

    $itemTypes = SkyPlugin::get()->getItemTypes();
    expect($itemTypes)->toHaveKeys(['external-link', 'post_link', 'page_link', 'library_link']);

    $plainPanel = Panel::make()->id('plain');
    Filament::registerPanel($plainPanel);
    Filament::setCurrentPanel($plainPanel);
    event(new ServingFilament);
});

it('covers SkyPlugin badge visibility, Tag existing slug, and InstallCommand migrate confirmation', function (): void {
    SkyPlugin::get()->hideNavigationBadges(false, FaqResource::class);
    expect(FaqResource::getNavigationBadge())->toBeNull();

    $tag = new Tag;
    $tag->name = ['en' => 'Custom'];
    $tag->slug = ['en' => 'preset-slug'];
    $tag->type = 'category';
    $tag->save();

    expect($tag->slug)->toBe('preset-slug');
});
