<?php

declare(strict_types=1);

namespace App\Services\MacBridge;

use App\DTOs\BridgeAnalysisData;
use App\DTOs\BridgeCommandResultData;
use App\DTOs\DeviceTelemetryData;
use App\DTOs\DeviceTestResultData;
use App\DTOs\WifiCredentialsData;
use App\Services\MacBridge\Contracts\MacBridgeGateway;
use App\Support\BridgeMessages;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Psr\Log\LoggerInterface;
use Throwable;

/** Talks to mvp_app.py (Flask, default http://127.0.0.1:8080). */
final class HttpMacBridgeGateway implements MacBridgeGateway
{
    private const TEST_TIMEOUT_SECONDS = 20.0;

    public function __construct(
        private readonly HttpFactory $http,
        private readonly LoggerInterface $logger,
        private readonly string $baseUrl,
        private readonly float $timeout,
    ) {}

    public function telemetry(): DeviceTelemetryData
    {
        try {
            /** @var array{status: Response|Throwable, detect: Response|Throwable} $responses */
            $responses = $this->http->pool(fn (Pool $pool): array => [
                $pool->as('status')->baseUrl($this->baseUrl)->timeout($this->timeout)->acceptJson()->get('/api/status'),
                $pool->as('detect')->baseUrl($this->baseUrl)->timeout($this->timeout)->acceptJson()->get('/api/device/detect'),
            ]);
        } catch (Throwable $exception) {
            return DeviceTelemetryData::unreachable();
        }

        $status = $responses['status'];
        if (! $status instanceof Response || ! $status->successful()) {
            return DeviceTelemetryData::unreachable();
        }

        $detect = $responses['detect'];
        $usb = $detect instanceof Response && $detect->successful() ? (array) $detect->json() : [];
        $payload = (array) $status->json();
        $analysis = is_array($payload['last_analysis'] ?? null) ? BridgeAnalysisData::fromArray($payload['last_analysis']) : null;

        return new DeviceTelemetryData(
            bridgeReachable: true,
            deviceCode: isset($payload['device_id']) ? (string) $payload['device_id'] : null,
            streaming: (bool) ($payload['online'] ?? false),
            usbConnected: (bool) ($usb['connected'] ?? false),
            usbPort: isset($usb['port']) ? (string) $usb['port'] : null,
            ipAddress: isset($payload['device_ip']) ? (string) $payload['device_ip'] : null,
            packets: (int) ($payload['packets'] ?? 0),
            lostPackets: (int) ($payload['lost'] ?? 0),
            recording: (bool) ($payload['recording'] ?? false),
            recordingProgress: (int) ($payload['recording_progress'] ?? 0),
            modelState: (string) ($payload['model'] ?? 'unknown'),
            lastAnalysis: $analysis,
            checkedAt: CarbonImmutable::now(),
            monitoring: (bool) ($payload['monitor_enabled'] ?? false),
        );
    }

    public function startTest(): DeviceTestResultData
    {
        try {
            $response = $this->http->baseUrl($this->baseUrl)
                ->timeout(self::TEST_TIMEOUT_SECONDS)
                ->acceptJson()
                ->post('/api/test/start');
        } catch (ConnectionException $exception) {
            $this->logger->warning('Mac bridge unreachable for test start', ['error' => $exception->getMessage()]);

            return new DeviceTestResultData(false, BridgeMessages::UNREACHABLE);
        }

        $payload = (array) $response->json();
        if (! $response->successful() || ! ($payload['ok'] ?? false)) {
            return new DeviceTestResultData(false, (string) ($payload['error'] ?? BridgeMessages::TEST_FAILED));
        }

        $analysis = is_array($payload['analysis'] ?? null) ? BridgeAnalysisData::fromArray($payload['analysis']) : null;
        $waiting = (bool) ($payload['waiting_for_device'] ?? false);

        $message = match (true) {
            $analysis !== null => 'اكتمل تسجيل 5 ثوانٍ عبر USB وصُنّف.',
            $waiting => 'طُلب الاختبار؛ سيبدأ التسجيل فور وصول بث الجهاز عبر Wi-Fi.',
            default => 'بدأ تسجيل 5 ثوانٍ من الجهاز.',
        };

        return new DeviceTestResultData(true, $message, $waiting, $analysis);
    }

    public function stopTest(): bool
    {
        try {
            $this->http->baseUrl($this->baseUrl)->timeout($this->timeout)->acceptJson()->post('/api/test/stop')->throw();

            return true;
        } catch (ConnectionException|RequestException $exception) {
            $this->logger->warning('Mac bridge stop failed', ['error' => $exception->getMessage()]);

            return false;
        }
    }

    public function configureWifi(WifiCredentialsData $credentials): BridgeCommandResultData
    {
        try {
            $response = $this->http->baseUrl($this->baseUrl)
                ->timeout(15)
                ->acceptJson()
                ->post('/api/device/wifi', ['ssid' => $credentials->ssid, 'password' => $credentials->password]);
        } catch (ConnectionException) {
            return new BridgeCommandResultData(false, BridgeMessages::UNREACHABLE);
        }

        $payload = (array) $response->json();

        return new BridgeCommandResultData(
            ok: $response->successful() && (bool) ($payload['ok'] ?? false),
            message: (string) ($payload['message'] ?? $payload['error'] ?? BridgeMessages::WIFI_FAILED),
        );
    }

    public function setMonitoring(bool $enabled): BridgeCommandResultData
    {
        try {
            $response = $this->http->baseUrl($this->baseUrl)
                ->timeout($this->timeout)
                ->acceptJson()
                ->post('/api/monitor', ['enabled' => $enabled]);
        } catch (ConnectionException) {
            return new BridgeCommandResultData(false, BridgeMessages::UNREACHABLE);
        }

        $payload = (array) $response->json();

        return new BridgeCommandResultData(
            ok: $response->successful() && (bool) ($payload['ok'] ?? false),
            message: (string) ($payload['message'] ?? $payload['error'] ?? BridgeMessages::MONITORING_FAILED),
        );
    }
}
