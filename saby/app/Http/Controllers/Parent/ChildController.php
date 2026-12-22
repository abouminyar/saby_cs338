<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parent;

use App\Actions\Children\RegisterChildAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Parent\StoreChildRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** FR-02: register an additional child after sign-up. */
final class ChildController extends Controller
{
    public function create(): View
    {
        return view('parent.child-create');
    }

    public function store(StoreChildRequest $request, RegisterChildAction $register): RedirectResponse
    {
        $child = $register->execute($request->user(), $request->childName(), $request->birthDate());

        return redirect()->route('parent.dashboard', ['child' => $child->id])
            ->with('toast', "تم تسجيل الطفل {$child->name}. يمكنك الآن ربط جهاز استشعار به.");
    }
}
