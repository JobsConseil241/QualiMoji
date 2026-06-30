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
