# QualiMoji marque blanche : plan de réalisation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** une seule application QualiMoji où JOBS Conseil crée et présente un espace par client, à commencer par BGFI et GSEZ.

**Architecture:** un middleware résout l'entreprise courante, un scope global Eloquent filtre les modèles, donc le route-model binding répond 404 hors entreprise. Un service unique crée les clients à partir de modèles PHP ; l'interface superadmin et le seeder passent par lui. Le front applique la couleur du client en surchargeant les variables CSS existantes.

**Tech Stack:** Laravel 11, Sanctum (session), MySQL 8889 / SQLite en test, React, TypeScript, Tailwind, shadcn, Zustand, React Query.

**Spec:** `docs/superpowers/specs/2026-12-31-marque-blanche-design.md`

## Global Constraints

- Branche `feat/marque-blanche`, commits locaux, aucun push.
- `GSEZ-laravel` et `bgfi_bsc_v2` : lecture seule.
- Ne jamais lancer `migrate:fresh`, `migrate:refresh` ni `db:wipe` sur MySQL. Sauvegarde avant `migrate`.
- Aucun `if` portant sur un client précis.
- Ne pas commiter `vendor/_laravel_ide`, `node_modules`, `.claude/settings.local.json`.
- Interface en français. Ressource d'une autre entreprise : 404. Rôle insuffisant : 403.
- Une migration ne contient aucune fonction SQL propre à MySQL.

## Review Focus

1. Le superadmin passe de BGFI à GSEZ : aucune donnée en cache du premier ne reste affichée (tâche 7).
2. Le superadmin sans client ouvert appelle une route client : 409, jamais les données de tous (tâche 2).
3. Slug déjà pris, réservé ou accentué (« Société Générale ») : normalisé ou refusé avec un message (tâche 5).
4. Couleur très claire (`#FFEB3B`) : le texte posé dessus reste lisible (tâche 4).
5. Client suspendu pendant qu'un utilisateur est connecté : requête suivante refusée, retour à la connexion (tâches 2 et 7).

---

### Task 1: Rapatrier GSEZ

**Files:** Modify `resources/css/app.css`, `resources/js/main.tsx`, `resources/js/pages/Login.tsx`

**Interfaces:** Produces le modèle `ZoneConfig`, `GsezAirportSeeder`, `ZoneConfigEditor.tsx`.

- [ ] `git switch -c feat/marque-blanche`, `git fetch ../GSEZ-laravel feat/gsez-airport-wizard`, `git merge --ff-only FETCH_HEAD`
- [ ] Remettre `app.css`, `main.tsx` et `Login.tsx` dans leur version de `ae018e0b`
- [ ] `php artisan test` : tout passe, tests GSEZ compris. Commit.

### Task 2: Entreprise courante et cloisonnement

**Files:**
- Create: `app/Tenancy/CurrentTenant.php`, `app/Tenancy/TenantScope.php`, `app/Tenancy/BelongsToTenant.php`, `app/Http/Middleware/ResolveTenant.php`, migration `add_white_label_columns`
- Modify: `bootstrap/app.php`, `routes/api.php`, `app/Models/*.php`, `app/Traits/FiltersByUserBranches.php`, `AuthController.php`
- Test: `tests/Feature/TenantIsolationTest.php`, `tests/Feature/AccountStatusTest.php`

**Interfaces — Produces:**
- `CurrentTenant` (scoped) : `set(?Organization $o, bool $entered = false): void`, `id(): ?string`, `organization(): ?Organization`, `isEntered(): bool`
- `User::tenantId(): ?string`, `User::isSuperAdmin(): bool` ; `User::hasRole('admin')` est vrai pour un superadmin entré chez un client
- Middleware `tenant`, exécuté après `auth:sanctum` et **avant** `SubstituteBindings`. Clé de session `tenant_id`.
- Colonnes : `organizations.slug` (unique), `is_active` (défaut vrai), `branch_label_singular` (« Agence »), `branch_label_plural` (« Agences »), `template` ; `feedbacks.is_demo`, `alerts.is_demo`, `branches.is_demo` (défaut faux) ; `audit_logs.organization_id`, `whatsapp_logs.organization_id` (nullable). Reprise : slug depuis le nom, audit depuis l'acteur, WhatsApp depuis l'avis lié s'il existe.

