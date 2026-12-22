<?php

use Filament\Support\SupportServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use LaraZeus\Sky\Livewire\Page;
use LaraZeus\Sky\Livewire\Post as PostComponent;
use LaraZeus\Sky\Models\Post;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

use function Pest\Laravel\post;

beforeEach(function (): void {
    app()->register(SupportServiceProvider::class);
    config()->set('media-library.media_model', Media::class);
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

it('renders password form for a password-protected post', function (): void {
    $postRecord = Post::create([
        'user_id' => 1,
        'title' => 'Secret Post',
        'slug' => 'passsssword',
        'content' => 'Secret content',
        'post_type' => 'post',
        'status' => 'private',
        'password' => 'secret123',
        'published_at' => now()->subDay(),
    ]);

    Livewire::test(PostComponent::class, ['slug' => $postRecord->slug])
        ->assertOk()
        ->assertSee(route('passwordConfirmation', [$postRecord]));
});

it('renders password form for a password-protected page', function (): void {
    $pageRecord = Post::create([
        'user_id' => 1,
        'title' => 'Secret Page',
        'slug' => 'secret-page',
        'content' => 'Secret page content',
        'post_type' => 'page',
        'status' => 'private',
        'password' => 'secret123',
        'published_at' => now()->subDay(),
    ]);

    Livewire::test(Page::class, ['slug' => $pageRecord->slug])
        ->assertOk()
        ->assertSee(route('passwordConfirmation', [$pageRecord]));
});

it('unlocks a password-protected post when the correct password is submitted', function (): void {
    $postRecord = Post::create([
        'user_id' => 1,
        'title' => 'Secret Post',
        'slug' => 'passsssword',
        'content' => 'Secret content',
        'post_type' => 'post',
        'status' => 'private',
        'password' => 'secret123',
        'published_at' => now()->subDay(),
    ]);

    post(route('passwordConfirmation', [$postRecord]), [
        'password' => 'secret123',
    ])
        ->assertRedirect(route('post', ['slug' => $postRecord->slug]))
        ->assertSessionHas($postRecord->slug . '-secret123', 'secret123');
});

it('redirects back with an error when an incorrect password is submitted', function (): void {
    $postRecord = Post::create([
        'user_id' => 1,
        'title' => 'Secret Post',
        'slug' => 'passsssword',
        'content' => 'Secret content',
        'post_type' => 'post',
        'status' => 'private',
        'password' => 'secret123',
        'published_at' => now()->subDay(),
    ]);

    post(route('passwordConfirmation', [$postRecord]), [
        'password' => 'wrong',
    ])
        ->assertRedirect()
        ->assertSessionHas('status', __('sorry, the password incorrect!'))
        ->assertSessionMissing($postRecord->slug . '-wrong');
});

it('performs case-sensitive password comparison and validates string input', function (): void {
    $postRecord = Post::create([
        'user_id' => 1,
        'title' => 'Case Sensitive Post',
        'slug' => 'case-sensitive-post',
        'content' => 'Secret content',
        'post_type' => 'post',
        'status' => 'private',
        'password' => 'Secret123',
        'published_at' => now()->subDay(),
    ]);

    post(route('passwordConfirmation', [$postRecord]), [
        'password' => 'secret123',
    ])
        ->assertRedirect()
        ->assertSessionHas('status', __('sorry, the password incorrect!'))
        ->assertSessionMissing($postRecord->slug . '-secret123');

    post(route('passwordConfirmation', [$postRecord]), [
        'password' => ['not-a-string'],
    ])
        ->assertSessionHasErrors('password');
});
