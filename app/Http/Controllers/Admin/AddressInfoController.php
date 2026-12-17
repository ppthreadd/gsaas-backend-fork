<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\ApplicantBasicInfo;
use App\Models\User;
use App\Services\AddressInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AddressInfoController extends Controller
{
    public function __construct(
        private AddressInfoService $addressInfoService
    ) {
        $this->addressInfoService = $addressInfoService;
    }

    /**
     * Create address info for applicant
     */
    public function store(Request $request, string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $addressInfo = $this->addressInfoService->createAddressInfo($basicInfo, $request->all());

            return response()->json([
                'status' => 'success',
                'data' => $addressInfo,
                'message' => 'Applicant address info created successfully'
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
     * Get address info for applicant
     */
    public function show(string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $addressInfo = $this->addressInfoService->getAddressInfo($basicInfo);

            return response()->json([
                'status' => 'success',
                'data' => $addressInfo,
                'message' => 'Applicant address info retrieved successfully'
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
     * Get all address info records
     */
    public function index(): JsonResponse
    {
        try {
            $addressInfos = $this->addressInfoService->getAlladdressInfo();

            return response()->json([
                'status' => 'success',
                'data' => $addressInfos,
                'message' => 'All applicant address info retrieved successfully'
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
     * Update address info for applicant
     */
    public function update(Request $request, string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $oldAddressInfo = $this->addressInfoService->getAddressInfo($basicInfo);
            $addressInfo = $this->addressInfoService->updateaddressInfo($oldAddressInfo, $request->all());

            return response()->json([
                'status' => 'success',
                'data' => $addressInfo,
                'message' => 'Applicant address info updated successfully'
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
     * Delete address info for applicant
     */
    public function destroy(string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $deleted = $this->addressInfoService->deleteaddressInfo($basicInfo);

            if (!$deleted) {
                throw new \Exception('Failed to delete address info', 500);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Applicant address info deleted successfully',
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
