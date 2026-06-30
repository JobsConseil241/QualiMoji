# GSEZ Airport — Wizard de satisfaction par zone — Plan d'implémentation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ajouter au kiosque QualiMoji une étape « choix de zone » entre l'émoji et la relance, avec des options de relance adaptées à la zone choisie, et seeder l'instance GSEZ Airport (7 zones, auto-reset 5 s).

**Architecture:** Backend Laravel (API) + frontend React/TS (SPA). On réutilise le mode `quadrimoji` existant (émoji → relance → coordonnées → merci → auto-reset) et on insère une étape `zone`. Les 7 zones et leurs options vivent dans une nouvelle table `zone_configs` (scopée org/branch, comme `open_questions`), exposée par l'endpoint public `/api/kiosk/config/{branchId}`. La zone choisie est stockée dans une nouvelle colonne `feedbacks.zone_area`.

**Tech Stack:** Laravel 11, PHPUnit 11 (tests Feature, SQLite en mémoire via `RefreshDatabase` déjà câblé dans `Tests\TestCase`), React 18 + TypeScript + Vite (pas de runner de test JS → vérification manuelle par build + navigateur).

## Global Constraints

- **MVP en français uniquement.** Aucune i18n FR/EN dans ce plan (reportée phase 2). Tout le texte ajouté est en français en dur, comme l'app actuelle.
- **Pas de `Department`/`Campaign`** : ces modèles n'existent pas dans le code. Ne pas les introduire.
- **Sentiments** : 5 clés en base (`very_happy, happy, neutral, unhappy, very_unhappy`) ; l'UI quadrimoji n'affiche que les 4 non-neutres. Signe : `very_happy`/`happy` = positif ; `unhappy`/`very_unhappy` = négatif.
- **Sélection de zone unique** par passage (pas de multi-sélection, pas de bouton « ajouter un autre avis »).
- **Coordonnées (étape 4) toujours proposées**, flux existant en 2 temps (`POST /kiosk/feedback` puis `PUT /kiosk/feedback/{id}/contact`).
- **Auto-reset = 5 s** via `kiosk_config.auto_reset_delay` (donnée de seed, pas de code).
- **Tests** : `php artisan test --filter=<NomDeClasse>` ; toujours faire échouer le test avant d'implémenter.
- **Spec de référence** : `docs/superpowers/specs/2026-06-30-gsez-airport-questionnaire-design.md`.

---

## Structure des fichiers

**Créés :**
- `database/migrations/2026_06_30_000001_create_zone_configs_table.php` — table des zones.
- `database/migrations/2026_06_30_000002_add_zone_area_to_feedbacks_table.php` — colonne `zone_area`.
- `app/Models/ZoneConfig.php` — modèle des zones.
- `database/seeders/GsezAirportSeeder.php` — org + branch + 7 zones + kiosk config + 4 sentiments.
- `tests/Feature/ZoneConfigTest.php` — modèle ZoneConfig.
- `tests/Feature/KioskZonesConfigTest.php` — endpoint config expose `zones`.
- `tests/Feature/FeedbackZoneAreaTest.php` — store accepte/persiste `zone_area`.
- `tests/Feature/GsezAirportSeederTest.php` — le seeder crée les 7 zones.

**Modifiés :**
- `app/Models/Feedback.php` — ajouter `zone_area` au `$fillable`.
- `app/Http/Controllers/Api/KioskController.php` — ajouter `zones` à la réponse `config()`, accepter `zone_area` dans `FeedbackController::store`.
- `app/Http/Controllers/Api/FeedbackController.php` — valider + stocker `zone_area`.
- `resources/js/types/questionnaire.ts` — type `Zone`.
- `resources/js/services/kioskService.ts` — parser `zones`, ajouter `zoneArea` au payload.
- `resources/js/pages/Kiosk.tsx` — étape `zone` + relance pilotée par zone.

---

## Task 1: Table & modèle `ZoneConfig`

**Files:**
- Create: `database/migrations/2026_06_30_000001_create_zone_configs_table.php`
- Create: `app/Models/ZoneConfig.php`
- Test: `tests/Feature/ZoneConfigTest.php`

**Interfaces:**
- Produces: modèle `App\Models\ZoneConfig` avec `$fillable = ['organization_id','branch_id','key','label','negative_options','positive_options','allow_free_text','is_active','sort_order']`, casts `negative_options`/`positive_options` → `array`, `allow_free_text`/`is_active` → `bool`. Table `zone_configs`, PK UUID.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\ZoneConfig;
use Tests\TestCase;

