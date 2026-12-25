<x-layouts.app heading="إضافة طفل">
    <div class="flex max-w-xl flex-col gap-4 px-4 md:gap-6 lg:px-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">تسجيل طفل جديد</h2>
            <p class="text-muted-foreground text-sm">أدخل اسم الطفل وتاريخ ميلاده، ثم اربط به جهاز استشعار من صفحة «ربط الجهاز».</p>
        </div>

        <x-ui.card>
            <x-ui.card.content>
                <form method="POST" action="{{ route('parent.children.store') }}" class="grid gap-6" x-data="submitting" @submit="submit">
                    @csrf
                    <x-ui.field label="اسم الطفل" name="child_name" required>
                        <x-ui.input name="child_name" :value="old('child_name')" placeholder="اسم الطفل" required maxlength="100" />
                    </x-ui.field>
                    <x-ui.field label="تاريخ الميلاد" name="child_birth_date" required>
                        <x-ui.input name="child_birth_date" type="date" :value="old('child_birth_date')" max="{{ now()->toDateString() }}" required />
                    </x-ui.field>
                    <x-ui.button type="submit" class="w-full" x-bind:disabled="loading">
                        <x-ui.icon name="loader" class="animate-spin" x-show="loading" x-cloak />
                        <x-ui.icon name="circle-plus" x-show="!loading" /> تسجيل الطفل
                    </x-ui.button>
                </form>
            </x-ui.card.content>
        </x-ui.card>
    </div>
</x-layouts.app>
