<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicantBasicInfo;
use App\Models\User;
use App\Services\EmploymentInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;

class EmploymentInfoController extends Controller
{
    public function __construct(
        private EmploymentInfoService $employmentInfoService
    ) {
        $this->employmentInfoService = $employmentInfoService;
    }

    /**
     * Create employment info for applicant
     */
    public function store(Request $request, string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $employmentInfo = $this->employmentInfoService->createEmploymentInfo($basicInfo, $request->all());

            return response()->json([
                'status' => 'success',
                'data' => $employmentInfo,
                'message' => 'Employment info created successfully'
            ], Response::HTTP_CREATED);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], Response::HTTP_NOT_FOUND);
            
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
                'message' => 'Validation failed'
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
            
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action'
            ], Response::HTTP_FORBIDDEN);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create employment info',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get all employment infos for applicant
     */
    public function show(string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $employmentInfos = $this->employmentInfoService->getEmploymentInfos($basicInfo);

            return response()->json([
                'status' => 'success',
                'data' => $employmentInfos,
                'message' => 'Employment history retrieved successfully'
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], Response::HTTP_NOT_FOUND);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve employment history',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get all employment info records (paginated)
     */
    public function index(): JsonResponse
    {
        try {
            $employmentInfos = $this->employmentInfoService->getAllEmploymentInfos();

            return response()->json([
                'status' => 'success',
                'data' => $employmentInfos,
                'message' => 'All employment records retrieved successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve employment records',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Update specific employment info
     */
    public function update(Request $request, string $userId, int $employmentId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $employmentInfo = $this->employmentInfoService->updateSingleEmployment(
                $basicInfo, 
                $employmentId,
                $request->all()
            );

            return response()->json([
                'status' => 'success',
                'data' => $employmentInfo,
                'message' => 'Employment record updated successfully'
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employment record not found'
            ], Response::HTTP_NOT_FOUND);
            
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
                'message' => 'Validation failed'
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update employment record',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Delete specific employment info
     */
    public function destroy(string $userId, int $employmentId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $deleted = $this->employmentInfoService->deleteEmploymentInfo($basicInfo, $employmentId);

            if (!$deleted) {
                throw new \Exception('Failed to delete employment record', Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Employment record deleted successfully',
                'user_id' => $userId,
                'employment_id' => $employmentId
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employment record not found'
            ], Response::HTTP_NOT_FOUND);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete employment record',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get basic info record with validation
     */
    private function getBasicInfo(string $userId): ApplicantBasicInfo
    {
        $user = User::findOrFail($userId);
        $basicInfo = $user->basicInfo()->firstOrFail();
        return $basicInfo;
    }
}