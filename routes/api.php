<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Admin\ClientController;
use App\Http\Controllers\Api\Admin\TenantSessionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\FeedbackController;
use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\UserManagementController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\KioskController;
use App\Http\Controllers\Api\KpiController;
use App\Http\Controllers\Api\WhatsAppTemplateController;
use App\Http\Controllers\Api\ZoneController;

// ── Public Auth Routes ──
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');

// ── Public Branding ──
Route::get('/branding/{slug?}', [SettingsController::class, 'publicBranding']);
Route::get('/stats', \App\Http\Controllers\Api\PublicStatsController::class)->middleware('throttle:60,1');

// ── Public Kiosk Routes ──
Route::prefix('kiosk')->group(function () {
    Route::get('/config/{branchId}', [KioskController::class, 'config']);
    Route::post('/feedback', [FeedbackController::class, 'store']);
    Route::put('/feedback/{feedback}/contact', [KioskController::class, 'updateContact'])->middleware('throttle:60,1');
});

// ── Authenticated Routes ──
Route::middleware(['auth:sanctum', 'tenant'])->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::put('/auth/password', [AuthController::class, 'updatePassword']);

});

// ── Administration de la solution (JOBS Conseil) ──
Route::middleware(['auth:sanctum', 'tenant', 'super_admin'])->prefix('admin')->group(function () {
    Route::get('/clients', [ClientController::class, 'index']);
    Route::post('/clients', [ClientController::class, 'store']);
    Route::get('/clients/{organization}', [ClientController::class, 'show']);
    Route::put('/clients/{organization}', [ClientController::class, 'update']);
    Route::post('/clients/{organization}/logo', [ClientController::class, 'uploadLogo']);
    Route::post('/clients/{organization}/suspend', [ClientController::class, 'suspend']);
    Route::post('/clients/{organization}/activate', [ClientController::class, 'activate']);
    Route::post('/clients/{organization}/demo', [ClientController::class, 'refreshDemo']);
    Route::delete('/clients/{organization}/demo', [ClientController::class, 'clearDemo']);
    Route::post('/clients/{organization}/enter', [TenantSessionController::class, 'enter']);
    Route::post('/leave', [TenantSessionController::class, 'leave']);
});

