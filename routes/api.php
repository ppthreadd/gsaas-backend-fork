<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GPMCAuthController;

use App\Http\Controllers\Applicant\ProfileController;
use App\Http\Controllers\Applicant\BasicInfoController as ApplicantBasicInfoController;
use App\Http\Controllers\Applicant\MiscInfoController as ApplicantMiscInfoController;
use App\Http\Controllers\Applicant\AddressInfoController as ApplicantAddressInfoController;
use App\Http\Controllers\Applicant\ContactInfoController as ApplicantContactInfoController;
use App\Http\Controllers\Applicant\AcademicInfoController as ApplicantAcademicInfoController;
use App\Http\Controllers\Applicant\EmploymentInfoController as ApplicantEmploymentInfoController;
use App\Http\Controllers\Applicant\OrganizationInfoController as ApplicantOrganizationInfoController;
use App\Http\Controllers\Applicant\ScholarshipInfoController as ApplicantScholarshipInfoController;
use App\Http\Controllers\Applicant\PublicationInfoController as ApplicantPublicationInfoController;

use App\Http\Controllers\Application\ApplicationInfoController;
use App\Http\Controllers\Application\GSApplicationController;
use App\Http\Controllers\Application\GPMCApplicationController;
use App\Http\Controllers\Referee\RecommendationController;

use App\Http\Controllers\Admin\BasicInfoController;
use App\Http\Controllers\Admin\MiscInfoController;
use App\Http\Controllers\Admin\AddressInfoController;
use App\Http\Controllers\Admin\ContactInfoController;
use App\Http\Controllers\Admin\EmploymentInfoController;
use App\Http\Controllers\Admin\OrganizationInfoController;
use App\Http\Controllers\Admin\ScholarshipInfoController;
use App\Http\Controllers\Admin\AcademicInfoController as AdminAcademicInfoController;
use App\Http\Controllers\Admin\ProgramController as AdminProgramController;
use App\Http\Controllers\Admin\CollegeController;
use App\Http\Controllers\Admin\FacultyUnitController;
use App\Http\Controllers\Admin\AcademicTermController;

