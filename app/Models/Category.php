<?php

namespace App\Models;

use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'image_path',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'category_id');
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    #[Scope]
    protected function withPublishedRoomsCount(Builder $query): Builder
    {
        return $query->withCount([
            'rooms as rooms_count' => fn (Builder $q): Builder => $q
                ->where('status', RoomStatus::PUBLISHED)
                ->whereHas('showroom', fn (Builder $sq): Builder => $sq->where('status', ShowroomStatus::ACTIVE)),
        ]);
    }

    public function localizedName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $translations = $this->name ?? [];

        return $translations[$locale] ?? $translations['ar'] ?? $translations['en'] ?? '';
    }
}
