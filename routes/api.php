<?php

use App\Http\Controllers\API\ActivityController;
use App\Http\Controllers\API\ActivityPhotoController;
use App\Http\Controllers\API\ActivityPhotoPrintController;
use App\Http\Controllers\API\AssessmentDetailController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\BillingController;
use App\Http\Controllers\API\BillingReportController;
use App\Http\Controllers\API\ChildController;
use App\Http\Controllers\API\ChildGuardianController;
use App\Http\Controllers\API\CityController;
use App\Http\Controllers\API\ClinicController;
use App\Http\Controllers\API\GuardianController;
use App\Http\Controllers\API\GuardianRoleController;
use App\Http\Controllers\API\MasterDataController;
use App\Http\Controllers\API\MilestoneCurriculumController;
use App\Http\Controllers\API\MilestoneProgressReportController;
use App\Http\Controllers\API\MonthlyAttendanceReportController;
use App\Http\Controllers\API\PayerController;
use App\Http\Controllers\API\ProgramCategoryController;
use App\Http\Controllers\API\ProgramCategorySessionController;
use App\Http\Controllers\API\ProgramCategorySessionTimeController;
use App\Http\Controllers\API\ProgramController;
use App\Http\Controllers\API\ProgramTrackController;
use App\Http\Controllers\API\PublicRegistrationController;
use App\Http\Controllers\API\PublicRegistrationSettingsController;
use App\Http\Controllers\API\RegistrationController;
use App\Http\Controllers\API\RoomController;
use App\Http\Controllers\API\SchoolClassController;
use App\Http\Controllers\API\SchoolController;
use App\Http\Controllers\API\SchoolEducationController;
use App\Http\Controllers\API\SchoolScheduleController;
use App\Http\Controllers\API\SchoolSessionsReportController;
use App\Http\Controllers\API\StaffController;
use App\Http\Controllers\API\StaffRoleController;
use App\Http\Controllers\API\TherapySessionController;
use App\Http\Controllers\API\TherapySessionStatusController;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// ======================
// TEST
// ======================

Route::get('/test', function () {

    return response()->json([
        'message' => 'API jalan bro',
    ]);

});

Route::get('/ping', function () {

    return response()->json([
        'ok' => true,
    ]);

});

Route::get('/db-ping', function () {

    DB::select('SELECT 1');

    return response()->json([
        'ok' => true,
    ]);

});

// ======================
// PUBLIC
// ======================

// AUTH

Route::post(
    '/login',
    [AuthController::class, 'login']
);

// PUBLIC LOOKUP

Route::get(
    '/master-data',
    [MasterDataController::class, 'index']
);

Route::get(
    '/guardian-roles',
    [GuardianRoleController::class,
        'index']
);

Route::get(
    '/programs',
    [ProgramController::class,
        'index']
);

Route::get(
    '/payers',
    [PayerController::class,
        'index']
);

Route::get(
    '/cities',
    [CityController::class,
        'index']
);

Route::get(
    '/schools',
    [SchoolController::class,
        'index']
);

Route::get(
    '/school-classes',
    [SchoolClassController::class,
        'index']
);

Route::get(
    '/school-educations',
    [SchoolEducationController::class,
        'index']
);

Route::get(
    '/rooms',
    [RoomController::class,
        'index']
);

Route::get(
    '/public/billings/{token}',
    [BillingController::class, 'publicShowByToken']
);

Route::post(
    '/public/billings/{token}/upload-receipt',
    [BillingController::class, 'uploadReceiptByToken']
);

// PUBLIC UPLOAD

Route::post(
    '/invoice-upload/{token}',
    [RegistrationController::class,
        'uploadReceiptByToken']
)->middleware('throttle:10,1');

Route::get(
    '/invoice-upload/{token}',
    [RegistrationController::class,
        'invoiceByToken']
);

// PUBLIC REGISTRATION
Route::get(
    '/public-registration/status',
    [PublicRegistrationSettingsController::class, 'publicStatus']
);

