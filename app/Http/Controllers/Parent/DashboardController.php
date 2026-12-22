<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parent;

use App\Actions\Dashboard\GetChildLiveStatusAction;
use App\Actions\Dashboard\ResolveActiveChildAction;
use App\Actions\Seizures\ListChildSeizuresAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\ChildStatusResource;
use App\Http\Resources\SeizureEventResource;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        ResolveActiveChildAction $resolveChild,
        GetChildLiveStatusAction $liveStatus,
        ListChildSeizuresAction $seizures,
    ): View {
        $child = $resolveChild->execute($request->user(), $request->integer('child') ?: null);

        return view('parent.dashboard', [
            'child' => $child,
            'children' => $request->user()->children()->orderBy('id')->get(['id', 'name']),
            'status' => $child ? (new ChildStatusResource($liveStatus->execute($child)))->resolve($request) : null,
            'recent' => SeizureEventResource::collection($seizures->execute($request->user(), 5))->resolve($request),
        ]);
    }
}
