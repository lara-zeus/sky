<?php

use Filament\Facades\Filament;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Panel;
use Filament\Support\SupportServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Schema;
use LaraZeus\Sky\Livewire\Page;
use LaraZeus\Sky\Livewire\Post as PostComponent;
use LaraZeus\Sky\Livewire\Posts;
use LaraZeus\Sky\Models\Post;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    app()->register(SupportServiceProvider::class);
    app()->register(NotificationsServiceProvider::class);
    $panel = Panel::make()->id('admin')->default();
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

it('blocks anonymous visitors from viewing non-published posts without a password', function (string $status): void {
    $postRecord = Post::create([
        'user_id' => 1,
        'title' => "Unpublished {$status}",
        'slug' => "unpublished-{$status}",
        'content' => 'Hidden content',
        'post_type' => 'post',
        'status' => $status,
        'published_at' => now()->subDay(),
    ]);

    Livewire::test(PostComponent::class, ['slug' => $postRecord->slug])
        ->assertNotFound();
})->with(['draft', 'private', 'future', 'pending', 'auto']);

it('excludes unpublished posts from related posts scope', function (): void {
    $published = Post::create([
        'user_id' => 1,
        'title' => 'Published Post',
        'slug' => 'published-post',
        'content' => 'Public content',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);
    $published->syncTagsWithType(['news'], 'category');

    $relatedPublished = Post::create([
        'user_id' => 1,
        'title' => 'Related Published Post',
        'slug' => 'related-published-post',
        'content' => 'Public related content',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);
    $relatedPublished->syncTagsWithType(['news'], 'category');

    $draft = Post::create([
        'user_id' => 1,
        'title' => 'Secret Draft',
        'slug' => 'secret-draft',
        'content' => 'Draft content',
        'post_type' => 'post',
        'status' => 'draft',
        'published_at' => now()->subDay(),
    ]);
    $draft->syncTagsWithType(['news'], 'category');

    $private = Post::create([
        'user_id' => 1,
        'title' => 'Secret Private',
        'slug' => 'secret-private',
        'content' => 'Private content',
        'post_type' => 'post',
        'status' => 'private',
        'published_at' => now()->subDay(),
    ]);
    $private->syncTagsWithType(['news'], 'category');

    $future = Post::create([
        'user_id' => 1,
        'title' => 'Future Post',
        'slug' => 'future-post',
        'content' => 'Future content',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->addDay(),
    ]);
    $future->syncTagsWithType(['news'], 'category');

    $relatedIds = Post::related($published)->pluck('id')->all();

    expect($relatedIds)
        ->toContain($relatedPublished->id)
        ->not->toContain($published->id)
        ->not->toContain($draft->id)
        ->not->toContain($private->id)
        ->not->toContain($future->id);
});

it('excludes unpublished pages from home pages list and parent page children', function (): void {
    Post::create([
        'user_id' => 1,
        'title' => 'Home Feed Post',
        'slug' => 'home-feed-post',
        'content' => 'Post content',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    $parentPage = Post::create([
        'user_id' => 1,
        'title' => 'Published Parent Page',
        'slug' => 'published-parent-page',
        'content' => 'Parent content',
        'post_type' => 'page',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    $draftPage = Post::create([
        'user_id' => 1,
        'title' => 'Draft Child Page',
        'slug' => 'draft-child-page',
        'content' => 'Draft child content',
        'post_type' => 'page',
        'parent_id' => $parentPage->id,
        'status' => 'draft',
        'published_at' => now()->subDay(),
    ]);

    $publishedChild = Post::create([
        'user_id' => 1,
        'title' => 'Published Child Page',
        'slug' => 'published-child-page',
        'content' => 'Published child content',
        'post_type' => 'page',
        'parent_id' => $parentPage->id,
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    Livewire::test(Posts::class)
        ->assertOk()
        ->assertSee($parentPage->title)
        ->assertDontSee($draftPage->title);

    Livewire::test(Page::class, ['slug' => $parentPage->slug])
        ->assertOk()
        ->assertSee($publishedChild->title)
        ->assertDontSee($draftPage->title);
});

it('does not leak protected post or page title in seo before password is verified', function (): void {
    $secretPost = Post::create([
        'user_id' => 1,
        'title' => 'Top Secret Title',
        'slug' => 'top-secret-post',
        'description' => 'Top Secret Description',
        'content' => 'Secret body',
        'post_type' => 'post',
        'status' => 'private',
        'password' => 'secret123',
        'published_at' => now()->subDay(),
    ]);

    seo()->title('Default Title')->description('Default Description');

    Livewire::test(PostComponent::class, ['slug' => $secretPost->slug])
        ->assertOk();

    expect(seo()->render('title'))
        ->not->toContain('Top Secret Title');

    expect(seo()->render('description'))
        ->not->toContain('Top Secret Description');
});

it('safely highlights search results with regex metacharacters, null descriptions, and html escaping', function (): void {
    Post::create([
        'user_id' => 1,
        'title' => 'Regex /test(1) <script>alert(1)</script>',
        'slug' => 'regex-xss-post',
        'description' => null,
        'content' => ['type' => 'doc', 'content' => []],
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    get(route('blogs', ['search' => '/test(1)']))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

    Post::create([
        'user_id' => 1,
        'title' => 'String Content Post',
        'slug' => 'string-content-post',
        'description' => 'Testing keyword highlight',
        'content' => '<iframe src="https://example.com"></iframe> keyword',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    get(route('blogs', ['search' => 'keyword']))
        ->assertOk()
        ->assertSee('<span class="highlight">keyword</span>', false);
});

it('renders published post and enforces author ownership on unpublished posts and pages', function (): void {
    $publishedPost = Post::create([
        'user_id' => 1,
        'title' => 'Public Post',
        'slug' => 'public-post',
        'description' => 'Public description',
        'content' => 'Public body',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    Livewire::test(PostComponent::class, ['slug' => $publishedPost->slug])
        ->assertOk()
        ->assertSee('Public Post');

    $draftPost = Post::create([
        'user_id' => 1,
        'title' => 'Author Draft Post',
        'slug' => 'author-draft-post',
        'content' => 'Draft body',
        'post_type' => 'post',
        'status' => 'draft',
        'published_at' => now()->subDay(),
    ]);

    $draftPage = Post::create([
        'user_id' => 1,
        'title' => 'Author Draft Page',
        'slug' => 'author-draft-page',
        'content' => 'Draft page body',
        'post_type' => 'page',
        'status' => 'draft',
        'published_at' => now()->subDay(),
    ]);

    $otherUser = User::forceCreate([
        'id' => 2,
        'name' => 'Other User',
        'email' => 'other@example.com',
        'password' => 'secret',
    ]);

    actingAs($otherUser);

    Livewire::test(PostComponent::class, ['slug' => $draftPost->slug])
        ->assertUnauthorized();

    Livewire::test(Page::class, ['slug' => $draftPage->slug])
        ->assertUnauthorized();

    $author = User::find(1);
    actingAs($author);

    Livewire::test(PostComponent::class, ['slug' => $draftPost->slug])
        ->assertOk()
        ->assertSee('Author Draft Post');

    Livewire::test(Page::class, ['slug' => $draftPage->slug])
        ->assertOk()
        ->assertSee('Author Draft Page');
});

it('blocks anonymous visitors from viewing non-published pages without a password', function (string $status): void {
    $pageRecord = Post::create([
        'user_id' => 1,
        'title' => "Unpublished Page {$status}",
        'slug' => "unpublished-page-{$status}",
        'content' => 'Hidden page content',
        'post_type' => 'page',
        'status' => $status,
        'published_at' => now()->subDay(),
    ]);

    Livewire::test(Page::class, ['slug' => $pageRecord->slug])
        ->assertNotFound();
})->with(['draft', 'private', 'future', 'pending', 'auto']);

it('blocks guests and non-authors from viewing published posts and pages with future published_at while allowing the author', function (string $postType): void {
    $futureRecord = Post::create([
        'user_id' => 1,
        'title' => "Scheduled {$postType}",
        'slug' => "scheduled-{$postType}",
        'content' => 'Scheduled content',
        'post_type' => $postType,
        'status' => 'publish',
        'published_at' => now()->addHour(),
    ]);

    $component = $postType === 'page' ? Page::class : PostComponent::class;

    Livewire::test($component, ['slug' => $futureRecord->slug])
        ->assertNotFound();

    $otherUser = User::forceCreate([
        'id' => 2,
        'name' => 'Other User',
        'email' => 'other@example.com',
        'password' => 'secret',
    ]);

    actingAs($otherUser);

    Livewire::test($component, ['slug' => $futureRecord->slug])
        ->assertUnauthorized();

    $author = User::find(1);
    actingAs($author);

    Livewire::test($component, ['slug' => $futureRecord->slug])
        ->assertOk()
        ->assertSee("Scheduled {$postType}");
})->with(['post', 'page']);

it('sanitizes unsafe html in post title and description while preserving search highlights', function (): void {
    Post::create([
        'user_id' => 1,
        'title' => 'Safe Title <script>alert(1)</script>',
        'slug' => 'safe-title-post',
        'description' => 'Safe desc <img src="x" onerror="alert(1)">',
        'content' => '<p>Body</p>',
        'post_type' => 'post',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    Post::create([
        'user_id' => 1,
        'title' => 'Sidebar Page <script>alert(2)</script>',
        'slug' => 'sidebar-page-xss',
        'description' => null,
        'content' => '<p>Page body</p>',
        'post_type' => 'page',
        'status' => 'publish',
        'published_at' => now()->subDay(),
    ]);

    get(route('blogs'))
        ->assertOk()
        ->assertSee('Safe Title')
        ->assertSee('Safe desc')
        ->assertSee('Sidebar Page')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<script>alert(2)</script>', false)
        ->assertDontSee('onerror', false);
});
