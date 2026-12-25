<x-layouts.guest title="إنشاء حساب">
    <x-ui.card>
        <x-ui.card.header>
            <x-ui.card.title class="text-xl">إنشاء حساب جديد</x-ui.card.title>
            <x-ui.card.description>سجّل بياناتك وبيانات طفلك للبدء. جميع الحقول مطلوبة.</x-ui.card.description>
        </x-ui.card.header>
        <x-ui.card.content>
            <form method="POST" action="{{ route('register.store') }}" class="grid gap-6" x-data="submitting" @submit="submit">
                @csrf
                <fieldset class="grid gap-4">
                    <legend class="mb-3 flex items-center gap-2 text-sm font-semibold"><x-ui.icon name="users" class="size-4" /> بيانات ولي الأمر</legend>
                    <x-ui.field label="الاسم" name="name" required>
                        <x-ui.input name="name" :value="old('name')" placeholder="الاسم الكامل" autocomplete="name" required />
                    </x-ui.field>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field label="البريد الإلكتروني" name="email" required>
                            <x-ui.input name="email" type="email" :value="old('email')" placeholder="name@example.com" autocomplete="email" required class="ltr text-start" />
                        </x-ui.field>
                        <x-ui.field label="كلمة المرور" name="password" required hint="8 أحرف على الأقل">
                            <x-ui.input name="password" type="password" autocomplete="new-password" required minlength="8" class="ltr" />
                        </x-ui.field>
                    </div>
                </fieldset>
                <x-ui.separator />
                <fieldset class="grid gap-4">
                    <legend class="mb-3 flex items-center gap-2 text-sm font-semibold"><x-ui.icon name="baby" class="size-4" /> بيانات الطفل</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field label="اسم الطفل" name="child_name" required>
                            <x-ui.input name="child_name" :value="old('child_name')" placeholder="اسم الطفل" required />
                        </x-ui.field>
                        <x-ui.field label="تاريخ الميلاد" name="child_birth_date" required>
                            <x-ui.input name="child_birth_date" type="date" :value="old('child_birth_date')" max="{{ now()->toDateString() }}" required />
                        </x-ui.field>
                    </div>
                </fieldset>
                <x-ui.button type="submit" class="w-full" x-bind:disabled="loading">
                    <x-ui.icon name="loader" class="animate-spin" x-show="loading" x-cloak />
                    إنشاء الحساب
                </x-ui.button>
            </form>
            <div class="mt-6 text-center text-sm">
                لديك حساب بالفعل؟ <a href="{{ route('login') }}" class="underline underline-offset-4">تسجيل الدخول</a>
            </div>
        </x-ui.card.content>
    </x-ui.card>
</x-layouts.guest>
