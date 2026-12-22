<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Child;
use App\Models\User;
use App\Support\ArabicDateFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
final class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status->value,
            'status_text' => $this->status->label(),
            'joined' => ArabicDateFormatter::date($this->created_at),
            'children' => $this->whenLoaded('children', fn () => $this->children->map(fn (Child $child): array => [
                'id' => $child->id,
                'name' => $child->name,
                'birth_date' => ArabicDateFormatter::date($child->birth_date),
                'age_months' => (int) $child->birth_date->diffInMonths(now()),
                'device_code' => $child->device?->device_code,
                'seizures_count' => (int) ($child->seizure_events_count ?? 0),
            ])->values()),
            'status_url' => route('admin.users.status', $this->resource),
            'delete_url' => route('admin.users.destroy', $this->resource),
        ];
    }
}
