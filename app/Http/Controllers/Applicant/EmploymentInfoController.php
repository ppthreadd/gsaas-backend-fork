<?php
namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\EmploymentRequest;
use App\Models\ApplicantBasicInfo;
use App\Models\ApplicantEmploymentInfo;
use App\Services\EmploymentInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class EmploymentInfoController extends Controller
{
    public function __construct(
        private EmploymentInfoService $employmentService
    ) {}

    public function store(EmploymentRequest $request): JsonResponse
    {
        $basicInfo = ApplicantBasicInfo::where('user_id', Auth::id())->firstOrFail();
        $employmentInfo = $this->employmentService->createEmploymentInfo($basicInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Employment information created successfully.',
            'data'    => $employmentInfo
        ], 201);
    }

    public function index(EmploymentRequest $request): JsonResponse
    {
        $basicInfo = ApplicantBasicInfo::where('user_id', Auth::id())->firstOrFail();

        $employmentInfos = $this->employmentService->getEmploymentInfos($basicInfo);

        return response()->json([
            'status' => 'success',
            'data'   => $employmentInfos
        ]);
    }

    public function update(EmploymentRequest $request, ApplicantEmploymentInfo $employmentInfo): JsonResponse
    {
        $updated = $this->employmentService->updateEmploymentInfo($employmentInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Employment information updated successfully.',
            'data'    => $updated
        ]);
    }

    public function destroy(EmploymentRequest $request, ApplicantEmploymentInfo $employmentInfo): JsonResponse
    {
        $this->employmentService->deleteEmploymentInfo($employmentInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Employment record deleted successfully.'
        ]);
    }
}