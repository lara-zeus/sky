<?php

use LaraZeus\Sky\Livewire\Faq;
use LaraZeus\Sky\Models\Faq as FaqModel;
use Livewire\Livewire;

beforeEach(function (): void {
    $migration = include __DIR__ . '/../database/migrations/create_faqs_table.php.stub';
    $migration->up();
});

it('renders faq component without RootTagMissingFromViewException when there are no faqs', function (): void {
    Livewire::test(Faq::class)
        ->assertOk();
});

it('renders faq answer stored as a tiptap json array', function (): void {
    FaqModel::create([
        'question' => ['en' => 'How does it work?'],
        'answer' => [
            'en' => [
                'type' => 'doc',
                'content' => [
                    [
                        'type' => 'paragraph',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => 'It renders safely from TipTap JSON.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ]);

    Livewire::test(Faq::class)
        ->assertOk()
        ->assertSee('How does it work?')
        ->assertSeeHtml('<p>It renders safely from TipTap JSON.</p>');
});

it('renders faq answer stored as a plain html string safely', function (): void {
    FaqModel::create([
        'question' => ['en' => 'Is HTML sanitized?'],
        'answer' => [
            'en' => '<p>Safe content.</p><script>alert("xss")</script>',
        ],
    ]);

    Livewire::test(Faq::class)
        ->assertOk()
        ->assertSee('Is HTML sanitized?')
        ->assertSeeHtml('<p>Safe content.</p>')
        ->assertDontSeeHtml('<script>');
});
