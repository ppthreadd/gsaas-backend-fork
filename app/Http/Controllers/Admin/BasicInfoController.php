<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller; 
use App\Services\BasicInfoService;
use App\Models\User;
use App\Models\ApplicantBasicInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class BasicInfoController extends Controller
{
    public function __construct(private BasicInfoService $basicInfoService) 
    {
        $this->basicInfoService = $basicInfoService;
    }

    /**
     * Create applicant basic info (original implementation via service)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'user_id' => 'required|exists:users,id',
            ]);

            // Find the target user
            $targetUser = User::findOrFail($request->input('user_id'));
            $data = $request->except('user_id');

            // Use existing service but with target user
            $basicInfo = $this->basicInfoService->createBasicInfo(
                $targetUser,
                $data
            );

            return response()->json([
                'message' => 'Applicant basic info created successfully',
                'data' => $basicInfo
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error' => $e->getCode() === 409 ? 'duplicate_entry' : 'server_error'
            ], $e->getCode() ?: 500);
        }
    }

    /**
     * Get basic info for a specific user (admin only)
     *
     * @param string $userId
     * @return JsonResponse
     */
    public function show(string $userId): JsonResponse
    {
        try {
            // Find the user by ID
            $user = User::findOrFail($userId);
            
            // Get basic info using the service
            $basicInfo = $this->basicInfoService->getBasicInfo($user);
            
            return response()->json([
                'success' => true,
                'data' => $basicInfo,
                'message' => 'User basic information retrieved successfully'
            ]);
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode() ?: 500);
        }
    }

    /**
     * Display a listing of applicant basic info.
     */
    public function index(): JsonResponse
    {
        try {
            $applicants = $this->basicInfoService->getAllBasicInfo();
            
            return new JsonResponse([
                'success' => true,
                'data' => $applicants,
                'message' => 'User basic information retrieved successfully'
            ], 200); // Explicit integer status code
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Failed to retrieve user information',
                'error' => $e->getMessage()
            ], 500); // Server error status code
        }
    }

    /**
     * Update applicant basic information
     *
     * @param string $userId
     * @param Request $request
     * @return JsonResponse
     */
    public function update(string $userId, Request $request): JsonResponse
    {
        try {
            // Get authenticated user and target user
            $authenticatedUser = $request->user();
        
            // Validate and update
            $basicInfo = $this->basicInfoService->updateBasicInfo(
                $authenticatedUser,
                $userId,
                $request->all()
            );
            
            return response()->json([
                'success' => true,
                'data' => $basicInfo,
                'message' => 'Basic info updated successfully'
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

    public function destroy(string $userId): JsonResponse
    {
        try {
            $user = User::findOrFail($userId);
            $deleted = $this->basicInfoService->deleteBasicInfo($user);
            
            if (!$deleted) {
                throw new \Exception('Failed to delete applicant info', 500);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Applicant basic info deleted successfully',
                'user_id' => $user->id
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
}
