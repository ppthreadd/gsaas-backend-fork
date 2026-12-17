<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicTermRequest;
use App\Http\Resources\AcademicTermResource;
use App\Services\AcademicTermService;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;

class AcademicTermController extends Controller
{
    public function __construct(
        private AcademicTermService $termService
    ) {}

    public function index(): JsonResponse
    {
        try {
            $terms = $this->termService->getAllTerms();
            return response()->json([
                'status' => 'success',
                'data' => AcademicTermResource::collection($terms),
                'message' => 'Academic terms retrieved successfully'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while retrieving terms',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function store(AcademicTermRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            $term = $this->termService->createTerm($data);

            return response()->json([
                'status' => 'success',
                'data' => new AcademicTermResource($term),
                'message' => 'Academic term created successfully'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while creating the term',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function update(AcademicTermRequest $request, string $term): JsonResponse
    {
        try {
            $academicTerm = $this->termService->getTermById((int) $term);
            $data = $request->validated();
            $data = Arr::only($data, ['admission_response_deadline', 'status']);

            $updated = $this->termService->updateTerm($academicTerm, $data);

            return response()->json([
                'status' => 'success',
                'data' => new AcademicTermResource($updated),
                'message' => 'Academic term updated successfully'
            ], 200);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'This academic term does not exist'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while updating the term',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function destroy(string $term): JsonResponse
    {
        try {
            $academicTerm = $this->termService->getTermById((int) $term);
            $this->termService->deleteTerm($academicTerm);

            return response()->json([
                'status' => 'success',
                'message' => 'Academic term deleted successfully'
            ], 200);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'This academic term does not exist'
            ], 404);
        } catch (\Exception $e) {
            // Check if the error is about applications existing
            if (strpos($e->getMessage(), 'Cannot delete term that already has applications') !== false) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot delete this term because it has associated applications'
                ], 422);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while deleting the term',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
