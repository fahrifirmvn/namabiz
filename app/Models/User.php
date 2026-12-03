<?php

namespace App\Models;

use App\Support\PremiumAccess;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'avatar'])]
#[Hidden(['password', 'remember_token', 'latest_comparison_supplier_ids', 'google_sub', 'has_password'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = [
        'subscription_tier' => 'free',
        'is_admin' => false,
        'has_password' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'premium_expires_at' => 'datetime',
            'is_admin' => 'boolean',
            'has_password' => 'boolean',
            'latest_comparison_supplier_ids' => 'array',
        ];
    }

    public function savedSuppliers()
    {
        return $this->hasMany(SavedSupplier::class);
    }

    public function isPremium(): bool
    {
        return PremiumAccess::isPremium($this);
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }
}
