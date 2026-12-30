<?php

namespace LaraZeus\Sky\Classes;

use Illuminate\Support\Facades\Blade;
use LaraZeus\Bolt\BoltPlugin;
use LaraZeus\Bolt\Facades\Bolt;

/**
 * @todo Remove BoltParser in v6. Use LaraZeus\Sky\Filament\RichEditor\CustomBlocks\BoltFormBlock for RichEditor instead.
 */
class BoltParser
{
    public function __invoke(string $content): string
    {
        if (! class_exists(Bolt::class)) {
            return $content;
        }

        return (string) preg_replace_callback(
            '/(?:<bolt>|&lt;bolt&gt;)(.*?)(?:<\/bolt>|&lt;\/bolt&gt;)/s',
            function (array $matches): string {
                $formSlug = trim(html_entity_decode($matches[1]));

                // @phpstan-ignore-next-line
                $checkForm = BoltPlugin::getModel('Form')::where('slug', $formSlug)->first();

                if ($checkForm === null) {
                    return $matches[0];
                }

                return Blade::render(
                    '@push("styles") @filamentStyles @endpush <livewire:bolt.fill-form :inline="true" :slug="$slug" />',
                    ['slug' => $checkForm->slug],
                );
            },
            $content,
        );
    }
}
