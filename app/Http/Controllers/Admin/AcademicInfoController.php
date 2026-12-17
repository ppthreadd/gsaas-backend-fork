<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicantAcademicInfo;
use App\Models\ApplicantBasicInfo;
use App\Models\ApplicantAcademicDoc;
use App\Services\AcademicInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AcademicInfoController extends Controller
{
    public function __construct(
        private AcademicInfoService $academicInfoService
    ) {}

    public function store(Request $request, string $userId): JsonResponse
    {
        try {
            $basicInfo = ApplicantBasicInfo::where('user_id', $userId)->firstOrFail();
            $validated = $request->validate([
                'institution_name' => 'required|string|max:150',
                'degree_level' => 'required|string|max:50',
                'degree_received' => 'required|string|max:100',
                'year_received' => 'required|digits:4|integer|min:1900|max:'.(date('Y') + 1),
                'specialization_major' => 'nullable|string|max:100',
                'documents' => 'required|array|min:1',
                'documents.*.type' => 'required|string',
                'documents.*.file' => 'file|max:5120|mimes:pdf,doc,docx,jpg,png'
            ]);
            
            $academicInfo = $this->academicInfoService->createAcademicInfo(
                $basicInfo, 
                array_merge($validated)
            );

            return response()->json([
                'status' => 'success',
                'data' => $academicInfo,
                'message' => 'Academic info created with documents'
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
     * Display ALL academic records for a specific applicant (using service)
     */
    public function show(string $userId): JsonResponse
    {
        try {
            $basicInfo = ApplicantBasicInfo::where('user_id', $userId)->firstOrFail();
            
            $academicInfos = $this->academicInfoService->getAcademicInfos($basicInfo);
            
            return response()->json([
                'status' => 'success',
                'data' => [
                    'user_id' => $userId,
                    'academic_records' => $academicInfos
                ],
                'message' => 'All academic records retrieved successfully'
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
     * Display a listing of all academic infos
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $academicInfos = $this->academicInfoService->getAllAcademicInfos($perPage);

            return response()->json([
                'status' => 'success',
                'data' => $academicInfos,
                'message' => 'All academic infos retrieved successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve academic infos',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function update(Request $request, string $userId, int $academicId): JsonResponse
    {
        try {
            $academicInfo = ApplicantAcademicInfo::findOrFail($academicId);
            
            $data = $request->except('new_documents');
            if ($request->hasFile('new_documents')) {
                $data['new_documents'] = $request->file('new_documents');
            }
            $updated = $this->academicInfoService->updateAcademicInfo(
                $academicInfo,
                $data
            );

            return response()->json([
                'status' => 'success',
                'data' => $updated,
                'message' => 'Academic info updated'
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

    public function destroy(string $userId, int $academicId): JsonResponse
    {
        try {
            $academicInfo = ApplicantAcademicInfo::findOrFail($academicId);
            $this->academicInfoService->deleteAcademicInfo($academicInfo);

            return response()->json([
                'status' => 'success',
                'message' => 'Academic record deleted'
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