Route::post(
    '/public-registrations',
    [PublicRegistrationController::class, 'store']
)->middleware('throttle:10,1');

// ======================
// PROTECTED
// ======================

Route::middleware([
    'auth:sanctum',
    'daily.session',
])->group(function () {

    // ======================
    // AUTH
    // ======================

    Route::get(
        '/me',
        [AuthController::class, 'me']
    );

    Route::post(
        '/logout',
        [AuthController::class, 'logout']
    );

    Route::post(
        '/registrations/{registration}/generate-invoice-link',
        [RegistrationController::class,
            'generateInvoiceLink']
    );

    Route::put(
        '/change-password',
        [AuthController::class, 'changePassword']
    );

    Route::get(
        '/school-schedule/context',
        [SchoolScheduleController::class, 'context']
    );

    Route::put(
        '/registrations/{registration}/assessment-appointment',
        [AssessmentDetailController::class, 'updateAppointment']
    );

    Route::post(
        '/registrations/{registration}/assessment-report',
        [AssessmentDetailController::class, 'uploadReport']
    );

    Route::get(
        '/registrations/{registration}/assessment-report',
        [AssessmentDetailController::class, 'downloadReport']
    );

    Route::get(
        '/school-schedule/calendar',
        [SchoolScheduleController::class, 'calendar']
    );

    Route::post(
        '/school-schedule/submissions',
        [SchoolScheduleController::class, 'submit']
    );

    // ======================
    // MASTER DATA
    // ======================

    Route::apiResource(
        'children',
        ChildController::class
    );

    Route::apiResource(
        'guardians',
        GuardianController::class
    );

    Route::apiResource(
        'staff',
        StaffController::class
    );

    Route::apiResource(
        'staff-roles',
        StaffRoleController::class
    );

    Route::apiResource(
        'schools',
        SchoolController::class
    );

    Route::apiResource(
        'school-classes',
        SchoolClassController::class
    );

    Route::apiResource(
        'school-educations',
        SchoolEducationController::class
    );

    Route::apiResource(
        'clinics',
        ClinicController::class
    );

    Route::apiResource(
        'payers',
        PayerController::class
    );

    Route::apiResource(
        'programs',
        ProgramController::class
    );

    Route::patch(
        'programs/{program}/activate',
        [ProgramController::class, 'activate']
    );

    Route::patch(
        'programs/{program}/deactivate',
        [ProgramController::class, 'deactivate']
    );

    Route::get(
        '/program-categories/{programCategory}/session-times',
        [ProgramCategorySessionTimeController::class, 'index']
    );

    Route::get(
        'program-category-sessions',
        [ProgramCategorySessionController::class, 'index']
    );

    Route::put(
        'program-category-sessions/{programCategorySession}',
        [ProgramCategorySessionController::class, 'update']
    );

    Route::patch(
        'program-category-sessions/{programCategorySession}/toggle-status',
        [ProgramCategorySessionController::class, 'toggleStatus']
    );

    Route::get(
        'program-categories',
        [ProgramCategoryController::class, 'index']
    );

    Route::post(
        'program-categories',
        [ProgramCategoryController::class, 'store']
    );

    Route::get(
        'program-categories/{programCategory}/tracks',
        [ProgramTrackController::class, 'index']
    );

    Route::post(
        'program-categories/{programCategory}/tracks',
        [ProgramTrackController::class, 'store']
    );

    Route::put(
        'program-tracks/{programTrack}',
        [ProgramTrackController::class, 'update']
    );

    Route::post(
        'program-tracks/{programTrack}/classes',
        [ProgramTrackController::class, 'storeClass']
    );

    Route::patch(
        'program-track-classes/{programTrackClass}',
        [ProgramTrackController::class, 'updateClass']
    );

    Route::apiResource(
        'guardian-roles',
        GuardianRoleController::class
    );

    Route::apiResource(
        'cities',
        CityController::class
    );

    Route::apiResource(
        'rooms',
        RoomController::class
    );

    Route::get(
        '/therapy-session-statuses',
        [TherapySessionStatusController::class, 'index']
    );

    // ======================
    // TRANSACTIONS
    // ======================

    Route::get(
        '/settings/public-registration',
        [PublicRegistrationSettingsController::class, 'show']
    );

    Route::put(
        '/settings/public-registration',
        [PublicRegistrationSettingsController::class, 'update']
    );

    Route::apiResource(
        'registrations',
        RegistrationController::class
    );

    Route::patch(
        '/registrations/{registration}/status',
        [RegistrationController::class, 'updateStatus']
    );

    Route::post(
        '/therapy-sessions/generate',
        [TherapySessionController::class, 'generate']
    );

    Route::post(
        '/therapy-sessions/bulk-validate',
        [TherapySessionController::class, 'bulkValidate']
    );

    Route::post(
        '/therapy-sessions/bulk',
        [TherapySessionController::class, 'bulkStore']
    );

    Route::get(
        'therapy-sessions/availability',
        [TherapySessionController::class, 'availability']
    );

    Route::get(
        'therapy-sessions/grid',
        [TherapySessionController::class, 'grid']
    );

    Route::get(
        'therapy-sessions/grid-demo',
        [TherapySessionController::class, 'gridDemo']
    );

    Route::put(
        'therapy-sessions/{id}/allow-late-activity',
        [TherapySessionController::class, 'allowLateActivity']
    );

    Route::patch(
        'therapy-sessions/{therapySession}/mark-alpha',
        [TherapySessionController::class, 'markAlpha']
    );

    Route::patch(
        '/therapy-sessions/{therapySession}/status',
        [TherapySessionController::class, 'updateStatus']
    );

    Route::get(
        '/program-category-session-times',
        [ProgramCategorySessionTimeController::class, 'index']
    );

    Route::get(
        '/therapy-sessions/activity-children',
        [TherapySessionController::class, 'activityChildren']
    );

    Route::apiResource(
        'therapy-sessions',
        TherapySessionController::class
    );

    Route::post(
        '/billings/{id}/approve',
        [BillingController::class, 'approve']
    );

    Route::post(
        '/billings/{id}/reject',
        [BillingController::class, 'reject']
    );

    Route::get(
        '/billings/{id}/pdf',
        [BillingController::class, 'downloadPdf']
    );

    // ======================
    // REGISTRATION
    // ======================

    Route::get(
        '/registrations/{id}',
        [RegistrationController::class, 'show']
    );

    Route::post(
        '/registrations/{id}/upload-receipt',
        [RegistrationController::class, 'uploadReceipt']
    );

    Route::put(
        '/registrations/{id}/mark-paid',
        [RegistrationController::class, 'markPaid']
    );

    Route::get(
        '/registration-edit-master-data/{id}',
        [RegistrationController::class,
            'editMasterData']
    );

    Route::post(
        '/registrations/{id}/generate-billing',
        [BillingController::class, 'generateBilling']
    );

    Route::get(
        '/registrations/{id}/billing-preview',
        [BillingController::class, 'previewGeneration']
    );

    Route::get(
        '/billings/{id}',
        [BillingController::class, 'show']
    );

    Route::post(
        '/billings/{id}/cancel',
        [BillingController::class, 'cancel']
    );

    // ======================
    // REPORTS
    // ======================

    Route::get(
        '/reports/billing',
        [
            BillingReportController::class,
            'index',
        ]
    );

    Route::get(
        '/reports/school-sessions',
        [SchoolSessionsReportController::class, 'index']
    );

    Route::get(
        '/reports/monthly-attendance',
        [MonthlyAttendanceReportController::class, 'index']
    );

    // ======================
    // MILESTONE PROGRESS REPORTS
    // ======================

    Route::get('/milestone-reports/children', [MilestoneProgressReportController::class, 'children']);
    Route::get('/milestone-reports', [MilestoneProgressReportController::class, 'index']);
    Route::post('/milestone-reports', [MilestoneProgressReportController::class, 'store']);
    Route::put('/milestone-reports/{report}', [MilestoneProgressReportController::class, 'updateDraft']);
    Route::post('/milestone-reports/{report}/publish', [MilestoneProgressReportController::class, 'publish']);
    Route::get('/milestone-reports/{report}/pdf', [MilestoneProgressReportController::class, 'downloadPdf']);
    Route::get('/milestone-reports/{report}', [MilestoneProgressReportController::class, 'show']);
    Route::delete('/milestone-reports/{report}', [MilestoneProgressReportController::class, 'destroy']);

    Route::get('/milestone-curricula', [MilestoneCurriculumController::class, 'index']);
    Route::post('/milestone-curricula', [MilestoneCurriculumController::class, 'store']);
    Route::put('/milestone-curricula/{curriculum}', [MilestoneCurriculumController::class, 'update']);
    Route::delete('/milestone-curricula/{curriculum}', [MilestoneCurriculumController::class, 'destroy']);
    Route::post('/milestone-areas', [MilestoneCurriculumController::class, 'storeArea']);
    Route::put('/milestone-areas/{area}', [MilestoneCurriculumController::class, 'updateArea']);
    Route::delete('/milestone-areas/{area}', [MilestoneCurriculumController::class, 'destroyArea']);
    Route::post('/milestone-subareas', [MilestoneCurriculumController::class, 'storeSubarea']);
    Route::put('/milestone-subareas/{subarea}', [MilestoneCurriculumController::class, 'updateSubarea']);
    Route::delete('/milestone-subareas/{subarea}', [MilestoneCurriculumController::class, 'destroySubarea']);
    Route::post('/curriculum-milestones', [MilestoneCurriculumController::class, 'storeMilestone']);
    Route::put('/curriculum-milestones/{milestone}', [MilestoneCurriculumController::class, 'updateMilestone']);
    Route::delete('/curriculum-milestones/{milestone}', [MilestoneCurriculumController::class, 'destroyMilestone']);
    Route::get('/milestone-audit-logs', [MilestoneCurriculumController::class, 'auditLogs']);

    // ======================
    // ACTIVITY
    // ======================

    Route::get(
        '/activity-photo-print/children',
        [ActivityPhotoPrintController::class, 'children']
    );

    Route::get(
        '/activity-photo-print/photos',
        [ActivityPhotoPrintController::class, 'photos']
    );

    Route::post(
        '/activity-photo-print/pdf',
        [ActivityPhotoPrintController::class, 'downloadPdf']
    );

    Route::apiResource(
        'activities',
        ActivityController::class
    );

    Route::get(
        '/activities/{activity}',
        [ActivityController::class, 'show']
    );

    Route::get(
        '/activities/children',
        [ActivityController::class, 'children']
    );

    Route::post(
        'activities',
        [ActivityController::class, 'store']
    );

    Route::put(
        '/activities/{activity}',
        [ActivityController::class, 'update']
    );

    Route::delete(
        '/activity-photos/{activityPhoto}',
        [ActivityPhotoController::class, 'destroy']
    );

    Route::get(
        '/activity-media/{activityMedia}/download',
        [ActivityController::class, 'downloadMedia']
    );

    Route::delete(
        '/activities/{activity}/video',
        [ActivityController::class, 'deleteVideo']
    );

    Route::delete(
        '/activities/{activity}',
        [ActivityController::class, 'destroy']
    );

    // ======================
    // CHILD GUARDIANS
    // ======================

    Route::post(
        '/children/{child}/guardians',
        [ChildGuardianController::class, 'store']
    );

    Route::delete(
        '/children/{child}/guardians/{guardian}',
        [ChildGuardianController::class, 'destroy']
    );

});
