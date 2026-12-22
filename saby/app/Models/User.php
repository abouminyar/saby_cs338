<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property UserRole $role
 * @property UserStatus $status
 */
class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password', 'role', 'status'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    /** @return HasMany<Child, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Child::class);
    }

    /** @return HasManyThrough<SeizureEvent, Child, $this> */
    public function seizureEvents(): HasManyThrough
    {
        return $this->hasManyThrough(SeizureEvent::class, Child::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isParent(): bool
    {
        return $this->role === UserRole::Parent;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function initials(): string
    {
        return mb_substr(trim($this->name), 0, 1);
    }
}
