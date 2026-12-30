---
title: Custom Editor
weight: 3
---

## Content Editor

the default editor is: `MarkdownEditor`. and also included:

* [RichEditor](https://filamentphp.com/docs/4.x/forms/rich-editor)
* [MarkdownEditor](https://filamentphp.com/docs/4.x/forms/markdown-editor)

to use them you only need to install the package, and set the `editor` in `zeus-sky` 

```php
/**
 * the default editor for pages and posts, Available:
 * \LaraZeus\Sky\Editors\TipTapEditor::class,
 * \LaraZeus\Sky\Editors\TinyEditor::class,
 * \LaraZeus\Sky\Editors\MarkdownEditor::class,
 * \LaraZeus\Sky\Editors\RichEditor::class,
 */
'editor' => \LaraZeus\Sky\Editors\RichEditor::class,
```

### Customize the editor

in some cases you may want to use some options with the editor, like uploading to S3 or adding or removing toolbar buttons.
to do so, you need to copy the class to your app or create a new editor.
this way you will have the editor class available to you to add any more options:

```php
MarkdownEditor::make('content')
    ->fileAttachmentsDisk('s3')
    ->fileAttachmentsDirectory('attachments')
    ->fileAttachmentsVisibility('private')
```

### Embedding Bolt Forms (Custom Block)

When `lara-zeus/bolt` is installed and you are using the default `RichEditor`, Sky automatically registers the **Bolt Form** custom block (`LaraZeus\Sky\Filament\RichEditor\CustomBlocks\BoltFormBlock`) so editors can pick and embed forms directly from the toolbar without typing `<bolt>slug</bolt>`.

The custom block is only visible when `lara-zeus/bolt` is installed. To disable it in a panel, call `boltFormBlock(false)` on the `SkyPlugin`:

```php
use LaraZeus\Sky\SkyPlugin;

SkyPlugin::make()
    ->boltFormBlock(false)
```

> **Legacy note:** The `<bolt>slug</bolt>` tag handled by `BoltParser` is kept for backwards compatibility with existing content and non-`RichEditor` editors, and is scheduled for removal in **v6**.

### adding new editor

you can add any editor available in [filament plugin directory](https://filamentphp.com/plugins)

* first install the plugin that you want to use.
* implement the `\LaraZeus\Sky\Editors\ContentEditor` interface, and set it in the config file `zeus-sky.php` in the `editor` option
