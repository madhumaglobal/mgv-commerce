<?php

namespace App\Modules\Content\Models;

use App\Modules\Content\Database\Factories\ContentPageFactory;
use App\Modules\Content\Support\SafeHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContentPage extends Model
{
    /** @use HasFactory<ContentPageFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'title',
        'slug',
        'body',
        'seo_title',
        'seo_description',
        'is_published',
        'is_system',
        'sort_order',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_system' => 'boolean',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ContentPageFactory
    {
        return ContentPageFactory::new();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('title');
    }

    public function safeBody(): string
    {
        return SafeHtml::sanitize($this->body);
    }

    public function seoTitle(): string
    {
        return $this->seo_title ?: $this->title;
    }

    public function seoDescription(): ?string
    {
        if (filled($this->seo_description)) {
            return $this->seo_description;
        }

        return $this->body ? strip_tags($this->body) : null;
    }
}
