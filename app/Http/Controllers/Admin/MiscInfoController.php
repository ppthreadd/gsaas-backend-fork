<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicantBasicInfo;
use App\Models\User;
use App\Services\MiscInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class MiscInfoController extends Controller
{
    public function __construct(
        private MiscInfoService $miscInfoService
    ) {
        $this->miscInfoService = $miscInfoService;
    }

    /**
     * Create misc info for applicant
     */
    public function store(Request $request, string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $miscInfo = $this->miscInfoService->createMiscInfo($basicInfo, $request->all());

            return response()->json([
                'status' => 'success',
                'data' => $miscInfo,
                'message' => 'Applicant misc info created successfully'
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

    /**
     * Get misc info for applicant
     */
    public function show(string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $miscInfo = $this->miscInfoService->getMiscInfo($basicInfo);

            return response()->json([
                'status' => 'success',
                'data' => $miscInfo,
                'message' => 'Applicant misc info retrieved successfully'
            ]);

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

    /**
     * Get all misc info records
     */
    public function index(): JsonResponse
    {
        try {
            $miscInfos = $this->miscInfoService->getAllMiscInfo();

            return response()->json([
                'status' => 'success',
                'data' => $miscInfos,
                'message' => 'All applicant misc info retrieved successfully'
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
     * Update misc info for applicant
     */
    public function update(Request $request, string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $miscInfo = $this->miscInfoService->updateMiscInfo($basicInfo, $request->all());

            return response()->json([
                'status' => 'success',
                'data' => $miscInfo,
                'message' => 'Applicant misc info updated successfully'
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
     * Delete misc info for applicant
     */
    public function destroy(string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $deleted = $this->miscInfoService->deleteMiscInfo($basicInfo);

            if (!$deleted) {
                throw new \Exception('Failed to delete misc info', 500);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Applicant misc info deleted successfully',
                'user_id' => $userId
            ]);

        } catch (\Exception $e) {
            return $this->exceptionErrorResponse($e);
        }
    }

    /**
     * Get basic info record with validation
     */
    private function getBasicInfo(string $userId): ApplicantBasicInfo
    {
        $user = User::findOrFail($userId);
        $basicInfo = $user->basicInfo()->first();

        if (!$basicInfo) {
            throw new \Exception('Applicant basic info not found', 404);
        }

        return $basicInfo;
    }
}