class ZoneConfigTest extends TestCase
{
    public function test_zone_config_casts_options_to_arrays(): void
    {
        $org = Organization::create(['name' => 'GSEZ', 'questionnaire_mode' => 'quadrimoji']);

        $zone = ZoneConfig::create([
            'organization_id' => $org->id,
            'branch_id' => null,
            'key' => 'security',
            'label' => 'Sûreté',
            'negative_options' => ['Attente trop longue', 'File mal organisée'],
            'positive_options' => ['Passage rapide'],
            'allow_free_text' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $fresh = ZoneConfig::find($zone->id);
        $this->assertSame('security', $fresh->key);
        $this->assertIsArray($fresh->negative_options);
        $this->assertCount(2, $fresh->negative_options);
        $this->assertSame('Passage rapide', $fresh->positive_options[0]);
        $this->assertTrue($fresh->is_active);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=ZoneConfigTest`
Expected: FAIL — `Class "App\Models\ZoneConfig" not found`.

- [ ] **Step 3: Write the migration**

`database/migrations/2026_06_30_000001_create_zone_configs_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zone_configs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->uuid('branch_id')->nullable();
            $table->string('key');
            $table->string('label');
            $table->json('negative_options')->nullable();
            $table->json('positive_options')->nullable();
            $table->boolean('allow_free_text')->default(true);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            $table->index(['organization_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zone_configs');
    }
};
```

- [ ] **Step 4: Write the model**

`app/Models/ZoneConfig.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ZoneConfig extends Model
{
    use HasUuids;

    protected $fillable = [
        'organization_id',
        'branch_id',
        'key',
        'label',
        'negative_options',
        'positive_options',
        'allow_free_text',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'negative_options' => 'array',
            'positive_options' => 'array',
            'allow_free_text' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
```

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=ZoneConfigTest`
Expected: PASS (1 test, 5 assertions).

- [ ] **Step 6: Commit**

```bash
git add database/migrations/2026_06_30_000001_create_zone_configs_table.php app/Models/ZoneConfig.php tests/Feature/ZoneConfigTest.php
git commit -m "feat(zones): table et modèle ZoneConfig"
```

---

## Task 2: Colonne `feedbacks.zone_area` + acceptée par `store()`

**Files:**
- Create: `database/migrations/2026_06_30_000002_add_zone_area_to_feedbacks_table.php`
- Modify: `app/Models/Feedback.php` (ajout `zone_area` au `$fillable`)
- Modify: `app/Http/Controllers/Api/FeedbackController.php` (validation + stockage)
- Test: `tests/Feature/FeedbackZoneAreaTest.php`

**Interfaces:**
- Consumes: endpoint `POST /api/kiosk/feedback` existant.
- Produces: `feedbacks.zone_area` (string nullable) ; `store()` accepte `zone_area` (`nullable|string|max:50`).

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Feedback;
use App\Models\Organization;
use Tests\TestCase;

class FeedbackZoneAreaTest extends TestCase
{
    public function test_store_persists_zone_area(): void
    {
        $org = Organization::create(['name' => 'GSEZ', 'questionnaire_mode' => 'quadrimoji']);
        $branch = Branch::create([
            'organization_id' => $org->id, 'name' => 'GSEZ Airport',
            'is_active' => true, 'questionnaire_mode' => null,
        ]);

        $resp = $this->postJson('/api/kiosk/feedback', [
            'branch_id' => $branch->id,
            'sentiment' => 'unhappy',
            'zone_area' => 'security',
            'follow_up_responses' => ['question' => 'Qu\'est-ce qui n\'a pas été ?', 'selectedOptions' => ['Attente trop longue'], 'freeText' => null],
        ]);

        $resp->assertCreated();
        $feedback = Feedback::first();
        $this->assertSame('security', $feedback->zone_area);
    }

    public function test_zone_area_is_optional(): void
    {
        $org = Organization::create(['name' => 'GSEZ', 'questionnaire_mode' => 'quadrimoji']);
        $branch = Branch::create([
            'organization_id' => $org->id, 'name' => 'GSEZ Airport',
            'is_active' => true, 'questionnaire_mode' => null,
        ]);

        $resp = $this->postJson('/api/kiosk/feedback', [
            'branch_id' => $branch->id,
            'sentiment' => 'happy',
        ]);

        $resp->assertCreated();
        $this->assertNull(Feedback::first()->zone_area);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=FeedbackZoneAreaTest`
Expected: FAIL — `test_store_persists_zone_area` échoue car `zone_area` n'est ni accepté ni stocké (assertion `security` vs `null`).

- [ ] **Step 3: Write the migration**

`database/migrations/2026_06_30_000002_add_zone_area_to_feedbacks_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feedbacks', function (Blueprint $table) {
            $table->string('zone_area', 50)->nullable()->after('sentiment');
        });
    }

    public function down(): void
    {
        Schema::table('feedbacks', function (Blueprint $table) {
            $table->dropColumn('zone_area');
        });
    }
};
```

- [ ] **Step 4: Add `zone_area` to the Feedback `$fillable`**

Dans `app/Models/Feedback.php`, ajouter `'zone_area'` au tableau `$fillable` (juste après `'sentiment'`). Le `$fillable` existant est :

```php
protected $fillable = [
    'branch_id',
    'sentiment',
    'zone_area',
    'questionnaire_mode',
    'follow_up_responses',
    'customer_name',
    'customer_gender',
    'customer_email',
    'customer_phone',
    'customer_notified',
    'wants_callback',
];
```

- [ ] **Step 5: Accept `zone_area` in `FeedbackController::store`**

Dans `app/Http/Controllers/Api/FeedbackController.php`, ajouter la règle `zone_area` au tableau `$request->validate([...])` du `store()`. Le bloc de validation devient :

```php
$validated = $request->validate([
    'branch_id' => 'required|uuid|exists:branches,id',
    'sentiment' => 'required|string|in:very_happy,happy,neutral,unhappy,very_unhappy',
    'zone_area' => 'nullable|string|max:50',
    'follow_up_responses' => 'nullable|array',
    'customer_name' => 'nullable|string|max:255',
    'customer_email' => 'nullable|email|max:255',
    'customer_phone' => 'nullable|string|max:20',
    'wants_callback' => 'boolean',
]);
```

Le reste de la méthode (`$validated['questionnaire_mode'] = $branch->effectiveQuestionnaireMode();` puis `Feedback::create($validated)`) persiste automatiquement `zone_area` car il est dans `$validated` et dans `$fillable`.

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=FeedbackZoneAreaTest`
Expected: PASS (2 tests).

- [ ] **Step 7: Commit**

```bash
git add database/migrations/2026_06_30_000002_add_zone_area_to_feedbacks_table.php app/Models/Feedback.php app/Http/Controllers/Api/FeedbackController.php tests/Feature/FeedbackZoneAreaTest.php
git commit -m "feat(zones): feedbacks.zone_area accepté et persisté par le kiosque"
```

---

## Task 3: Exposer `zones` dans `/api/kiosk/config/{branchId}`

**Files:**
- Modify: `app/Http/Controllers/Api/KioskController.php` (méthode `config`, après le bloc `question_configs`)
- Test: `tests/Feature/KioskZonesConfigTest.php`

**Interfaces:**
- Consumes: `App\Models\ZoneConfig` (Task 1).
- Produces: la réponse JSON de `config()` contient une clé `zones` = collection de `ZoneConfig` actives, triées par `sort_order`, avec override branche → fallback org (même logique que `question_configs`).

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Organization;
use App\Models\ZoneConfig;
use Tests\TestCase;

class KioskZonesConfigTest extends TestCase
{
    public function test_config_returns_active_zones_sorted(): void
    {
        $org = Organization::create(['name' => 'GSEZ', 'questionnaire_mode' => 'quadrimoji']);
        $branch = Branch::create([
            'organization_id' => $org->id, 'name' => 'GSEZ Airport',
            'is_active' => true, 'questionnaire_mode' => null,
        ]);

        ZoneConfig::create([
            'organization_id' => $org->id, 'branch_id' => null,
            'key' => 'baggage', 'label' => 'Bagages',
            'negative_options' => ['Attente trop longue'], 'positive_options' => ['Récupération rapide'],
            'is_active' => true, 'sort_order' => 2,
        ]);
        ZoneConfig::create([
            'organization_id' => $org->id, 'branch_id' => null,
            'key' => 'security', 'label' => 'Sûreté',
            'negative_options' => ['File mal organisée'], 'positive_options' => ['Passage rapide'],
            'is_active' => true, 'sort_order' => 1,
        ]);
        ZoneConfig::create([
            'organization_id' => $org->id, 'branch_id' => null,
            'key' => 'inactive', 'label' => 'Inactive',
            'negative_options' => [], 'positive_options' => [],
            'is_active' => false, 'sort_order' => 0,
        ]);

        $resp = $this->getJson("/api/kiosk/config/{$branch->id}");

        $resp->assertOk()
            ->assertJsonCount(2, 'zones')
            ->assertJsonPath('zones.0.key', 'security')
            ->assertJsonPath('zones.1.key', 'baggage');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=KioskZonesConfigTest`
Expected: FAIL — `zones` absent de la réponse (`assertJsonCount` échoue).

- [ ] **Step 3: Add the `zones` block to `config()`**

Dans `app/Http/Controllers/Api/KioskController.php`, ajouter en tête de fichier le `use` :

```php
use App\Models\ZoneConfig;
```

Puis, dans `config()`, juste **après** le bloc qui assigne `$response['question_configs'] = ...->get();` (et avant le `if ($mode === 'open')`), insérer :

```php
$branchHasZones = ZoneConfig::where('branch_id', $branchId)->exists();
$response['zones'] = ZoneConfig::query()
    ->when($branchHasZones,
        fn ($q) => $q->where('branch_id', $branchId),
        fn ($q) => $q->where('organization_id', $org->id)->whereNull('branch_id')
    )
    ->where('is_active', true)
    ->orderBy('sort_order')
    ->get();
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=KioskZonesConfigTest`
Expected: PASS (1 test).

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Api/KioskController.php tests/Feature/KioskZonesConfigTest.php
git commit -m "feat(zones): endpoint /kiosk/config expose les zones actives"
```

---

## Task 4: Seeder `GsezAirportSeeder` (org + branch + 7 zones + kiosk config 5 s + 4 sentiments)

**Files:**
- Create: `database/seeders/GsezAirportSeeder.php`
- Test: `tests/Feature/GsezAirportSeederTest.php`

**Interfaces:**
- Consumes: `Organization`, `Branch`, `ZoneConfig`, `KioskConfig`, `QuestionConfig`, `User`.
- Produces: une org « GSEZ », une branche « GSEZ Airport », 7 `ZoneConfig`, 1 `KioskConfig` (`auto_reset_delay = 5`), 4 `QuestionConfig` (sentiments non-neutres) reliés à un user système. Le seeder est **idempotent** via `firstOrCreate` sur (org name) et (zone key).

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\KioskConfig;
use App\Models\Organization;
use App\Models\ZoneConfig;
use Database\Seeders\GsezAirportSeeder;
use Tests\TestCase;

class GsezAirportSeederTest extends TestCase
{
    public function test_seeder_creates_gsez_airport_with_seven_zones(): void
    {
        $this->seed(GsezAirportSeeder::class);

        $org = Organization::where('name', 'GSEZ')->first();
        $this->assertNotNull($org);

        $branch = Branch::where('organization_id', $org->id)->where('name', 'GSEZ Airport')->first();
        $this->assertNotNull($branch);

        $this->assertSame(7, ZoneConfig::where('organization_id', $org->id)->count());
        $this->assertTrue(
            ZoneConfig::where('organization_id', $org->id)->where('key', 'security')->exists()
        );

        $kiosk = KioskConfig::where('organization_id', $org->id)->whereNull('branch_id')->first();
        $this->assertNotNull($kiosk);
        $this->assertSame(5, (int) $kiosk->auto_reset_delay);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(GsezAirportSeeder::class);
        $this->seed(GsezAirportSeeder::class);

        $org = Organization::where('name', 'GSEZ')->first();
        $this->assertSame(1, Organization::where('name', 'GSEZ')->count());
        $this->assertSame(7, ZoneConfig::where('organization_id', $org->id)->count());
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=GsezAirportSeederTest`
Expected: FAIL — `Class "Database\Seeders\GsezAirportSeeder" not found`.

- [ ] **Step 3: Write the seeder**

`database/seeders/GsezAirportSeeder.php` :

```php
<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\KioskConfig;
use App\Models\Organization;
use App\Models\QuestionConfig;
use App\Models\User;
use App\Models\ZoneConfig;
use Illuminate\Database\Seeder;

class GsezAirportSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::firstOrCreate(
            ['name' => 'GSEZ'],
            ['questionnaire_mode' => 'quadrimoji']
        );

        $branch = Branch::firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'GSEZ Airport'],
            ['is_active' => true, 'questionnaire_mode' => null, 'city' => 'Libreville']
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@gsez.local'],
            ['name' => 'GSEZ Admin', 'password' => bcrypt('change-me-now'), 'organization_id' => $org->id]
        );

        KioskConfig::firstOrCreate(
            ['organization_id' => $org->id, 'branch_id' => null],
            [
                'welcome_message' => 'Comment s\'est passée votre expérience aujourd\'hui ?',
                'auto_reset_delay' => 5,
                'inactivity_timeout' => 30,
                'footer_text' => 'GSEZ Airport',
            ]
        );

        // 4 sentiments non-neutres (quadrimoji)
        $sentiments = [
            ['sentiment' => 'very_happy', 'emoji' => '😍', 'label' => 'Très satisfait', 'sort_order' => 0],
            ['sentiment' => 'happy', 'emoji' => '🙂', 'label' => 'Satisfait', 'sort_order' => 1],
            ['sentiment' => 'unhappy', 'emoji' => '😐', 'label' => 'Insatisfait', 'sort_order' => 2],
            ['sentiment' => 'very_unhappy', 'emoji' => '😡', 'label' => 'Très insatisfait', 'sort_order' => 3],
        ];
        foreach ($sentiments as $s) {
            QuestionConfig::firstOrCreate(
                ['organization_id' => $org->id, 'branch_id' => null, 'sentiment' => $s['sentiment']],
                [
                    'user_id' => $admin->id,
                    'emoji' => $s['emoji'],
                    'label' => $s['label'],
                    'question' => '',
                    'options' => [],
                    'allow_free_text' => true,
                    'is_active' => true,
                    'sort_order' => $s['sort_order'],
                ]
            );
        }

        foreach ($this->zones() as $i => $z) {
            ZoneConfig::firstOrCreate(
                ['organization_id' => $org->id, 'branch_id' => null, 'key' => $z['key']],
                [
                    'label' => $z['label'],
                    'negative_options' => $z['negative'],
                    'positive_options' => $z['positive'],
                    'allow_free_text' => true,
                    'is_active' => true,
                    'sort_order' => $i,
                ]
            );
        }
    }

    private function zones(): array
    {
        return [
            [
                'key' => 'security', 'label' => 'Sûreté',
                'negative' => ['Attente trop longue', 'File mal organisée', 'Attitude des agents', 'Manque d\'explications', 'Procédure trop intrusive'],
                'positive' => ['Passage rapide', 'File bien organisée', 'Agents courtois', 'Explications claires', 'Procédure fluide'],
            ],
            [
                'key' => 'baggage', 'label' => 'Bagages',
                'negative' => ['Attente trop longue', 'Bagage abîmé', 'Bagage manquant', 'Tapis mal indiqué', 'Chariots indisponibles'],
                'positive' => ['Récupération rapide', 'Bagages en bon état', 'Tapis bien indiqué', 'Chariots disponibles'],
            ],
            [
                'key' => 'welcome', 'label' => 'Accueil & orientation',
                'negative' => ['Signalétique insuffisante', 'Personnel introuvable', 'Information erronée', 'Barrière de langue', 'Comptoir fermé'],
                'positive' => ['Signalétique claire', 'Personnel disponible', 'Infos utiles', 'Accueil multilingue'],
            ],
            [
                'key' => 'cleanliness', 'label' => 'Propreté',
                'negative' => ['Toilettes sales', 'Sols/sièges sales', 'Poubelles pleines', 'Mauvaise odeur', 'Savon/papier manquant'],
                'positive' => ['Toilettes propres', 'Espaces impeccables', 'Bonne odeur', 'Sanitaires bien équipés'],
            ],
            [
                'key' => 'vip_lounge', 'label' => 'Salon VIP',
                'negative' => ['Accueil décevant', 'Restauration médiocre', 'Inconfort/saleté', 'Wifi défaillant', 'Personnel absent', 'Attente'],
                'positive' => ['Accueil chaleureux', 'Bonne restauration', 'Confort/propreté', 'Bon wifi', 'Personnel attentionné'],
            ],
            [
                'key' => 'shops', 'label' => 'Commerces & restaurants',
                'negative' => ['Prix trop élevés', 'Choix limité', 'Qualité des produits', 'Attente en caisse', 'Accueil du personnel', 'Horaires'],
                'positive' => ['Bon rapport qualité-prix', 'Large choix', 'Bons produits', 'Service rapide', 'Personnel agréable'],
            ],
            [
                'key' => 'overall', 'label' => 'Expérience générale',
                'negative' => ['Temps d\'attente', 'Accueil du personnel', 'Propreté', 'Orientation', 'Bagages', 'Confort des espaces'],
                'positive' => ['Personnel accueillant', 'Lieux propres', 'Orientation facile', 'Espaces confortables', 'Service efficace'],
            ],
        ];
    }
}
```

> **Note d'implémentation :** vérifier que les champs `firstOrCreate` (`city` sur Branch, `welcome_message`/`inactivity_timeout`/`footer_text` sur KioskConfig) existent bien dans le `$fillable` de chaque modèle avant d'exécuter ; sinon retirer le champ surnuméraire. Les colonnes utilisées ici proviennent des migrations existantes.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=GsezAirportSeederTest`
Expected: PASS (2 tests).

- [ ] **Step 5: Commit**

```bash
git add database/seeders/GsezAirportSeeder.php tests/Feature/GsezAirportSeederTest.php
git commit -m "feat(zones): seeder GSEZ Airport (7 zones, auto-reset 5s, 4 sentiments)"
```

---

## Task 5: Frontend — type `Zone`, parsing `zones`, `zoneArea` dans le payload

**Files:**
- Modify: `resources/js/types/questionnaire.ts`
- Modify: `resources/js/services/kioskService.ts`

**Interfaces:**
- Consumes: clé `zones` de la réponse `/kiosk/config` (Task 3).
- Produces: `config.zones: Zone[]` (avec `key`, `label`, `negativeOptions`, `positiveOptions`, `allowFreeText`) ; `submitKioskFeedback` accepte un champ optionnel `zoneArea` et le poste en `zone_area`.

- [ ] **Step 1: Add the `Zone` type**

Dans `resources/js/types/questionnaire.ts`, ajouter à la fin du fichier :

```ts
export interface Zone {
  key: string;
  label: string;
  negativeOptions: string[];
  positiveOptions: string[];
  allowFreeText: boolean;
}
```

- [ ] **Step 2: Parse `zones` in `fetchKioskConfig`**

Dans `resources/js/services/kioskService.ts` :

1. Après `const openQuestions = data.open_questions ?? [];` (ligne ~20), ajouter :

```ts
const rawZones = data.zones ?? [];
const zones = rawZones.map((z: any) => ({
    key: z.key,
    label: z.label,
    negativeOptions: Array.isArray(z.negative_options) ? z.negative_options : [],
    positiveOptions: Array.isArray(z.positive_options) ? z.positive_options : [],
    allowFreeText: z.allow_free_text ?? true,
}));
```

2. Dans l'objet `config` (après `openQuestions,` ligne ~88), ajouter la propriété :

```ts
        zones,
```

- [ ] **Step 3: Add `zoneArea` to `submitKioskFeedback`**

Dans `resources/js/services/kioskService.ts`, modifier la signature et le corps de `submitKioskFeedback` :

```ts
export async function submitKioskFeedback(feedback: {
    branchId: string;
    sentiment: string;
    zoneArea?: string;
    followUpResponses?: any;
    customerName?: string;
    customerEmail?: string;
    customerPhone?: string;
    wantsCallback?: boolean;
}) {
    const { data } = await api.post('/kiosk/feedback', {
        branch_id: feedback.branchId,
        sentiment: feedback.sentiment,
        zone_area: feedback.zoneArea,
        follow_up_responses: feedback.followUpResponses,
        customer_name: feedback.customerName,
        customer_email: feedback.customerEmail,
        customer_phone: feedback.customerPhone,
        wants_callback: feedback.wantsCallback,
    });
    return data.feedback ?? data;
}
```

- [ ] **Step 4: Verify the build compiles**

Run: `npm run build`
Expected: build Vite réussi, aucune erreur TypeScript. (Pas de runner de test JS dans ce repo.)

- [ ] **Step 5: Commit**

```bash
git add resources/js/types/questionnaire.ts resources/js/services/kioskService.ts
git commit -m "feat(zones): front — type Zone, parsing des zones et envoi de zone_area"
```

---

## Task 6: Frontend — étape `zone` dans le wizard + relance pilotée par la zone

**Files:**
- Modify: `resources/js/pages/Kiosk.tsx`

**Interfaces:**
- Consumes: `config.zones` (Task 5), `submitKioskFeedback({ zoneArea })` (Task 5).
- Produces: parcours `sentiment → zone → followup → contact → thankyou` en mode quadrimoji ; en mode `open` le parcours reste `sentiment → open_wizard`. La relance affiche les options de la zone choisie selon le signe de l'émoji.

- [ ] **Step 1: Add `zone` to the `Step` type and step order**

Ligne 23 :

```ts
type Step = 'sentiment' | 'zone' | 'followup' | 'open_wizard' | 'contact' | 'thankyou';
```

Ligne ~101 (dans `goToStep`) :

```ts
const order: Step[] = ['sentiment', 'zone', 'followup', 'open_wizard', 'contact', 'thankyou'];
```

- [ ] **Step 2: Add `selectedZone` state and reset it**

Après la ligne `const [selectedSentiment, setSelectedSentiment] = useState<string | null>(null);` (ligne 32) :

```ts
  const [selectedZone, setSelectedZone] = useState<string | null>(null);
```

Dans `resetFlow` (après `setSelectedSentiment(null);`, ligne ~64) :

```ts
    setSelectedZone(null);
```

- [ ] **Step 3: Route to the `zone` step after sentiment (quadrimoji only)**

Dans `handleSentiment` (lignes ~121-122), remplacer :

```ts
    const mode = (config as any)?.questionnaireMode ?? 'quadrimoji';
    goToStep(mode === 'open' ? 'open_wizard' : 'followup');
```

par :

```ts
    const mode = (config as any)?.questionnaireMode ?? 'quadrimoji';
    if (mode === 'open') {
      goToStep('open_wizard');
    } else {
      const zones = (config as any)?.zones ?? [];
      goToStep(zones.length > 0 ? 'zone' : 'followup');
    }
```

> Le garde `zones.length > 0` préserve le comportement existant pour toute branche sans zone configurée (rétrocompatibilité avec les kiosques QualiMoji non-aéroport).

- [ ] **Step 4: Add zone selection handler and derived follow-up options**

Après `handleSentiment` (après ligne ~123), ajouter :

```ts
  // Handle zone selection (étape 2)
  const handleZone = (zoneKey: string) => {
    setSelectedZone(zoneKey);
    setSelectedOptions([]);
    setFreeText('');
    goToStep('followup');
  };

  // Zone courante + signe de l'émoji → options de relance
  const isPositiveSentiment = selectedSentiment === 'very_happy' || selectedSentiment === 'happy';
  const currentZone = ((config as any)?.zones ?? []).find((z: any) => z.key === selectedZone);
  const zoneFollowUpQuestion = isPositiveSentiment
    ? 'Qu\'avez-vous le plus apprécié ?'
    : 'Qu\'est-ce qui n\'a pas été ?';
  const zoneFollowUpOptions: string[] = currentZone
    ? (isPositiveSentiment ? currentZone.positiveOptions : currentZone.negativeOptions)
    : [];
```

- [ ] **Step 5: Use the zone follow-up in submission**

Dans `handleSubmitFeedback` (lignes ~140-151), le payload quadrimoji doit envoyer la question de zone, les options de zone et `zoneArea`. Remplacer l'objet `feedbackPayload` par :

```ts
    const feedbackPayload = {
      branchId,
      sentiment: selectedSentiment,
      zoneArea: selectedZone ?? undefined,
      followUpResponses: mode === 'open'
        ? (openAnswersOverride ?? openAnswers)
        : {
            zone: selectedZone,
            question: zoneFollowUpQuestion,
            selectedOptions,
            freeText: freeText || undefined,
          },
      wantsCallback: false,
    };
```

- [ ] **Step 6: Render the `zone` step**

Dans le rendu du wizard, repérer le bloc qui rend l'étape `sentiment` (commence par `{step === 'sentiment' && (` vers la ligne ~305). Juste **après** la fermeture de ce bloc et **avant** le bloc `{step === 'followup' && (`, insérer le rendu de l'étape zone :

```tsx
            {step === 'zone' && (
              <div className="flex flex-col items-center justify-center gap-8 px-6">
                <h2 className="text-3xl font-semibold text-center text-gray-800">
                  Quel espace concerne votre avis ?
                </h2>
                <div className="grid grid-cols-2 gap-4 w-full max-w-2xl">
                  {((config as any)?.zones ?? []).map((z: any) => (
                    <Button
                      key={z.key}
                      onClick={() => handleZone(z.key)}
                      className="h-20 text-lg rounded-2xl"
                      variant="outline"
                    >
                      {z.label}
                    </Button>
                  ))}
                </div>
              </div>
            )}
```

- [ ] **Step 7: Point the `followup` step at the zone options**

Dans le bloc `{step === 'followup' && (` (lignes ~321-383), la relance utilise actuellement `currentQuestion` (la `QuestionConfig` par sentiment). La remplacer par la question/options de zone :

- Le titre de la question : utiliser `zoneFollowUpQuestion` au lieu de `currentQuestion?.question`/`currentQuestion?.label`.
- La liste des chips d'options : itérer sur `zoneFollowUpOptions` (un tableau de `string`) au lieu de `currentQuestion?.options`. Chaque chip appelle `toggleOption(option)` et est actif si `selectedOptions.includes(option)`.
- Le texte libre (`Textarea`) : conserver, conditionné par `currentZone?.allowFreeText !== false`.
- Le bouton « Suivant »/« Valider » : conserver, il appelle `goToStep('contact')` (flux inchangé). La soumission `handleSubmitFeedback` reste déclenchée au même endroit qu'aujourd'hui.

Exemple de rendu des options (adapter au markup existant des chips) :

```tsx
                <div className="flex flex-wrap gap-3 justify-center">
                  {zoneFollowUpOptions.map((option) => (
                    <button
                      key={option}
                      type="button"
                      onClick={() => toggleOption(option)}
                      className={cn(
                        'px-5 py-3 rounded-full border text-lg transition',
                        selectedOptions.includes(option)
                          ? 'bg-primary text-white border-primary'
                          : 'bg-white text-gray-700 border-gray-300'
                      )}
                    >
                      {option}
                    </button>
                  ))}
                </div>
```

> **Important :** ne pas supprimer `currentQuestion` du fichier s'il sert encore au mode `open` ou ailleurs ; se contenter de ne plus l'utiliser dans le rendu `followup`. Vérifier les usages restants avant suppression.

- [ ] **Step 8: Verify the build compiles**

Run: `npm run build`
Expected: build réussi, aucune erreur TypeScript.

- [ ] **Step 9: Commit**

```bash
git add resources/js/pages/Kiosk.tsx
git commit -m "feat(zones): front — étape de choix de zone et relance pilotée par la zone"
```

---

## Task 7: Vérification bout-en-bout (seed + parcours navigateur)

**Files:** aucun (vérification). Cette tâche valide l'intégration complète.

- [ ] **Step 1: Run the full backend test suite**

Run: `php artisan test`
Expected: tous les tests passent (les 4 nouvelles classes + les tests existants `KioskConfigModeTest`, `OpenQuestionsApiTest`, `QuestionnaireModeTest`).

- [ ] **Step 2: Seed the GSEZ data into the dev DB**

Run: `php artisan db:seed --class=GsezAirportSeeder`
Expected: « Seeding completed », aucune erreur.

- [ ] **Step 3: Build the frontend**

Run: `npm run build`
Expected: build réussi.

- [ ] **Step 4: Récupérer l'ID de la branche GSEZ Airport**

Run: `php artisan tinker --execute="echo App\Models\Branch::where('name','GSEZ Airport')->value('id');"`
Expected: un UUID s'affiche.

- [ ] **Step 5: Walkthrough manuel du kiosque**

Ouvrir `/kiosk/<UUID-de-la-branche>` dans le navigateur et vérifier le parcours :
1. **Émoji** : 4 smileys affichés (😍 🙂 😐 😡), pas de neutre.
2. Taper 😡 → l'écran **« Quel espace concerne votre avis ? »** apparaît avec 7 boutons (Sûreté, Bagages, Accueil & orientation, Propreté, Salon VIP, Commerces & restaurants, Expérience générale).
3. Choisir **Sûreté** → la relance affiche **« Qu'est-ce qui n'a pas été ? »** avec les irritants Sûreté (Attente trop longue, File mal organisée, …).
4. Refaire le parcours avec 😍 + Sûreté → la relance affiche **« Qu'avez-vous le plus apprécié ? »** avec les points forts (Passage rapide, …).
5. Sélectionner une option, continuer → écran **coordonnées** (toujours proposé), puis valider → **merci**, et la borne **se réinitialise au bout de 5 s**.

- [ ] **Step 6: Vérifier la persistance**

Run: `php artisan tinker --execute="\$f=App\Models\Feedback::latest()->first(); echo \$f->zone_area.' | '.json_encode(\$f->follow_up_responses);"`
Expected: `zone_area` = `security` et `follow_up_responses` contient `zone`, `question`, `selectedOptions`.

- [ ] **Step 7: Final commit (si des ajustements de vérif ont été nécessaires)**

```bash
git add -A
git commit -m "chore(zones): vérification bout-en-bout du wizard GSEZ Airport"
```

---

## Phase 0 — Prérequis hors-code (clone & rebranding GSEZ)

> À réaliser **avant** ou **en parallèle** ; non testable par TDD, donc hors tâches ci-dessus.

- [ ] Cloner le repo QualiMoji-laravel vers le projet GSEZ (nouveau dépôt/instance) **ou** travailler dans ce repo si GSEZ est hébergé comme une organisation de l'app existante.
- [ ] Rebranding : logo GSEZ (`Calque_1.png`, vert/bleu), couleur primaire de l'org (`primary_color`), nom de l'app.
- [ ] Configurer `.env` GSEZ (DB, `APP_NAME`, mail/WhatsApp si utilisés).
- [ ] Exécuter migrations + `GsezAirportSeeder`.

---

## Notes de portée / hors-MVP (phase 2)

- **i18n FR/EN** (bilingue borne) : non couvert ici. Nécessitera une infra i18n complète (aucune n'existe).
- **Dashboard analytics par zone** : les feedbacks portent désormais `zone_area`, exploitable plus tard dans les stats/Reports (filtrage et classement des irritants par zone).
- **Édition admin des zones** : `zone_configs` est éditable en base ; une UI Settings d'édition des zones n'est pas dans ce plan.
- **Multi-sélection de zones / « ajouter un autre avis »** : écartés (YAGNI).
