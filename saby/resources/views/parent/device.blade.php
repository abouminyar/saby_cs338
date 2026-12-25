<x-layouts.app heading="ربط الجهاز">
    <div class="grid gap-4 px-4 md:gap-6 lg:px-6 @4xl/main:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <div class="flex flex-col gap-4 md:gap-6">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">ربط جهاز بالطفل</h2>
                <p class="text-muted-foreground text-sm">اختر الطفل وأدخل رقم التعريف المطبوع على وحدة الاستشعار.</p>
            </div>

            @if (session('success'))
                <x-ui.alert variant="success" icon="circle-check">{{ session('success') }}</x-ui.alert>
            @endif

            @if ($children->isEmpty())
                <x-ui.alert variant="info" icon="info">لا يوجد طفل مسجّل في حسابك؛ لا يمكن ربط جهاز قبل تسجيل طفل. <a href="{{ route('parent.children.create') }}" class="font-medium underline underline-offset-4">إضافة طفل</a></x-ui.alert>
            @endif

            <x-ui.card>
                <x-ui.card.content>
                    <form method="POST" action="{{ route('parent.device.link') }}" class="grid gap-6" x-data="submitting" @submit="submit">
                        @csrf
                        <x-ui.field label="الطفل" name="child_id" required>
                            <x-ui.select name="child_id" required>
                                @foreach ($children as $child)
                                    <option value="{{ $child->id }}" @selected((int) old('child_id', $children->first()?->id) === $child->id)>
                                        {{ $child->name }}{{ $child->device ? ' — '.$child->device->device_code : '' }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>
                        <x-ui.field label="رقم تعريف الجهاز" name="device_code" required hint="مثال: DEV-1001 أو SABY-8C82B6">
                            <x-ui.input name="device_code" :value="old('device_code')" placeholder="DEV-1001" required maxlength="32"
                                        class="ltr text-start font-mono uppercase" autocomplete="off" spellcheck="false" />
                        </x-ui.field>
                        <x-ui.button type="submit" class="w-full" x-bind:disabled="loading || {{ $children->isEmpty() ? 'true' : 'false' }}" :disabled="$children->isEmpty()">
                            <x-ui.icon name="loader" class="animate-spin" x-show="loading" x-cloak />
                            <x-ui.icon name="link" x-show="!loading" /> ربط الجهاز
                        </x-ui.button>
                    </form>
                </x-ui.card.content>
            </x-ui.card>

            <x-ui.card class="gap-4">
                <x-ui.card.header>
                    <x-ui.card.title>الأجهزة المرتبطة</x-ui.card.title>
                </x-ui.card.header>
                <x-ui.card.content class="grid gap-3">
                    @forelse ($devices as $device)
                        <div class="flex items-center justify-between gap-3 rounded-lg border p-3">
                            <div class="flex items-center gap-3">
                                <span class="bg-muted flex size-9 items-center justify-center rounded-md"><x-ui.icon name="stethoscope" class="size-4" /></span>
                                <div>
                                    <p class="font-mono text-sm font-medium ltr text-start">{{ $device['code'] }}</p>
                                    <p class="text-muted-foreground text-xs">مرتبط بالطفل {{ $device['child'] }} · {{ $device['last_seen_at'] ? 'آخر إرسال '.$device['last_seen_relative'] : 'لم يرسل أي بيانات بعد' }}</p>
                                </div>
                            </div>
                            <x-ui.badge :variant="$device['online'] ? 'success' : 'outline'">
                                <x-ui.status-dot :tone="$device['online'] ? 'success' : 'muted'" /> {{ $device['online'] ? 'متصل' : 'غير متصل' }}
                            </x-ui.badge>
                        </div>
                    @empty
                        <p class="text-muted-foreground py-4 text-center text-sm">لا توجد أجهزة مرتبطة بعد.</p>
                    @endforelse
                </x-ui.card.content>
            </x-ui.card>
        </div>

        @php $preview = $children->pluck('device')->filter()->first(); @endphp
        <x-ui.card>
            <x-ui.card.header>
                <x-ui.card.title>وحدة الاستشعار</x-ui.card.title>
                <x-ui.card.description>ESP32-C3 مع ميكروفون INMP441 داخل سماعة طبية؛ تُرسل مقطعًا (≤ 5 ثوانٍ) كل 15 ثانية عبر Wi-Fi.</x-ui.card.description>
            </x-ui.card.header>
            <x-ui.card.content>
                @if ($preview)
                    <x-device.mockup :device="$preview" compact />
                @else
                    <div class="text-muted-foreground flex flex-col items-center gap-3 rounded-lg border border-dashed py-16 text-center text-sm">
                        <x-ui.icon name="stethoscope" class="size-10" />
                        بعد الربط يظهر هنا نموذج الجهاز بحالته الحية.
                    </div>
                @endif
            </x-ui.card.content>
        </x-ui.card>
    </div>
    <x-app.confirm-dialog />
</x-layouts.app>
