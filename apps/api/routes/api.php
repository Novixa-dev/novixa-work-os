<?php

use App\Modules\CompanyVault\Controllers\CompanyAccountController;
use App\Modules\CRM\Controllers\ClientController;
use App\Modules\CRM\Controllers\ClientInteractionController;
use App\Modules\CRM\Controllers\OpportunityController;
use App\Modules\Finance\Controllers\ProjectFinanceController;
use App\Modules\Identity\Controllers\AuthController;
use App\Modules\Identity\Controllers\UserController;
use App\Modules\Knowledge\Controllers\KnowledgeController;
use App\Modules\Notify\Controllers\NotificationController;
use App\Modules\Products\Controllers\ProductController;
use App\Modules\Projects\Controllers\ProjectController;
use App\Modules\Projects\Controllers\ProjectImportController;
use App\Modules\Projects\Controllers\ProjectLinkController;
use App\Modules\Projects\Controllers\ProjectMilestoneController;
use App\Modules\Projects\Controllers\ProjectNoteController;
use App\Modules\Projects\Controllers\ProjectReportController;
use App\Modules\Projects\Controllers\ProjectSprintController;
use App\Modules\Projects\Controllers\ProjectTemplateController;
use App\Modules\Shared\Controllers\DashboardController;
use App\Modules\Shared\Controllers\SearchController;
use App\Modules\Shared\Controllers\SettingsController;
use App\Modules\Work\Controllers\EffortController;
use App\Modules\Work\Controllers\TaskAttachmentController;
use App\Modules\Work\Controllers\TaskCommentController;
use App\Modules\Work\Controllers\TaskController;
use App\Modules\Work\Controllers\TaskDependencyController;
use App\Modules\Work\Controllers\TaskPlanningController;
use App\Modules\Work\Controllers\TaskTimeController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Public / Unauthenticated
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('auth/verify-password-token', [AuthController::class, 'verifyPasswordToken'])->middleware('throttle:20,1');
    Route::post('auth/complete-password', [AuthController::class, 'completePassword'])->middleware('throttle:10,1');
    Route::get('settings/workspace', [SettingsController::class, 'getWorkspaceInfo']);

    // Protected API routes
    Route::middleware('auth:sanctum')->group(function () {

        // Auth & Profile
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::patch('auth/preferences', [AuthController::class, 'updatePreferences']);

        // Users & Team Management
        Route::apiResource('users', UserController::class);
        Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive']);
        Route::post('users/{user}/invite', [UserController::class, 'sendInvitation']);

        // Projects
        Route::post('projects/import', [ProjectImportController::class, 'store']);
        Route::apiResource('projects', ProjectController::class);
        Route::patch('projects/{project}/arrange', [ProjectController::class, 'arrange']);
        Route::post('projects/{project}/estimate-tasks', [TaskPlanningController::class, 'estimateProject']);
        Route::get('projects/{project}/effort', [EffortController::class, 'project']);
        Route::post('projects/{project}/apply-template', [ProjectTemplateController::class, 'apply']);
        Route::post('projects/{project}/save-as-template', [ProjectTemplateController::class, 'saveFromProject']);
        Route::apiResource('project-templates', ProjectTemplateController::class)->except('show')->parameters(['project-templates' => 'template']);
        Route::patch('projects/{project}/archive', [ProjectController::class, 'archive']);
        Route::post('projects/{project}/milestones', [ProjectMilestoneController::class, 'store']);
        Route::patch('projects/{project}/milestones/{milestone}', [ProjectMilestoneController::class, 'update']);
        Route::delete('projects/{project}/milestones/{milestone}', [ProjectMilestoneController::class, 'destroy']);
        Route::post('projects/{project}/sprints', [ProjectSprintController::class, 'store']);
        Route::patch('projects/{project}/sprints/{sprint}', [ProjectSprintController::class, 'update']);
        Route::delete('projects/{project}/sprints/{sprint}', [ProjectSprintController::class, 'destroy']);
        Route::post('projects/{project}/links', [ProjectLinkController::class, 'store']);
        Route::patch('projects/{project}/links/{link}', [ProjectLinkController::class, 'update']);
        Route::delete('projects/{project}/links/{link}', [ProjectLinkController::class, 'destroy']);
        Route::post('projects/{project}/notes', [ProjectNoteController::class, 'store']);
        Route::patch('projects/{project}/notes/{note}', [ProjectNoteController::class, 'update']);
        // POST, not GET: reading a vault password is an audited action and must never be cached.
        Route::post('projects/{project}/notes/{note}/reveal', [ProjectNoteController::class, 'reveal'])->middleware('throttle:30,1');
        Route::patch('projects/{project}/notes/{note}/pin', [ProjectNoteController::class, 'togglePin']);
        Route::delete('projects/{project}/notes/{note}', [ProjectNoteController::class, 'destroy']);
        Route::post('projects/{project}/reports', [ProjectReportController::class, 'store']);
        Route::patch('projects/{project}/reports/{report}', [ProjectReportController::class, 'update']);
        Route::patch('projects/{project}/reports/{report}/status', [ProjectReportController::class, 'updateStatus']);
        Route::delete('projects/{project}/reports/{report}', [ProjectReportController::class, 'destroy']);

        // Project money: admins manage it, members read their own share
        Route::get('finance', [ProjectFinanceController::class, 'overview']);
        Route::get('projects/{project}/finance', [ProjectFinanceController::class, 'show']);
        Route::put('projects/{project}/finance', [ProjectFinanceController::class, 'update']);
        Route::post('projects/{project}/transactions', [ProjectFinanceController::class, 'storeTransaction']);
        Route::put('projects/{project}/transactions/{transaction}', [ProjectFinanceController::class, 'updateTransaction']);
        Route::delete('projects/{project}/transactions/{transaction}', [ProjectFinanceController::class, 'destroyTransaction']);

        // Tasks & Personal Work
        Route::get('team/effort', [EffortController::class, 'team']);
        Route::post('tasks/suggest', [TaskPlanningController::class, 'suggest'])->middleware('throttle:60,1');
        Route::get('tasks/my-work', [TaskController::class, 'myWork']);
        Route::apiResource('tasks', TaskController::class);
        Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus']);
        Route::patch('tasks/{task}/move', [TaskPlanningController::class, 'move']);
        Route::post('tasks/{task}/time', [TaskTimeController::class, 'store']);
        Route::delete('tasks/{task}/time/{entry}', [TaskTimeController::class, 'destroy']);
        Route::post('tasks/{task}/claim', [TaskController::class, 'claim']);
        Route::post('tasks/{task}/release', [TaskController::class, 'release']);
        Route::patch('tasks/{task}/my-day', [TaskController::class, 'toggleMyDay']);

        // Subtasks & Dependencies
        Route::post('tasks/{task}/dependencies', [TaskDependencyController::class, 'store']);
        Route::delete('tasks/{task}/dependencies/{dependsOnTaskId}', [TaskDependencyController::class, 'destroy']);

        // Task Comments & Attachments
        Route::post('tasks/{task}/comments', [TaskCommentController::class, 'store']);
        Route::delete('tasks/{task}/comments/{comment}', [TaskCommentController::class, 'destroy']);
        Route::post('tasks/{task}/attachments', [TaskAttachmentController::class, 'upload']);
        Route::get('attachments/{attachment}/download', [TaskAttachmentController::class, 'download']);

        // Products
        Route::apiResource('products', ProductController::class);
        Route::get('products/{product}/work', [ProductController::class, 'work']);

        // CRM: Clients & Contacts
        Route::apiResource('clients', ClientController::class);
        Route::get('clients/{client}/interactions', [ClientInteractionController::class, 'index']);
        Route::post('clients/{client}/interactions', [ClientInteractionController::class, 'store']);

        // CRM: Opportunities & Conversion
        Route::apiResource('opportunities', OpportunityController::class);
        Route::patch('opportunities/{opportunity}/stage', [OpportunityController::class, 'updateStage']);
        Route::post('opportunities/{opportunity}/convert-to-project', [OpportunityController::class, 'convertToProject']);

        // Knowledge Base
        Route::get('knowledge', [KnowledgeController::class, 'index']);
        Route::get('knowledge/{slug}', [KnowledgeController::class, 'show']);
        Route::post('knowledge', [KnowledgeController::class, 'store']);
        Route::put('knowledge/{page}', [KnowledgeController::class, 'update']);
        Route::delete('knowledge/{page}', [KnowledgeController::class, 'destroy']);

        // Company Vault (Social Media, Servers, SSH Keys, Emails, Plans & Reminders)
        Route::apiResource('company-accounts', CompanyAccountController::class)->parameters(['company-accounts' => 'account']);
        Route::post('company-accounts/{account}/reveal', [CompanyAccountController::class, 'reveal'])->middleware('throttle:30,1');
        Route::patch('company-accounts/{account}/pin', [CompanyAccountController::class, 'togglePin']);

        // Notifications
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::patch('notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead']);

        // Dashboard & Global Search
        Route::get('dashboard', [DashboardController::class, 'index']);
        Route::get('search', [SearchController::class, 'index']);
        Route::get('settings/work-rules', [SettingsController::class, 'workRules']);
        Route::put('settings/work-rules', [SettingsController::class, 'updateWorkRules']);
        Route::put('settings/workspace', [SettingsController::class, 'updateWorkspaceInfo']);
        Route::get('settings/mail-status', [SettingsController::class, 'mailStatus']);
        Route::post('settings/test-email', [SettingsController::class, 'sendTestEmail'])->middleware('throttle:10,1');
    });
});
