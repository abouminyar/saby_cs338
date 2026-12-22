<?php

declare(strict_types=1);

namespace App\Support;

/**
 * User-facing messages about the Mac bridge (mvp_app.py), kept in one place so
 * every endpoint words the same situation the same way (Test Cases TC-15,
 * TC-16 and TC-18 quote these texts).
 */
final class BridgeMessages
{
    public const UNREACHABLE = 'خدمة الجهاز على الحاسوب غير مشغّلة (mvp_app.py على المنفذ 8080).';

    public const NO_DEVICE_ATTACHED = 'لا يوجد جهاز متصل بهذا الحاسوب حاليًا. شغّل وحدة الاستشعار أو وصّلها عبر USB.';

    public const TEST_FAILED = 'تعذّر بدء التسجيل. حاول مرة أخرى.';

    public const TEST_STOPPED = 'تم إيقاف التسجيل.';

    public const STOP_FAILED = 'تعذّر إيقاف التسجيل لأن خدمة الجهاز على الحاسوب لم تستجب.';

    public const WIFI_FAILED = 'تعذّر حفظ الشبكة على الجهاز.';

    public const MONITORING_FAILED = 'تعذّر تغيير حالة المراقبة.';

    public static function otherDeviceAttached(string $attached, string $requested): string
    {
        return "الجهاز المتصل بهذا الحاسوب هو {$attached} وليس {$requested}.";
    }

    public static function usbRequired(string $deviceCode): string
    {
        return "وصّل {$deviceCode} بهذا الحاسوب عبر USB أولًا.";
    }
}
