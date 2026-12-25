<x-layouts.app heading="سجل النوبات">
    <div class="flex flex-col gap-4 px-4 lg:px-6" x-data="seizureLog({ events: @js($events) })">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-muted-foreground text-sm">كل نوبة مكتشفة محفوظة بتاريخها ووقتها، من الأحدث إلى الأقدم.</p>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.badge variant="outline" x-text="events.length + ' نوبات مسجّلة'"></x-ui.badge>
            </div>
        </div>

        {{-- A1: no events --}}
        <template x-if="!events.length">
            <x-ui.card class="items-center gap-4 py-16 text-center">
                <span class="bg-success/10 text-success flex size-14 items-center justify-center rounded-full">
                    <x-ui.icon name="circle-check" class="size-7" />
                </span>
                <div>
                    <p class="text-lg font-semibold">لا توجد نوبات مسجلة</p>
                    <p class="text-muted-foreground text-sm">ستظهر هنا أي نوبة يكتشفها النظام مع تاريخها ووقتها.</p>
                </div>
                <x-ui.button :href="route('parent.dashboard')">العودة إلى لوحة المراقبة</x-ui.button>
            </x-ui.card>
        </template>

        <template x-if="events.length">
            <div class="overflow-hidden rounded-lg border">
                <x-ui.table>
                    <x-ui.table.header>
                        <x-ui.table.row class="hover:bg-transparent">
                            <x-ui.table.head class="w-12">#</x-ui.table.head>
                            <x-ui.table.head>التاريخ</x-ui.table.head>
                            <x-ui.table.head>الوقت</x-ui.table.head>
                            <x-ui.table.head class="hidden sm:table-cell">الطفل</x-ui.table.head>
                            <x-ui.table.head>الثقة</x-ui.table.head>
                            <x-ui.table.head class="w-[45%]">ملاحظة</x-ui.table.head>
                        </x-ui.table.row>
                    </x-ui.table.header>
                    <x-ui.table.body>
                        <template x-for="(event, index) in events" :key="event.id">
                            <x-ui.table.row x-bind:data-state="editing === event.id ? 'selected' : null">
                                <x-ui.table.cell class="text-muted-foreground tabular-nums" x-text="index + 1"></x-ui.table.cell>
                                <x-ui.table.cell class="font-medium tabular-nums" x-text="event.date"></x-ui.table.cell>
                                <x-ui.table.cell class="tabular-nums" x-text="event.time"></x-ui.table.cell>
                                <x-ui.table.cell class="hidden sm:table-cell" x-text="event.child?.name"></x-ui.table.cell>
                                <x-ui.table.cell>
                                    <x-ui.badge variant="danger" class="tabular-nums" x-text="Math.round(event.confidence * 100) + '%'"></x-ui.badge>
                                </x-ui.table.cell>
                                <x-ui.table.cell class="whitespace-normal">
                                    <div x-show="editing !== event.id" class="flex items-center gap-2">
                                        <template x-if="event.note">
                                            <button type="button" class="bg-muted/60 hover:bg-muted flex-1 rounded-md px-3 py-2 text-start text-sm" @click="edit(event)" x-text="event.note"></button>
                                        </template>
                                        <template x-if="!event.note">
                                            <x-ui.button variant="outline" size="sm" @click="edit(event)"><x-ui.icon name="plus" /> إضافة ملاحظة</x-ui.button>
                                        </template>
                                    </div>
                                    <div x-show="editing === event.id" x-collapse class="grid gap-2 py-1">
                                        <x-ui.label x-bind:for="'note-' + event.id">نص الملاحظة</x-ui.label>
                                        <x-ui.textarea x-model="draft" x-bind:id="'note-' + event.id" maxlength="500" rows="2"
                                                       x-bind:aria-invalid="error ? 'true' : null" x-bind:aria-describedby="error ? 'note-error-' + event.id : null" placeholder="مثال: بعد الرضاعة مباشرة، حرارة الغرفة مرتفعة"
                                                       @keydown.ctrl.enter="save(event)" @keydown.meta.enter="save(event)" @keydown.escape="cancel()"></x-ui.textarea>
                                        <div class="flex items-center justify-between">
                                            <p class="text-destructive text-[0.8rem]" x-bind:id="'note-error-' + event.id" role="alert" x-text="error"></p>
                                            <span class="text-muted-foreground text-xs tabular-nums" x-text="draft.length + '/500'"></span>
                                        </div>
                                        <div class="flex gap-2">
                                            <x-ui.button size="sm" @click="save(event)" x-bind:disabled="saving">
                                                <x-ui.icon name="loader" class="animate-spin" x-show="saving" /> حفظ الملاحظة
                                            </x-ui.button>
                                            <x-ui.button size="sm" variant="outline" @click="cancel()">إلغاء</x-ui.button>
                                        </div>
                                    </div>
                                </x-ui.table.cell>
                            </x-ui.table.row>
                        </template>
                    </x-ui.table.body>
                </x-ui.table>
            </div>
        </template>
    </div>
</x-layouts.app>
