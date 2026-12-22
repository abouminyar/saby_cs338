<?php

declare(strict_types=1);

namespace App\Enums;

/** FR-06: every clip is classified "normal" or "abnormal". */
enum ClassificationLabel: string
{
    case Normal = 'normal';
    case Abnormal = 'abnormal';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'طبيعي',
            self::Abnormal => 'غير طبيعي',
        };
    }
}
