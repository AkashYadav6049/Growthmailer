<?php

use App\Http\Controllers\AiSettingController;
use App\Http\Controllers\AutomationSequenceController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\EmailFinderController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\ImapSettingController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\LeadAutomationController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadCsvController;
use App\Http\Controllers\MarketingAssetController;
use App\Http\Controllers\OutreachDashboardController;
use App\Http\Controllers\OutreachDocsController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ReplyDraftController;
use App\Http\Controllers\SmtpSettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\TemplateBuilderController;
use App\Http\Controllers\SuperAdmin\UserManagementController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('outreach.dashboard')
    : redirect()->route('login'));
Route::redirect('/outreach', '/dashboard/outreach');

Route::get('/dashboard', fn () => redirect()->route('outreach.dashboard'))
    ->middleware(['auth', 'role:admin,super_admin'])
    ->name('dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('dashboard/outreach')->name('outreach.')->middleware(['auth', 'role:admin,super_admin', 'tenant'])->group(function () {
    Route::get('/', OutreachDashboardController::class)->name('dashboard');
    Route::get('/docs', OutreachDocsController::class)->name('docs');

    Route::get('/leads/export-csv', [LeadCsvController::class, 'export'])->name('leads.export');
    Route::post('/leads/import-csv', [LeadCsvController::class, 'import'])->name('leads.import');
    Route::post('/leads/{lead}/auto-find-email-free', [LeadController::class, 'autoFindEmailFree'])->name('leads.auto-find');
    Route::post('/leads/{lead}/use-suggested-email', [LeadController::class, 'useSuggestedEmail'])->name('leads.use-suggested-email');
    Route::post('/leads/{lead}/mark-email-sent', [LeadController::class, 'markEmailSent'])->name('leads.mark-email-sent');
    Route::post('/leads/{lead}/mark-follow-up-sent', [LeadController::class, 'markFollowUpSent'])->name('leads.mark-follow-up-sent');
    Route::post('/leads/{lead}/mark/{status}', [LeadController::class, 'markStatus'])->name('leads.mark-status');
    Route::post('/leads/{lead}/start-automation', [LeadAutomationController::class, 'start'])->name('leads.start-automation');
    Route::post('/leads/{lead}/stop-automation', [LeadAutomationController::class, 'stop'])->name('leads.stop-automation');
    Route::resource('leads', LeadController::class)->except(['show']);

    Route::post('/auto-find-email-free', [EmailFinderController::class, 'autoFind'])->name('auto-find-email-free');
    Route::get('/email-finder', [EmailFinderController::class, 'index'])->name('email-finder.index');
    Route::post('/email-finder/search', [EmailFinderController::class, 'search'])->name('email-finder.search');
    Route::post('/email-finder/import', [EmailFinderController::class, 'import'])->name('email-finder.import');
    Route::get('/email-finder/imports/{batchId}', [EmailFinderController::class, 'showBatch'])->name('email-finder.batch');
    Route::get('/email-finder/sample-csv', [EmailFinderController::class, 'downloadSampleCsv'])->name('email-finder.sample');
    Route::get('/email-finder/export/{batchId}', [EmailFinderController::class, 'exportBatch'])->name('email-finder.export');
    Route::post('/email-finder/save-lead', [EmailFinderController::class, 'saveLead'])->name('email-finder.save-lead');
    Route::get('/email-finder/{result}', [EmailFinderController::class, 'show'])->name('email-finder.show');

    Route::get('/templates', [EmailTemplateController::class, 'index'])->name('templates.index');
    Route::get('/templates/generator', [EmailTemplateController::class, 'generator'])->name('templates.generator');
    Route::get('/generate-template', fn () => redirect()->route('outreach.templates.generator'));
    Route::post('/generate-template', [EmailTemplateController::class, 'generate'])->name('templates.generate');
    Route::post('/generate-ai-template', [EmailTemplateController::class, 'generate'])->name('templates.generate-ai');
    Route::post('/templates', [EmailTemplateController::class, 'store'])->name('templates.store');
    Route::delete('/templates/{template}', [EmailTemplateController::class, 'destroy'])->name('templates.destroy');

    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/campaigns/create', [CampaignController::class, 'create'])->name('campaigns.create');
    Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::get('/campaigns/{campaign}/edit', [CampaignController::class, 'edit'])->name('campaigns.edit');
    Route::put('/campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::post('/campaigns/{campaign}/add-leads', [CampaignController::class, 'addLeads'])->name('campaigns.add-leads');
    Route::post('/campaigns/{campaign}/send', [CampaignController::class, 'send'])->name('campaigns.send');
    Route::post('/campaigns/{campaign}/pause', [CampaignController::class, 'pause'])->name('campaigns.pause');
    Route::post('/campaigns/{campaign}/resume', [CampaignController::class, 'resume'])->name('campaigns.resume');

    Route::get('/follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');

    Route::get('/automations', [AutomationSequenceController::class, 'index'])->name('automations.index');
    Route::get('/automations/create', [AutomationSequenceController::class, 'create'])->name('automations.create');
    Route::post('/automations', [AutomationSequenceController::class, 'store'])->name('automations.store');
    Route::get('/automations/{sequence}/edit', [AutomationSequenceController::class, 'edit'])->name('automations.edit');
    Route::put('/automations/{sequence}', [AutomationSequenceController::class, 'update'])->name('automations.update');

    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::post('/inbox/{incomingEmail}/mark-replied', [InboxController::class, 'markReplied'])->name('inbox.mark-replied');
    Route::post('/inbox/{incomingEmail}/generate-reply-draft', [InboxController::class, 'generateReplyDraft'])->name('inbox.generate-reply-draft');
    Route::post('/reply-drafts/{replyDraft}/send', [ReplyDraftController::class, 'send'])->name('reply-drafts.send');

    Route::resource('assets', MarketingAssetController::class)->except(['show']);

    Route::get('/billing/plan', [BillingController::class, 'plan'])->name('billing.plan');

    Route::get('/settings/smtp', [SmtpSettingController::class, 'index'])->name('settings.smtp');
    Route::post('/settings/smtp', [SmtpSettingController::class, 'store'])->name('settings.smtp.store');
    Route::put('/settings/smtp/{smtpSetting}', [SmtpSettingController::class, 'update'])->name('settings.smtp.update');
    Route::post('/settings/smtp/test', [SmtpSettingController::class, 'test'])->name('settings.smtp.test');

    Route::get('/settings/ai', [AiSettingController::class, 'index'])->name('settings.ai');
    Route::post('/settings/ai', [AiSettingController::class, 'store'])->name('settings.ai.store');
    Route::put('/settings/ai/{aiSetting}', [AiSettingController::class, 'update'])->name('settings.ai.update');
    Route::post('/settings/ai/test', [AiSettingController::class, 'test'])->name('settings.ai.test');

    Route::get('/settings/imap', [ImapSettingController::class, 'index'])->name('settings.imap');
    Route::post('/settings/imap', [ImapSettingController::class, 'store'])->name('settings.imap.store');
    Route::put('/settings/imap/{imapSetting}', [ImapSettingController::class, 'update'])->name('settings.imap.update');
    Route::post('/settings/imap/test', [ImapSettingController::class, 'test'])->name('settings.imap.test');
});

