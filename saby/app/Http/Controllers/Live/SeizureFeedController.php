<?php

declare(strict_types=1);

namespace App\Http\Controllers\Live;

use App\Actions\Seizures\ListChildSeizuresAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\SeizureEventResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SeizureFeedController extends Controller
{
    public function __invoke(Request $request, ListChildSeizuresAction $seizures): AnonymousResourceCollection
    {
        $limit = $request->filled('limit') ? max(1, min(100, $request->integer('limit'))) : null;

        return SeizureEventResource::collection($seizures->execute($request->user(), $limit));
    }
}
