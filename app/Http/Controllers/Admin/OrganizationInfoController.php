<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicantBasicInfo;
use App\Models\User;
use App\Services\OrganizationInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;

class OrganizationInfoController extends Controller
{
    public function __construct(
        private OrganizationInfoService $organizationInfoService
    ) {
        $this->organizationInfoService = $organizationInfoService;
    }

    /**
     * Create organization info for applicant
     */
    public function store(Request $request, string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $organizationInfo = $this->organizationInfoService->createOrganizationInfo($basicInfo, $request->all());

            return response()->json([
                'status' => 'success',
                'data' => $organizationInfo,
                'message' => 'Organization info created successfully'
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
     * Get all organization infos for applicant
     */
    public function show(string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $organizationInfos = $this->organizationInfoService->getOrganizationInfos($basicInfo);

            return response()->json([
                'status' => 'success',
                'data' => $organizationInfos,
                'message' => 'Organization infos retrieved successfully'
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
     * Get all organization info records (paginated)
     */
    public function index(): JsonResponse
    {
        try {
            $organizationInfos = $this->organizationInfoService->getAllOrganizationInfos();

            return response()->json([
                'status' => 'success',
                'data' => $organizationInfos,
                'message' => 'All organization infos retrieved successfully'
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
     * Update specific organization info
     */
    public function update(Request $request, string $userId, int $orgId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $organizationInfo = $this->organizationInfoService->updateSingleOrganization(
                $basicInfo, 
                $orgId,
                $request->all()
            );

            return response()->json([
                'status' => 'success',
                'data' => $organizationInfo,
                'message' => 'Organization info updated successfully'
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
     * Delete specific organization info
     */
    public function destroy(string $userId, int $orgId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $deleted = $this->organizationInfoService->deleteOrganizationInfo($basicInfo, $orgId);

            return response()->json([
                'status' => 'success',
                'message' => 'Organization info deleted successfully',
                'user_id' => $userId,
                'organization_id' => $orgId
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