Route::prefix('super-admin')->name('super-admin.')->middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
});

Route::prefix('admin/template-builder')->name('admin.template-builder.')->middleware(['auth', 'role:admin,super_admin'])->group(function () {
    Route::get('/', [TemplateBuilderController::class, 'index'])->name('index');
    Route::get('/create', [TemplateBuilderController::class, 'create'])->name('create');
    Route::post('/', [TemplateBuilderController::class, 'store'])->name('store');
    Route::post('/render', [TemplateBuilderController::class, 'renderTemplate'])->name('render');
    Route::get('/{templateBuilder}', [TemplateBuilderController::class, 'show'])->name('show');
    Route::get('/{templateBuilder}/edit', [TemplateBuilderController::class, 'edit'])->name('edit');
    Route::put('/{templateBuilder}', [TemplateBuilderController::class, 'update'])->name('update');
    Route::delete('/{templateBuilder}', [TemplateBuilderController::class, 'destroy'])->name('destroy');
    Route::post('/{templateBuilder}/toggle-status', [TemplateBuilderController::class, 'toggleStatus'])->name('toggle-status');
    Route::get('/{templateBuilder}/preview', [TemplateBuilderController::class, 'preview'])->name('preview');
    Route::post('/{templateBuilder}/duplicate', [TemplateBuilderController::class, 'duplicate'])->name('duplicate');
});

Route::prefix('admin/saas')->name('admin.saas.')->middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::get('/tenants/create', [TenantController::class, 'create'])->name('tenants.create');
    Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
    Route::get('/tenants/{tenant}/edit', [TenantController::class, 'edit'])->name('tenants.edit');
    Route::put('/tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');

    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
});
