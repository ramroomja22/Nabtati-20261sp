<?php

namespace App\Models;

use App\Enums\RoleName;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'phone',
        'role_id',
        'is_active',
        'default_latitude',
        'default_longitude',
        'default_delivery_address',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'is_active' => 'boolean',
            'default_latitude' => 'decimal:6',
            'default_longitude' => 'decimal:6',
        ];
    }

    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function hasRole(RoleName $role): bool
    {
        return $this->role?->name === $role;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleName::Admin);
    }

    public function isNurseryManager(): bool
    {
        return $this->hasRole(RoleName::NurseryManager);
    }

    public function isCustomer(): bool
    {
        return $this->hasRole(RoleName::Customer);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function nursery(): HasOne
    {
        return $this->hasOne(Nursery::class, 'manager_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function specialRequests(): HasMany
    {
        return $this->hasMany(SpecialRequest::class);
    }

    public function userPlants(): HasMany
    {
        return $this->hasMany(UserPlant::class);
    }

    public function plantInspections(): HasMany
    {
        return $this->hasMany(PlantInspection::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function knowledgeBaseEntries(): HasMany
    {
        return $this->hasMany(KnowledgeBase::class, 'admin_id');
    }
}
