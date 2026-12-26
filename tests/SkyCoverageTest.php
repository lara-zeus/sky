<?php

use Database\Factories\LibraryFactory;
use Database\Factories\PostFactory;
use Filament\Facades\Filament;
use Filament\Forms\Components\MarkdownEditor as FilamentMarkdownEditor;
use Filament\Forms\Components\RichEditor as FilamentRichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Panel;
use Filament\Support\SupportServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use LaraZeus\Sky\Editors\MarkdownEditor;
use LaraZeus\Sky\Editors\RichEditor;
use LaraZeus\Sky\Editors\TinyEditor;
use LaraZeus\Sky\Enums\PostStatus;
use LaraZeus\Sky\Livewire\Library as LibraryComponent;
use LaraZeus\Sky\Livewire\LibraryItem;
use LaraZeus\Sky\Livewire\LibraryTag;
use LaraZeus\Sky\Livewire\Page;
use LaraZeus\Sky\Livewire\Post as PostComponent;
use LaraZeus\Sky\Livewire\Tags;
use LaraZeus\Sky\Models\Library;
use LaraZeus\Sky\Models\Navigation;
use LaraZeus\Sky\Models\Post;
use LaraZeus\Sky\Models\Tag;
use LaraZeus\Sky\Rules\UniqueTranslationRule;
use LaraZeus\Sky\SkyPlugin;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

beforeEach(function (): void {
    app()->register(SupportServiceProvider::class);
    app()->register(MediaLibraryServiceProvider::class);
    $panel = Panel::make()->id('admin')->default()->plugin(SkyPlugin::make());
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    config()->set('media-library.media_model', Media::class);
    config()->set('auth.providers.users.model', User::class);

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->default('Test User');
            $table->string('email')->unique()->default('test@example.com');
            $table->string('password')->default('secret');
            $table->timestamps();
        });
    }

    if (User::query()->count() === 0) {
        User::forceCreate([
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'secret',
        ]);
    }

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

it('covers Post model factory, media image, array content, and forCategory scope', function (): void {
    include_once __DIR__ . '/../database/factories/PostFactory.php';
    $factoryPost = Post::factory();
    expect($factoryPost)->toBeInstanceOf(PostFactory::class);

    $post = Post::create([
        'user_id' => 1,
        'title' => 'Media Post',
        'slug' => 'media-post',
        'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Rich array body']]]]],
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);
    $post->syncTagsWithType(['tech'], 'category');

    expect($post->getContent())->toBeString();
    expect(Post::forCategory('tech')->pluck('id'))->toContain($post->id);

    Media::create([
        'model_type' => Post::class,
        'model_id' => $post->id,
        'collection_name' => 'posts',
        'name' => 'cover',
        'file_name' => 'cover.jpg',
        'disk' => 'public',
        'size' => 100,
        'manipulations' => [],
        'custom_properties' => [],
        'generated_conversions' => [],
        'responsive_images' => [],
    ]);

    expect($post->fresh()->image('posts'))->toContain('cover.jpg');

    Livewire::test(PostComponent::class, ['slug' => $post->slug])
        ->assertOk();

    $page = Post::create([
        'user_id' => 1,
        'title' => 'Media Page',
        'slug' => 'media-page',
        'content' => 'Page body',
        'post_type' => 'page',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    Media::create([
        'model_type' => Post::class,
        'model_id' => $page->id,
        'collection_name' => 'pages',
        'name' => 'page-cover',
        'file_name' => 'page-cover.jpg',
        'disk' => 'public',
        'size' => 100,
        'manipulations' => [],
        'custom_properties' => [],
        'generated_conversions' => [],
        'responsive_images' => [],
    ]);

    Livewire::test(Page::class, ['slug' => $page->slug])
        ->assertOk();
});

