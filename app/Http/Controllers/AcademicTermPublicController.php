<?php

namespace App\Http\Controllers;

use App\Http\Resources\AcademicTermResource;
use App\Services\AcademicTermService;
use Illuminate\Http\JsonResponse;

class AcademicTermPublicController extends Controller
{
    public function __construct(
        private AcademicTermService $academicTermService
    ) {}

    /**
     * Get all non-closed academic terms.
     */
    public function getNonClosedTerms(): JsonResponse
    {
        try {
            $terms = $this->academicTermService->getNonClosedTerms();

            return response()->json([
                'status' => 'success',
                'data'   => AcademicTermResource::collection($terms),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while retrieving terms',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Get all active academic terms.
     */
    public function getActiveTerms(): JsonResponse
    {
        try {
            $terms = $this->academicTermService->getActiveTerms();

            return response()->json([
                'status' => 'success',
                'data'   => AcademicTermResource::collection($terms),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while retrieving terms',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Get all future academic terms.
     */
    public function getFutureTerms(): JsonResponse
    {
        try {
            $terms = $this->academicTermService->getFutureTerms();

            return response()->json([
                'status' => 'success',
                'data'   => AcademicTermResource::collection($terms),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while retrieving terms',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
