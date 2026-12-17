<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\FacultyUnitService;
use App\Models\FacultyUnit;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;

class FacultyUnitController extends Controller
{
    public function __construct(FacultyUnitService $unitService)
    {
        $this->unitService = $unitService;
    }

    public function index(): JsonResponse
    {
        try {
            return response()->json($this->unitService->getAllUnits());

            return response()->json([
                'status' => 'success',
                'data' => $facultyUnit,
                'message' => 'Faculty units retrieved successfully'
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
                'name' => 'required|string|unique:faculty_units,name',
                'short_name' => 'nullable|string|max:20',
                'college_id' => 'required|exists:colleges,id',
            ]);

            $unit = $this->unitService->createUnit($validated);

            return response()->json([
                'message' => 'Faculty unit created successfully',
                'data' => $unit->load('college')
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
            $result = $this->unitService->importFromJson($request->file('json_file'));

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

    public function update(Request $request, int $facultyUnitId): JsonResponse
    {
        try {
            $facultyUnit = $this->unitService->getUnitById($facultyUnitId);

            $validated = $request->validate([
                'name' => 'string|unique:faculty_units,name,',
                'short_name' => 'nullable|string|max:20',
                'college_id' => 'exists:colleges,id',
            ]);

            $updatedUnit = $this->unitService->updateUnit($facultyUnit, $validated);

            return response()->json([
                'message' => 'Unit updated successfully',
                'data' => $updatedUnit->load('college')
            ]);
        }  catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Faculty Unit not found'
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

    public function destroy(FacultyUnit $facultyUnit): JsonResponse
    {
        $this->unitService->deleteUnit($facultyUnit);
        return response()->json(['message' => 'Unit deleted successfully']);
    }
}
