<?php

namespace LaraZeus\Sky\Classes;

use LaraZeus\Sky\Models\Post;
use LaraZeus\Sky\SkyPlugin;

class RenderNavItem
{
    public static function render(array $item, string $class = ''): string
    {
        $color = 'border-b border-b-secondary-500 text-secondary-500';

        if ($item['type'] === 'page-link' || $item['type'] === 'page_link') {
            /** @var class-string<Post> $postModel */
            $postModel = SkyPlugin::get()->getModel('Post');
            $page = $postModel::page()->where('published_at', '<=', now())->find($item['data']['page_id']);

            if (! $page) {
                return '';
            }

            $url = route('page', $page);
            $activeClass = (request()->url() === $url) ? $color : 'border-transparent';

            return '<a class="' . $class . ' ' . $activeClass . '"
                    target="' . ($item['data']['target'] ?? '_self') . '"
                    href="' . $url . '"
                >' .
                $item['label'] .
                '</a>';
        } elseif ($item['type'] === 'post-link' || $item['type'] === 'post_link') {
            $post = SkyPlugin::get()->getModel('Post')::find($item['data']['post_id']);

            if (! $post) {
                return '';
            }

            $url = route('post', $post);
            $activeClass = (request()->url() === $url) ? $color : 'border-transparent';

            return '<a class="' . $class . ' ' . $activeClass . '"
                    target="' . ($item['data']['target'] ?? '_self') . '"
                    href="' . $url . '"
                >' .
                $item['label'] .
                '</a>';
        } elseif ($item['type'] === 'library-link' || $item['type'] === 'library_link') {
            $tag = SkyPlugin::get()->getModel('Tag')::find($item['data']['library_id']);

            if (! $tag) {
                return '';
            }

            $url = route('library.tag', $tag->slug);
            $activeClass = str(request()->url())->startsWith($url) ? $color : 'border-transparent';

            return '<a class="' . $class . ' ' . $activeClass . '"
                    target="' . ($item['data']['target'] ?? '_self') . '"
                    href="' . $url . '"
                >' .
                $item['label'] .
                '</a>';
        } else {
            return '<a class="' . $class . '"
                    target="' . ($item['data']['target'] ?? '_self') . '"
                    href="' . ($item['data']['url'] ?? '') . '"
                >' .
                $item['label'] .
                '</a>';
        }
    }
}
