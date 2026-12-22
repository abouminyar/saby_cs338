<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\BridgeMessages;
use PHPUnit\Framework\TestCase;

/** The exact wording expected by the test-case document (TC-15, TC-16, TC-17). */
final class BridgeMessagesTest extends TestCase
{
    public function test_messages_match_the_specification(): void
    {
        $this->assertSame('خدمة الجهاز على الحاسوب غير مشغّلة (mvp_app.py على المنفذ 8080).', BridgeMessages::UNREACHABLE);
        $this->assertSame('وصّل SABY-8C82B6 بهذا الحاسوب عبر USB أولًا.', BridgeMessages::usbRequired('SABY-8C82B6'));
        $this->assertSame('الجهاز المتصل بهذا الحاسوب هو SABY-8C82B6 وليس DEV-1002.', BridgeMessages::otherDeviceAttached('SABY-8C82B6', 'DEV-1002'));
    }
}
