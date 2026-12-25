<x-layouts.app heading="المستخدمون والأطفال">
    <div class="flex flex-col gap-4 px-4 lg:px-6" x-data="usersTable({ users: @js($users) })">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-muted-foreground text-sm">أولياء الأمور المسجّلون وأطفالهم والأجهزة المرتبطة بهم.</p>
            </div>
            <div class="relative">
                <x-ui.icon name="search" class="text-muted-foreground pointer-events-none absolute start-2.5 top-1/2 size-4 -translate-y-1/2" />
                <x-ui.input x-model.debounce.150ms="query" placeholder="بحث بالاسم أو البريد أو الجهاز…" aria-label="بحث في المستخدمين" class="h-9 w-64 ps-8" />
            </div>
        </div>

        <div class="bg-muted text-muted-foreground inline-flex h-9 w-fit items-center rounded-lg p-[3px]" role="tablist">
            @foreach (['all' => 'الكل', 'active' => 'نشط', 'suspended' => 'موقوف'] as $key => $label)
                <button type="button" role="tab" class="inline-flex h-full items-center gap-1.5 rounded-md px-3 text-sm font-medium transition-[color,box-shadow]"
                        :class="filter === '{{ $key }}' ? 'bg-background text-foreground shadow-sm dark:bg-input/30' : 'hover:text-foreground'"
                        @click="filter = '{{ $key }}'">
                    {{ $label }}
                    <span class="bg-muted-foreground/30 flex h-5 min-w-5 items-center justify-center rounded-full px-1 text-xs tabular-nums" x-text="count('{{ $key }}')"></span>
                </button>
            @endforeach
        </div>

        <div class="overflow-hidden rounded-lg border">
            <x-ui.table>
                <x-ui.table.header>
                    <x-ui.table.row class="hover:bg-transparent">
                        <x-ui.table.head class="w-8"></x-ui.table.head>
                        <x-ui.table.head>ولي الأمر</x-ui.table.head>
                        <x-ui.table.head>الأطفال</x-ui.table.head>
                        <x-ui.table.head class="hidden md:table-cell">تاريخ التسجيل</x-ui.table.head>
                        <x-ui.table.head>الحالة</x-ui.table.head>
                        <x-ui.table.head class="w-10"></x-ui.table.head>
                    </x-ui.table.row>
                </x-ui.table.header>
                <template x-for="user in filtered" :key="user.id">
                    <tbody class="border-b last:border-0">
                        <x-ui.table.row class="border-0" x-bind:class="busy === user.id && 'opacity-50'">
                            <x-ui.table.cell>
                                <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground size-7" @click="expanded[user.id] = !expanded[user.id]" x-bind:aria-expanded="!!expanded[user.id]">
                                    <x-ui.icon name="chevron-down" class="transition-transform" x-bind:class="expanded[user.id] && 'rotate-180'" />
                                    <span class="sr-only">عرض الأطفال</span>
                                </x-ui.button>
                            </x-ui.table.cell>
                            <x-ui.table.cell>
                                <div class="flex items-center gap-3">
                                    <span class="bg-muted flex size-8 items-center justify-center rounded-lg text-sm font-medium" x-text="user.name.trim().charAt(0)"></span>
                                    <div class="grid leading-tight">
                                        <span class="font-medium" x-text="user.name"></span>
                                        <span class="text-muted-foreground text-xs ltr text-end" x-text="user.email"></span>
                                    </div>
                                </div>
                            </x-ui.table.cell>
                            <x-ui.table.cell>
                                <div class="flex flex-wrap gap-1">
                                    <template x-for="child in user.children" :key="child.id">
                                        <x-ui.badge variant="secondary"><x-ui.icon name="baby" /> <span x-text="child.name"></span></x-ui.badge>
                                    </template>
                                    <span x-show="!user.children.length" class="text-muted-foreground">—</span>
                                </div>
                            </x-ui.table.cell>
                            <x-ui.table.cell class="text-muted-foreground hidden tabular-nums md:table-cell" x-text="user.joined"></x-ui.table.cell>
                            <x-ui.table.cell>
                                <x-ui.badge variant="outline" class="text-muted-foreground px-1.5">
                                    <x-ui.icon name="circle-check" class="text-success" x-show="user.status === 'active'" />
                                    <x-ui.icon name="user-x" class="text-destructive" x-show="user.status !== 'active'" />
                                    <span x-text="user.status_text"></span>
                                </x-ui.badge>
                            </x-ui.table.cell>
                            <x-ui.table.cell>
                                <x-ui.dropdown width="w-44">
                                    <x-slot:trigger>
                                        <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground data-[state=open]:bg-muted">
                                            <x-ui.icon name="ellipsis-vertical" /><span class="sr-only">إجراءات</span>
                                        </x-ui.button>
                                    </x-slot:trigger>
                                    <x-ui.dropdown-item @click="toggleStatus(user)">
                                        <x-ui.icon name="user-x" x-show="user.status === 'active'" />
                                        <x-ui.icon name="user-check" x-show="user.status !== 'active'" />
                                        <span x-text="user.status === 'active' ? 'إيقاف الحساب' : 'إعادة التفعيل'"></span>
                                    </x-ui.dropdown-item>
                                    <div class="bg-border -mx-1 my-1 h-px"></div>
                                    <x-ui.dropdown-item variant="destructive" @click="remove(user)"><x-ui.icon name="trash" /> حذف الحساب</x-ui.dropdown-item>
                                </x-ui.dropdown>
                            </x-ui.table.cell>
                        </x-ui.table.row>
                        <tr x-show="expanded[user.id]" x-cloak>
                            <td colspan="6" class="bg-muted/30 px-4 pb-4">
                                <div x-show="expanded[user.id]" x-collapse class="grid gap-2 pt-2 sm:grid-cols-2 xl:grid-cols-3">
                                    <template x-for="child in user.children" :key="'c' + child.id">
                                        <div class="bg-card flex items-center justify-between gap-3 rounded-lg border p-3">
                                            <div>
                                                <p class="font-medium" x-text="child.name"></p>
                                                <p class="text-muted-foreground text-xs tabular-nums" x-text="'مواليد ' + child.birth_date + ' · ' + child.age_months + ' شهرًا'"></p>
                                            </div>
                                            <div class="grid justify-items-end gap-1 text-xs">
                                                <x-ui.badge variant="outline" class="font-mono ltr" x-text="child.device_code ?? 'بدون جهاز'"></x-ui.badge>
                                                <span class="text-muted-foreground" x-text="child.seizures_count + ' نوبة'"></span>
                                            </div>
                                        </div>
                                    </template>
                                    <p x-show="!user.children.length" class="text-muted-foreground text-sm">لا يوجد أطفال.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </template>
                <tbody x-show="!filtered.length"><tr><td colspan="6" class="text-muted-foreground h-24 text-center">لا يوجد مستخدمون مطابقون.</td></tr></tbody>
            </x-ui.table>
        </div>
    </div>
    <x-app.confirm-dialog />
</x-layouts.app>
