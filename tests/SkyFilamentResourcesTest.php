<?php

use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Schema;
use LaraZeus\Sky\Filament\Resources\FaqResource;
use LaraZeus\Sky\Filament\Resources\FaqResource\Pages\CreateFaq;
use LaraZeus\Sky\Filament\Resources\FaqResource\Pages\EditFaq;
use LaraZeus\Sky\Filament\Resources\FaqResource\Pages\ListFaqs;
use LaraZeus\Sky\Filament\Resources\LibraryResource;
use LaraZeus\Sky\Filament\Resources\LibraryResource\Pages\CreateLibrary;
use LaraZeus\Sky\Filament\Resources\LibraryResource\Pages\EditLibrary;
use LaraZeus\Sky\Filament\Resources\LibraryResource\Pages\ListLibrary;
use LaraZeus\Sky\Filament\Resources\NavigationResource;
use LaraZeus\Sky\Filament\Resources\NavigationResource\Pages\CreateNavigation;
use LaraZeus\Sky\Filament\Resources\NavigationResource\Pages\EditNavigation;
use LaraZeus\Sky\Filament\Resources\NavigationResource\Pages\ListNavigations;
use LaraZeus\Sky\Filament\Resources\PageResource;
use LaraZeus\Sky\Filament\Resources\PageResource\Pages\CreatePage;
use LaraZeus\Sky\Filament\Resources\PageResource\Pages\EditPage;
use LaraZeus\Sky\Filament\Resources\PageResource\Pages\ListPage;
use LaraZeus\Sky\Filament\Resources\PostResource;
use LaraZeus\Sky\Filament\Resources\PostResource\Pages\CreatePost;
use LaraZeus\Sky\Filament\Resources\PostResource\Pages\EditPost;
use LaraZeus\Sky\Filament\Resources\PostResource\Pages\ListPosts;
use LaraZeus\Sky\Filament\Resources\TagResource;
use LaraZeus\Sky\Filament\Resources\TagResource\Pages\CreateTag;
use LaraZeus\Sky\Filament\Resources\TagResource\Pages\EditTag;
use LaraZeus\Sky\Filament\Resources\TagResource\Pages\ListTags;
use LaraZeus\Sky\Models\Faq;
use LaraZeus\Sky\Models\Library;
use LaraZeus\Sky\Models\Navigation;
use LaraZeus\Sky\Models\Post;
use LaraZeus\Sky\Models\Tag;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    $panel = Filament::getPanel('admin');
    Filament::setCurrentPanel($panel);
    if ($panel->hasPlugin('spatie-translatable')) {
        /** @var SpatieTranslatablePlugin $translatable */
        $translatable = $panel->getPlugin('spatie-translatable');
        $translatable->defaultLocales(['en']);
    }

    config()->set('media-library.media_model', Media::class);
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
    if (! Schema::hasTable('libraries')) {
        $libMigration = include __DIR__ . '/../database/migrations/create_library_table.php.stub';
        $libMigration->up();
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
    if (! Schema::hasTable('media')) {
        Schema::create('media', function (Blueprint $table): void {
            $table->id();
            $table->morphs('model');
            $table->uuid()->nullable()->unique();
            $table->string('collection_name');
            $table->string('name');
            $table->string('file_name');
            $table->string('mime_type')->nullable();
            $table->string('disk');
            $table->string('conversions_disk')->nullable();
            $table->unsignedBigInteger('size');
            $table->json('manipulations');
            $table->json('custom_properties');
            $table->json('generated_conversions');
            $table->json('responsive_images');
            $table->unsignedInteger('order_column')->nullable()->index();
            $table->nullableTimestamps();
        });
    }
});

it('renders FaqResource pages and metadata', function (): void {
    $faq = Faq::create(['question' => 'Q1', 'answer' => 'A1']);

    expect(FaqResource::getNavigationGroup())->toBeString()
        ->and(FaqResource::shouldRegisterNavigation())->toBeTrue()
        ->and(FaqResource::getNavigationBadge())->toBe('1');

    Livewire::test(ListFaqs::class)->assertOk();
    Livewire::test(CreateFaq::class)->assertOk();
    Livewire::test(EditFaq::class, ['record' => $faq->getKey()])->assertOk();
});

it('renders PostResource and PageResource pages', function (): void {
    $post = Post::create([
        'user_id' => 1,
        'title' => 'Admin Post',
        'slug' => 'admin-post',
        'content' => 'Post body',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now(),
    ]);

    $page = Post::create([
        'user_id' => 1,
        'title' => 'Admin Page',
        'slug' => 'admin-page',
        'content' => 'Page body',
        'post_type' => 'page',
        'status' => 'publish',
        'published_at' => now(),
    ]);

    expect(PostResource::getNavigationBadge())->toBe('1')
        ->and(PageResource::getNavigationBadge())->toBe('1');

    Livewire::test(ListPosts::class)->assertOk();
    Livewire::test(CreatePost::class)->assertOk();
    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])->assertOk();

    Livewire::test(ListPage::class)->assertOk();
    Livewire::test(CreatePage::class)->assertOk();
    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->assertOk();
});

it('shows published_at field only when status is future in PostResource and PageResource forms', function (string $componentClass): void {
    Livewire::test($componentClass)
        ->assertFormFieldHidden('published_at')
        ->fillForm(['status' => 'future'])
        ->assertFormFieldVisible('published_at')
        ->fillForm(['status' => 'draft'])
        ->assertFormFieldHidden('published_at')
        ->fillForm(['status' => 'publish'])
        ->assertFormFieldHidden('published_at');
})->with([
    'post' => CreatePost::class,
    'page' => CreatePage::class,
]);

it('renders LibraryResource, TagResource, and NavigationResource pages', function (): void {
    $library = Library::create(['slug' => 'lib-1', 'title' => 'Lib 1', 'type' => 'FILE']);
    $tag = Tag::findOrCreate('Tag 1', 'category');
    $nav = Navigation::create(['name' => 'Nav 1', 'handle' => 'nav-1', 'items' => []]);

    expect(LibraryResource::getNavigationBadge())->toBe('1')
        ->and(TagResource::getNavigationBadge())->toBe('1')
        ->and(NavigationResource::getNavigationBadge())->toBe('1');

    Livewire::test(ListLibrary::class)->assertOk();
    Livewire::test(CreateLibrary::class)->assertOk();
    Livewire::test(EditLibrary::class, ['record' => $library->getRouteKey()])->assertOk();

    Livewire::test(ListTags::class)->assertOk();
    Livewire::test(CreateTag::class)->assertOk();
    Livewire::test(EditTag::class, ['record' => $tag->getKey()])->assertOk();

    Livewire::test(ListNavigations::class)->assertOk();
    Livewire::test(CreateNavigation::class)->assertOk();
    Livewire::test(EditNavigation::class, ['record' => $nav->getKey()])->assertOk();
});
