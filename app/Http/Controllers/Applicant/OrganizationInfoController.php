<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\OrganizationRequest;
use App\Models\ApplicantOrganizationInfo;
use App\Services\OrganizationInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class OrganizationInfoController extends Controller
{
    public function __construct(
        private OrganizationInfoService $organizationService
    ) {}

    public function index(OrganizationRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $records = $this->organizationService->getOrganizationInfos($basicInfo);

        return response()->json([
            'status' => 'success',
            'data'   => $records
        ]);
    }

    public function store(OrganizationRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $record = $this->organizationService->createOrganizationInfo($basicInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Organization record created successfully.',
            'data'    => $record
        ], 201);
    }

    public function update(OrganizationRequest $request, ApplicantOrganizationInfo $organizationInfo): JsonResponse
    {
        $updated = $this->organizationService->updateOrganizationInfo($organizationInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Organization record updated successfully.',
            'data'    => $updated
        ]);
    }

    public function destroy(OrganizationRequest $request, ApplicantOrganizationInfo $organizationInfo): JsonResponse
    {
        $this->organizationService->deleteOrganizationInfo($organizationInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Organization record deleted successfully.'
        ]);
    }
}