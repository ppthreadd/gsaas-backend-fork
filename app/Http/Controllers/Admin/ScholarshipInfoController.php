<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicantBasicInfo;
use App\Models\User;
use App\Services\ScholarshipInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;

class ScholarshipInfoController extends Controller
{
    public function __construct(
        private ScholarshipInfoService $scholarshipInfoService
    ) {
        $this->scholarshipInfoService = $scholarshipInfoService;
    }

    /**
     * Create scholarship info for applicant
     */
    public function store(Request $request, string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $scholarshipInfo = $this->scholarshipInfoService->createScholarshipInfo($basicInfo, $request->all());

            return response()->json([
                'status' => 'success',
                'data' => $scholarshipInfo,
                'message' => 'Scholarship info created successfully'
            ], Response::HTTP_CREATED);

        } catch (ModelNotFoundException $e) {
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

    /**
     * Get all scholarship infos for applicant
     */
    public function show(string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $scholarshipInfos = $this->scholarshipInfoService->getScholarshipInfos($basicInfo);

            return response()->json([
                'status' => 'success',
                'data' => $scholarshipInfos,
                'message' => 'Scholarship infos retrieved successfully'
            ]);

        } catch (ModelNotFoundException $e) {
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

    /**
     * Get all scholarship info records (paginated)
     */
    public function index(): JsonResponse
    {
        try {
            $scholarshipInfos = $this->scholarshipInfoService->getAllScholarshipInfos();

            return response()->json([
                'status' => 'success',
                'data' => $scholarshipInfos,
                'message' => 'All scholarship infos retrieved successfully'
            ]);

        } catch (ModelNotFoundException $e) {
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

    /**
     * Update specific scholarship info
     */
    public function update(Request $request, string $userId, int $scholarshipId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $scholarshipInfo = $this->scholarshipInfoService->updateSingleScholarship(
                $basicInfo, 
                $scholarshipId,
                $request->all()
            );

            return response()->json([
                'status' => 'success',
                'data' => $scholarshipInfo,
                'message' => 'Scholarship info updated successfully'
            ]);

        } catch (ModelNotFoundException $e) {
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

    /**
     * Delete specific scholarship info
     */
    public function destroy(string $userId, int $scholarshipId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $deleted = $this->scholarshipInfoService->deleteScholarshipInfo($basicInfo, $scholarshipId);

            return response()->json([
                'status' => 'success',
                'message' => 'Scholarship info deleted successfully',
                'user_id' => $userId,
                'scholarship_id' => $scholarshipId
            ]);

        } catch (ModelNotFoundException $e) {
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

    /**
     * Get basic info record with validation
     */
    private function getBasicInfo(string $userId): ApplicantBasicInfo
    {
        $user = User::findOrFail($userId);
        return $user->basicInfo()->firstOrFail();
    }
}