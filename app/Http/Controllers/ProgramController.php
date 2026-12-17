<?php

namespace App\Http\Controllers;

use App\Services\ProgramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ProgramController extends Controller
{
    public function __construct(
        private ProgramService $programService
    ) {}

    /**
     * Get all programs formatted for select dropdown.
     */
    public function selectOptions(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data'   => $this->programService->getAllProgramsForSelect(),
        ]);
    }

    /**
     * Get authenticated gpmc's assigned programs formatted for select dropdown.
     */
    public function userSelectOptions(): JsonResponse
    {
        $user = Auth::user();

        return response()->json([
            'status' => 'success',
            'data'   => $this->programService->getUserProgramsForSelect($user),
        ]);
    }
}