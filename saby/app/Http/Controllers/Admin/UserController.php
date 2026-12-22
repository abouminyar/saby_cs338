<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ChangeUserStatusAction;
use App\Actions\Admin\DeleteUserAction;
use App\Actions\Admin\ListUsersWithChildrenAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteUserRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Http\Requests\Admin\ViewAdminRequest;
use App\Http\Resources\UserResource;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

final class UserController extends Controller
{
    public function index(ViewAdminRequest $request, ListUsersWithChildrenAction $users): View
    {
        return view('admin.users', [
            'users' => UserResource::collection($users->execute())->resolve($request),
        ]);
    }

    public function updateStatus(UpdateUserStatusRequest $request, ChangeUserStatusAction $changeStatus): JsonResponse
    {
        $user = $changeStatus->execute($request->target(), $request->status());

        return (new UserResource($user->load(['children' => fn ($q) => $q->with('device')->withCount('seizureEvents')])))->response();
    }

    public function destroy(DeleteUserRequest $request, DeleteUserAction $delete): JsonResponse
    {
        $delete->execute($request->target());

        return new JsonResponse(['message' => 'تم حذف الحساب.']);
    }
}
