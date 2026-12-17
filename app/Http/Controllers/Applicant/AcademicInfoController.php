<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\AcademicRequest;
use App\Models\ApplicantAcademicInfo;
use App\Services\AcademicInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AcademicInfoController extends Controller
{
    public function __construct(
        private AcademicInfoService $academicService
    ) {}

    public function index(AcademicRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $records = $this->academicService->getAcademicInfos($basicInfo);

        return response()->json([
            'status' => 'success',
            'data'   => $records
        ]);
    }

    public function store(AcademicRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $record = $this->academicService->createAcademicInfo($basicInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Academic record created successfully.',
            'data'    => $record
        ], 201);
    }

    public function update(AcademicRequest $request, ApplicantAcademicInfo $academicInfo): JsonResponse
    {
        $updated = $this->academicService->updateAcademicInfo($academicInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Academic record updated successfully.',
            'data'    => $updated
        ]);
    }

    public function destroy(AcademicRequest $request, ApplicantAcademicInfo $academicInfo): JsonResponse
    {
        $this->academicService->deleteAcademicInfo($academicInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Academic record deleted successfully.'
        ]);
    }
}