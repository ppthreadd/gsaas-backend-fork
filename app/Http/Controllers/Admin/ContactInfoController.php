<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicantBasicInfo;
use App\Models\User;
use App\Services\ContactInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;

class ContactInfoController extends Controller
{
    public function __construct(
        private ContactInfoService $contactInfoService
    ) {
        $this->contactInfoService = $contactInfoService;
    }

    /**
     * Create contact info for applicant
     */
    public function store(Request $request, string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $contactInfo = $this->contactInfoService->createContactInfo($basicInfo, $request->all());

            return response()->json([
                'status' => 'success',
                'data' => $contactInfo,
                'message' => 'Contact info created successfully'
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
                'message' => 'Failed to create contact info',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get all contact infos for applicant
     */
    public function show(string $userId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $contactInfos = $this->contactInfoService->getContactInfos($basicInfo);

            return response()->json([
                'status' => 'success',
                'data' => $contactInfos,
                'message' => 'Contact infos retrieved successfully'
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], Response::HTTP_NOT_FOUND);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve contact infos',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get all contact info records (paginated)
     */
    public function index(): JsonResponse
    {
        try {
            $contactInfos = $this->contactInfoService->getAllContactInfos();

            return response()->json([
                'status' => 'success',
                'data' => $contactInfos,
                'message' => 'All contact infos retrieved successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve contact infos',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Update specific contact info
     */
    public function update(Request $request, string $userId, int $contactId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $contactInfo = $this->contactInfoService->updateSingleContact(
                $basicInfo, 
                $contactId,
                $request->all()
            );

            return response()->json([
                'status' => 'success',
                'data' => $contactInfo,
                'message' => 'Contact info updated successfully'
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Contact not found'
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
                'message' => 'Failed to update contact info',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Delete specific contact info
     */
    public function destroy(string $userId, int $contactId): JsonResponse
    {
        try {
            $basicInfo = $this->getBasicInfo($userId);
            $deleted = $this->contactInfoService->deleteContactInfo($basicInfo, $contactId);

            if (!$deleted) {
                throw new \Exception('Failed to delete contact info', Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Contact info deleted successfully',
                'user_id' => $userId,
                'contact_id' => $contactId
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Contact not found'
            ], Response::HTTP_NOT_FOUND);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete contact info',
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