@props(['title' => null])
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <x-layouts.head :title="$title" />
</head>
<body class="bg-muted/40 min-h-svh">
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
        <div class="flex w-full max-w-md flex-col gap-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2 self-center font-semibold">
                <span class="bg-primary text-primary-foreground flex size-7 items-center justify-center rounded-md">
                    <x-ui.icon name="audio-waveform" class="size-4" />
                </span>
                SABY
            </a>
            {{ $slot }}
            <p class="text-muted-foreground px-6 text-center text-xs text-balance">
                نظام SABY لمراقبة تنفّس الرضيع أداة مساندة وليس تشخيصًا طبيًا.
            </p>
        </div>
    </div>
    <x-app.toaster />
</body>
</html>