// ── Espace client ── (droits : app/Tenancy/Access.php)
Route::middleware(['auth:sanctum', 'tenant', 'tenant.required'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Branches
    Route::post('/branches/import', [BranchController::class, 'import'])->middleware('can.do:manage_organization');
    Route::apiResource('branches', BranchController::class)->only(['index', 'show']);
    Route::apiResource('branches', BranchController::class)->only(['store', 'update', 'destroy'])->middleware('can.do:manage_organization');

    // Feedbacks
    Route::get('/feedbacks/stats', [FeedbackController::class, 'stats']);
    Route::apiResource('feedbacks', FeedbackController::class)->only(['index', 'show']);
    Route::put('/feedbacks/{feedback}', [FeedbackController::class, 'update'])->middleware('can.do:treat_feedback');

    // Alerts
    Route::get('/alerts/stats', [AlertController::class, 'stats']);
    Route::post('/alerts/mark-all-read', [AlertController::class, 'markAllAsRead'])->middleware('can.do:treat_feedback');
    Route::post('/alerts/{alert}/read', [AlertController::class, 'markAsRead'])->middleware('can.do:treat_feedback');
    Route::post('/alerts/{alert}/resolve', [AlertController::class, 'resolve'])->middleware('can.do:treat_feedback');
    Route::apiResource('alerts', AlertController::class)->only(['index', 'show']);

    // Settings
    Route::prefix('settings')->group(function () {
        Route::get('/questions', [SettingsController::class, 'getQuestionConfigs']);
        Route::post('/questions', [SettingsController::class, 'saveQuestionConfigs']);
        Route::get('/kiosk', [SettingsController::class, 'getKioskConfig']);
        Route::post('/kiosk', [SettingsController::class, 'saveKioskConfig']);
        Route::post('/kiosk/upload', [SettingsController::class, 'uploadKioskSlide'])->middleware('can.do:treat_feedback');
        Route::get('/kpi', [SettingsController::class, 'getKpiConfigs']);
        Route::post('/kpi', [SettingsController::class, 'saveKpiConfigs'])->middleware('can.do:edit_org_questionnaire');
        Route::get('/notifications', [SettingsController::class, 'getNotificationConfigs']);
        Route::post('/notifications', [SettingsController::class, 'saveNotificationConfigs']);
        Route::get('/organization', [SettingsController::class, 'getOrganization']);
        Route::put('/organization', [SettingsController::class, 'updateOrganization'])->middleware('can.do:manage_organization');
        Route::post('/organization/logo', [SettingsController::class, 'uploadLogo'])->middleware('can.do:manage_organization');
        Route::get('/users', [UserManagementController::class, 'index'])->middleware('can.do:manage_organization');
        Route::post('/users/invite', [UserManagementController::class, 'store'])->middleware('can.do:manage_organization');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->middleware('can.do:manage_organization');
        Route::get('/audit-logs', [SettingsController::class, 'getAuditLogs'])->middleware('can.do:manage_organization');
        Route::get('/questionnaire-mode', [SettingsController::class, 'getQuestionnaireMode']);
        Route::put('/questionnaire-mode', [SettingsController::class, 'updateQuestionnaireMode']);
        Route::get('/open-questions', [SettingsController::class, 'getOpenQuestions']);
        Route::post('/open-questions', [SettingsController::class, 'saveOpenQuestions']);
        Route::get('/zone-configs', [SettingsController::class, 'getZoneConfigs']);
        Route::post('/zone-configs', [SettingsController::class, 'saveZoneConfigs']);
    });

    // WhatsApp Templates
    Route::get('/whatsapp/templates', [WhatsAppTemplateController::class, 'index']);
    Route::post('/whatsapp/templates', [WhatsAppTemplateController::class, 'saveTemplates'])->middleware('can.do:edit_org_questionnaire');
    Route::post('/whatsapp/test', [WhatsAppTemplateController::class, 'sendTest'])->middleware('can.do:edit_org_questionnaire');
    Route::get('/whatsapp/logs', [WhatsAppTemplateController::class, 'logs']);

    // KPIs
    Route::prefix('kpis')->group(function () {
        Route::get('/organization', [KpiController::class, 'organization']);
        Route::get('/branches/{branch}', [KpiController::class, 'branch']);
        Route::get('/branches/{branch}/targets', [KpiController::class, 'targets']);
        Route::post('/branches/{branch}/targets', [KpiController::class, 'saveTargets']);
        Route::post('/organization/targets', [KpiController::class, 'saveOrgTargets'])->middleware('can.do:edit_org_questionnaire');
    });

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('/schedules', [ReportController::class, 'indexSchedules']);
        Route::post('/schedules', [ReportController::class, 'storeSchedule']);
        Route::put('/schedules/{schedule}', [ReportController::class, 'updateSchedule']);
        Route::delete('/schedules/{schedule}', [ReportController::class, 'destroySchedule']);
        Route::get('/history', [ReportController::class, 'indexHistory']);
        Route::post('/history', [ReportController::class, 'storeHistory']);
    });

    // Zones
    Route::get('/zones', [ZoneController::class, 'index']);
    Route::apiResource('zones', ZoneController::class)->only(['store', 'update', 'destroy'])->middleware('can.do:manage_organization');
    Route::post('/zones/{zone}/branches', [ZoneController::class, 'assignBranches'])->middleware('can.do:manage_organization');

    // Utilisateurs
    Route::middleware('can.do:manage_organization')->group(function () {
        Route::apiResource('users', UserManagementController::class);
    });
});
