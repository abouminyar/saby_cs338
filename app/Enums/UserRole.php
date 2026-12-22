<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Parent = 'parent';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Parent => 'ولي أمر',
            self::Admin => 'مدير',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Parent => 'parent.dashboard',
            self::Admin => 'admin.overview',
        };
    }
}