it('covers Library models and Livewire components and Tags component', function (): void {
    include_once __DIR__ . '/../database/factories/LibraryFactory.php';
    $factoryLibrary = Library::factory();
    expect($factoryLibrary)->toBeInstanceOf(LibraryFactory::class);

    $library = Library::create([
        'slug' => 'sample-lib',
        'title' => 'Sample Library',
        'description' => 'Sample Description',
        'type' => 'FILE',
        'file_path' => 'https://example.com/file.pdf',
    ]);
    $library->syncTagsWithType(['docs'], 'library');

    expect($library->getRouteKeyName())->toBe('slug');
    expect($library->theFile())->toBe('https://example.com/file.pdf');
    expect($library->getFiles())->toBeEmpty();

    Media::create([
        'model_type' => Library::class,
        'model_id' => $library->id,
        'collection_name' => 'library',
        'name' => 'doc',
        'file_name' => 'doc.pdf',
        'disk' => 'public',
        'size' => 100,
        'manipulations' => [],
        'custom_properties' => [],
        'generated_conversions' => [],
        'responsive_images' => [],
    ]);

    expect($library->fresh()->theFile())->toContain('doc.pdf');
    expect($library->fresh()->getFiles())->toHaveCount(1);

    Livewire::test(LibraryComponent::class)->assertOk();
    Livewire::test(LibraryItem::class, ['slug' => $library->slug])->assertOk();
    Livewire::test(LibraryTag::class, ['slug' => 'docs'])->assertOk();

    $post = Post::create([
        'user_id' => 1,
        'title' => 'Tagged Post',
        'slug' => 'tagged-post',
        'content' => 'Tagged body',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);
    $post->syncTagsWithType(['news'], 'category');

    Livewire::test(Tags::class, ['type' => 'category', 'slug' => 'news'])
        ->assertOk()
        ->assertSee('Tagged Post');
});

it('covers Tag relations, Navigation model, and PostStatus enum', function (): void {
    $tag = Tag::findOrCreate('Guides', 'category');
    expect($tag->library()->getQuery())->not->toBeNull();
    expect($tag->category()->getQuery())->not->toBeNull();
    expect($tag->faq()->getQuery())->not->toBeNull();
    expect($tag->tag()->getQuery())->not->toBeNull();
    expect($tag->postsPublished()->getQuery())->not->toBeNull();
    expect(Tag::findBySlug('guides', 'category')?->id)->toBe($tag->id);

    $nav = Navigation::create([
        'name' => 'Main Menu',
        'handle' => 'main-menu',
        'items' => [['label' => 'Home']],
    ]);
    expect(Navigation::fromHandle('main-menu')?->id)->toBe($nav->id);

    foreach (PostStatus::cases() as $status) {
        expect($status->getLabel())->toBeString();
        expect($status->getColor())->toBeString();
        expect($status->getIcon())->toBeString();
    }
});

it('covers UniqueTranslationRule and Editors', function (): void {
    $existing = Post::create([
        'user_id' => 1,
        'title' => 'Unique Title',
        'slug' => 'unique-title',
        'content' => 'Body',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    $rule = (new UniqueTranslationRule(Post::class, null))->setData(['activeLocale' => 'en']);
    $validatorFail = Validator::make(['title' => 'Unique Title'], ['title' => [$rule]]);
    expect($validatorFail->fails())->toBeTrue();

    $ruleIgnore = (new UniqueTranslationRule(Post::class, $existing))->setData(['activeLocale' => 'en']);
    $validatorPass = Validator::make(['title' => 'Unique Title'], ['title' => [$ruleIgnore]]);
    expect($validatorPass->fails())->toBeFalse();

    expect(RichEditor::component())->toBeInstanceOf(FilamentRichEditor::class);
    expect(RichEditor::render('<p>hello</p><script>alert(1)</script><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">link</a>'))
        ->toContain('<p>hello</p>')
        ->not->toContain('<script')
        ->not->toContain('onerror')
        ->not->toContain('javascript:');

    expect(MarkdownEditor::component())->toBeInstanceOf(FilamentMarkdownEditor::class);
    expect(MarkdownEditor::render('# Hello'))->toContain('<h1>Hello</h1>');

    expect(TinyEditor::component())->toBeInstanceOf(Textarea::class);
    expect(TinyEditor::render('<p>Hi</p>'))->toBe('<p>Hi</p>');
});

it('returns empty string from Post::getContent when content is null', function (): void {
    $post = new Post;
    $post->content = null;

    expect($post->getContent())->toBe('');
});
