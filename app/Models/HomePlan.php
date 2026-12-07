<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HomePlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'budget',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function spaces(): HasMany
    {
        return $this->hasMany(HomeSpace::class, 'home_plan_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
