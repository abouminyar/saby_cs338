<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Classification\IngestClassificationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Device\IngestClassificationRequest;
use Illuminate\Http\JsonResponse;

/** Device API: the classifier posts each clip's result here (FR-06 / FR-07). */
final class DeviceIngestController extends Controller
{
    public function classification(IngestClassificationRequest $request, IngestClassificationAction $ingest): JsonResponse
    {
        $event = $ingest->execute($request->device(), $request->toDto());

        return new JsonResponse([
            'ok' => true,
            'seizure_recorded' => $event !== null,
            'event_id' => $event?->id,
        ], $event !== null ? 201 : 200);
    }
}
