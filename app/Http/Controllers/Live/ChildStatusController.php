<?php

declare(strict_types=1);

namespace App\Http\Controllers\Live;

use App\Actions\Dashboard\GetChildLiveStatusAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Live\ChildStatusRequest;
use App\Http\Resources\ChildStatusResource;

/** Polled by the parent dashboard every <= 5 s (FR-08). */
final class ChildStatusController extends Controller
{
    public function __invoke(ChildStatusRequest $request, GetChildLiveStatusAction $liveStatus): ChildStatusResource
    {
        return new ChildStatusResource($liveStatus->execute($request->child()));
    }
}
