<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\PublicationRequest;
use App\Models\ApplicantPublicationInfo;
use App\Services\PublicationInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class PublicationInfoController extends Controller
{
    public function __construct(
        private PublicationInfoService $publicationService
    ) {}

    public function index(PublicationRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $records = $this->publicationService->getPublicationInfos($basicInfo);

        return response()->json([
            'status' => 'success',
            'data'   => $records
        ]);
    }

    public function store(PublicationRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $record = $this->publicationService->createPublicationInfo($basicInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Publication record created successfully.',
            'data'    => $record
        ], 201);
    }

    public function update(PublicationRequest $request, ApplicantPublicationInfo $publicationInfo): JsonResponse
    {
        $updated = $this->publicationService->updatePublicationInfo($publicationInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Publication record updated successfully.',
            'data'    => $updated
        ]);
    }

    public function destroy(PublicationRequest $request, ApplicantPublicationInfo $publicationInfo): JsonResponse
    {
        $this->publicationService->deletePublicationInfo($publicationInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Publication record deleted successfully.'
        ]);
    }
}