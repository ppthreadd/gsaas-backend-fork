<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\ScholarshipRequest;
use App\Models\ApplicantScholarshipInfo;
use App\Services\ScholarshipInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ScholarshipInfoController extends Controller
{
    public function __construct(
        private ScholarshipInfoService $scholarshipService
    ) {}

    public function index(ScholarshipRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $records = $this->scholarshipService->getScholarshipInfos($basicInfo);

        return response()->json([
            'status' => 'success',
            'data'   => $records
        ]);
    }

    public function store(ScholarshipRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $record = $this->scholarshipService->createScholarshipInfo($basicInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Scholarship record created successfully.',
            'data'    => $record
        ], 201);
    }

    public function update(ScholarshipRequest $request, ApplicantScholarshipInfo $scholarshipInfo): JsonResponse
    {
        $updated = $this->scholarshipService->updateScholarshipInfo($scholarshipInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Scholarship record updated successfully.',
            'data'    => $updated
        ]);
    }

    public function destroy(ScholarshipRequest $request, ApplicantScholarshipInfo $scholarshipInfo): JsonResponse
    {
        $this->scholarshipService->deleteScholarshipInfo($scholarshipInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Scholarship record deleted successfully.'
        ]);
    }
}