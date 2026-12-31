<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Tenancy\Access;
use App\Tenancy\TenantRule;
use App\Models\QuestionConfig;
use App\Models\KioskConfig;
use App\Models\KpiConfig;
use App\Models\NotificationConfig;
use App\Models\OpenQuestion;
use App\Models\ZoneConfig;
use App\Models\Organization;
use App\Models\AuditLog;
use App\Models\Branch;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    // ── Public Branding (no auth required) ──

    public function publicBranding(?string $slug = null)
    {
        if ($slug === null) {
            return response()->json([
                'name' => 'QualiMoji',
                'slug' => null,
                'logo_url' => null,
                'primary_color' => null,
                'demo_accounts' => $this->demoAccounts(),
            ]);
        }

        $org = Organization::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return response()->json([
            ...$org->only(['name', 'slug', 'logo_url', 'primary_color', 'branch_label_singular', 'branch_label_plural']),
            'demo_accounts' => $this->demoAccounts($slug),
        ]);
    }

    /** Raccourcis de connexion pour les présentations, éteints par défaut (config/qualimoji.php). */
    private function demoAccounts(?string $slug = null): array
    {
        if (! config('qualimoji.demo_login') || app()->isProduction()) {
            return [];
        }

        return collect(config('qualimoji.demo_accounts'))
            ->filter(fn ($account) => $slug === null || $account['slug'] === $slug)
            ->map(fn ($account) => [...$account, 'password' => config('qualimoji.demo_password')])
            ->values()->all();
    }

    // ── Question Configs ──

    public function getQuestionConfigs(Request $request)
    {
        $user = $request->user();
        $branchId = $request->get('branch_id');

        $query = QuestionConfig::where('organization_id', $user->tenantId());
        if ($branchId !== null) {
            $query->where('branch_id', $branchId);
        } else {
            $query->whereNull('branch_id');
        }

        $configs = $query->orderBy('sort_order')->get();

        return response()->json(['question_configs' => $configs]);
    }

    public function saveQuestionConfigs(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'string', TenantRule::exists('branches')],
            'configs' => 'required|array',
            'configs.*.sentiment' => 'required|string',
            'configs.*.emoji' => 'nullable|string',
            'configs.*.label' => 'nullable|string',
            'configs.*.question' => 'nullable|string',
            'configs.*.options' => 'nullable|array',
            'configs.*.allow_free_text' => 'boolean',
            'configs.*.is_active' => 'boolean',
            'configs.*.sort_order' => 'nullable|integer',
        ]);

        $user = $request->user();
        $branchId = $validated['branch_id'] ?? null;

        $this->authorizeQuestionnaire($user, $branchId);

        $saved = [];
        $sentiments = [];

        foreach ($validated['configs'] as $index => $config) {
            $sentiments[] = $config['sentiment'];

            $saved[] = QuestionConfig::updateOrCreate(
                [
                    'organization_id' => $user->tenantId(),
                    'branch_id' => $branchId,
                    'sentiment' => $config['sentiment'],
                ],
                [
                    'user_id' => $user->id,
                    'emoji' => $config['emoji'] ?? '',
                    'label' => $config['label'] ?? '',
                    'question' => $config['question'] ?? '',
                    'options' => $config['options'] ?? [],
                    'allow_free_text' => $config['allow_free_text'] ?? true,
                    'is_active' => $config['is_active'] ?? true,
                    'sort_order' => $config['sort_order'] ?? $index,
                ]
            );
        }

        QuestionConfig::where('organization_id', $user->tenantId())
            ->where(fn ($q) => $branchId ? $q->where('branch_id', $branchId) : $q->whereNull('branch_id'))
            ->whereNotIn('sentiment', $sentiments)
            ->delete();

        AuditLog::create([
            'actor_id' => $user->id,
            'actor_email' => $user->email,
            'action' => 'question_configs.updated',
            'target_type' => 'question_config',
            'details' => ['count' => count($saved), 'branch_id' => $branchId],
        ]);

        return response()->json(['question_configs' => $saved]);
    }

    // ── Questionnaire Mode ──

    public function getQuestionnaireMode(Request $request)
    {
        $user = $request->user();
        $org = Organization::find($user->tenantId());

        $branches = Branch::where('organization_id', $user->tenantId())
            ->when(! Access::seesWholeCompany($user), fn ($q) => $q->whereIn('id', Access::branchIds($user)))
            ->get(['id', 'name', 'questionnaire_mode'])
            ->map(fn ($b) => [
                'branch_id' => $b->id,
                'name' => $b->name,
                'mode' => $b->questionnaire_mode,
            ]);

        return response()->json([
            'org_mode' => $org?->questionnaire_mode ?? 'quadrimoji',
            'branches' => $branches,
        ]);
    }

    public function updateQuestionnaireMode(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            // Un mode nul, pour une agence, rétablit celui de l'entreprise.
            'mode' => 'present|nullable|required_without:branch_id|in:quadrimoji,open',
            'branch_id' => ['nullable', 'string', TenantRule::exists('branches')],
            'wipe_other_mode_config' => 'nullable|boolean',
        ]);

        $this->authorizeQuestionnaire($user, $validated['branch_id'] ?? null);

        if (!empty($validated['branch_id'])) {
            $branch = Branch::findOrFail($validated['branch_id']);
            $branch->update(['questionnaire_mode' => $validated['mode']]);
            $target = $branch;
            $targetType = 'branch';
        } else {
            $org = Organization::findOrFail($user->tenantId());
            $org->update(['questionnaire_mode' => $validated['mode']]);
            $target = $org;
            $targetType = 'organization';
        }

        AuditLog::create([
            'actor_id' => $user->id,
            'actor_email' => $user->email,
            'action' => 'questionnaire_mode.updated',
            'target_type' => $targetType,
            'target_id' => $target->id,
            'details' => ['mode' => $validated['mode']],
        ]);

        return response()->json([
            'ok' => true,
            'mode' => $validated['mode'],
            'scope' => $targetType,
        ]);
    }

    // ── Open Questions ──

    public function getOpenQuestions(Request $request)
    {
        $user = $request->user();
        $branchId = $request->get('branch_id');

        $query = OpenQuestion::where('organization_id', $user->tenantId());
        if ($branchId !== null) {
            $query->where('branch_id', $branchId);
        } else {
            $query->whereNull('branch_id');
        }

        $configs = $query->orderBy('sort_order')->get();

        return response()->json(['open_questions' => $configs]);
    }

    public function saveOpenQuestions(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'string', TenantRule::exists('branches')],
            'configs' => 'required|array|max:10',
            'configs.*.id' => 'nullable|string',
            'configs.*.label' => 'required|string|max:300',
            'configs.*.type' => 'required|in:short_text,long_text,rating_1_5,rating_1_10,single_choice,multi_choice',
            'configs.*.options' => 'nullable|array',
            'configs.*.options.*.id' => 'required_with:configs.*.options|string',
            'configs.*.options.*.label' => 'required_with:configs.*.options|string|max:200',
            'configs.*.options.*.is_other' => 'nullable|boolean',
            'configs.*.is_required' => 'boolean',
            'configs.*.is_active' => 'boolean',
            'configs.*.sort_order' => 'required|integer|min:0',
        ]);

        $user = $request->user();
        $branchId = $validated['branch_id'] ?? null;

        $this->authorizeQuestionnaire($user, $branchId);

        OpenQuestion::where('organization_id', $user->tenantId())
            ->where(fn ($q) => $branchId ? $q->where('branch_id', $branchId) : $q->whereNull('branch_id'))
            ->delete();

        $saved = [];
        foreach ($validated['configs'] as $cfg) {
            $saved[] = OpenQuestion::create([
                'organization_id' => $user->tenantId(),
                'branch_id' => $branchId,
                'label' => $cfg['label'],
                'type' => $cfg['type'],
                'options' => $cfg['options'] ?? null,
                'is_required' => $cfg['is_required'] ?? false,
                'is_active' => $cfg['is_active'] ?? true,
                'sort_order' => $cfg['sort_order'],
            ]);
        }

        AuditLog::create([
            'actor_id' => $user->id,
            'actor_email' => $user->email,
            'action' => 'open_questions.updated',
            'target_type' => 'open_question',
            'details' => ['count' => count($saved), 'branch_id' => $branchId],
        ]);

        return response()->json(['open_questions' => $saved]);
    }

    public function getZoneConfigs(Request $request)
    {
        $user = $request->user();
        $branchId = $request->get('branch_id');

        $query = ZoneConfig::where('organization_id', $user->tenantId());
        if ($branchId !== null) {
            $query->where('branch_id', $branchId);
        } else {
            $query->whereNull('branch_id');
        }

        $configs = $query->orderBy('sort_order')->get();

        return response()->json(['zones' => $configs]);
    }

    public function saveZoneConfigs(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'string', TenantRule::exists('branches')],
            'configs' => 'present|array|max:30',
            'configs.*.key' => 'required|string|max:50',
            'configs.*.label' => 'required|string|max:120',
            'configs.*.icon' => 'nullable|string|max:60',
            'configs.*.negative_options' => 'nullable|array|max:20',
            'configs.*.negative_options.*' => 'string|max:120',
            'configs.*.positive_options' => 'nullable|array|max:20',
            'configs.*.positive_options.*' => 'string|max:120',
            'configs.*.allow_free_text' => 'boolean',
            'configs.*.is_active' => 'boolean',
            'configs.*.sort_order' => 'required|integer|min:0',
        ]);

        $user = $request->user();
        $branchId = $validated['branch_id'] ?? null;

        abort_unless(Access::canManageOrganization($user), 403);

        ZoneConfig::where('organization_id', $user->tenantId())
            ->where(fn ($q) => $branchId ? $q->where('branch_id', $branchId) : $q->whereNull('branch_id'))
            ->delete();

        $saved = [];
        foreach ($validated['configs'] as $cfg) {
            $saved[] = ZoneConfig::create([
                'organization_id' => $user->tenantId(),
                'branch_id' => $branchId,
                'key' => $cfg['key'],
                'label' => $cfg['label'],
                'icon' => $cfg['icon'] ?? null,
                'negative_options' => $cfg['negative_options'] ?? [],
                'positive_options' => $cfg['positive_options'] ?? [],
                'allow_free_text' => $cfg['allow_free_text'] ?? true,
                'is_active' => $cfg['is_active'] ?? true,
                'sort_order' => $cfg['sort_order'],
            ]);
        }

        AuditLog::create([
            'actor_id' => $user->id,
            'actor_email' => $user->email,
            'action' => 'zone_configs.updated',
            'target_type' => 'zone_config',
            'details' => ['count' => count($saved), 'branch_id' => $branchId],
        ]);

        return response()->json(['zones' => $saved]);
    }

    /** Réglages de toute l'entreprise si aucune agence n'est précisée. */
    private function authorizeQuestionnaire($user, ?string $branchId): void
    {
        abort_unless($branchId ? Access::canEditBranch($user, $branchId) : Access::canEditOrgQuestionnaire($user), 403);
    }

    // ── Kiosk Config ──

    public function getKioskConfig(Request $request)
    {
        $user = $request->user();
        $branchId = $request->get('branch_id');

        $config = KioskConfig::where('organization_id', $user->tenantId())
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId), fn($q) => $q->whereNull('branch_id'))
            ->first();

        return response()->json(['kiosk_config' => $config]);
    }

    public function saveKioskConfig(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'string', TenantRule::exists('branches')],
            'welcome_message' => 'nullable|string|max:500',
            'start_button_text' => 'nullable|string|max:255',
            'inactivity_timeout' => 'nullable|integer|min:5|max:300',
            'screensaver_delay' => 'nullable|integer|min:10|max:600',
            'auto_reset_delay' => 'nullable|integer|min:3|max:60',
            'screensaver_enabled' => 'boolean',
            'sounds_enabled' => 'boolean',
            'haptic_enabled' => 'boolean',
            'offline_mode_enabled' => 'boolean',
            'screensaver_slides' => 'nullable|array',
            'message_templates' => 'nullable|array',
            'wizard_intro_messages' => 'nullable|array',
            'wizard_intro_messages.very_happy' => 'nullable|string|max:500',
            'wizard_intro_messages.happy' => 'nullable|string|max:500',
            'wizard_intro_messages.unhappy' => 'nullable|string|max:500',
            'wizard_intro_messages.very_unhappy' => 'nullable|string|max:500',
            'footer_text' => 'nullable|string|max:255',
        ]);

        $user = $request->user();
        $this->authorizeQuestionnaire($user, $validated['branch_id'] ?? null);
        $validated['organization_id'] = $user->tenantId();

        $config = KioskConfig::updateOrCreate(
            [
                'organization_id' => $user->tenantId(),
                'branch_id' => $validated['branch_id'] ?? null,
            ],
            $validated
        );

        AuditLog::create([
            'actor_id' => $user->id,
            'actor_email' => $user->email,
            'action' => 'kiosk_config.updated',
            'target_type' => 'kiosk_config',
            'target_id' => $config->id,
        ]);

        return response()->json(['kiosk_config' => $config]);
    }

    // ── KPI Configs ──

    public function getKpiConfigs(Request $request)
    {
        $configs = KpiConfig::where('organization_id', $request->user()->tenantId())
            ->where(fn ($q) => $q->whereNull('branch_id')->orWhereIn('branch_id', Access::branchIds($request->user())))
            ->latest('updated_at')
            ->get();

        return response()->json(['kpi_configs' => $configs]);
    }

    public function saveKpiConfigs(Request $request)
    {
        $user = $request->user();

        // Le front envoie { thresholds: [...], branch_overrides: { agence: [...] } }
        if ($request->has('thresholds')) {
            $configs = $request->input('thresholds') ?? [];
            foreach ($request->input('branch_overrides') ?? [] as $branchId => $overrides) {
                foreach ($overrides as $override) {
                    $configs[] = [
                        'config_key' => $override['key'] ?? $override['config_key'] ?? null,
                        'config_value' => $override,
                        'branch_id' => $branchId,
                    ];
                }
            }
            $request->merge(['configs' => $configs]);
        }

        $validated = $request->validate([
            'configs' => 'present|array',
            'configs.*.config_key' => 'required|string',
            'configs.*.config_value' => 'required',
            'configs.*.branch_id' => ['nullable', 'string', TenantRule::exists('branches')],
        ]);

        $saved = [];
        foreach ($validated['configs'] as $config) {
            $saved[] = KpiConfig::put($user->tenantId(), $config['branch_id'] ?? null, $config['config_key'], $config['config_value'], $user);
        }

        AuditLog::record($user, 'kpi_configs.updated', 'organization', $user->tenantId(), ['keys' => array_column($validated['configs'], 'config_key')]);

        return response()->json(['kpi_configs' => $saved]);
    }

    // ── Notification Configs ──

    public function getNotificationConfigs(Request $request)
    {
        $configs = $request->user()->isSuperAdmin() ? [] : NotificationConfig::where('user_id', $request->user()->id)->get();

        return response()->json(['notification_configs' => $configs]);
    }

    public function saveNotificationConfigs(Request $request)
    {
        $user = $request->user();
        // Préférences personnelles : celles d'un superadmin suivraient d'un client à l'autre.
        abort_if($user->isSuperAdmin(), 403, 'Les notifications se règlent depuis un compte du client.');
        $saved = [];

        // Frontend sends { channels: [...] }
        $items = $request->input('channels', $request->input('configs', []));

        foreach ($items as $config) {
            $saved[] = NotificationConfig::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'channel' => $config['channel'],
                ],
                [
                    'is_enabled' => $config['is_enabled'] ?? true,
                    'recipients' => $config['recipients'] ?? [],
                    'schedule_start' => $config['schedule_start'] ?? null,
                    'schedule_end' => $config['schedule_end'] ?? null,
                    'max_frequency_minutes' => $config['max_frequency_minutes'] ?? null,
                ]
            );
        }

        return response()->json(['notification_configs' => $saved]);
    }

    // ── Organization Settings ──

    public function getOrganization(Request $request)
    {
        $org = $request->user()->tenant();

        return response()->json(['organization' => $org]);
    }

    public function updateOrganization(Request $request)
    {
        $validated = $request->validate([
            'name' => 'string|max:255',
            'logo_url' => ['nullable', 'string', 'max:255', 'regex:~^/(storage/logos|images)/[A-Za-z0-9._-]+$~'],
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'branch_label_singular' => 'string|max:40',
            'branch_label_plural' => 'string|max:40',
            'kiosk_logo_size' => 'nullable|string|in:small,medium,large',
            'kiosk_logo_position' => 'nullable|string|in:left,center,right',
            'kiosk_show_org_name' => 'boolean',
            'kiosk_show_branch_name' => 'boolean',
        ]);

        $org = $request->user()->tenant();
        $org->update($validated);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'actor_email' => $request->user()->email,
            'action' => 'organization.updated',
            'target_type' => 'organization',
            'target_id' => $org->id,
            'details' => $validated,
        ]);

        return response()->json(['organization' => $org]);
    }

    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $path = $request->file('logo')->store('logos', 'public');
        $url = '/storage/' . $path;

        $org = $request->user()->tenant();
        $org->update(['logo_url' => $url]);
        AuditLog::record($request->user(), 'organization.logo_updated', 'organization', $org->id);

        return response()->json(['url' => $url]);
    }

    public function uploadKioskSlide(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $path = $request->file('file')->store('kiosk-slides', 'public');
        $url = '/storage/' . $path;

        return response()->json(['url' => $url]);
    }

    // ── Audit Logs ──

    public function getAuditLogs(Request $request)
    {
        $logs = AuditLog::query()
            ->orderByDesc('created_at')
            ->limit(min(max($request->integer('limit', 100), 1), 200))
            ->get();

        return response()->json(['audit_logs' => $logs]);
    }
}
