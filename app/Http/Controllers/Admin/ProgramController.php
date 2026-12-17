<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GS\ProgramRequest;
use App\Http\Requests\GS\ProgramBulkCreationRequest;
use App\Models\Program;
use App\Services\ProgramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    public function __construct(
        private ProgramService $programService
    ) {}

    public function index(): JsonResponse
    {
        $programs = $this->programService->getAllPrograms();

        return response()->json([
            'status' => 'success',
            'data'   => $programs,
        ]);
    }

    public function store(ProgramRequest $request): JsonResponse
    {
        $program = $this->programService->createProgram($request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Program created successfully.',
            'data'    => $program,
        ], 201);
    }

    public function bulkStore(ProgramBulkCreationRequest $request): JsonResponse
    {
        $programs = $this->programService->createProgramsBulk($request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Bulk programs imported successfully.',
            'count'   => count($programs),
            'data'    => $programs,
        ], 201);
    }

    public function update(ProgramRequest $request, Program $program): JsonResponse
    {
        $updated = $this->programService->updateProgram($program, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Program updated successfully.',
            'data'    => $updated,
        ]);
    }

    public function updateAllDeadlines(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'application_deadline' => 'nullable|date',
            'referral_deadline'    => 'nullable|date',
        ]);

        $updatedCount = $this->programService->updateAllDeadlines($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Deadlines updated successfully across all programs.',
            'count'   => $updatedCount,
        ]);
    }

    public function destroy(Program $program): JsonResponse
    {
        $this->programService->deleteProgram($program);

        return response()->json([
            'status'  => 'success',
            'message' => 'Program deleted successfully.',
        ]);
    }
}