<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Media;
use App\Support\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Post extends Model
{
    use Auditable;

    protected $fillable = [
        'post_category_id', 'user_id', 'pole', 'title', 'slug', 'excerpt', 'body', 'cover', 'cover_alt',
        'meta_title', 'meta_description', 'is_featured', 'published_at',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Articles visibles sur le site : publiés et dont la date est passée. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    /** brouillon | programme | publie */
    public function status(): string
    {
        return match (true) {
            $this->published_at === null => 'brouillon',
            $this->published_at->isFuture() => 'programme',
            default => 'publie',
        };
    }

    public function readingTime(): int
    {
        $words = preg_split('/\s+/u', trim(strip_tags(Str::markdown($this->body ?? ''))), -1, PREG_SPLIT_NO_EMPTY);

        return max(1, (int) ceil(count($words) / 200));
    }

    public function coverUrl(): ?string
    {
        return Media::url($this->cover);
    }

    /**
     * Contenu HTML + sommaire : chaque titre « ## » reçoit un identifiant pour les ancres.
     *
     * @return array{html: string, toc: array<int, array{id: string, title: string}>}
     */
    public function rendered(): array
    {
        $html = Site::frHtml(Str::markdown($this->body ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]));
        $toc = [];
        $used = [];

        $html = preg_replace_callback('#<h2>(.*?)</h2>#s', function ($m) use (&$toc, &$used) {
            $title = html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8');
            $id = Str::slug($title) ?: 'partie';
            $base = $id;
            $n = 2;
            while (in_array($id, $used, true)) {
                $id = $base.'-'.$n++;
            }
            $used[] = $id;
            $toc[] = ['id' => $id, 'title' => $title];

            return '<h2 id="'.$id.'">'.$m[1].'</h2>';
        }, $html);

        // Liens externes : nouvel onglet, sans transmettre la page d'origine
        $html = preg_replace('#<a href="(https?://(?!'.preg_quote(parse_url(config('app.url'), PHP_URL_HOST) ?? '', '#').')[^"]+)"#', '<a href="$1" target="_blank" rel="noopener"', $html);

        // Images insérées depuis la médiathèque : chargées au défilement
        $html = str_replace('<img ', '<img loading="lazy" decoding="async" ', $html);

        return ['html' => $html, 'toc' => $toc];
    }
}
