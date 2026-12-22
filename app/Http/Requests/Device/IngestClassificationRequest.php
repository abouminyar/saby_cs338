<?php

declare(strict_types=1);

namespace App\Http\Requests\Device;

use App\DTOs\ClassificationData;
use App\Enums\ClassificationLabel;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

/** API-02: label + confidence (0..1) for one clip of <= 5 s. */
final class IngestClassificationRequest extends DeviceRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'label' => ['required', Rule::enum(ClassificationLabel::class)],
            'confidence' => ['required', 'numeric', 'between:0,1'],
            'captured_at' => ['nullable', 'date', 'before_or_equal:'.now()->addMinute()->toIso8601String()],
            'clip_seconds' => ['nullable', 'numeric', 'gt:0', 'lte:5'],
            'verdict' => ['nullable', Rule::in(ClassificationData::VERDICTS)],
        ];
    }

    public function toDto(): ClassificationData
    {
        $capturedAt = $this->filled('captured_at')
            ? CarbonImmutable::parse($this->string('captured_at')->toString())->setTimezone(config('app.timezone'))
            : CarbonImmutable::now();

        return new ClassificationData(
            label: ClassificationLabel::from($this->string('label')->toString()),
            confidence: (float) $this->input('confidence'),
            capturedAt: $capturedAt,
            verdict: $this->filled('verdict') ? $this->string('verdict')->toString() : null,
        );
    }
}
