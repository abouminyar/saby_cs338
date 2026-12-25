<x-layouts.app heading="نظرة عامة">

    <div class="flex flex-col gap-4 md:gap-6"
         x-data="statsCards({ url: @js(route('live.admin.stats')), stats: @js($stats), interval: 10000 })">
        {{-- SectionCards --}}
        <div class="*:data-[slot=card]:from-primary/5 *:data-[slot=card]:to-card dark:*:data-[slot=card]:bg-card grid grid-cols-1 gap-4 px-4 *:data-[slot=card]:bg-gradient-to-t *:data-[slot=card]:shadow-xs lg:px-6 @xl/main:grid-cols-3">
            <x-ui.card class="@container/card">
                <x-ui.card.header>
                    <x-ui.card.description>أولياء الأمور</x-ui.card.description>
                    <x-ui.card.title class="text-2xl font-semibold tabular-nums @[250px]/card:text-3xl" x-text="stats.parents.toLocaleString('ar')"></x-ui.card.title>
                    <x-ui.card.action><x-ui.badge variant="outline"><x-ui.icon name="users" /> <span x-text="stats.children + ' طفل'"></span></x-ui.badge></x-ui.card.action>
                </x-ui.card.header>
                <x-ui.card.footer class="flex-col items-start gap-1.5 text-sm">
                    <div class="line-clamp-1 font-medium">حسابات مسجّلة ذاتيًا</div>
                </x-ui.card.footer>
            </x-ui.card>
            <x-ui.card class="@container/card">
                <x-ui.card.header>
                    <x-ui.card.description>الأجهزة المتصلة</x-ui.card.description>
                    <x-ui.card.title class="text-2xl font-semibold tabular-nums @[250px]/card:text-3xl">
                        <span x-text="stats.online_devices"></span><span class="text-muted-foreground text-lg font-normal" x-text="' / ' + stats.devices"></span>
                    </x-ui.card.title>
                    <x-ui.card.action><x-ui.badge variant="outline"><x-ui.status-dot tone="success" pulse /> مباشر</x-ui.badge></x-ui.card.action>
                </x-ui.card.header>
                <x-ui.card.footer class="flex-col items-start gap-1.5 text-sm">
                    <div class="line-clamp-1 font-medium">أرسلت خلال آخر دقيقتين</div>
                </x-ui.card.footer>
            </x-ui.card>
            <x-ui.card class="@container/card">
                <x-ui.card.header>
                    <x-ui.card.description>إجمالي النوبات</x-ui.card.description>
                    <x-ui.card.title class="text-2xl font-semibold tabular-nums @[250px]/card:text-3xl" x-text="stats.seizures.toLocaleString('ar')"></x-ui.card.title>
                    <x-ui.card.action><x-ui.badge variant="outline"><x-ui.icon name="activity" /> {{ app(\App\Services\Devices\SeizureDetector::class)->ruleText() }}</x-ui.badge></x-ui.card.action>
                </x-ui.card.header>
                <x-ui.card.footer class="flex-col items-start gap-1.5 text-sm">
                    <div class="line-clamp-1 font-medium">أحداث محفوظة في قاعدة البيانات</div>
                    <div class="text-muted-foreground">دون أي مقاطع صوتية خام</div>
                </x-ui.card.footer>
            </x-ui.card>
        </div>

        {{-- DataTable: devices --}}
        <div class="px-4 lg:px-6" x-data="devicesTable({ url: @js(route('live.admin.devices')), devices: @js($devices), interval: 5000 })">
            @include('admin.partials.devices-table')
        </div>
    </div>
</x-layouts.app>