- [ ] Écrire les tests, avec deux entreprises A et B :
  - `test_foreign_resource_returns_404` : jeu de données couvrant show/update/destroy de users, branches, zones, feedbacks, alerts (et read, resolve), schedules, KPI d'agence, `PUT /settings/users/{user}` ; la ligne de B est inchangée
  - `test_foreign_ids_in_payload_are_rejected` : `branch_ids`, `zone_id`, `branch_id` de B donnent 422, y compris `/settings/kiosk` et `/settings/kpi`
  - `test_lists_only_contain_own_tenant` : alerts, whatsapp/logs, audit-logs, users
  - `test_super_admin_without_tenant_gets_409`
  - `test_kpi_thresholds_do_not_move_between_tenants`
  - `test_inactive_user_cannot_login` et `test_suspended_organization_cannot_login` : 422 ; `test_open_session_is_refused_after_suspension` : 403 ; `test_suspended_kiosk_is_unavailable` : 404
  - `test_public_registration_is_gone` : 404 ou 405
- [ ] Constater l'échec, implémenter, relancer toute la suite, commit.

Le scope ne filtre que si `CurrentTenant::id()` est défini, afin que kiosque, jobs et commandes continuent de fonctionner. `Feedback` est filtré par son agence, `ReportSchedule` par `user_id`.

### Task 3: Droits et périmètres

**Files:**
- Create: `app/Policies/SettingsAccess.php` ; Modify: `routes/api.php`, contrôleurs `Alert`, `Kpi`, `Branch`, `Settings`, `UserManagement`, `Feedback`, `Dashboard`
- Test: `tests/Feature/RolePermissionsTest.php`

**Interfaces — Produces:** `SettingsAccess::canManageOrganization(User): bool`, `canEditOrgQuestionnaire(User): bool`, `canEditBranch(User, Branch): bool`, `canTreatFeedback(User): bool`. `/auth/me` renvoie `permissions` avec les trois booléens non liés à une agence.

- [ ] Tests paramétrés sur le tableau des droits de la conception (§5.2), plus :
  - `test_it_admin_cannot_touch_admin_accounts` : 403
  - `test_scoped_directors_only_see_their_alerts_and_kpis`
  - `test_viewer_sees_whole_company_and_writes_nothing`
  - `test_super_admin_role_cannot_be_assigned` : 422
- [ ] Constater l'échec, implémenter, suite complète, commit.

### Task 4: Habillage et vocabulaire

**Files:**
- Create: `resources/js/lib/brandTheme.ts`, `resources/js/hooks/useTenant.ts`, `resources/js/components/common/OrgLogo.tsx`, `tests/js/brandTheme.test.ts` si un lanceur existe, sinon vérification dans le navigateur
- Modify: `SettingsController::publicBranding`, `OrganizationConfig.tsx`, `AppSidebar.tsx`, `Reports.tsx`, `exportService.ts`, les fichiers contenant « agence », `emails/user-invitation`
- Test: `tests/Feature/BrandingTest.php`

**Interfaces — Produces:**
- `GET /api/branding/{slug}` : `{name, slug, logo_url, primary_color, branch_label_singular, branch_label_plural}`, 404 si inconnu ou suspendu ; `GET /api/branding` renvoie la marque QualiMoji neutre
- `applyBrand(hex: string | null): void` : surcharge `--primary`, `--primary-foreground`, `--ring`, `--sidebar-primary`, `--sidebar-primary-foreground`, `--sidebar-ring`, `--info` ; `null` rétablit les valeurs d'origine. Texte blanc ou `215 25% 12%` selon le meilleur contraste ; luminosité portée à 48 % minimum en mode sombre.
- `useTenant(): { organization, one: string, many: string }`

- [ ] Tests de l'API de marque, échec, implémentation, `npx tsc --noEmit` et `npm run build`, commit.

### Task 5: Modèles, démo, création de client

**Files:**
- Create: `app/Provisioning/Templates/{ClientTemplate,BankTemplate,AirportTemplate,BlankTemplate}.php`, `app/Provisioning/ClientProvisioner.php`, `app/Provisioning/DemoDataGenerator.php`, `app/Console/Commands/CreateSuperAdmin.php`
- Test: `tests/Feature/ClientProvisionerTest.php`, `tests/Feature/DemoDataTest.php`

