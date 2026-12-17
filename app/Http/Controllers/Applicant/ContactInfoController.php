<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\ContactRequest;
use App\Models\ApplicantContactInfo;
use App\Services\ContactInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ContactInfoController extends Controller
{
    public function __construct(
        private ContactInfoService $contactService
    ) {}

    public function index(ContactRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $records = $this->contactService->getContactInfos($basicInfo);

        return response()->json([
            'status' => 'success',
            'data'   => $records
        ]);
    }

    public function store(ContactRequest $request): JsonResponse
    {
        $basicInfo = Auth::user()->basicInfo;
        $record = $this->contactService->createContactInfo($basicInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Contact record created successfully.',
            'data'    => $record
        ], 201);
    }

    public function update(ContactRequest $request, ApplicantContactInfo $contactInfo): JsonResponse
    {
        $updated = $this->contactService->updateContactInfo($contactInfo, $request->validated());

        return response()->json([
            'status'  => 'success',
            'message' => 'Contact record updated successfully.',
            'data'    => $updated
        ]);
    }

    public function destroy(ContactRequest $request, ApplicantContactInfo $contactInfo): JsonResponse
    {
        $this->contactService->deleteContactInfo($contactInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Contact record deleted successfully.'
        ]);
    }
}