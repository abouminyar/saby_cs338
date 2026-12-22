<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ClassificationLabel;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $device_code
 * @property string $device_key_hash
 * @property int|null $child_id
 * @property CarbonInterface|null $last_seen_at
 * @property ClassificationLabel|null $last_label
 * @property string|null $last_confidence
 * @property CarbonInterface|null $last_classified_at
 * @property list<array{label: string, at: int}>|null $recent_verdicts
 * @property CarbonInterface|null $episode_last_abnormal_at
 */
class Device extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'device_code', 'device_key_hash', 'child_id', 'last_seen_at',
        'last_label', 'last_confidence', 'last_classified_at',
        'recent_verdicts', 'episode_last_abnormal_at',
    ];

    /** @var list<string> */
    protected $hidden = ['device_key_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'last_classified_at' => 'datetime',
            'last_label' => ClassificationLabel::class,
            'last_confidence' => 'decimal:3',
            'recent_verdicts' => 'array',
            'episode_last_abnormal_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Child, $this> */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /** @return HasMany<SeizureEvent, $this> */
    public function seizureEvents(): HasMany
    {
        return $this->hasMany(SeizureEvent::class);
    }
}
