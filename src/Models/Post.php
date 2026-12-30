<?php

namespace LaraZeus\Sky\Models;

use Database\Factories\PostFactory;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use LaraZeus\Bolt\Facades\Bolt;
use LaraZeus\Sky\Enums\PostStatus;
use LaraZeus\Sky\Filament\RichEditor\CustomBlocks\BoltFormBlock;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Tags\HasTags;
use Spatie\Translatable\HasTranslations;

/**
 * @property string $title
 * @property string | array<mixed> | null $content
 * @property string | null $description
 * @property Carbon | null $published_at
 * @property PostStatus $status
 * @property string $slug
 * @property string $post_type
 * @property int $user_id
 * @property bool $require_password
 * @property string | null $password
 *
 * @method Builder|static sticky()
 * @method Builder|static published()
 * @method Builder|static withAnyTags()
 */
class Post extends Model implements HasMedia
{
    use HasFactory;
    use HasTags;
    use HasTranslations;
    use InteractsWithMedia;
    use PostScope;
    use SoftDeletes;

    public array $translatable = [
        'title',
        'content',
        'description',
    ];

    protected $fillable = [
        'title',
        'slug',
        'description',
        'post_type',
        'content',
        'user_id',
        'parent_id',
        'featured_image',
        'published_at',
        'sticky_until',
        'password',
        'ordering',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'sticky_until' => 'datetime',
            'status' => config('zeus-sky.enums.PostStatus'),
        ];
    }

    protected static function newFactory(): PostFactory
    {
        return PostFactory::new();
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    /** @return BelongsTo<Model, $this> */
    public function author(): BelongsTo
    {
        /** @var class-string<Model> $userModel */
        $userModel = config('auth.providers.users.database.model', config('auth.providers.users.model'));

        return $this->belongsTo($userModel, 'user_id', 'id');
    }

    /** @return BelongsTo<Post, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id', 'id');
    }

    public function image(string $collection = 'posts'): Collection | string | null
    {
        if (! $this->getMedia($collection)->isEmpty()) {
            return $this->getFirstMediaUrl($collection);
        } else {
            return $this->featured_image ?? config('zeus-sky.defaultFeaturedImage');
        }
    }

    /**
     * @return Attribute<int, never>
     */
    protected function requirePassword(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status->value === 'private' && $this->password !== null,
        );
    }

    public function isPublished(): bool
    {
        return $this->status->value === 'publish'
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function getContent(): string
    {
        if ($this->content === null) {
            return '';
        }

        if (is_array($this->content)) {
            $renderer = RichContentRenderer::make($this->content);

            if (class_exists(Bolt::class)) {
                $renderer->customBlocks([
                    BoltFormBlock::class,
                ]);
            }

            $content = $renderer->toHtml();

            if ($content === '') {
                return '';
            }

            return $this->parseContent($content);
        }

        $content = $this->content;

        if ($content === '') {
            return '';
        }

        return $this->parseContent(config('zeus-sky.editor')::render($content));
    }

    public function parseContent(string $content): string
    {
        $parsers = config('zeus-sky.parsers');

        if (filled($parsers)) {
            foreach ($parsers as $parser) {
                $content = (new $parser)($content);
            }
        }

        return $content;
    }
}
