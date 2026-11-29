<?php

namespace App\Models;

use App\Enums\FaqStatus;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use HasFactory;

    protected $table = 'faqs';

    protected $fillable = [
        'faq_category_id',
        'question',
        'answer',
        'sort_order',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'question' => 'array',
            'answer' => 'array',
            'sort_order' => 'integer',
            'status' => FaqStatus::class,
        ];
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('status', FaqStatus::ACTIVE);
    }

    /**
     * Accessor for is_active backwards-compatibility.
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->status === FaqStatus::ACTIVE;
    }

    /**
     * Mutator for is_active backwards-compatibility.
     */
    public function setIsActiveAttribute(mixed $value): void
    {
        $this->attributes['status'] = filter_var($value, FILTER_VALIDATE_BOOLEAN)
            ? FaqStatus::ACTIVE->value
            : FaqStatus::INACTIVE->value;
    }

    /**
     * @return BelongsTo<FaqCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(FaqCategory::class, 'faq_category_id');
    }

    public function localizedQuestion(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $translations = $this->question ?? [];

        return $translations[$locale] ?? $translations['ar'] ?? $translations['en'] ?? '';
    }

    public function localizedAnswer(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $translations = $this->answer ?? [];

        if (is_string($translations)) {
            return $translations;
        }

        return $translations[$locale] ?? $translations['ar'] ?? $translations['en'] ?? '';
    }

    public function orderCode(): string
    {
        $order = $this->sort_order ?: $this->id;

        return sprintf('#%02d', $order);
    }
}
