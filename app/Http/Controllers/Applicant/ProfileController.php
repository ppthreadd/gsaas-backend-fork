<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

use App\Services\BasicInfoService;
use App\Services\MiscInfoService;
use App\Services\AddressInfoService;
use App\Services\ContactInfoService;
use App\Services\EmploymentInfoService;
use App\Services\OrganizationInfoService;
use App\Services\ScholarshipInfoService;
use App\Services\PublicationInfoService;
use App\Services\AcademicInfoService;

class ProfileController extends Controller
{
    public function __construct(
        private BasicInfoService $basicInfoService,
        private MiscInfoService $miscInfoService,
        private AddressInfoService $addressInfoService,
        private ContactInfoService $contactInfoService,
        private EmploymentInfoService $employmentInfoService,
        private OrganizationInfoService $organizationInfoService,
        private ScholarshipInfoService $scholarshipInfoService,
        private PublicationInfoService $publicationInfoService,
        private AcademicInfoService $academicInfoService
    ) {}

    /**
     * Create profile with basic info section
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'basic_info.first_name' => 'required|string|max:100',
            'basic_info.middle_name' => 'nullable|string|max:100',
            'basic_info.last_name' => 'required|string|max:100',
            'basic_info.suffix' => 'nullable|string|max:100',
            'basic_info.sex' => 'required|string|max:50',
            'basic_info.date_of_birth' => 'required|date',
            'basic_info.citizenship' => 'required|string|max:100',
            'basic_info.civil_status' => 'required|string',
            'basic_info.religion' => 'nullable|string|max:100',

            'misc_info.is_applying_for_scholarship' => 'required|boolean',
            'misc_info.scholarship' => [
                'nullable',
                'string',
                'max:100',
                'required_if:misc_info.is_applying_for_scholarship,true'
            ],
            'misc_info.planned_enrollment_status' => 'required|string|max:100',

            'address_info.street_address' => 'required|string|max:255',
            'address_info.zip_code_id' => 'required|exists:zip_codes,id',

            'contact_infos' => 'required|array|max:255',
            'contact_infos.*.contact_type' => 'required|string|max:50',
            'contact_infos.*.contact_details' => 'required|string|max:255',

            'employment_infos' => 'nullable|array',
            'employment_infos.*.position' => 'required|string|max:100',
            'employment_infos.*.institution' => 'required|string|max:100',
            'employment_infos.*.street_address' => 'required|string|max:255',
            'employment_infos.*.zip_code_id' => 'required|exists:zip_codes,id',
            'employment_infos.*.employer_contact_number' => 'required|string|max:50',
            'employment_infos.*.employer_email' => 'required|email|max:100',
            'employment_infos.*.is_active' => 'required|boolean',
            'employment_infos.*.year_start' => 'required|integer|min:1900|max:'.(date('Y') + 1),
            'employment_infos.*.year_end' => [
                'required_if:employment_infos.*.is_active,false',
                'integer',
                'min:1900',
                'max:'.(date('Y') + 1),
                'after_or_equal:employment_infos.*.year_start'
            ],

            'org_infos' => 'nullable|array',
            'org_infos.*.organization' => 'required|string|max:100',
            'org_infos.*.position' => 'required|string|max:100',
            'org_infos.*.is_active' => 'required|boolean',
            'org_infos.*.year_start' => 'required|integer|min:1900|max:'.(date('Y') + 1),
            'org_infos.*.year_end' => [
                'required_if:org_infos.*.is_active,false',
                'integer',
                'min:1900',
                'max:'.(date('Y') + 1),
                'after_or_equal:org_infos.*.year_start'
            ],

            'scholarship_infos' => 'nullable|array',
            'scholarship_infos.*.institution' => 'required|string|max:100',
            'scholarship_infos.*.award' => 'required|string|max:100',
            'scholarship_infos.*.year_received' => 'required|integer|min:1900|max:'.(date('Y') + 1),

            'publication_infos' => 'nullable|array',
            'publication_infos.*.title' => 'required|string|max:200',
            'publication_infos.*.is_published' => 'required|boolean',
            'publication_infos.*.info' => 'nullable|string',

            'academic_infos' => 'required|array',
            'academic_infos.*.institution_name' => 'required|string|max:150',
            'academic_infos.*.degree_level' => 'required|string|max:50',
            'academic_infos.*.degree_received' => 'required|string|max:100',
            'academic_infos.*.year_received' => 'required|digits:4|integer',
            'academic_infos.*.specialization_major' => 'nullable|string|max:100',
            'academic_infos.*.documents' => 'required|array|min:1',
            'academic_infos.*.documents.*.type' => 'required|string',
            'academic_infos.*.documents.*.file' => 'file|max:5120|mimes:pdf,doc,docx,jpg,png'
        ]);

        try {
            $basicInfo = $this->basicInfoService->createBasicInfo(
                Auth::user(),
                $request->input('basic_info')
            );
            $miscInfo = $this->miscInfoService->createMiscInfo(
                $basicInfo,
                $request->input('misc_info')
            );
            $addressInfo = $this->addressInfoService->upsertAddressInfo(
                $basicInfo,
                $request->input('address_info')
            );
            foreach ($request->input('contact_infos', []) as $contactData) {
                $contactInfos[] = $this->contactInfoService->createContactInfo(
                    $basicInfo,
                    $contactData
                );
            }
            foreach ($request->input('employment_infos', []) as $employmentData) {
                $employmentInfos[] = $this->employmentInfoService->createEmploymentInfo(
                    $basicInfo,
                    $employmentData
                );
            }
            foreach ($request->input('org_infos', []) as $orgData) {
                $orgInfos[] = $this->organizationInfoService->createOrganizationInfo(
                    $basicInfo,
                    $orgData
                );
            }
            foreach ($request->input('scholarship_infos', []) as $scholarshipData) {
                $this->scholarshipInfoService->createScholarshipInfo(
                    $basicInfo,
                    $scholarshipData
                );
            }
            foreach ($request->input('publication_infos', []) as $publicationData) {
                $this->publicationInfoService->createPublicationInfo(
                    $basicInfo,
                    $publicationData
                );
            }
            foreach ($request->input('academic_infos', []) as $index => $academicData) {
                $files = $request->file("academic_infos.$index.documents");
                if ($files) {
                    foreach ($files as $subIndex => $fileWrapper) {
                        $academicData['documents'][$subIndex]['file'] = $fileWrapper['file'];
                    }
                }
                $academicInfos[] = $this->academicInfoService->createAcademicInfo(
                    $basicInfo,
                    $academicData
                );
            }

            return response()->json([
                'message' => 'Profile created successfully',
                'data' => [
                    'basic_info' => $basicInfo,
                    'misc_info' => $miscInfo,
                    'address_info' => $addressInfo,
                    'contact_infos' => $contactInfos ?? [],
                    'employment_infos' => $employmentInfos ?? [],
                    'org_infos' => $orgInfos ?? [],
                    'scholarship_infos' => $scholarshipInfos ?? [],
                    'publication_infos' => $publicationInfos ?? [],
                    'academic_infos' => $academicInfos ?? []
                ]
            ], 201);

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
            ], $e->getCode()? : 500);
        }
    }

    /**
     * Retrieve the full profile for the authenticated user.
     */
    public function show(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $basicInfo = $this->basicInfoService->getBasicInfo($user);

            if (!$basicInfo) {
                return response()->json([
                    'success' => false,
                    'message' => 'No profile found. Please create one to proceed.'
                ], 200);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'basic_info'       => $basicInfo,
                    'misc_info'        => $this->miscInfoService->getMiscInfo($basicInfo),
                    'address_info'     => $this->addressInfoService->getAddressInfo($basicInfo),
                    'contact_infos'    => $this->contactInfoService->getContactInfos($basicInfo),
                    'org_infos'        => $this->organizationInfoService->getOrganizationInfos($basicInfo),
                    'scholarship_infos'=> $this->scholarshipInfoService->getScholarshipInfos($basicInfo),
                    'publication_infos'=> $this->publicationInfoService->getPublicationInfos($basicInfo),
                    'academic_infos'   => $this->academicInfoService->getAcademicInfos($basicInfo),
                ]
            ], 200);

        } catch (\Exception $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving profile information.',
                'error'   => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}