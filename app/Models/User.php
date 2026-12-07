<?php

namespace App\Models;

use App\Enums\UserActive;
use App\Enums\UserScope;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'avatar',
        'phone',
        'email',
        'google_id',
        'role',
        'manager_id',
        'password',
        'user_active',
        'email_verified_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'role' => UserScope::class,
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'user_active' => UserActive::class,
        ];
    }

    /**
     * قصر الاستعلام على الحسابات النشطة فقط
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('user_active', UserActive::ACTIVE);
    }

    public function isActive(): bool
    {
        return $this->user_active === UserActive::ACTIVE;
    }

    /**
     * Determine whether the user has a usable password rather than OAuth-only sign-in.
     */
    public function hasUsablePassword(): bool
    {
        return $this->google_id === null || ! empty($this->phone);
    }

    /**
     * الموظفون التابعون لهذا الحساب
     */
    public function employees(): HasMany
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    /**
     * المدير أو التاجر التابع له هذا الموظف
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * المعرض التابع لهذا الحساب (إذا كان مالكاً)
     */
    public function showroom(): HasOne
    {
        return $this->hasOne(Showroom::class, 'user_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'user_id');
    }

    public function reviewReplies(): HasMany
    {
        return $this->hasMany(ReviewReply::class, 'user_id');
    }

    /**
     * الغرف المحفوظة في قائمة المفضلة لهذا المستخدم
     */
    public function favoriteRooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'favorites', 'user_id', 'room_id')
            ->withTimestamps();
    }

    /**
     * خطة المنزل التقديرية لهذا العميل (My Home)
     */
    public function homePlan(): HasOne
    {
        return $this->hasOne(HomePlan::class, 'user_id');
    }
}
