<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Models\User;
use App\Services\Devices\DeviceConnectivityService;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\View\View;

/** Builds the role-specific sidebar navigation (FR-14: each role sees only its section). */
final class SidebarComposer
{
    public function __construct(
        private readonly Guard $auth,
        private readonly DeviceConnectivityService $connectivity,
    ) {}

    public function compose(View $view): void
    {
        $user = $this->auth->user();
        if (! $user instanceof User) {
            return;
        }

        $view->with('sidebar', $user->isAdmin() ? $this->admin() : $this->parent($user));
    }

    /** @return array<string, mixed> */
    private function parent(User $user): array
    {
        $children = $user->children()->with('device')->orderBy('id')->get();

        return [
            'main' => [
                ['label' => 'لوحة المراقبة', 'route' => 'parent.dashboard', 'icon' => 'layout-dashboard'],
                ['label' => 'سجل النوبات', 'route' => 'parent.seizures', 'icon' => 'history'],
                ['label' => 'ربط الجهاز', 'route' => 'parent.device', 'icon' => 'link'],
                ['label' => 'إضافة طفل', 'route' => 'parent.children.create', 'icon' => 'circle-plus'],
            ],
            'groupLabel' => 'أطفالي',
            'group' => $children->map(fn ($child): array => [
                'label' => $child->name,
                'href' => route('parent.dashboard', ['child' => $child->id]),
                'icon' => 'baby',
                'online' => $child->device !== null && $this->connectivity->isOnline($child->device),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function admin(): array
    {
        return [
            'main' => [
                ['label' => 'نظرة عامة', 'route' => 'admin.overview', 'icon' => 'chart-column'],
                ['label' => 'المستخدمون والأطفال', 'route' => 'admin.users', 'icon' => 'users'],
                ['label' => 'الأجهزة', 'route' => 'admin.devices', 'icon' => 'cpu'],
            ],
            'groupLabel' => null,
            'group' => [],
        ];
    }
}
