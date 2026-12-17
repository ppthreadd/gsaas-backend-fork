<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CollegeService;
use App\Models\College;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;

class CollegeController extends Controller
{
    public function __construct(CollegeService $collegeService)
    {
        $this->collegeService = $collegeService;
    }

    public function index(): JsonResponse
    {
        try {
            $colleges = $this->collegeService->getAllColleges();
            return response()->json([
                'status' => 'success',
                'data' => $colleges,
                'message' => 'Colleges retrieved successfully'
            ], 200);

        }  catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
            
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
                'message' => 'Validation failed'
            ], 422);
            
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action'
            ], 403);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while updating information',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|unique:colleges,name',
                'short_name' => 'required|string|unique:colleges,short_name|max:10',
            ]);

            $college = $this->collegeService->createCollege($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'College created successfully',
                'data' => $college
            ], 201);

        }  catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
            
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
                'message' => 'Validation failed'
            ], 422);
            
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action'
            ], 403);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while updating information',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
        
    }

    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'json_file' => 'required|file|mimes:json,txt|max:8192', // 8MB max
        ]);

        try {
            $result = $this->collegeService->importFromJson($request->file('json_file'));

            return response()->json([
                'status' => 'success',
                'message' => 'Import completed.',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function update(Request $request, int $collegeId): JsonResponse
    {
        try {
            $college = $this->collegeService->getCollegeById($collegeId);

            $validated = $request->validate([
                'name' => 'string|unique:colleges,name,' . $college->id,
                'short_name' => 'string|max:10|unique:colleges,short_name,' . $college->id,
            ]);

            $updatedCollege = $this->collegeService->updateCollege($college, $validated);

            return response()->json([
                'status' => 'success',
                'message' => 'College updated successfully',
                'data' => $updatedCollege
            ]);

        }  catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'This college does not exist'
            ], 404);
            
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
                'message' => 'Validation failed'
            ], 422);
            
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action'
            ], 403);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while updating information',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function destroy(int $collegeId): JsonResponse
    {
        try {
            $college = $this->collegeService->getCollegeById($collegeId);
            $this->collegeService->deleteCollege($college);

            return response()->json([
                'status' => 'success',
                'message' => 'College deleted successfully',
            ]);

        }  catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'This college does not exist'
            ], 404);
            
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
                'message' => 'Validation failed'
            ], 422);
            
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action'
            ], 403);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while updating information',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}