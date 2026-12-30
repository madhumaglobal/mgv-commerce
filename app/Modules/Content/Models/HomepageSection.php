<?php

namespace App\Modules\Content\Models;

use App\Modules\Content\Database\Factories\HomepageSectionFactory;
use App\Modules\Content\Enums\HomepageSectionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomepageSection extends Model
{
    /** @use HasFactory<HomepageSectionFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'type',
        'name',
        'is_enabled',
        'sort_order',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'type' => HomepageSectionType::class,
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
            'config' => 'array',
        ];
    }

    protected static function newFactory(): HomepageSectionFactory
    {
        return HomepageSectionFactory::new();
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * @return array<string, mixed>
     */
    public function resolvedConfig(): array
    {
        $defaults = $this->type->defaultConfig();
        $config = is_array($this->config) ? $this->config : [];

        return array_replace($defaults, $config);
    }
}
