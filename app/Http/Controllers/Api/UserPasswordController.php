<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\ResetUserPasswordRequest;
use App\Models\User;
use App\Services\UserAccountService;
use App\Services\UserPresenter;
use Illuminate\Http\JsonResponse;

class UserPasswordController extends Controller
{
    public function __construct(
        private readonly UserAccountService $accounts,
        private readonly UserPresenter $presenter,
    ) {}

    public function __invoke(ResetUserPasswordRequest $request, User $user): JsonResponse
    {
        $customPassword = ! empty($request->validated('password')) ? $request->validated('password') : null;
        $result = $this->accounts->resetPassword(
            $request->user(),
            $user,
            $customPassword,
        );

        return response()->json([
            'success' => true,
            'message' => 'Password baru berhasil ditetapkan.',
            'data' => [
                'user' => $this->presenter->detail($result['user']),
                'generated_password' => $result['generated_password'],
            ],
        ]);
    }
}
