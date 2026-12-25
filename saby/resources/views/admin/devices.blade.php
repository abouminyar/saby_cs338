<x-layouts.app heading="الأجهزة وحالة الاتصال">
    <div class="flex flex-col gap-4 px-4 lg:px-6"
         x-data="devicesTable({ url: @js(route('live.admin.devices')), devices: @js($devices), interval: 5000, attachedCode: @js($attachedCode) })">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">وحدات الاستشعار</h2>
            <p class="text-muted-foreground text-sm">تُقارَن آخر مرة أرسل فيها كل جهاز بالوقت الحالي لتحديد حالة الاتصال.</p>
        </div>
        @include('admin.partials.devices-table')
    </div>
</x-layouts.app>
