<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserAccountService;
use App\Services\UserPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeletedUserController extends Controller
{
    public function __construct(
        private readonly UserAccountService $accounts,
        private readonly UserPresenter $presenter,
    ) {}

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $restored = $this->accounts->restore($request->user(), $user);

        return response()->json(['success' => true, 'message' => 'Akun dipulihkan dalam keadaan nonaktif.', 'data' => $this->presenter->detail($restored)]);
    }
}
