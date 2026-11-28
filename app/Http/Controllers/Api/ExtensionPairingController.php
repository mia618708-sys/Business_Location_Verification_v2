<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PairingCodeInvalid;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchAssistant\CreatePairingRequest;
use App\Http\Requests\SearchAssistant\ExchangePairingRequest;
use App\Models\ExtensionPairing;
use App\Services\ExtensionPairingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExtensionPairingController extends Controller
{
    public function __construct(private readonly ExtensionPairingService $pairings) {}

    public function index(Request $request): JsonResponse
    {
        $items = ExtensionPairing::query()->whereBelongsTo($request->user())->whereNotNull('consumed_at')
            ->latest('consumed_at')->get()->map(fn (ExtensionPairing $pairing): array => [
                'id' => $pairing->id,
                'device_id' => $pairing->device_id,
                'device_name' => $pairing->device_name,
                'paired_at' => $pairing->consumed_at?->toIso8601String(),
                'is_connected' => $pairing->personal_access_token_id !== null && $pairing->token()->exists(),
            ])->all();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function store(CreatePairingRequest $request): JsonResponse
    {
        $result = $this->pairings->create($request->user(), $request->validated('device_name'));

        return response()->json(['success' => true, 'data' => [
            'id' => $result['pairing']->id,
            'code' => $result['code'],
            'expires_at' => $result['pairing']->expires_at->toIso8601String(),
        ]], 201);
    }

    public function exchange(ExchangePairingRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $result = $this->pairings->exchange(
                $validated['code'],
                $validated['device_id'],
                $validated['device_name'],
            );
        } catch (PairingCodeInvalid $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        }

        return response()->json(['success' => true, 'data' => [
            'token' => $result['token'],
            'user' => ['id' => $result['user']->id, 'name' => $result['user']->name, 'email' => $result['user']->email],
        ]]);
    }

    public function destroy(Request $request, ExtensionPairing $pairing): JsonResponse
    {
        $this->pairings->revokePairing($request->user(), $pairing);

        return response()->json(['success' => true, 'message' => 'Akses perangkat berhasil dicabut.']);
    }
}
