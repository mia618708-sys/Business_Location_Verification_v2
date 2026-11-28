<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\UserLifecycleConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\User;
use App\Services\UserAccountService;
use App\Services\UserPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private readonly UserAccountService $accounts,
        private readonly UserPresenter $presenter,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = User::withTrashed();

        if ($search = trim((string) $request->input('q'))) {
            $query->where(fn ($builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }
        if ($role = $request->input('role')) {
            $query->where('role', $role);
        }
        match ($request->input('status')) {
            'active' => $query->whereNull('deleted_at')->where('is_active', true),
            'inactive' => $query->whereNull('deleted_at')->where('is_active', false),
            default => null,
        };
        if ($request->input('deleted') === 'only') {
            $query->onlyTrashed();
        } elseif ($request->input('deleted') !== 'with') {
            $query->withoutTrashed();
        }

        $perPage = min(max((int) $request->input('per_page', 25), 1), 100);
        $users = $query->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => collect($users->items())->map(fn (User $user): array => $this->presenter->detail($user))->all(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'summary' => $this->presenter->summary(User::withTrashed()),
            ],
        ]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $result = $this->accounts->create($request->user(), $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Akun pengguna berhasil dibuat.',
            'data' => [
                'user' => $this->presenter->detail($result['user']),
                'generated_password' => $result['generated_password'],
            ],
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->presenter->detail($user)]);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        try {
            $updated = $this->accounts->update($request->user(), $user, $request->validated());
        } catch (UserLifecycleConflict $exception) {
            return $this->conflict($exception);
        }

        return response()->json(['success' => true, 'message' => 'Akun berhasil diperbarui.', 'data' => $this->presenter->detail($updated)]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        try {
            $this->accounts->delete($request->user(), $user);
        } catch (UserLifecycleConflict $exception) {
            return $this->conflict($exception);
        }

        return response()->json(['success' => true, 'message' => 'Akun berhasil dihapus.']);
    }

    private function conflict(UserLifecycleConflict $exception): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $exception->getMessage(),
            'errors' => [['code' => 'USER_LIFECYCLE_CONFLICT', 'detail' => $exception->getMessage()]],
        ], 409);
    }
}
