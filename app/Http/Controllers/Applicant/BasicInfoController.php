<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\BasicRequest;
use Illuminate\Http\Request;
use App\Models\ApplicantBasicInfo;
use App\Services\BasicInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class BasicInfoController extends Controller
{
    public function __construct(
        private BasicInfoService $basicInfoService
    ) {}

    public function store(BasicRequest $request): JsonResponse
    {
        $user = Auth::user();
        $basicInfo = $this->basicInfoService->createBasicInfo($user, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Basic information created successfully.',
            'data'    => $basicInfo
        ], 201);
    }

    public function show(): JsonResponse
    {
        $user = Auth::user();
        $basicInfo = $this->basicInfoService->getBasicInfo($user);

        return response()->json([
            'status' => 'success',
            'data'   => $basicInfo
        ]);
    }

    public function update(BasicRequest $request): JsonResponse
    {
        $user = Auth::user();
        $basicInfo = $user->basicInfo;
        $updated = $this->basicInfoService->updateBasicInfo($basicInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Basic information updated successfully.',
            'data'    => $updated
        ]);
    }

    public function destroy(BasicRequest $request): JsonResponse
    {
        $user = Auth::user();
        $basicInfo = $user->basicInfo;
        $this->basicInfoService->deleteBasicInfo($basicInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Basic information deleted successfully.'
        ]);
    }

    public function checkActiveApplication(Request $request): JsonResponse
    {
        $user = Auth::user();
        $exists = $this->basicInfoService->hasActiveApplication($user);
        return response()->json($exists);
    }
}