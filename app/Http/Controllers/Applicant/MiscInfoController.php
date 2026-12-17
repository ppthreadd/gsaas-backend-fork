<?php
namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\MiscRequest;
use App\Services\MiscInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class MiscInfoController extends Controller
{
    public function __construct(
        private MiscInfoService $miscService
    ) {}

    public function store(MiscRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $miscInfo = $this->miscService->createMiscInfo($basicInfo, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Miscellaneous information created successfully.',
            'data' => $miscInfo
        ], 201);
    }

    public function show(MiscRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $miscInfo = $this->miscService->getMiscInfo($basicInfo);

        return response()->json([
            'status' => 'success',
            'data' => $miscInfo
        ]);
    }

    public function update(MiscRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $miscInfo = $basicInfo->miscInfo; // exists per authorization
        $updated = $this->miscService->updateMiscInfo($miscInfo, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Miscellaneous information updated successfully.',
            'data' => $updated
        ]);
    }

    public function destroy(MiscRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $miscInfo = $basicInfo->miscInfo;
        $this->miscService->deleteMiscInfo($miscInfo);

        return response()->json([
            'status' => 'success',
            'message' => 'Miscellaneous information deleted successfully.'
        ]);
    }
}