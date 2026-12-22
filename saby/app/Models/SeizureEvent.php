<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $child_id
 * @property int|null $device_id
 * @property CarbonInterface $detected_at
 * @property string $confidence_score
 * @property string|null $note
 */
class SeizureEvent extends Model
{
    /** @var list<string> */
    protected $fillable = ['child_id', 'device_id', 'detected_at', 'confidence_score', 'note'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'detected_at' => 'datetime',
            'confidence_score' => 'decimal:3',
        ];
    }

    /** @return BelongsTo<Child, $this> */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
