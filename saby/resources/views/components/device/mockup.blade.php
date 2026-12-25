{{--
    Interactive, high-fidelity mock-up of the SABY sensor unit:
    ESP32-C3 SuperMini + INMP441 (I²S: SCK=GPIO4, WS=GPIO3, SD=GPIO1, as in the firmware)
    mounted on a stethoscope chest-piece. Every visual state is bound to the
    live telemetry of the real device attached to this Mac (deviceMockup in app.js).
--}}
@props(['device', 'compact' => false])
@php
    // INMP441 top-row pins drawn left->right: 0 SD, 1 SCK, 2 WS, 3 L/R, 4 GND, 5 VDD
    $wires = [
        ['pin' => 'GPIO4', 'label' => 'SCK', 'color' => '#eab308', 'from' => 206.5, 'to' => 1],
        ['pin' => 'GPIO3', 'label' => 'WS',  'color' => '#22c55e', 'from' => 216.5, 'to' => 2],
        ['pin' => 'GPIO1', 'label' => 'SD',  'color' => '#3b82f6', 'from' => 226.5, 'to' => 0],
        ['pin' => '3V3',   'label' => 'VDD', 'color' => '#ef4444', 'from' => 236.5, 'to' => 5],
        ['pin' => 'GND',   'label' => 'GND', 'color' => '#a1a1aa', 'from' => 246.5, 'to' => 4],
    ];
