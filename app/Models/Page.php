<?php

namespace App\Models;

use App\Enums\PageStatus;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    protected $table = 'pages';

    protected $fillable = [
        'slug',
        'title',
        'content',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'content' => 'array',
            'status' => PageStatus::class,
        ];
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('status', PageStatus::ACTIVE);
    }

    /**
     * Accessor for is_active backwards-compatibility.
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->status === PageStatus::ACTIVE;
    }

    /**
     * Mutator for is_active backwards-compatibility.
     */
    public function setIsActiveAttribute(mixed $value): void
    {
        $this->attributes['status'] = filter_var($value, FILTER_VALIDATE_BOOLEAN)
            ? PageStatus::ACTIVE->value
            : PageStatus::INACTIVE->value;
    }

    public function localizedTitle(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $translations = $this->title ?? [];

        return $translations[$locale] ?? $translations['ar'] ?? $translations['en'] ?? '';
    }
}
