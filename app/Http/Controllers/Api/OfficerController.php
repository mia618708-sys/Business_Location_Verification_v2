<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Officer;
use App\Models\OfficerSlsAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfficerController extends Controller
{
    /**
     * List all officers with active SLS assignments.
     */
    public function index(): JsonResponse
    {
        $officers = Officer::with('assignments.sls')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $officers,
        ]);
    }

    /**
     * Create officer.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'employee_id' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $officer = Officer::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Petugas berhasil didaftarkan.',
            'data' => $officer,
        ], 201);
    }

    /**
     * Assign officer to SLS.
     */
    public function assignSls(Officer $officer, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sls_id' => ['required', 'exists:sls,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $assignment = OfficerSlsAssignment::updateOrCreate(
            [
                'officer_id' => $officer->id,
                'sls_id' => $validated['sls_id'],
                'start_date' => $validated['start_date'],
            ],
            [
                'end_date' => $validated['end_date'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Penugasan SLS berhasil disimpan.',
            'data' => $assignment->load('sls'),
        ]);
    }
}