@endphp
<div x-data="deviceMockup({
        url: @js(route('live.device', $device)),
        testUrl: @js(route('live.device.test', $device)),
        stopUrl: @js(route('live.device.stop', $device)),
        wifiUrl: @js(route('live.device.wifi', $device)),
        monitoringUrl: @js(route('live.device.monitoring', $device)),
        interval: @js((int) config('saby.poll_interval_ms')),
     })" {{ $attributes->class('grid gap-6 '.($compact ? '' : '@3xl/main:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]')) }}>

    {{-- ===================== Visual ===================== --}}
    <div class="relative flex flex-col items-center justify-center overflow-hidden rounded-xl border bg-gradient-to-b from-muted/60 to-background p-4">
        <div class="absolute start-3 top-3 flex items-center gap-2">
            <x-ui.badge variant="outline" class="font-mono ltr">{{ $device->device_code }}</x-ui.badge>
            <x-ui.badge x-cloak x-show="connection.key === 'wifi'" variant="success"><x-ui.icon name="wifi" /> Wi-Fi</x-ui.badge>
            <x-ui.badge x-cloak x-show="connection.key === 'usb'" variant="secondary"><x-ui.icon name="usb" /> USB</x-ui.badge>
        </div>
        <div class="absolute end-3 top-3 flex items-center gap-1">
            <x-ui.button variant="ghost" size="icon-sm" x-on:click="xray = !xray" x-bind:class="xray && 'bg-accent'" title="عرض داخلي (X-Ray)">
                <x-ui.icon name="cpu" />
                <span class="sr-only">عرض داخلي</span>
            </x-ui.button>
            <x-ui.button variant="ghost" size="icon-sm" x-on:click="labels = !labels" x-bind:class="labels && 'bg-accent'" title="إظهار التسميات">
                <x-ui.icon name="file-text" />
                <span class="sr-only">التسميات</span>
            </x-ui.button>
        </div>

        <svg viewBox="0 0 480 486" class="mt-8 w-full max-w-[420px] select-none" role="img"
             x-bind:aria-label="'نموذج الجهاز — ' + connection.text" direction="ltr">
            <defs>
                <linearGradient id="dm-chrome" x1="0" x2="1" y1="0" y2="1">
                    <stop offset="0" stop-color="#f4f4f5"/><stop offset=".35" stop-color="#a1a1aa"/>
                    <stop offset=".55" stop-color="#e4e4e7"/><stop offset="1" stop-color="#71717a"/>
                </linearGradient>
                <linearGradient id="dm-chrome-h" x1="0" x2="1">
                    <stop offset="0" stop-color="#71717a"/><stop offset=".3" stop-color="#e4e4e7"/>
                    <stop offset=".6" stop-color="#a1a1aa"/><stop offset="1" stop-color="#52525b"/>
                </linearGradient>
                <radialGradient id="dm-diaphragm" cx=".42" cy=".38" r=".75">
                    <stop offset="0" stop-color="#fafafa"/><stop offset=".6" stop-color="#e4e4e7"/><stop offset="1" stop-color="#a1a1aa"/>
                </radialGradient>
                <linearGradient id="dm-shell" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0" stop-color="#3f3f46"/><stop offset="1" stop-color="#18181b"/>
                </linearGradient>
                <linearGradient id="dm-shell-gloss" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0" stop-color="#fff" stop-opacity=".22"/><stop offset=".45" stop-color="#fff" stop-opacity="0"/>
                </linearGradient>
                <linearGradient id="dm-pcb" x1="0" x2="1" y1="0" y2="1">
                    <stop offset="0" stop-color="#1e3a8a"/><stop offset="1" stop-color="#172554"/>
                </linearGradient>
                <linearGradient id="dm-tube" x1="0" x2="1">
                    <stop offset="0" stop-color="#18181b"/><stop offset=".45" stop-color="#52525b"/><stop offset="1" stop-color="#18181b"/>
                </linearGradient>
                <filter id="dm-glow" x="-200%" y="-200%" width="500%" height="500%"><feGaussianBlur stdDeviation="4"/></filter>
                <filter id="dm-soft" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="10"/></filter>
                <filter id="dm-shadow" x="-30%" y="-30%" width="160%" height="160%"><feDropShadow dx="0" dy="8" stdDeviation="10" flood-opacity=".25"/></filter>
                <clipPath id="dm-diaphragm-clip"><circle cx="240" cy="340" r="104"/></clipPath>
            </defs>

            <g x-bind:class="powered ? '' : 'grayscale opacity-70'" class="transition-all duration-500">
                {{-- Floor shadow --}}
                <ellipse cx="240" cy="470" rx="130" ry="10" fill="#000" opacity=".12" filter="url(#dm-soft)"/>

                {{-- Stethoscope tubing --}}
                <path d="M240 -12 C 240 18, 240 38, 240 66" stroke="url(#dm-tube)" stroke-width="18" stroke-linecap="round" fill="none"/>
                <path d="M236 -12 C 236 18, 236 38, 236 64" stroke="#fff" stroke-opacity=".12" stroke-width="2" fill="none"/>

                {{-- USB-C cable (only while the unit is plugged into this Mac) --}}
                <g x-cloak x-show="live?.usb" x-transition.opacity.duration.400ms>
                    <path d="M150 113 C 112 113, 96 126, 82 160 S 44 236, 14 262" stroke="#27272a" stroke-width="10" stroke-linecap="round" fill="none"/>
                    <path d="M150 111 C 112 111, 96 124, 82 158 S 44 234, 14 260" stroke="#fff" stroke-opacity=".15" stroke-width="2" fill="none"/>
                    <rect x="140" y="104" width="22" height="18" rx="4" fill="url(#dm-chrome-h)" stroke="#52525b" stroke-width=".6"/>
                    <rect x="128" y="102" width="16" height="22" rx="5" fill="#27272a"/>
                </g>

                {{-- Chest-piece stem --}}
                <rect x="224" y="160" width="32" height="64" rx="6" fill="url(#dm-chrome-h)" stroke="#52525b" stroke-width=".6"/>
                <rect x="224" y="176" width="32" height="3" fill="#52525b" opacity=".45"/>
                <rect x="224" y="204" width="32" height="3" fill="#52525b" opacity=".45"/>

                {{-- Chest-piece ring + diaphragm --}}
                <g filter="url(#dm-shadow)">
                    <circle cx="240" cy="340" r="120" fill="url(#dm-chrome)" stroke="#52525b" stroke-width=".8"/>
                </g>
                <circle cx="240" cy="340" r="112" fill="none" stroke="#3f3f46" stroke-opacity=".35" stroke-width="1.2"/>

                {{-- Live state glow behind the diaphragm --}}
                <circle cx="240" cy="340" r="106" x-bind:fill="glowColor" opacity=".55" filter="url(#dm-soft)" class="transition-all duration-700"/>

                <g clip-path="url(#dm-diaphragm-clip)">
                    <circle cx="240" cy="340" r="104" fill="url(#dm-diaphragm)" x-bind:opacity="xray ? .22 : 1" class="transition-opacity duration-500"/>
                    <g x-bind:opacity="xray ? 0 : .18" class="transition-opacity duration-500" fill="none" stroke="#3f3f46">
                        <circle cx="240" cy="340" r="84"/><circle cx="240" cy="340" r="62"/><circle cx="240" cy="340" r="40"/>
                    </g>

                    {{-- INMP441 breakout (visible in X-ray) --}}
                    <g x-bind:opacity="xray ? 1 : 0" class="transition-opacity duration-500">
                        <rect x="214" y="314" width="52" height="52" rx="7" fill="#4c1d95" stroke="#a78bfa" stroke-width=".8"/>
                        @for ($i = 0; $i < 6; $i++)<circle cx="{{ 221 + $i * 7.6 }}" cy="321" r="2.1" fill="#facc15"/>@endfor
                        <rect x="230" y="333" width="20" height="16" rx="2" fill="#a1a1aa" stroke="#e4e4e7" stroke-width=".6"/>
                        <circle cx="240" cy="341" r="3.2" fill="#18181b"/>
                        <text x="240" y="361" text-anchor="middle" font-size="7" font-family="Geist Mono, monospace" fill="#ddd6fe">INMP441</text>
                    </g>
                </g>

                {{-- Acoustic ripples while the device is streaming / recording --}}
                <g x-show="live?.streaming || live?.recording" fill="none" x-bind:stroke="live?.recording ? 'var(--color-destructive)' : 'var(--color-info)'" stroke-width="1.5">
                    <circle cx="240" cy="340" r="104" class="animate-ring-pulse [transform-box:fill-box] origin-center"/>
                    <circle cx="240" cy="340" r="104" class="animate-ring-pulse [transform-box:fill-box] origin-center [animation-delay:.55s]"/>
                    <circle cx="240" cy="340" r="104" class="animate-ring-pulse [transform-box:fill-box] origin-center [animation-delay:1.1s]"/>
                </g>

                {{-- 5-second recording progress ring --}}
                <circle cx="240" cy="340" r="128" fill="none" stroke="var(--color-border)" stroke-width="4" x-show="live?.recording"/>
                <circle cx="240" cy="340" r="128" fill="none" stroke="var(--color-destructive)" stroke-width="4" stroke-linecap="round"
                        transform="rotate(-90 240 340)" stroke-dasharray="804.25"
                        x-bind:stroke-dashoffset="804.25 * (1 - (live?.progress || 0) / 100)" x-show="live?.recording"
                        class="transition-[stroke-dashoffset] duration-700 ease-linear"/>

                {{-- I²S + power wiring ESP32-C3 -> INMP441 (X-ray) --}}
                <g x-bind:opacity="xray ? 1 : 0" class="transition-opacity duration-500" fill="none" stroke-width="1.8" stroke-linecap="round">
                    @foreach ($wires as $i => $wire)
                        @php $mx = 232 + $i * 4; $px = 221 + $wire['to'] * 7.6; @endphp
                        <path d="M{{ $wire['from'] }} 146 C {{ $wire['from'] }} 170, {{ $mx }} 170, {{ $mx }} 190 L {{ $mx }} 300 C {{ $mx }} 310, {{ $px }} 310, {{ $px }} 321"
                              stroke="{{ $wire['color'] }}" stroke-dasharray="6 4" x-bind:style="(live?.streaming || live?.recording) ? 'animation: dash 1s linear infinite' : ''"/>
                    @endforeach
                </g>

                {{-- Electronics pod: ESP32-C3 SuperMini --}}
                <g filter="url(#dm-shadow)">
                    <rect x="162" y="62" width="156" height="102" rx="24" fill="url(#dm-shell)"/>
                </g>
                <g>
                    <rect x="180" y="79" width="112" height="68" rx="4" fill="url(#dm-pcb)" stroke="#3b82f6" stroke-opacity=".5" stroke-width=".6"/>
                    {{-- castellated pads --}}
                    @for ($i = 0; $i < 8; $i++)
                        <rect x="{{ 194 + $i * 10 }}" y="79" width="5" height="5" rx="1" fill="#d4a017"/>
                        <rect x="{{ 194 + $i * 10 }}" y="142" width="5" height="5" rx="1" fill="#d4a017"/>
                    @endfor
                    {{-- USB-C receptacle --}}
                    <rect x="172" y="103" width="18" height="20" rx="4" fill="url(#dm-chrome-h)" stroke="#52525b" stroke-width=".6"/>
                    <rect x="175" y="108" width="10" height="10" rx="3" fill="#27272a"/>
                    {{-- ESP32-C3 QFN + crystal --}}
                    <rect x="222" y="99" width="28" height="28" rx="2" fill="#18181b" stroke="#52525b" stroke-width=".6"/>
                    <circle cx="226" cy="103" r="1.2" fill="#71717a"/>
                    <text x="236" y="115" text-anchor="middle" font-size="5.2" font-family="Geist Mono, monospace" fill="#a1a1aa">ESP32</text>
                    <text x="236" y="122" text-anchor="middle" font-size="5.2" font-family="Geist Mono, monospace" fill="#a1a1aa">-C3</text>
                    <rect x="256" y="104" width="11" height="6" rx="1" fill="url(#dm-chrome-h)"/>
                    {{-- ceramic chip antenna --}}
                    <rect x="274" y="88" width="10" height="50" rx="1.5" fill="#e7e5e4" stroke="#a8a29e" stroke-width=".5"/>
                    <path d="M276 92 h6 v6 h-6 v6 h6 v6 h-6 v6 h6 v6 h-6 v6 h6" stroke="#d6d3d1" stroke-width="1" fill="none"/>
                    {{-- BOOT / RST buttons --}}
                    <rect x="203" y="86" width="9" height="9" rx="1.5" fill="url(#dm-chrome-h)"/><circle cx="207.5" cy="90.5" r="2.4" fill="#27272a"/>
                    <rect x="203" y="131" width="9" height="9" rx="1.5" fill="url(#dm-chrome-h)"/><circle cx="207.5" cy="135.5" r="2.4" fill="#27272a"/>
                    {{-- LEDs --}}
                    <circle cx="195" cy="92" r="2.6" x-bind:fill="powered ? '#ef4444' : '#450a0a'"/>
                    <circle cx="195" cy="135" r="2.6" x-bind:fill="statusLed.on ? '#60a5fa' : '#172554'" x-bind:class="statusLed.blink && 'animate-blink'"/>
                </g>
                {{-- smoked acrylic shell over the board --}}
                <rect x="162" y="62" width="156" height="102" rx="24" fill="url(#dm-shell)" x-bind:opacity="xray ? .12 : .82" class="transition-opacity duration-500"/>
                <rect x="166" y="65" width="148" height="44" rx="20" fill="url(#dm-shell-gloss)"/>
                <rect x="158" y="101" width="8" height="24" rx="2" fill="#09090b"/>
                {{-- LED light leaking through the shell --}}
                <circle cx="195" cy="92" r="7" fill="#ef4444" x-show="powered" filter="url(#dm-glow)" opacity=".9"/>
                <circle cx="195" cy="135" r="8" fill="#3b82f6" x-show="statusLed.on" filter="url(#dm-glow)" x-bind:class="statusLed.blink && 'animate-blink'"/>
                <text x="296" y="152" text-anchor="end" font-size="8" font-weight="600" letter-spacing="1.5" font-family="Geist Mono, monospace" fill="#fafafa" x-bind:opacity="xray ? 0 : .55">SABY</text>

                {{-- Wi-Fi signal --}}
                <g transform="translate(330 74)" fill="none" stroke-linecap="round" stroke-width="3"
                   x-bind:stroke="live?.streaming ? 'var(--color-success)' : 'var(--color-muted-foreground)'"
                   x-bind:opacity="live?.streaming ? 1 : .25" class="transition-all duration-500">
                    <circle cx="0" cy="0" r="2.2" x-bind:fill="live?.streaming ? 'var(--color-success)' : 'var(--color-muted-foreground)'" stroke="none"/>
                    <path d="M-6.4 -6.4 A9 9 0 0 1 6.4 -6.4" x-bind:class="live?.streaming && 'animate-breathe'"/>
                    <path d="M-11.3 -11.3 A16 16 0 0 1 11.3 -11.3" x-bind:class="live?.streaming && 'animate-breathe [animation-delay:.3s]'"/>
                    <path d="M-16.3 -16.3 A23 23 0 0 1 16.3 -16.3" x-bind:class="live?.streaming && 'animate-breathe [animation-delay:.6s]'"/>
                </g>

                {{-- Analysis verdict on the diaphragm --}}
                <g x-show="!xray && verdict" x-transition.opacity>
                    <rect x="190" y="388" width="100" height="26" rx="13" x-bind:fill="verdict?.abnormal ? 'var(--color-destructive)' : 'var(--color-success)'" opacity=".92"/>
                    <text x="240" y="405" text-anchor="middle" font-size="12" font-weight="600" fill="#fff" x-text="verdict ? (verdict.label + ' · ' + Math.round(verdict.confidence * 100) + '%') : ''" direction="rtl"></text>
                </g>
            </g>

            {{-- Callouts --}}
            <g x-show="labels" x-transition.opacity font-size="11" fill="var(--color-muted-foreground)" stroke="var(--color-muted-foreground)" stroke-width=".8">
                <path d="M292 113 H 364" fill="none" stroke-dasharray="2 2"/><circle cx="292" cy="113" r="2" stroke="none" fill="var(--color-foreground)"/>
                <text x="368" y="110" stroke="none" font-family="Geist Mono, monospace" fill="var(--color-foreground)">ESP32-C3</text>
                <text x="368" y="123" stroke="none" font-size="9">SuperMini · Wi-Fi</text>

                <path d="M266 330 L 372 268" fill="none" stroke-dasharray="2 2"/><circle cx="266" cy="330" r="2" stroke="none" fill="var(--color-foreground)"/>
                <text x="376" y="266" stroke="none" font-family="Geist Mono, monospace" fill="var(--color-foreground)">INMP441</text>
                <text x="376" y="279" stroke="none" font-size="9">I²S · 16 kHz</text>

                <path d="M195 135 L 110 166" fill="none" stroke-dasharray="2 2"/><circle cx="195" cy="135" r="2" stroke="none" fill="var(--color-foreground)"/>
                <text x="106" y="164" stroke="none" text-anchor="end" fill="var(--color-foreground)" direction="rtl">LED الحالة</text>
                <text x="106" y="177" stroke="none" text-anchor="end" font-size="9" direction="rtl" x-text="statusLed.text"></text>

                <path d="M172 104 L 110 62" fill="none" stroke-dasharray="2 2"/><circle cx="172" cy="104" r="2" stroke="none" fill="var(--color-foreground)"/>
                <text x="106" y="60" stroke="none" text-anchor="end" font-family="Geist Mono, monospace" fill="var(--color-foreground)">USB-C</text>
                <text x="106" y="73" stroke="none" text-anchor="end" font-size="9" direction="rtl" x-text="live?.usb ? 'موصول بالحاسوب' : 'غير موصول'"></text>

                <path d="M150 410 L 104 440" fill="none" stroke-dasharray="2 2"/><circle cx="150" cy="410" r="2" stroke="none" fill="var(--color-foreground)"/>
                <text x="100" y="444" stroke="none" text-anchor="end" fill="var(--color-foreground)" direction="rtl">غشاء السماعة</text>
                <text x="100" y="457" stroke="none" text-anchor="end" font-size="9" direction="rtl">ملاصق لصدر الطفل</text>

                <g x-show="xray" stroke="none" font-size="8.5" font-family="Geist Mono, monospace">
                    @foreach ($wires as $i => $wire)
                        <rect x="376" y="{{ 300 + $i * 14 }}" width="8" height="3" rx="1.5" fill="{{ $wire['color'] }}"/>
                        <text x="388" y="{{ 304 + $i * 14 }}" fill="var(--color-muted-foreground)">{{ $wire['pin'] }} → {{ $wire['label'] }}</text>
                    @endforeach
                </g>
            </g>
        </svg>

        <p class="text-muted-foreground mt-1 text-center text-xs" x-text="connection.hint"></p>
    </div>

    {{-- ===================== Live panel ===================== --}}
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="relative flex size-10 items-center justify-center rounded-full border" x-bind:class="connection.ring">
                    <x-ui.icon name="stethoscope" class="size-5" />
                    <span class="absolute -end-0.5 -bottom-0.5 size-3 rounded-full border-2 border-background" x-bind:class="connection.dot"></span>
                </span>
                <div>
                    <p class="font-semibold leading-tight" x-text="connection.text">—</p>
                    <p class="text-muted-foreground text-xs">
                        @if ($device->child)
                            مرتبط بالطفل {{ $device->child->name }}
                        @else
                            غير مرتبط بطفل
                        @endif
                        · <span x-text="'آخر إرسال للخادم ' + (data?.device.last_seen_relative || 'لم يرسل بعد')"></span>
                    </p>
                </div>
            </div>
            <x-ui.badge variant="outline" class="gap-1.5">
                <span class="size-1.5 rounded-full" x-bind:class="fetchError ? 'bg-destructive' : 'bg-success animate-breathe'"></span>
                <span x-text="fetchError ? 'انقطع التحديث' : 'تحديث مباشر'"></span>
            </x-ui.badge>
        </div>

        <template x-if="data && !data.bridge.reachable">
            <x-ui.alert variant="destructive" icon="server" title="خدمة الجهاز على الحاسوب غير مشغّلة">
                <p>شغّل جسر الجهاز (استقبال UDP/USB + نموذج CNN14) من مجلد المشروع:</p>
                <code class="bg-muted text-foreground mt-1 block w-full overflow-x-auto rounded-md px-2 py-1.5 font-mono text-xs ltr">python3 mvp_app.py --saby-url {{ config('app.url') }}</code>
            </x-ui.alert>
        </template>
        <template x-if="data && data.bridge.reachable && !live">
            <x-ui.alert icon="info" variant="info" title="جهاز آخر متصل بهذا الحاسوب">
                <p>الجسر يعمل لكن الجهاز المتصل حاليًا هو <span class="font-mono font-medium ltr" x-text="data.bridge.attached_code || 'لا يوجد'"></span>. ستظهر البيانات الحية هنا عند توصيل {{ $device->device_code }}.</p>
            </x-ui.alert>
        </template>

        <dl class="grid grid-cols-2 gap-3 @xl/main:grid-cols-3">
            @foreach ([
                ['IP عبر Wi-Fi', "live?.ip || '—'", 'wifi', true],
                ['منفذ USB', "live?.usb_port ? live.usb_port.replace('/dev/', '') : '—'", 'usb', true],
                ['الحزم المستلمة', "live ? live.packets.toLocaleString('ar') : '—'", 'radio', false],
                ['الحزم المفقودة', "live ? live.lost.toLocaleString('ar') + ' (' + (live.loss_ratio * 100).toFixed(1) + '%)' : '—'", 'activity', false],
                ['نموذج التصنيف', "data?.bridge.model || '—'", 'cpu', true],
                ['معدل العينة', "'16 kHz · 5 s'", 'mic', true],
            ] as [$label, $expr, $icon, $mono])
                <div class="bg-card rounded-lg border p-3">
                    <dt class="text-muted-foreground flex items-center gap-1.5 text-xs"><x-ui.icon :name="$icon" class="size-3.5" /> {{ $label }}</dt>
                    <dd class="mt-1 truncate text-sm font-medium tabular-nums {{ $mono ? 'font-mono ltr text-end' : '' }}" x-text="{{ $expr }}">—</dd>
                </div>
            @endforeach
        </dl>

        {{-- Last CNN analysis --}}
        <div class="bg-card rounded-lg border p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-medium">آخر تحليل CNN14 من الجهاز</p>
                <x-ui.badge x-show="verdict" x-bind:class="verdict?.abnormal ? '!bg-destructive/10 !text-destructive !border-destructive/25' : '!bg-success/10 !text-success !border-success/25'" variant="outline">
                    <span x-text="verdict?.label"></span>
                </x-ui.badge>
            </div>
            <div class="mt-4 grid gap-2">
                <template x-for="row in [['normal', 'طبيعي', 'bg-success'], ['abnormal', 'غير طبيعي', 'bg-destructive'], ['noise', 'ضجيج', 'bg-muted-foreground']]" :key="row[0]">
                    <div class="grid grid-cols-[5.5rem_1fr_3rem] items-center gap-2 text-[11px] tabular-nums">
                        <span class="text-muted-foreground" x-text="row[1]"></span>
                        <div class="relative h-2 rounded-full bg-muted">
                            <div class="absolute inset-y-0 start-0 rounded-full transition-all duration-700" x-bind:class="row[2]"
                                 x-bind:style="`width: ${Math.round((verdict?.probabilities?.[row[0]] ?? 0) * 100)}%`"></div>
                        </div>
                        <span class="text-end" x-text="verdict?.probabilities ? Math.round(verdict.probabilities[row[0]] * 100) + '%' : '—'"></span>
                    </div>
                </template>
                <p class="text-muted-foreground mt-1 text-[11px]"
                   x-text="!verdict ? 'لا يوجد تحليل بعد' : (verdict.probabilities ? ('الثقة ' + Math.round(verdict.confidence * 100) + '% · ' + verdict.detail) : 'المقطع منخفض جدًا أو مشوّه، فصُنّف طبيعيًا')"></p>
            </div>
        </div>

        {{-- Home Wi-Fi over USB (firmware v3) --}}
        <div class="bg-card flex flex-col gap-3 rounded-lg border p-4" x-show="live?.usb" x-cloak>
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-sm font-medium">ربط الجهاز بشبكة Wi-Fi</p>
                    <p class="text-muted-foreground text-xs">يُرسل اسم الشبكة وكلمتها للجهاز عبر USB مباشرة؛ لا يحفظها SABY. يجب أن تكون الشبكة بتردد 2.4 GHz وأن تكون نفس شبكة هذا الحاسوب.</p>
                </div>
                <x-ui.icon name="wifi" class="text-muted-foreground size-4" />
            </div>
            <form class="grid gap-2 sm:grid-cols-[1fr_1fr_auto]" @submit.prevent="saveWifi()">
                <x-ui.input x-model="wifi.ssid" placeholder="اسم الشبكة (SSID)" required maxlength="32" autocomplete="off" class="ltr text-start" />
                <x-ui.input x-model="wifi.password" type="password" placeholder="كلمة مرور الشبكة" maxlength="63" autocomplete="off" class="ltr" />
                <x-ui.button type="submit" x-bind:disabled="wifi.saving || !wifi.ssid">
                    <x-ui.icon name="loader" class="animate-spin" x-show="wifi.saving" />
                    حفظ واتصال
                </x-ui.button>
            </form>
        </div>

        {{-- Test controls --}}
        <div class="bg-card flex flex-col gap-3 rounded-lg border p-4">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium">اختبار الالتقاط من الجهاز الحقيقي</p>
                <span class="text-muted-foreground text-xs tabular-nums" x-show="live?.recording" x-text="(live?.progress || 0) + '%'"></span>
            </div>
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                <div class="bg-destructive h-full transition-all duration-700 ease-linear" x-bind:style="`width: ${live?.recording ? (live.progress || 4) : 0}%`"></div>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button x-on:click="startTest()" x-bind:disabled="busy || !live || live.recording">
                    <x-ui.icon name="loader" class="animate-spin" x-show="busy" />
                    <x-ui.icon name="play" x-show="!busy" />
                    <span>تسجيل 5 ثوانٍ وتصنيفها</span>
                </x-ui.button>
                <x-ui.button variant="outline" x-on:click="stopTest()" x-bind:disabled="!live?.recording">
                    <x-ui.icon name="square" /> إيقاف
                </x-ui.button>
                <x-ui.button variant="ghost" class="ms-auto" x-on:click="toggleMonitoring()" x-bind:disabled="!live">
                    <x-ui.icon name="activity" />
                    <span x-text="live?.monitoring ? 'إيقاف المراقبة التلقائية' : 'تشغيل المراقبة التلقائية'">المراقبة التلقائية</span>
                </x-ui.button>
            </div>
            <p class="text-muted-foreground text-xs" x-text="message">يُلتقط الصوت من ميكروفون INMP441 عبر USB أو Wi-Fi ثم يُصنَّف بنموذج CNN14 على هذا الحاسوب.</p>
        </div>
    </div>
</div>
