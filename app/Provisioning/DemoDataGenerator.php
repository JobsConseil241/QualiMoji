<?php

namespace App\Provisioning;

use App\Models\Alert;
use App\Models\Branch;
use App\Models\Feedback;
use App\Models\Organization;
use App\Models\QuestionConfig;
use App\Models\ZoneConfig;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Avis et alertes fictifs pour les présentations.
 * Tout est marqué is_demo, sans coordonnées, et inséré directement : aucun job ni notification.
 */
class DemoDataGenerator
{
    private const DAYS = 90;

    /** Remplace les données de démo par 90 jours d'avis se terminant aujourd'hui. */
    public function refresh(Organization $organization): void
    {
        DB::transaction(function () use ($organization) {
            $this->clear($organization);

            $branches = Branch::withoutGlobalScope('tenant')
                ->where('organization_id', $organization->id)->where('is_active', true)->orderBy('name')->get();
            $questions = QuestionConfig::withoutGlobalScope('tenant')
                ->where('organization_id', $organization->id)->whereNull('branch_id')->where('is_active', true)
                ->get()->keyBy('sentiment');
            $areas = ZoneConfig::withoutGlobalScope('tenant')
                ->where('organization_id', $organization->id)->whereNull('branch_id')->where('is_active', true)->get();

            foreach ($branches->values() as $index => $branch) {
                $this->fillBranch($branch, $index, $questions, $areas);
            }
        });
    }

    public function clear(Organization $organization): void
    {
        $this->feedbacks($organization)->delete();
        Alert::withoutGlobalScope('tenant')
            ->where('organization_id', $organization->id)->where('is_demo', true)->delete();
    }

    public function lastFeedbackAt(Organization $organization): ?string
    {
        return $this->feedbacks($organization)->max('created_at');
    }

    private function feedbacks(Organization $organization)
    {
        return Feedback::withoutGlobalScope('tenant')
            ->where('is_demo', true)
            ->whereIn('branch_id', DB::table('branches')->where('organization_id', $organization->id)->select('id'));
    }

    private function fillBranch(Branch $branch, int $index, Collection $questions, Collection $areas): void
    {
        $now = CarbonImmutable::now();
        // Chaque lieu a son niveau : le classement et les écarts sont ainsi parlants.
        $quality = [0.88, 0.80, 0.72, 0.62][$index % 4];
        $rows = [];

        for ($day = self::DAYS - 1; $day >= 0; $day--) {
            $date = $now->subDays($day);
            // Légère amélioration au fil du temps.
            $positive = $quality + (0.06 * (1 - $day / self::DAYS));
            $count = $date->isWeekend() ? random_int(1, 3) : random_int(4, 8);

            for ($i = 0; $i < $count; $i++) {
                $at = $date->setTime(random_int(8, 17), random_int(0, 59));
                if ($at->greaterThan($now)) {
                    $at = $now->subMinutes(random_int(1, 50));
                }
                $rows[] = $this->feedback($branch, $this->sentiment($positive), $at, $questions, $areas);
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Feedback::withoutGlobalScope('tenant')->insert($chunk);
        }

        $this->alerts($branch, $index, $now);
    }

    private function sentiment(float $positive): string
    {
        $isPositive = random_int(1, 1000) <= $positive * 1000;
        $strong = random_int(1, 100) <= ($isPositive ? 55 : 30);

        return ($strong ? 'very_' : '') . ($isPositive ? 'happy' : 'unhappy');
    }

    private function feedback(Branch $branch, string $sentiment, CarbonImmutable $at, Collection $questions, Collection $areas): array
    {
        $isPositive = str_ends_with($sentiment, 'happy') && ! str_ends_with($sentiment, 'unhappy');
        $area = $areas->isNotEmpty() ? $areas->random() : null;
        $question = $questions->get($sentiment);
        $options = $area
            ? ($isPositive ? $area->positive_options : $area->negative_options)
            : array_column($question?->options ?? [], 'label');

        return [
            'id' => (string) Str::uuid(),
            'branch_id' => $branch->id,
            'sentiment' => $sentiment,
            'zone_area' => $area?->key,
            'questionnaire_mode' => 'quadrimoji',
            'follow_up_responses' => json_encode([
                'zone' => $area?->key,
                'question' => $question?->question,
                'selectedOptions' => $options ? collect($options)->random(min(count($options), random_int(1, 2)))->values()->all() : [],
                'freeText' => random_int(1, 5) === 1 ? $this->comment($isPositive) : null,
            ], JSON_UNESCAPED_UNICODE),
            'customer_notified' => false,
            'wants_callback' => false,
            'is_demo' => true,
            'created_at' => $at->toDateTimeString(),
            'updated_at' => $at->toDateTimeString(),
        ];
    }

    private function comment(bool $positive): string
    {
        return collect($positive
            ? ['Très bon service, merci à toute l\'équipe.', 'Rapide et efficace.', 'Personnel souriant.', 'Rien à redire, tout était clair.']
            : ['J\'ai attendu trop longtemps.', 'Il manque des indications sur place.', 'Personne pour me renseigner.', 'Je m\'attendais à mieux.']
        )->random();
    }

    private function alerts(Branch $branch, int $index, CarbonImmutable $now): void
    {
        $alerts = [
            ['type' => 'negative_spike', 'severity' => 'high', 'message' => "5 avis négatifs reçus en 24h pour {$branch->name}", 'at' => $now->subDays(20 + $index), 'resolved' => true],
        ];
        if ($index % 4 >= 2) {
            $alerts[] = ['type' => 'satisfaction_drop', 'severity' => 'medium', 'message' => "Baisse de satisfaction pour {$branch->name}", 'at' => $now->subHours(5 + $index), 'resolved' => false];
        }

        foreach ($alerts as $alert) {
            $model = new Alert([
                'organization_id' => $branch->organization_id,
                'branch_id' => $branch->id,
                'branch_name' => $branch->name,
                'type' => $alert['type'],
                'message' => $alert['message'],
                'severity' => $alert['severity'],
                'status' => $alert['resolved'] ? 'resolved' : 'active',
                'is_read' => $alert['resolved'],
                'resolved_at' => $alert['resolved'] ? $alert['at']->addHours(3) : null,
                'resolution_note' => $alert['resolved'] ? 'Renfort mis en place aux heures de pointe.' : null,
                'is_demo' => true,
            ]);
            $model->created_at = $alert['at'];
            $model->save();
        }
    }
}
