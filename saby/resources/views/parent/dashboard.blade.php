<x-layouts.app heading="لوحة المراقبة">
    @if ($children->count() > 1)
        <x-slot:actions>
            <form method="GET" action="{{ route('parent.dashboard') }}" class="w-40">
                <x-ui.select name="child" onchange="this.form.submit()" aria-label="اختيار الطفل" class="h-8">
                    @foreach ($children as $option)
                        <option value="{{ $option->id }}" @selected($child?->id === $option->id)>{{ $option->name }}</option>
                    @endforeach
                </x-ui.select>
            </form>
        </x-slot:actions>
    @endif

    <div class="flex flex-col gap-4 md:gap-6"
         @if ($child)
         x-data="liveStatus({
            url: @js(route('live.child.status', $child)),
            feedUrl: @js(route('live.seizures')),
            initial: @js($status),
            recent: @js($recent),
            interval: @js((int) config('saby.poll_interval_ms')),
         })"
         @endif>

        @if (! $child)
            <div class="px-4 lg:px-6">
                <x-ui.card class="items-center py-16 text-center">
                    <x-ui.icon name="baby" class="text-muted-foreground size-10" />
                    <p class="font-medium">لا يوجد طفل مسجّل في حسابك.</p>
                    <x-ui.button :href="route('parent.children.create')"><x-ui.icon name="circle-plus" /> إضافة طفل</x-ui.button>
                </x-ui.card>
            </div>
        @else
            {{-- FR-10: seizure alarm banner; sticky so it stays in view wherever the page is scrolled --}}
            <div class="sticky top-2 z-40 px-4 lg:px-6" x-cloak x-show="alarmVisible" x-transition>
                <div role="alert" class="bg-destructive flex flex-col gap-3 rounded-xl p-4 text-white shadow-lg sm:flex-row sm:items-center">
                    <span class="relative flex size-11 shrink-0 items-center justify-center rounded-full bg-white/15">
                        <span class="absolute inset-0 animate-ping rounded-full bg-white/25"></span>
                        <x-ui.icon name="bell" class="size-5" />
                    </span>
                    <div class="flex-1">
                        <p class="text-base font-semibold">تنبيه: تم اكتشاف نوبة تنفسية محتملة</p>
                        <p class="text-sm text-white/85">
                            الآن، يُرجى التحقق من <span x-text="status.child.name"></span> فورًا ·
                            <span x-text="$store.alerts.activeEvent ? ('ثقة ' + Math.round($store.alerts.activeEvent.confidence * 100) + '% — ' + $store.alerts.activeEvent.time) : ''"></span>
                        </p>
                    </div>
                    <x-ui.button variant="outline" class="border-white/30 bg-white/10 text-white hover:bg-white/20 hover:text-white dark:bg-white/10" @click="$store.alerts.silence()">
                        <x-ui.icon name="volume" /> إيقاف الرنين
                    </x-ui.button>
                </div>
            </div>

            {{-- UI-04: live indicator + alerts + latest seizures --}}
            <div class="grid gap-4 px-4 md:gap-6 lg:px-6 @4xl/main:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                <x-ui.card>
                    <x-ui.card.header>
                        <x-ui.card.title>الحالة المباشرة</x-ui.card.title>
                        <x-ui.card.description>
                            تتحدث تلقائيًا كل {{ (int) round(config('saby.poll_interval_ms') / 1000) }} ثوانٍ دون إعادة تحميل الصفحة
                        </x-ui.card.description>
                        <x-ui.card.action class="flex items-center gap-2">
                            <x-ui.badge variant="secondary" x-text="'الطفل: ' + status.child.name"></x-ui.badge>
                        </x-ui.card.action>
                    </x-ui.card.header>
                    <x-ui.card.content class="flex flex-1 flex-col items-center justify-center gap-5 py-6">
                        <div class="relative flex size-40 items-center justify-center rounded-full border-[6px] transition-colors duration-500"
                             :class="{
                                'border-success/70 bg-success/10 text-success': view.tone === 'success',
                                'border-destructive/70 bg-destructive/10 text-destructive': view.tone === 'danger',
                                'border-warning/70 bg-warning/10 text-warning': view.tone === 'warning',
                                'border-border bg-muted text-muted-foreground': view.tone === 'muted',
                             }">
                            <span x-show="view.tone === 'danger'" class="border-destructive/50 absolute inset-0 animate-ping rounded-full border-4"></span>
                            <span x-show="flash" x-transition.opacity.duration.700ms class="absolute -inset-3 rounded-full border-2 border-current opacity-40"></span>
                            <x-ui.icon name="check" class="size-16" x-show="view.icon === 'check'" />
                            <x-ui.icon name="triangle-alert" class="size-16" x-show="view.icon === 'alert'" x-cloak />
                            <x-ui.icon name="audio-waveform" class="size-16" x-show="view.icon === 'wave'" x-cloak />
                            <x-ui.icon name="link" class="size-14" x-show="view.icon === 'link'" x-cloak />
                        </div>
                        <div class="text-center">
                            <p class="text-4xl font-bold tracking-tight transition-colors"
                               :class="{ 'text-success': view.tone === 'success', 'text-destructive': view.tone === 'danger', 'text-warning': view.tone === 'warning' }"
                               x-text="view.title"></p>
                            <p class="text-muted-foreground mt-2 text-sm" x-text="view.text"></p>
                        </div>
                        <template x-if="confidencePct !== null">
                            <div class="w-full max-w-xs">
                                <div class="text-muted-foreground mb-1.5 flex justify-between text-xs tabular-nums">
                                    <span>درجة الثقة</span><span x-text="confidencePct + '%'"></span>
                                </div>
                                <div class="bg-muted relative h-2 rounded-full">
                                    <div class="absolute inset-y-0 start-0 rounded-full transition-all duration-700"
                                         :class="status.state === 'abnormal' ? (status.is_seizure ? 'bg-destructive' : 'bg-warning') : 'bg-success'"
                                         :style="`width:${confidencePct}%`"></div>
                                    <div x-show="status.threshold != null" class="bg-foreground/70 absolute -top-1 h-4 w-0.5" :style="`inset-inline-start:${(status.threshold ?? 0) * 100}%`" title="العتبة"></div>
                                </div>
                            </div>
                        </template>
                    </x-ui.card.content>
                    <x-ui.card.footer class="text-muted-foreground justify-between border-t text-xs">
                        <span class="flex items-center gap-1.5">
                            <span class="size-1.5 rounded-full" :class="stale ? 'bg-destructive' : 'bg-success animate-breathe'"></span>
                            <span role="status" x-text="connectionText">متصل بالخادم</span>
                        </span>
                        <span class="tabular-nums" x-text="'آخر تحديث ' + updatedText"></span>
                    </x-ui.card.footer>
                </x-ui.card>

                <div class="flex flex-col gap-4 md:gap-6">
                    {{-- Start / stop monitoring (recording) --}}
                    @if ($child->device)
                        <div x-data="monitorControl({ url: @js(route('live.device', $child->device)), toggleUrl: @js(route('live.device.monitoring', $child->device)), interval: @js((int) config('saby.poll_interval_ms')) })">
                        <x-ui.card>
                            <x-ui.card.header>
                                <x-ui.card.title>المراقبة</x-ui.card.title>
                                <x-ui.card.description x-text="state.text">جارٍ التحقق من الجهاز…</x-ui.card.description>
                                <x-ui.card.action>
                                    <x-ui.badge variant="outline" class="gap-1.5">
                                        <span class="size-2 rounded-full" :class="{ 'bg-success animate-breathe': state.tone === 'live', 'bg-destructive': state.tone === 'off', 'bg-muted-foreground/50': state.tone === 'muted' }"></span>
                                        <span x-text="state.badge"></span>
                                    </x-ui.badge>
                                </x-ui.card.action>
                            </x-ui.card.header>
                            <x-ui.card.content class="grid gap-3">
                                <div class="bg-muted h-1.5 overflow-hidden rounded-full" x-show="monitoring">
                                    <div class="bg-destructive h-full transition-all duration-700 ease-linear" :style="{ width: (recording ? (live.progress || 4) : 0) + '%' }"></div>
                                </div>
                                <x-ui.button variant="outline" class="w-full border-destructive/40 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                             x-show="monitoring" @click="toggle()" x-bind:disabled="busy">
                                    <x-ui.icon name="loader" class="animate-spin" x-show="busy" />
                                    <x-ui.icon name="square" x-show="!busy" /> إيقاف المراقبة والتسجيل
                                </x-ui.button>
                                <x-ui.button class="w-full" x-show="!monitoring" x-cloak @click="toggle()" x-bind:disabled="busy || !available">
                                    <x-ui.icon name="loader" class="animate-spin" x-show="busy" />
                                    <x-ui.icon name="play" x-show="!busy" /> تشغيل المراقبة
                                </x-ui.button>
                            </x-ui.card.content>
                        </x-ui.card>
                        </div>
                    @endif

                    {{-- FR-09 --}}
                    <x-ui.card>
                        <x-ui.card.header>
                            <x-ui.card.title>التنبيهات</x-ui.card.title>
                            <x-ui.card.description>عند التفعيل تظهر نافذة تنبيه ويرنّ الصوت إذا اكتُشفت نوبة. تصل التنبيهات فقط أثناء بقاء هذه الصفحة مفتوحة.</x-ui.card.description>
                            <x-ui.card.action>
                                <x-ui.badge x-show="$store.alerts.enabled" variant="success"><x-ui.icon name="check" /> مفعّلة</x-ui.badge>
                                <x-ui.badge x-show="!$store.alerts.enabled" variant="outline">غير مفعّلة</x-ui.badge>
                            </x-ui.card.action>
                        </x-ui.card.header>
                        <x-ui.card.content>
                            <x-ui.button class="w-full" x-show="!$store.alerts.enabled" @click="$store.alerts.enable()">
                                <x-ui.icon name="bell" /> تفعيل التنبيهات
                            </x-ui.button>
                            <x-ui.button variant="outline" class="w-full" x-cloak x-show="$store.alerts.enabled" @click="$store.alerts.disable()">
                                <x-ui.icon name="bell-off" /> إيقاف التنبيهات
                            </x-ui.button>
                            <p x-cloak x-show="$store.alerts.denied" class="text-destructive mt-2 text-xs">رفض المتصفح الإذن؛ التنبيهات غير مفعّلة.</p>
                            <ul class="mt-4 grid gap-2 text-sm">
                                <li class="flex items-center justify-between gap-2">
                                    <span class="text-muted-foreground flex items-center gap-2"><x-ui.icon name="volume" class="size-4" /> صوت التنبيه</span>
                                    <span x-text="$store.alerts.enabled ? 'جاهز' : 'غير مفعّل'" :class="$store.alerts.enabled ? 'text-success' : 'text-muted-foreground'"></span>
                                </li>
                            </ul>
                            <x-ui.button variant="ghost" size="sm" class="mt-3 w-full" x-cloak x-show="$store.alerts.enabled" @click="$store.alerts.test()">
                                <x-ui.icon name="volume" /> تجربة التنبيه
                            </x-ui.button>
                        </x-ui.card.content>
                    </x-ui.card>

                    <x-ui.card class="flex-1 gap-4">
                        <x-ui.card.header>
                            <x-ui.card.title>آخر النوبات</x-ui.card.title>
                            <x-ui.card.action>
                                <x-ui.button variant="link" size="sm" :href="route('parent.seizures')" class="h-auto p-0">عرض السجل الكامل</x-ui.button>
                            </x-ui.card.action>
                        </x-ui.card.header>
                        <x-ui.card.content class="px-0">
                            <ul class="divide-y">
                                <template x-for="event in recent.slice(0, 4)" :key="event.id">
                                    <li class="flex items-center justify-between gap-3 px-6 py-3 text-sm">
                                        <div class="flex items-center gap-3">
                                            <span class="bg-destructive/10 text-destructive flex size-8 items-center justify-center rounded-md">
                                                <x-ui.icon name="activity" class="size-4" />
                                            </span>
                                            <div>
                                                <p class="font-medium tabular-nums" x-text="event.date"></p>
                                                <p class="text-muted-foreground text-xs" x-text="event.relative"></p>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <p class="tabular-nums" x-text="event.time"></p>
                                            <p class="text-muted-foreground text-xs tabular-nums" x-text="Math.round(event.confidence * 100) + '%'"></p>
                                        </div>
                                    </li>
                                </template>
                                <li x-show="!recent.length" class="text-muted-foreground flex flex-col items-center gap-2 px-6 py-8 text-center text-sm">
                                    <x-ui.icon name="circle-check" class="text-success size-6" />
                                    لا توجد نوبات مسجلة
                                </li>
                            </ul>
                        </x-ui.card.content>
                    </x-ui.card>
                </div>
            </div>

            {{-- Summary cards --}}
            <div class="*:data-[slot=card]:from-primary/5 *:data-[slot=card]:to-card dark:*:data-[slot=card]:bg-card grid grid-cols-1 gap-4 px-4 *:data-[slot=card]:bg-gradient-to-t *:data-[slot=card]:shadow-xs lg:px-6 @xl/main:grid-cols-2 @5xl/main:grid-cols-3">
                <x-ui.card class="@container/card">
                    <x-ui.card.header>
                        <x-ui.card.description>جهاز الاستشعار</x-ui.card.description>
                        <x-ui.card.title class="text-2xl font-semibold @[250px]/card:text-3xl" x-text="status.device ? (status.device.online ? 'متصل' : 'غير متصل') : 'غير مرتبط'">—</x-ui.card.title>
                        <x-ui.card.action>
                            <x-ui.badge variant="outline" class="font-mono ltr" x-text="status.device?.code ?? '—'"></x-ui.badge>
                        </x-ui.card.action>
                    </x-ui.card.header>
                    <x-ui.card.footer class="flex-col items-start gap-1.5 text-sm">
                        <div class="line-clamp-1 flex items-center gap-2 font-medium">
                            <span class="size-2 rounded-full" :class="status.device?.online ? 'bg-success animate-breathe' : 'bg-muted-foreground/50'"></span>
                            <span x-text="status.device?.online ? 'يرسل مقاطع بانتظام' : 'لم يرسل خلال دقيقتين'"></span>
                        </div>
                        <div class="text-muted-foreground" x-text="status.device?.last_seen_at ? ('آخر إرسال ' + status.device.last_seen_relative) : 'لم يرسل أي بيانات بعد'"></div>
                    </x-ui.card.footer>
                </x-ui.card>
                <x-ui.card class="@container/card">
                    <x-ui.card.header>
                        <x-ui.card.description>نوبات آخر 7 أيام</x-ui.card.description>
                        <x-ui.card.title class="text-2xl font-semibold tabular-nums @[250px]/card:text-3xl" x-text="status.seizures_last_7_days">0</x-ui.card.title>
                        <x-ui.card.action>
                            <x-ui.badge variant="outline"><x-ui.icon name="activity" /> <span x-text="status.seizure_rule"></span></x-ui.badge>
                        </x-ui.card.action>
                    </x-ui.card.header>
                    <x-ui.card.footer class="flex-col items-start gap-1.5 text-sm">
                        <div class="line-clamp-1 font-medium" x-text="status.seizure_rule_sentence"></div>
                        <div class="text-muted-foreground">يُحفظ الحدث فقط، دون الصوت الخام</div>
                    </x-ui.card.footer>
                </x-ui.card>
                <x-ui.card class="@container/card">
                    <x-ui.card.header>
                        <x-ui.card.description>آخر نوبة</x-ui.card.description>
                        <x-ui.card.title class="text-2xl font-semibold tabular-nums @[250px]/card:text-3xl" x-text="status.latest_seizure?.date ?? 'لا يوجد'">—</x-ui.card.title>
                        <x-ui.card.action>
                            <x-ui.badge variant="outline" x-show="status.latest_seizure" x-text="status.latest_seizure ? Math.round(status.latest_seizure.confidence * 100) + '%' : ''"></x-ui.badge>
                        </x-ui.card.action>
                    </x-ui.card.header>
                    <x-ui.card.footer class="flex-col items-start gap-1.5 text-sm">
                        <div class="line-clamp-1 font-medium" x-text="status.latest_seizure ? ('الساعة ' + status.latest_seizure.time) : 'لم تُسجّل أي نوبة'"></div>
                        <div class="text-muted-foreground" x-text="status.latest_seizure?.relative ?? '—'"></div>
                    </x-ui.card.footer>
                </x-ui.card>
            </div>

            {{-- Device mock-up bound to the real unit --}}
            @if ($child->device)
                <div class="px-4 lg:px-6">
                    <x-ui.card>
                        <x-ui.card.header>
                            <x-ui.card.title>جهاز {{ $child->name }}</x-ui.card.title>
                            <x-ui.card.description>نموذج تفاعلي يعكس حالة وحدة الاستشعار الحقيقية المتصلة بهذا الحاسوب لحظيًا.</x-ui.card.description>
                        </x-ui.card.header>
                        <x-ui.card.content>
                            <x-device.mockup :device="$child->device" />
                        </x-ui.card.content>
                    </x-ui.card>
                </div>
            @else
                <div class="px-4 lg:px-6">
                    <x-ui.card class="items-center gap-4 py-10 text-center">
                        <x-ui.icon name="stethoscope" class="text-muted-foreground size-10" />
                        <div>
                            <p class="font-medium">لم يُربط جهاز بـ {{ $child->name }} بعد</p>
                            <p class="text-muted-foreground text-sm">أدخل رقم التعريف المطبوع على وحدة الاستشعار لبدء المراقبة.</p>
                        </div>
                        <x-ui.button :href="route('parent.device')"><x-ui.icon name="link" /> ربط الجهاز</x-ui.button>
                    </x-ui.card>
                </div>
            @endif
        @endif
    </div>
    <x-app.confirm-dialog />
</x-layouts.app>
