<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\AddressRequest;
use App\Services\AddressInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AddressInfoController extends Controller
{
    public function __construct(
        private AddressInfoService $addressService
    ) {}

    public function store(AddressRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $addressInfo = $this->addressService->createAddressInfo($basicInfo, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Address information created successfully.',
            'data' => $addressInfo
        ], 201);
    }

    public function show(AddressRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $addressInfo = $this->addressService->getAddressInfo($basicInfo);

        return response()->json([
            'status' => 'success',
            'data' => $addressInfo
        ]);
    }

    public function update(AddressRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $addressInfo = $basicInfo->addressInfo;
        $updated = $this->addressService->updateAddressInfo($addressInfo, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Address information updated successfully.',
            'data' => $updated
        ]);
    }

    public function destroy(AddressRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $addressInfo = $basicInfo->addressInfo;
        $this->addressService->deleteAddressInfo($addressInfo);

        return response()->json([
            'status' => 'success',
            'message' => 'Address information deleted successfully.'
        ]);
    }
}