<x-layouts.guest title="تسجيل الدخول">
    <x-ui.card>
        <x-ui.card.header class="text-center">
            <x-ui.card.title class="text-xl">مرحبًا بعودتك</x-ui.card.title>
            <x-ui.card.description>سجّل الدخول لمتابعة حالة طفلك لحظيًا</x-ui.card.description>
        </x-ui.card.header>
        <x-ui.card.content>
            @if ($errors->any())
                <x-ui.alert variant="destructive" icon="triangle-alert" class="mb-6" id="email-error">
                    {{ $errors->first() }}
                </x-ui.alert>
            @endif
            <form method="POST" action="{{ route('login.store') }}" class="grid gap-6" x-data="submitting" @submit="submit">
                @csrf
                <x-ui.field label="البريد الإلكتروني" name="email" required :show-error="false">
                    <x-ui.input name="email" type="email" autocomplete="email" placeholder="name@example.com" :value="old('email')" required autofocus class="ltr text-start" />
                </x-ui.field>
                <div class="grid gap-2" x-data="{ show: false }">
                    <x-ui.label for="password" required>كلمة المرور</x-ui.label>
                    <div class="relative">
                        <x-ui.input name="password" x-bind:type="show ? 'text' : 'password'" type="password" autocomplete="current-password" required class="ltr pe-16" :invalid="false" />
                        <button type="button" class="text-muted-foreground hover:text-foreground absolute end-2 top-1/2 -translate-y-1/2 text-xs" @click="show = !show" x-text="show ? 'إخفاء' : 'إظهار'">إظهار</button>
                    </div>
                </div>
                <x-ui.button type="submit" class="w-full" x-bind:disabled="loading">
                    <x-ui.icon name="loader" class="animate-spin" x-show="loading" x-cloak />
                    دخول
                </x-ui.button>
            </form>
            <div class="mt-6 text-center text-sm">
                ليس لديك حساب؟
                <a href="{{ route('register') }}" class="underline underline-offset-4">إنشاء حساب جديد</a>
            </div>
        </x-ui.card.content>
    </x-ui.card>
</x-layouts.guest>
