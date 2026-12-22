<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Device;
use App\Services\Devices\DeviceKeyService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * NFR-04 / UC-SNS-01 E1: only pre-registered sensor units with the right
 * identity key may push data. Expects X-Device-Code and X-Device-Key
 * (or "Authorization: Bearer <key>").
 */
final class AuthenticateDevice
{
    public const ATTRIBUTE = 'saby.device';

    public function __construct(private readonly DeviceKeyService $keys) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $code = (string) $request->header('X-Device-Code', '');
        $key = (string) ($request->header('X-Device-Key') ?: $request->bearerToken() ?: '');

        if ($code === '' || $key === '') {
            return $this->reject('مفتاح تعريف الجهاز مفقود.');
        }

        $device = Device::query()->where('device_code', $code)->first();

        if ($device === null || ! $this->keys->matches($device, $key)) {
            return $this->reject('مفتاح تعريف الجهاز غير صالح.');
        }

        $request->attributes->set(self::ATTRIBUTE, $device);

        return $next($request);
    }

    private function reject(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], Response::HTTP_UNAUTHORIZED);
    }
}
