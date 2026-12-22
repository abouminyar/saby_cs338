<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property CarbonInterface $birth_date
 */
class Child extends Model
{
    protected $table = 'children';

    /** @var list<string> */
    protected $fillable = ['user_id', 'name', 'birth_date'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasOne<Device, $this> */
    public function device(): HasOne
    {
        return $this->hasOne(Device::class);
    }

    /** @return HasMany<SeizureEvent, $this> */
    public function seizureEvents(): HasMany
    {
        return $this->hasMany(SeizureEvent::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }
}
