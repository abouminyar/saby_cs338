<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\WifiCredentialsData;
use App\Services\MacBridge\HttpMacBridgeGateway;
use App\Support\BridgeMessages;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Psr\Log\NullLogger;
use Tests\TestCase;

/** Contract with mvp_app.py's Control API (Architecture 4.4), over HTTP fakes. */
final class MacBridgeGatewayTest extends TestCase
{
    private function gateway(): HttpMacBridgeGateway
    {
        return new HttpMacBridgeGateway(app(Factory::class), new NullLogger, 'http://127.0.0.1:8080', 1.5);
    }

    public function test_telemetry_maps_status_and_usb_detection(): void
    {
        Http::fake([
            '127.0.0.1:8080/api/status' => Http::response([
                'device_id' => 'SABY-8C82B6', 'online' => true, 'device_ip' => '172.20.10.5', 'packets' => 10, 'lost' => 1,
                'recording' => false, 'recording_progress' => 0, 'model' => 'CNN14 ready', 'monitor_enabled' => true,
                'last_analysis' => ['verdict' => 'noise', 'label' => 'ضجيج — لا حكم', 'abnormal' => false, 'confidence' => 0.81,
                    'score' => 0.12, 'probabilities' => ['normal' => 0.07, 'abnormal' => 0.12, 'noise' => 0.81]],
            ]),
            '127.0.0.1:8080/api/device/detect' => Http::response(['connected' => true, 'port' => '/dev/cu.usbmodem101']),
        ]);

        $t = $this->gateway()->telemetry();

        $this->assertTrue($t->bridgeReachable);
        $this->assertSame('SABY-8C82B6', $t->deviceCode);
        $this->assertTrue($t->streaming);
        $this->assertTrue($t->usbConnected);
        $this->assertTrue($t->monitoring);
        $this->assertSame('noise', $t->lastAnalysis?->verdict);
        $this->assertSame(0.81, $t->lastAnalysis?->confidence);
        $this->assertSame(['normal' => 0.07, 'abnormal' => 0.12, 'noise' => 0.81], $t->lastAnalysis?->probabilities);
        $this->assertEqualsWithDelta(1 / 11, $t->packetLossRatio(), 0.0001);
    }

    public function test_unreachable_bridge_yields_unreachable_telemetry_and_messages(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('refused'));

        $gateway = $this->gateway();
        $this->assertFalse($gateway->telemetry()->bridgeReachable);
        $this->assertSame(BridgeMessages::UNREACHABLE, $gateway->startTest()->message);
        $this->assertFalse($gateway->stopTest());
        $this->assertSame(BridgeMessages::UNREACHABLE, $gateway->setMonitoring(true)->message);
        $this->assertSame(BridgeMessages::UNREACHABLE, $gateway->configureWifi(new WifiCredentialsData('Home', 'long-enough'))->message);
    }

    public function test_commands_are_sent_as_json(): void
    {
        Http::fake(['127.0.0.1:8080/*' => Http::response(['ok' => true, 'message' => 'تم'])]);

        $gateway = $this->gateway();
        $gateway->startTest();
        $this->assertTrue($gateway->stopTest());
        $gateway->setMonitoring(false);
        $gateway->configureWifi(new WifiCredentialsData('Home', 'long-enough'));

        Http::assertSentCount(4);
        Http::assertSent(fn (Request $r): bool => $r->method() === 'POST' && $r->isJson() && str_starts_with($r->url(), 'http://127.0.0.1:8080/api/'));
        Http::assertNotSent(fn (Request $r): bool => ! $r->isJson());
        Http::assertSent(fn (Request $r): bool => $r->url() === 'http://127.0.0.1:8080/api/monitor' && $r['enabled'] === false);
        Http::assertSent(fn (Request $r): bool => $r->url() === 'http://127.0.0.1:8080/api/device/wifi' && $r['ssid'] === 'Home');
    }

    public function test_bridge_errors_are_passed_through(): void
    {
        Http::fake([
            '127.0.0.1:8080/api/test/start' => Http::response(['ok' => false, 'error' => 'وصل 0 من 160000 بايت عبر USB'], 500),
            '127.0.0.1:8080/api/test/stop' => Http::response(['ok' => false], 500),
            '127.0.0.1:8080/api/device/wifi' => Http::response(['ok' => false, 'error' => 'لم يؤكد الجهاز حفظ الشبكة'], 409),
        ]);

        $gateway = $this->gateway();
        $this->assertSame('وصل 0 من 160000 بايت عبر USB', $gateway->startTest()->message);
        $this->assertFalse($gateway->stopTest());
        $wifi = $gateway->configureWifi(new WifiCredentialsData('Home', 'long-enough'));
        $this->assertFalse($wifi->ok);
        $this->assertSame('لم يؤكد الجهاز حفظ الشبكة', $wifi->message);
    }

    public function test_tests_never_reach_a_real_bridge(): void
    {
        $this->expectException(\RuntimeException::class);

        Http::get('http://127.0.0.1:8080/api/status');
    }
}
