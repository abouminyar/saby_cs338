<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parent;

use App\Actions\Seizures\AddSeizureNoteAction;
use App\Actions\Seizures\ListChildSeizuresAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Parent\StoreSeizureNoteRequest;
use App\Http\Resources\SeizureEventResource;
use App\Models\SeizureEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SeizureLogController extends Controller
{
    public function index(Request $request, ListChildSeizuresAction $seizures): View
    {
        return view('parent.seizures', [
            'events' => SeizureEventResource::collection($seizures->execute($request->user()))->resolve($request),
        ]);
    }

    public function updateNote(
        StoreSeizureNoteRequest $request,
        SeizureEvent $seizureEvent,
        AddSeizureNoteAction $addNote,
    ): JsonResponse|RedirectResponse {
        $event = $addNote->execute($seizureEvent, $request->note());

        if ($request->expectsJson()) {
            return (new SeizureEventResource($event))->response();
        }

        return back()->with('toast', 'تم حفظ الملاحظة.');
    }
}
