---
title: Configuration
weight: 3
---

### Configuration

There is two different set of configuration, for filament, and for the frontend pages

## Filament Configuration

to configure the plugin Sky, you can pass the configuration to the plugin in `adminPanelProvider`

these all the available configuration, and their defaults values

```php
SpatieTranslatablePlugin::make()
    //If you don't use multi-language
    ->defaultLocales([config('app.locale')])
    // or if you have more
    ->defaultLocales(['en', 'pt']),

SkyPlugin::make()
    ->navigationGroupLabel('Sky')

    // uploading config
    ->uploadDisk()
    ->uploadDirectory()

    // the default models, by default Sky will read from the config file 'zeus-sky'.
    // but if you want to customize the models per panel, you can do it here 
    ->models([
        // ...
        'Tag' => \LaraZeus\Sky\Models\Tag::class,
    ])

    // available tags
    ->tagTypes([
        'tag' => 'Tag',
        'category' => 'Category',
        'library' => 'Library',
        'faq' => 'Faq',
    ])

    // disable a Resource, if you dont use it, or want to replace them with your own resource
    ->postResource()
    ->pageResource()
    ->faqResource()
    ->libraryResource()
    ->tagResource()
    ->navigationResource()

    // hide a Resource, if you need to register them, but want to hide them from the sidebar navigation
    ->hideResources([
        FaqResource::class,
    ])

    // hide/show nav badges
    ->hideNavigationBadges(resource: LaraZeus\Sky\Resources::CollectionResource)
    ->showNavigationBadges(resource: LaraZeus\Sky\Resources::CollectionResource)

    // customize navigation sort (int, resource class map, or closure)
    ->navigationSort([
        PostResource::class => 1,
        PageResource::class => 2,
        FaqResource::class => 3,
        LibraryResource::class => 4,
        TagResource::class => 5,
        NavigationResource::class => 99,
    ])
    // or a single int for all resources:
    // ->navigationSort(10)
    // or a closure:
    // ->navigationSort(fn (?string $resource) => $resource === PostResource::class ? 1 : 50)

```

## Customize Filament Resources

you can customize all Sky resources icons and sorting by adding the following code to your `AppServiceProvider` boot method

```php
PostResource::navigationSort(100);
PostResource::navigationIcon('heroicon-o-home');
PostResource::navigationGroup('New Name');
```


### Show or Hide Badges

To show all navigation badges (default)
```
    ->showNavigationBadges()
```

To hide all navigation badges
```
    ->hideNavigationBadges()
```

This will hide only the CollectionResource navigation badge
```
    ->hideNavigationBadges(resource: LaraZeus\Sky\Resources::CollectionResource)
```

This will show only the FormResource navigation badge
```
    ->hideNavigationBadges()
    ->showNavigationBadges(resource: LaraZeus\Sky\Resources::CollectionResource)
```

available resources:

- FaqResource, 
- LibraryResource, 
- NavigationResource, 
- PageResource, 
- PostResource, 
- TagResource,

## Frontend Configuration

use the file `zeu-sky.php`, to customize the frontend, like the prefix, middleware and URI prefix for each content type.

to publish the configuration:

```bash
php artisan vendor:publish --tag=zeus-sky-config
```

and here is the config content:

```php
<?php

return [
    'domain' => null,

    /**
     * disable all sky frontend routes.
     */
    'headless' => false,
    
    /**
     * set the default path for the blog homepage.
     */
    'prefix' => 'sky',

    /**
     * the middleware you want to apply on all the blog routes
     * for example if you want to make your blog for users only, add the middleware 'auth'.
     */
    'middleware' => ['web'],

    /**
     * URI prefix for each content type
     */
    'uri' => [
        'post' => 'post',
        'page' => 'page',
        'library' => 'library',
        'faq' => 'faq',
    ],

    /**
     * you can overwrite any model and use your own
     * you can also configure the model per panel in your panel provider using:
     * ->models([ ... ])
     */
    'models' => [
        'Faq' => \LaraZeus\Sky\Models\Faq::class,
        'Post' => \LaraZeus\Sky\Models\Post::class,
        'Tag' => \LaraZeus\Sky\Models\Tag::class,
        'Library' => \LaraZeus\Sky\Models\Library::class,
    ],

    'enums' => [
        'PostStatus' => \LaraZeus\Sky\Enums\PostStatus::class,
    ],
    
    // Legacy parser kept for existing `<bolt>slug</bolt>` content (scheduled for removal in v6).
    // For RichEditor, use the built-in Bolt Form custom block (auto-enabled when lara-zeus/bolt is installed).
    // Disable it per panel with: SkyPlugin::make()->boltFormBlock(false)
    'parsers' => [
        \LaraZeus\Sky\Classes\BoltParser::class,
    ],

    'recentPostsLimit' => 5,

    'searchResultHighlightCssClass' => 'highlight',

    'skipHighlightingTerms' => ['iframe'],

    'defaultFeaturedImage' => null,
    
    'editor' => \LaraZeus\Sky\Editors\RichEditor::class,
];
```
