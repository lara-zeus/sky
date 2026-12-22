<?php

use Illuminate\Support\Facades\Route;
use LaraZeus\Sky\Livewire\Faq;
use LaraZeus\Sky\Livewire\Library;
use LaraZeus\Sky\Livewire\LibraryItem;
use LaraZeus\Sky\Livewire\LibraryTag;
use LaraZeus\Sky\Livewire\Page;
use LaraZeus\Sky\Livewire\Post;
use LaraZeus\Sky\Livewire\Posts;
use LaraZeus\Sky\Livewire\Tags;

Route::domain(config('zeus-sky.domain'))
    ->middleware(config('zeus-sky.middleware'))
    ->prefix(config('zeus-sky.prefix'))
    ->group(function () {

        if (in_array('faq', config('zeus-sky.uri'))) {
            Route::get(config('zeus-sky.uri.faq'), Faq::class)
                ->name('faq');
        }

        if (in_array('library', config('zeus-sky.uri'), true)) {
            Route::prefix(config('zeus-sky.uri.library'))
                ->group(function () {
                    Route::get('/', Library::class)->name('library');
                    Route::get('/tag/{slug}', LibraryTag::class)->name('library.tag');
                    Route::get('/{slug}', LibraryItem::class)->name('library.item');
                });
        }

        Route::post('passwordConfirmation/{slug}', function (string $slug) {
            $validated = request()->validate([
                'password' => ['required', 'string'],
            ]);

            $post = config('zeus-sky.models.Post')::query()
                ->where('slug', $slug)
                ->whereNotNull('password')
                ->first();

            if ($post !== null && hash_equals((string) $post->password, $validated['password'])) {
                request()->session()->put($slug . '-' . $validated['password'], $validated['password']);

                return redirect()->route($post->post_type, ['slug' => $post->slug]);
            }

            return redirect()->back()->with('status', __('sorry, the password incorrect!'));
        })
            ->name('passwordConfirmation');

        Route::get('/', Posts::class)->name('blogs');
        Route::get(config('zeus-sky.uri.post') . '/{slug}', Post::class)->name('post');
        Route::get(config('zeus-sky.uri.page') . '/{slug}', Page::class)->name('page');
        Route::get('{type}/{slug}', Tags::class)->name('tags');
    });
