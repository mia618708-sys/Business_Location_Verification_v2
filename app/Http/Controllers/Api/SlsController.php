<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sls;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SlsController extends Controller
{
    /**
     * Paginated list of SLS master records.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Sls::query()->orderBy('code');

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'LIKE', "%{$search}%")
                    ->orWhere('village_name', 'LIKE', "%{$search}%")
                    ->orWhere('district_name', 'LIKE', "%{$search}%")
                    ->orWhere('city_name', 'LIKE', "%{$search}%");
            });
        }

        if ($request->boolean('all')) {
            $items = $query->limit(5000)->get();

            return response()->json([
                'success' => true,
                'data' => $items,
                'meta' => [
                    'total' => $items->count(),
                ],
            ]);
        }

        $slsList = $query->paginate(25);

        return response()->json([
            'success' => true,
            'data' => $slsList->items(),
            'meta' => [
                'current_page' => $slsList->currentPage(),
                'last_page' => $slsList->lastPage(),
                'per_page' => $slsList->perPage(),
                'total' => $slsList->total(),
            ],
        ]);
    }

    /**
     * Create SLS record.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'unique:sls,code', 'max:120'],
            'province_code' => ['nullable', 'string', 'max:10'],
            'province_name' => ['nullable', 'string', 'max:160'],
            'city_code' => ['nullable', 'string', 'max:10'],
            'city_name' => ['nullable', 'string', 'max:160'],
            'district_code' => ['nullable', 'string', 'max:10'],
            'district_name' => ['nullable', 'string', 'max:160'],
            'village_code' => ['nullable', 'string', 'max:10'],
            'village_name' => ['nullable', 'string', 'max:160'],
            'rt' => ['nullable', 'string', 'max:30'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $sls = Sls::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Master SLS berhasil ditambahkan.',
            'data' => $sls,
        ], 201);
    }
}
