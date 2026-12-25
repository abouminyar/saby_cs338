<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="bg-muted text-muted-foreground inline-flex h-9 items-center rounded-lg p-[3px]" role="tablist">
            @foreach (['all' => 'كل الأجهزة', 'online' => 'متصل', 'offline' => 'غير متصل'] as $key => $label)
                <button type="button" role="tab" class="inline-flex h-full items-center gap-1.5 rounded-md px-3 text-sm font-medium transition-[color,box-shadow]"
                        :class="filter === '{{ $key }}' ? 'bg-background text-foreground shadow-sm dark:bg-input/30' : 'hover:text-foreground'"
                        @click="filter = '{{ $key }}'">
                    {{ $label }}
                    <span class="bg-muted-foreground/30 flex h-5 min-w-5 items-center justify-center rounded-full px-1 text-xs tabular-nums"
                          x-text="{{ $key === 'all' ? 'devices.length' : ($key === 'online' ? 'onlineCount' : 'devices.length - onlineCount') }}"></span>
                </button>
            @endforeach
        </div>
        <div class="relative">
            <x-ui.icon name="search" class="text-muted-foreground pointer-events-none absolute start-2.5 top-1/2 size-4 -translate-y-1/2" />
            <x-ui.input type="search" x-model.debounce.150ms="query" placeholder="بحث برقم الجهاز أو الطفل أو ولي الأمر…" aria-label="بحث في الأجهزة" class="h-9 w-64 ps-8" />
        </div>
    </div>
    <p class="text-muted-foreground -mt-2 flex items-center gap-1.5 text-xs"><x-ui.status-dot tone="success" pulse /> يتحدث كل 5 ثوانٍ · «غير متصل» بعد دقيقتين دون إرسال</p>
    <div class="overflow-hidden rounded-lg border">
        <x-ui.table>
            <x-ui.table.header>
                <x-ui.table.row class="hover:bg-transparent">
                    <x-ui.table.head>رقم الجهاز</x-ui.table.head>
                    <x-ui.table.head>الحالة</x-ui.table.head>
                    <x-ui.table.head class="hidden md:table-cell">الطفل</x-ui.table.head>
                    <x-ui.table.head class="hidden lg:table-cell">ولي الأمر</x-ui.table.head>
                    <x-ui.table.head>آخر تصنيف</x-ui.table.head>
                    <x-ui.table.head class="hidden sm:table-cell">آخر إرسال</x-ui.table.head>
                    <x-ui.table.head class="text-end">النوبات</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                <template x-for="device in filtered" :key="device.id">
                    <x-ui.table.row>
                        <x-ui.table.cell>
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-medium ltr" x-text="device.code"></span>
                                <x-ui.badge variant="outline" x-show="attachedCode === device.code" class="text-[10px]"><x-ui.icon name="laptop" /> هذا الحاسوب</x-ui.badge>
                            </div>
                        </x-ui.table.cell>
                        <x-ui.table.cell>
                            <x-ui.badge variant="outline" class="text-muted-foreground px-1.5">
                                <span class="size-2 rounded-full" :class="device.online ? 'bg-success' : 'bg-muted-foreground/50'"></span>
                                <span x-text="device.online ? 'متصل' : 'غير متصل'"></span>
                            </x-ui.badge>
                        </x-ui.table.cell>
                        <x-ui.table.cell class="hidden md:table-cell" x-text="device.child ?? '—'"></x-ui.table.cell>
                        <x-ui.table.cell class="text-muted-foreground hidden lg:table-cell" x-text="device.parent ?? '—'"></x-ui.table.cell>
                        <x-ui.table.cell>
                            <template x-if="device.last_label">
                                <span class="inline-flex items-center gap-1.5 text-sm" :class="{ abnormal: 'text-destructive', normal: 'text-success' }[device.last_label] ?? 'text-muted-foreground'">
                                    <span x-text="device.last_label_text"></span>
                                    <span class="text-muted-foreground text-xs tabular-nums" x-text="Math.round(device.last_confidence * 100) + '%'"></span>
                                </span>
                            </template>
                            <span x-show="!device.last_label" class="text-muted-foreground">—</span>
                        </x-ui.table.cell>
                        <x-ui.table.cell class="text-muted-foreground hidden sm:table-cell" x-text="device.last_seen_relative"></x-ui.table.cell>
                        <x-ui.table.cell class="text-end tabular-nums" x-text="device.seizures_count"></x-ui.table.cell>
                    </x-ui.table.row>
                </template>
                <tr x-show="!filtered.length"><td colspan="7" class="text-muted-foreground h-24 text-center"  x-text="query.trim() ? 'لا توجد أجهزة مطابقة للبحث.' : 'لا توجد أجهزة.'">لا توجد أجهزة.</td></tr>
            </x-ui.table.body>
        </x-ui.table>
    </div>
</div>
