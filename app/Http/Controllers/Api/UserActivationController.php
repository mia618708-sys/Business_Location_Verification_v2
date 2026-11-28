<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\UserLifecycleConflict;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserAccountService;
use App\Services\UserPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserActivationController extends Controller
{
    public function __construct(
        private readonly UserAccountService $accounts,
        private readonly UserPresenter $presenter,
    ) {}

    public function store(Request $request, User $user): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'Akun berhasil diaktifkan.', 'data' => $this->presenter->detail($this->accounts->activate($request->user(), $user))]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        try {
            $updated = $this->accounts->deactivate($request->user(), $user);
        } catch (UserLifecycleConflict $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage(), 'errors' => [['code' => 'USER_LIFECYCLE_CONFLICT', 'detail' => $exception->getMessage()]]], 409);
        }

        return response()->json(['success' => true, 'message' => 'Akun berhasil dinonaktifkan.', 'data' => $this->presenter->detail($updated)]);
    }
}