**Interfaces — Produces:**
- `ClientProvisioner::create(array $data): array{organization: Organization, admin: User, password: string}` ; clés : `name, slug, logo_url, primary_color, template (bank|airport|blank), branch_label_singular, branch_label_plural, with_demo, admin_name, admin_email, admin_password?`
- `DemoDataGenerator::refresh(Organization): void`, `clear(Organization): void`
- `php artisan qualimoji:super-admin {email} {--name=}` : demande le mot de passe sans l'afficher

- [ ] Tests :
  - chaque modèle donne 4 sentiments, une configuration de kiosque, au moins une agence ; `airport` donne 7 espaces, `bank` et `blank` aucun
  - `test_creation_rolls_back_entirely` : e-mail admin déjà pris, aucune organisation créée
  - slugs : `Société Générale` devient `societe-generale` ; `admin`, `login`, `api` refusés
  - `refresh` : avis sur les 7 derniers jours et au-delà de 80 jours, tous `is_demo`, sans téléphone ni e-mail, `Queue::assertNothingPushed()` ; rappel sans doublon
  - `clear` conserve les vrais avis
- [ ] Échec, implémentation, suite complète, commit.

### Task 6: API superadmin

**Files:** Create `app/Http/Controllers/Api/Admin/{ClientController,TenantSessionController}.php` ; Modify `routes/api.php` ; Test `tests/Feature/AdminApiTest.php`

**Interfaces — Produces (rôle réel `super_admin`) :**
- `GET|POST /api/admin/clients`, `GET|PUT /api/admin/clients/{organization}`, `POST .../logo`, `POST .../suspend`, `POST .../activate`
- `POST|DELETE .../demo` : actualiser, effacer
- `POST .../enter`, `POST /api/admin/leave`
- `/auth/me` ajoute `entered_tenant: bool` et `home: string` (tableau des arrivées, §5.5)

- [ ] Tests : 403 pour un `admin` client sur chaque route ; création complète ; suspension ; entrée journalisée et visible par l'admin du client ; `home` correct pour chaque profil ; après `leave`, 409 sur les routes client.
- [ ] Échec, implémentation, suite complète, commit.

### Task 7: Accueil, connexion, redirections, écrans superadmin

**Files:**
- Create: `resources/js/pages/Landing.tsx`, `resources/js/pages/admin/{Clients,ClientDetail,NewClient}.tsx`, `resources/js/components/admin/{AdminLayout,EnteredTenantBanner}.tsx`, `resources/js/services/adminService.ts`
- Modify: `app.tsx`, `Login.tsx`, `ProtectedRoute.tsx`, `DashboardLayout.tsx`, `AppSidebar.tsx`, `AppBreadcrumb.tsx`, `useAuth.ts`, `authStore.ts`, `lib/api.ts`, `Settings.tsx`
- Delete: `Signup.tsx`

- [ ] Routes `/`, `/login`, `/c/:slug`, `/dashboard`, `/admin`, `/admin/clients/new`, `/admin/clients/:id` ; remplacer chaque lien interne vers `/` par `/dashboard`
- [ ] Connexion : redirection vers `user.home` ; boutons de démo seulement si `config('app.demo_login')` (`QUALIMOJI_DEMO_LOGIN`, faux par défaut)
- [ ] Entrée, sortie et déconnexion : `queryClient.clear()`. Déconnexion vers `/c/{slug}` ou `/login`
- [ ] `ProtectedRoute` et onglets de `Settings.tsx` pilotés par `permissions`
- [ ] `npx tsc --noEmit`, `npm run build`, commit.

### Task 8: Espaces BGFI et GSEZ, parcours complet

**Files:** Create `database/seeders/WhiteLabelDemoSeeder.php`, `public/images/bgfi-logo.jpg` ; Delete `GsezAirportSeeder` une fois son contenu repris par `AirportTemplate` (adapter son test) ; Test `tests/Feature/WhiteLabelDemoSeederTest.php`

- [ ] Tests : deux exécutions donnent deux organisations sans doublon ; refus si `app()->isProduction()`
- [ ] Sauvegarde MySQL, puis `php artisan migrate` et `db:seed --class=WhiteLabelDemoSeeder`
- [ ] Parcours navigateur de la conception (§6), avec un troisième client créé jusqu'à un avis visible dans son tableau de bord
- [ ] Relecture finale de la branche par un agent neuf, corrections, commit.