use App\Http\Controllers\LocationController;
use App\Http\Controllers\Document\DocumentDownloadController;
use App\Http\Controllers\Document\ExportController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\AcademicTermPublicController;


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::get('/check-email', [AuthController::class, 'checkEmailExists'])->name('check-email');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::prefix('/applicant')->group(function () {
    Route::prefix('/basic-info')->group(function () {
        Route::post('/', [ApplicantBasicInfoController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:profile:create-own:personal-info']);
        Route::get('/', [ApplicantBasicInfoController::class, 'show'])
            ->middleware(['auth:sanctum', 'check-permission:profile:view-own:personal-info']);
        Route::put('/', [ApplicantBasicInfoController::class, 'update'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
        Route::delete('/', [ApplicantBasicInfoController::class, 'destroy'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);

        Route::get('/check-active', [ApplicantBasicInfoController::class, 'checkActiveApplication'])
            ->middleware(['auth:sanctum', 'check-permission:application:view-own:application-info']);
    });

    Route::prefix('/misc-info')->group(function () {
        Route::post('/', [ApplicantMiscInfoController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:profile:create-own:personal-info']);
        Route::get('/', [ApplicantMiscInfoController::class, 'show'])
            ->middleware(['auth:sanctum', 'check-permission:profile:view-own:personal-info']);
        Route::put('/', [ApplicantMiscInfoController::class, 'update'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
        Route::delete('/', [ApplicantMiscInfoController::class, 'destroy'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
    });

    Route::prefix('/address-info')->group(function () {
        Route::post('/', [ApplicantAddressInfoController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:profile:create-own:personal-info']);
        Route::get('/', [ApplicantAddressInfoController::class, 'show'])
            ->middleware(['auth:sanctum', 'check-permission:profile:view-own:personal-info']);
        Route::put('/', [ApplicantAddressInfoController::class, 'update'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
        Route::delete('/', [ApplicantAddressInfoController::class, 'destroy'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
    });

    Route::prefix('/contact-info')->group(function () {
        Route::post('/', [ApplicantContactInfoController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:profile:create-own:personal-info']);
        Route::get('/', [ApplicantContactInfoController::class, 'index'])
            ->middleware(['auth:sanctum', 'check-permission:profile:view-own:personal-info']);
        Route::put('/{contactInfo}', [ApplicantContactInfoController::class, 'update'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
        Route::delete('/{contactInfo}', [ApplicantContactInfoController::class, 'destroy'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
    });

    Route::prefix('/academic-info')->group(function () {
        Route::post('/', [ApplicantAcademicInfoController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:profile:create-own:personal-info']);
        Route::get('/', [ApplicantAcademicInfoController::class, 'index'])
            ->middleware(['auth:sanctum', 'check-permission:profile:view-own:personal-info']);
        Route::put('/{academicInfo}', [ApplicantAcademicInfoController::class, 'update'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
        Route::delete('/{academicInfo}', [ApplicantAcademicInfoController::class, 'destroy'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
    });

    Route::prefix('/employment-info')->group(function () {
        Route::post('/', [ApplicantEmploymentInfoController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:profile:create-own:personal-info']);
        Route::get('/', [ApplicantEmploymentInfoController::class, 'index'])
            ->middleware(['auth:sanctum', 'check-permission:profile:view-own:personal-info']);
        Route::put('/{employmentInfo}', [ApplicantEmploymentInfoController::class, 'update'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
        Route::delete('/{employmentInfo}', [ApplicantEmploymentInfoController::class, 'destroy'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
    });

    Route::prefix('/organization-info')->group(function () {
        Route::post('/', [ApplicantOrganizationInfoController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:profile:create-own:personal-info']);
        Route::get('/', [ApplicantOrganizationInfoController::class, 'index'])
            ->middleware(['auth:sanctum', 'check-permission:profile:view-own:personal-info']);
        Route::put('/{organizationInfo}', [ApplicantOrganizationInfoController::class, 'update'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
        Route::delete('/{organizationInfo}', [ApplicantOrganizationInfoController::class, 'destroy'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
    });

    Route::prefix('/scholarship-info')->group(function () {
        Route::post('/', [ApplicantScholarshipInfoController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:profile:create-own:personal-info']);
        Route::get('/', [ApplicantScholarshipInfoController::class, 'index'])
            ->middleware(['auth:sanctum', 'check-permission:profile:view-own:personal-info']);
        Route::put('/{scholarshipInfo}', [ApplicantScholarshipInfoController::class, 'update'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
        Route::delete('/{scholarshipInfo}', [ApplicantScholarshipInfoController::class, 'destroy'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
    });

    Route::prefix('/publication-info')->group(function () {
        Route::post('/', [ApplicantPublicationInfoController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:profile:create-own:personal-info']);
        Route::get('/', [ApplicantPublicationInfoController::class, 'index'])
            ->middleware(['auth:sanctum', 'check-permission:profile:view-own:personal-info']);
        Route::put('/{publicationInfo}', [ApplicantPublicationInfoController::class, 'update'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
        Route::delete('/{publicationInfo}', [ApplicantPublicationInfoController::class, 'destroy'])
            ->middleware(['auth:sanctum', 'check-permission:profile:edit-own:personal-info']);
    });

    Route::prefix('/profile')->group(function () {
        Route::post('/', [ProfileController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:profile:create-own:personal-info']);
        Route::get('/', [ProfileController::class, 'show'])
            ->middleware(['auth:sanctum', 'check-permission:profile:view-own:personal-info']);
    });

    Route::prefix('/application-info')->group(function () {
        Route::post('/', [ApplicationInfoController::class, 'store'])
            ->middleware(['auth:sanctum', 'check-permission:application:create-own:application-info']);
        Route::get('/', [ApplicationInfoController::class, 'index'])
            ->middleware(['auth:sanctum', 'check-permission:application:view-own:application-info']);
        Route::put('/{applicationInfo}', [ApplicationInfoController::class, 'update'])
            ->middleware(['auth:sanctum', 'check-permission:application:edit-own:application-info']);
        Route::patch('/{applicationInfo}/referees', [ApplicationInfoController::class, 'updateReferees'])
            ->middleware(['auth:sanctum', 'check-permission:application:edit-own:application-info']);
        Route::delete('/{applicationInfo}', [ApplicationInfoController::class, 'destroy'])
            ->middleware(['auth:sanctum', 'check-permission:application:delete-own:application-info']);

        Route::patch('/{applicationInfo}/submit', [ApplicationInfoController::class, 'submit'])
            ->middleware(['auth:sanctum', 'check-permission:application:edit-own:application-info']);
        Route::patch('/{applicationInfo}/withdraw', [ApplicationInfoController::class, 'withdraw'])
            ->middleware(['auth:sanctum', 'check-permission:application:withdraw-own:application-info']);

        Route::patch('/{applicationInfo}/respond-admission', [ApplicationInfoController::class, 'respondToAdmission'])
            ->middleware(['auth:sanctum', 'check-permission:application:edit-own:application-info']);
        Route::patch('/{applicationInfo}/accept-admission', [ApplicationInfoController::class, 'acceptAdmission'])
            ->middleware(['auth:sanctum', 'check-permission:application:edit-own:application-info']);
        Route::patch('/{applicationInfo}/decline-admission', [ApplicationInfoController::class, 'declineAdmission'])
            ->middleware(['auth:sanctum', 'check-permission:application:edit-own:application-info']);
        Route::patch('/{applicationInfo}/defer-admission', [ApplicationInfoController::class, 'deferAdmission'])
            ->middleware(['auth:sanctum', 'check-permission:application:edit-own:application-info']);

        // Deferral response endpoint
        Route::patch('/{applicationInfo}/respond-deferral', [ApplicationInfoController::class, 'respondToDeferral'])
            ->middleware(['auth:sanctum', 'check-permission:application:edit-own:application-info']);

        Route::get('/check-term/{term}', [ApplicationInfoController::class, 'checkTermExists'])
            ->middleware(['auth:sanctum', 'check-permission:application:view-own:application-info']);
    });
});

Route::prefix('/gs/application-info')->group(function () {
    Route::get('/search', [GSApplicationController::class, 'searchApplications'])
        ->middleware(['auth:sanctum', 'check-permission:application:screening:application-info']);
    Route::patch('/{applicationInfo}/approve-screening', [GSApplicationController::class, 'gsRecommend'])
        ->middleware(['auth:sanctum', 'check-permission:application:screening:application-info'])
        ->name('gs.application.recommend');
    Route::patch('/{applicationInfo}/return', [GSApplicationController::class, 'gsReturn'])
        ->middleware(['auth:sanctum', 'check-permission:application:screening:application-info'])
        ->name('gs.application.return');
    Route::patch('/{applicationInfo}/finalize', [GSApplicationController::class, 'deanFinalize'])
        ->middleware(['auth:sanctum', 'check-permission:application:admission:application-info']);
    Route::patch('/{applicationInfo}/rescind', [GSApplicationController::class, 'rescindToGSScreening'])
        ->middleware(['auth:sanctum', 'check-permission:application:screening:application-info']);
    Route::patch('/{applicationInfo}/rescind-applicant-decision', [GSApplicationController::class, 'rescindApplicantDecision'])
        ->middleware(['auth:sanctum', 'check-permission:application:admission:application-info']);
    Route::patch('/{applicationInfo}/accept-deferral', [GSApplicationController::class, 'acceptDeferral'])
        ->middleware(['auth:sanctum', 'check-permission:application:admission:application-info']);
        
    Route::get('reports', [GSApplicationController::class, 'applicationsReport']);
});
Route::prefix('/gpmc/application-info')->group(function () {
    Route::get('/search', [GPMCApplicationController::class, 'search'])
        ->middleware(['auth:sanctum']);
    Route::patch('/{application}/evaluate', [GPMCApplicationController::class, 'gpmcEvaluate'])
        ->middleware(['auth:sanctum', 'check-gpmc-permission:evaluate']);
    Route::patch('/{application}/finalize', [GPMCApplicationController::class, 'gpmcFinalize'])
        ->middleware(['auth:sanctum', 'check-gpmc-permission:final-review']);

    Route::get('reports', [GPMCApplicationController::class, 'applicationsReport'])
        ->middleware(['auth:sanctum']);
});

Route::prefix('/college')->group(function () {
    Route::get('/', [CollegeController::class, 'index']);
    Route::post('/', [CollegeController::class, 'store']);
    Route::put('/{college}', [CollegeController::class, 'update']);
    Route::delete('/{college}', [CollegeController::class, 'destroy']);

    Route::post('/import', [CollegeController::class, 'import'])
        ->middleware(['auth:sanctum', 'admin.only']);
});

Route::middleware(['auth:sanctum', 'admin.only'])->prefix('/admin')->group(function () {
    Route::prefix('applicants')->group(function () {
        Route::prefix('{user}/basic-info')->group(function () {
            Route::post('/', [BasicInfoController::class, 'store']);
            Route::get('/', [BasicInfoController::class, 'show']);
            Route::patch('/', [BasicInfoController::class, 'update']);
            Route::delete('/', [BasicInfoController::class, 'destroy']);
        });
        Route::get('/basic-info', [BasicInfoController::class, 'index']);

        // Misc Info Routes
        Route::prefix('{user}/misc-info')->group(function () {
            Route::post('/', [MiscInfoController::class, 'store']);
            Route::get('/', [MiscInfoController::class, 'show']);
            Route::patch('/', [MiscInfoController::class, 'update']);
            Route::delete('/', [MiscInfoController::class, 'destroy']);
        });
        Route::get('/misc-info', [MiscInfoController::class, 'index']);

        // Address Info Routes
        Route::prefix('{user}/address-info')->group(function () {
            Route::post('/', [AddressInfoController::class, 'store']);
            Route::get('/', [AddressInfoController::class, 'show']);
            Route::patch('/', [AddressInfoController::class, 'update']);
            Route::delete('/', [AddressInfoController::class, 'destroy']);
        });
        Route::get('/address-info', [AddressInfoController::class, 'index']);

        // Contact Info Routes
        Route::prefix('{user}/contact-info')->group(function () {
            Route::post('/', [ContactInfoController::class, 'store']);
            Route::get('/', [ContactInfoController::class, 'show']);
            Route::patch('/{contact}', [ContactInfoController::class, 'update']);
            Route::delete('/{contact}', [ContactInfoController::class, 'destroy']);
        });
        Route::get('/contact-info', [ContactInfoController::class, 'index']);


        // Employment Info Routes
        Route::prefix('{user}/employment-info')->group(function () {
            Route::post('/', [EmploymentInfoController::class, 'store']);
            Route::get('/', [EmploymentInfoController::class, 'show']);
            Route::patch('/{employment}', [EmploymentInfoController::class, 'update']);
            Route::delete('/{employment}', [EmploymentInfoController::class, 'destroy']);
        });
        Route::get('/employment-info', [EmploymentInfoController::class, 'index']);

        // Org Info Routes
        Route::prefix('{user}/org-info')->group(function () {
            Route::post('/', [OrganizationInfoController::class, 'store']);
            Route::get('/', [OrganizationInfoController::class, 'show']);
            Route::patch('/{org}', [OrganizationInfoController::class, 'update']);
            Route::delete('/{org}', [OrganizationInfoController::class, 'destroy']);
        });
        Route::get('/org-info', [OrganizationInfoController::class, 'index']);

        // Scholarship Info Routes
        Route::prefix('{user}/scholarship-info')->group(function () {
            Route::post('/', [ScholarshipInfoController::class, 'store']);
            Route::get('/', [ScholarshipInfoController::class, 'show']);
            Route::patch('/{scholarship}', [ScholarshipInfoController::class, 'update']);
            Route::delete('/{scholarship}', [ScholarshipInfoController::class, 'destroy']);
        });
        Route::get('/scholarship-info', [ScholarshipInfoController::class, 'index']);

        // Academic Info Routes
        Route::prefix('{user}/academic-info')->group(function () {
            Route::post('/', [AdminAcademicInfoController::class, 'store']);
            Route::get('/', [AdminAcademicInfoController::class, 'show']);
            Route::patch('/{academic}', [AdminAcademicInfoController::class, 'update']);
            Route::delete('/{academic}', [AdminAcademicInfoController::class, 'destroy']);
        });
        Route::get('/academic-info', [AdminAcademicInfoController::class, 'index']);
    });

    // Faculty Unit Routes
    Route::prefix('/faculty-unit')->group(function () {
        Route::get('/', [FacultyUnitController::class, 'index']);
        Route::post('/', [FacultyUnitController::class, 'store']);
        Route::put('/{facultyUnit}', [FacultyUnitController::class, 'update']);
        Route::delete('/{facultyUnit}', [FacultyUnitController::class, 'destroy']);

        Route::post('/import', [FacultyUnitController::class, 'import']);
    });

    Route::prefix('gpmc')->group(function () {
        Route::get('/', [GPMCAuthController::class, 'index']);
        Route::post('/', [GPMCAuthController::class, 'store']);
        Route::patch('/{user}', [GPMCAuthController::class, 'update']);
        Route::delete('/{user}', [GPMCAuthController::class, 'destroy']);
    });

    Route::middleware(['auth:sanctum', 'admin.only'])->prefix('programs')->group(function () {
        Route::post('/', [AdminProgramController::class, 'store']);
        Route::post('/bulk', [AdminProgramController::class, 'bulkStore']);

        Route::put('/', [AdminProgramController::class, 'updateAllDeadlines']);
        Route::put('/{program}', [AdminProgramController::class, 'update']);
        Route::patch('/deadlines', [AdminProgramController::class, 'updateAllDeadlines']);

        Route::delete('/{program}', [AdminProgramController::class, 'destroy']);
    });
});

// Program Viewing Routes (All Users)
Route::prefix('programs')->group(function () {
    Route::get('', [AdminProgramController::class, 'index']);
    Route::get('/degrees/{degree}', [AdminProgramController::class, 'programsByDegree']);
    Route::get('/degrees/{degree}/specializations/{program}', [AdminProgramController::class, 'specializationsByProgram']);

    Route::get('all-select', [ProgramController::class, 'selectOptions'])
        ->middleware(['auth:sanctum']);
    Route::get('gpmc-select', [ProgramController::class, 'userSelectOptions'])
        ->middleware(['auth:sanctum']);
});

// Password Reset Routes
Route::post('/password-reset', [AuthController::class, 'forgotPassword']);
Route::patch('/password-reset', [AuthController::class, 'resetPassword']);

Route::prefix('locations')->group(function () {
    Route::post('import', [LocationController::class, 'import'])
        ->middleware(['auth:sanctum', 'admin.only']);
    Route::get('countries', [LocationController::class, 'countries']);
    Route::get('countries/{country}/divisions', [LocationController::class, 'divisions']);
    Route::get('divisions/{division}/cities', [LocationController::class, 'cities']);
    Route::get('cities/{city}/zip-codes', [LocationController::class, 'zipCodes']);
});

Route::middleware(['auth:sanctum'])->prefix('/academic-terms')->group(function () {
    Route::get('/', [AcademicTermController::class, 'index']);
    Route::post('/', [AcademicTermController::class, 'store'])
        ->middleware(['admin.only']);
    Route::patch('/{term}', [AcademicTermController::class, 'update'])
        ->middleware(['admin.only']);;
    Route::delete('/{term}', [AcademicTermController::class, 'destroy'])
        ->middleware(['admin.only']);

    Route::get('/non-closed', [AcademicTermPublicController::class, 'getNonClosedTerms'])
        ->middleware(['auth:sanctum']);
    Route::get('/active', [AcademicTermPublicController::class, 'getActiveTerms'])
        ->middleware(['auth:sanctum']);
    Route::get('/future', [AcademicTermPublicController::class, 'getFutureTerms'])
        ->middleware(['auth:sanctum']);
});

Route::prefix('download')->group(function () {
    // Signed URLs — no auth middleware, signature is the auth mechanism
    Route::prefix('signed')->group(function () {
        Route::get('/academic-info/{academicInfo}/{documentId}', [DocumentDownloadController::class, 'downloadAcademicDocumentSigned'])
            ->name('download.academic.signed');
        Route::get('/application-info/{application}/{documentId}', [DocumentDownloadController::class, 'downloadApplicationDocumentSigned'])
            ->name('download.application.signed');
    });

    // Authenticated document downloads
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('/academic-info/{academicInfo}/{documentId}', [DocumentDownloadController::class, 'downloadAcademicDocument']);
        Route::get('/application-info/{application}/{documentId}', [DocumentDownloadController::class, 'downloadApplicationDocument']);
    });

    // CSV exports — admin only
    Route::middleware(['auth:sanctum', 'admin.only'])->group(function () {
        Route::get('gs/applications-csv/{termId}', [ExportController::class, 'gsApplications'])->name('export.applications.gs');
        Route::get('gs/admissions-csv/{termId}', [ExportController::class, 'admissions'])->name('export.admissions');
        Route::get('gs/audit-logs-csv/{termId}', [ExportController::class, 'auditLogs'])->name('export.audit-logs');
    });

    // CSV exports — GPMC users
    Route::get('gpmc/applications-csv/{termId}', [ExportController::class, 'gpmcApplications'])
        ->middleware(['auth:sanctum'])
        ->name('export.gpmc');
});

Route::prefix('referee')->group(function () {
    Route::get('/{token}/check', [RecommendationController::class, 'checkValidToken']);
    Route::post('/{token}', [RecommendationController::class, 'submit']);
});
