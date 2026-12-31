<?php

namespace App\Provisioning;

use App\Models\Branch;
use App\Models\KioskConfig;
use App\Models\Organization;
use App\Models\QuestionConfig;
use App\Models\User;
use App\Models\UserRole;
use App\Models\ZoneConfig;
use App\Provisioning\Templates\ClientTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Crée un espace client complet. Seul point d'entrée, pour l'interface comme pour les seeders. */
class ClientProvisioner
{
    public function __construct(private DemoDataGenerator $demo) {}

    /**
     * @param array{name: string, slug?: ?string, logo_url?: ?string, primary_color?: ?string, template: string,
     *     branch_label_singular?: ?string, branch_label_plural?: ?string, with_demo?: bool,
     *     admin_name: string, admin_email: string, admin_password?: ?string} $data
     * @return array{organization: Organization, admin: User, password: string}
     */
    public function create(array $data): array
    {
        $template = ClientTemplate::all()[$data['template']];
        $password = $data['admin_password'] ?? Str::password(14, symbols: false);

        return DB::transaction(function () use ($data, $template, $password) {
            [$singular, $plural] = $template->branchLabels();
            $organization = Organization::create([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? null,
                'is_active' => true,
                'template' => $data['template'],
                'logo_url' => $data['logo_url'] ?? null,
                'primary_color' => $data['primary_color'] ?? '#1B4F72',
                'questionnaire_mode' => 'quadrimoji',
                'branch_label_singular' => $data['branch_label_singular'] ?? $singular,
                'branch_label_plural' => $data['branch_label_plural'] ?? $plural,
                'kiosk_logo_size' => 'medium',
                'kiosk_logo_position' => 'center',
                'kiosk_show_org_name' => true,
                'kiosk_show_branch_name' => true,
            ]);

            $admin = User::create([
                'name' => $data['admin_name'],
                'full_name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => $password,
                'organization_id' => $organization->id,
                'is_active' => true,
            ]);
            UserRole::create(['user_id' => $admin->id, 'role' => 'admin']);

            $this->copyTemplate($template, $organization, $admin);

            if ($data['with_demo'] ?? false) {
                $this->demo->refresh($organization);
            }

            return compact('organization', 'admin', 'password');
        });
    }

    private function copyTemplate(ClientTemplate $template, Organization $organization, User $admin): void
    {
        $scope = ['organization_id' => $organization->id];

        foreach ($template->branches() as $branch) {
            // « Agence Démo Centre » devient « Officine Démo Centre » si le client dit « officine ».
            $branch['name'] = preg_replace('/^'.preg_quote($template->branchLabels()[0], '/').'\b/u', addcslashes($organization->branch_label_singular, '\\$'), $branch['name']);
            Branch::create([...$scope, ...$branch, 'is_active' => true]);
        }

        KioskConfig::create([
            ...$scope,
            'welcome_message' => $template->welcomeMessage(),
            'start_button_text' => 'Donner mon avis',
            'inactivity_timeout' => 30,
            'screensaver_delay' => 60,
            'auto_reset_delay' => 5,
            'screensaver_enabled' => true,
            'offline_mode_enabled' => true,
            'message_templates' => $template->thankYouMessages(),
            'footer_text' => 'Propulsé par QualiMoji',
        ]);

        foreach ($template->sentiments() as $i => $sentiment) {
            QuestionConfig::create([
                ...$scope,
                ...$sentiment,
                'options' => array_map(
                    fn (string $label, int $order) => ['id' => (string) Str::uuid(), 'label' => $label, 'order' => $order],
                    $sentiment['options'],
                    array_keys($sentiment['options']),
                ),
                'user_id' => $admin->id,
                'allow_free_text' => true,
                'is_active' => true,
                'sort_order' => $i,
            ]);
        }

        foreach ($template->areas() as $i => $area) {
            ZoneConfig::create([
                ...$scope,
                'key' => $area['key'],
                'label' => $area['label'],
                'icon' => $area['icon'],
                'negative_options' => $area['negative'],
                'positive_options' => $area['positive'],
                'allow_free_text' => true,
                'is_active' => true,
                'sort_order' => $i,
            ]);
        }
    }
}
