<?php

namespace Tests\Feature;

use App\Jobs\SendNotification;
use App\Models\NotificationConfig;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

class ClientMailTest extends TestCase
{
    use BuildsTenants;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Origin', 'http://localhost');
        config(['app.url' => 'https://qualimoji.test']);
    }

    private function sent(): \Illuminate\Support\Collection
    {
        return Mail::mailer()->getSymfonyTransport()->messages()->map(fn ($m) => $m->getOriginalMessage())->values();
    }

    public function test_brevo_is_available_as_a_mailer(): void
    {
        $this->assertSame('smtp-relay.brevo.com', config('mail.mailers.brevo.host'));
        config(['mail.mailers.brevo.username' => 'login', 'mail.mailers.brevo.password' => 'key']);
        $this->assertStringContainsString('smtp-relay.brevo.com', (string) Mail::mailer('brevo')->getSymfonyTransport());
    }

    public function test_each_client_sends_under_its_own_name(): void
    {
        foreach (['BGFIBank', 'GSEZ'] as $i => $name) {
            $org = $this->makeOrg($name);
            $this->actAs($this->makeUser($org, 'admin'))->postJson('/api/settings/users/invite', [
                'email' => "u{$i}@example.test", 'full_name' => 'Awa', 'password' => 'secret123', 'role' => 'viewer',
            ])->assertCreated()->assertJsonPath('mail_sent', true);
            $mail = $this->sent()->last();
            $this->assertSame($name, $mail->getFrom()[0]->getName());
            $this->assertStringContainsString("https://qualimoji.test/c/{$org->slug}", $mail->getHtmlBody());
        }
        $this->assertStringNotContainsString('BGFIBank', $this->sent()->last()->getHtmlBody());
    }

    public function test_alerts_carry_the_client_name(): void
    {
        $t = $this->makeTenant('GSEZ');
        NotificationConfig::create(['user_id' => $t['user']->id, 'channel' => 'email', 'is_enabled' => true, 'recipients' => ['a@example.test']]);
        SendNotification::dispatchSync('consecutive_negative', $t['branch'], ['count' => 3]);
        $mail = $this->sent()->sole();
        $this->assertSame('GSEZ', $mail->getFrom()[0]->getName());
        $this->assertStringContainsString('3 avis negatifs', $mail->getHtmlBody());
    }

    public function test_forgotten_password_full_journey(): void
    {
        $user = $this->makeUser($this->makeOrg('BGFI'), 'admin');
        $this->withHeader('Host', 'pirate.test')->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();
        $html = html_entity_decode($this->sent()->sole()->getHtmlBody());
        $this->assertSame(1, preg_match('~https://qualimoji\.test/reset-password\?token=([^&"]+)&email=~', $html, $match));

        $body = ['email' => $user->email, 'password' => 'nouveau-secret', 'password_confirmation' => 'nouveau-secret'];
        $this->postJson('/api/auth/reset-password', [...$body, 'token' => 'faux'])->assertStatus(422);
        $this->postJson('/api/auth/reset-password', [...$body, 'token' => $match[1]])->assertOk()->assertJsonPath('login_path', '/c/bgfi');
        $this->assertTrue(Hash::check('nouveau-secret', $user->fresh()->password));
        $this->postJson('/api/auth/reset-password', [...$body, 'token' => $match[1]])->assertStatus(422);
    }

    public function test_unknown_or_disabled_accounts_get_the_same_answer_and_no_mail(): void
    {
        $disabled = $this->makeUser($this->makeOrg('A'), 'admin', ['is_active' => false]);
        $known = $this->makeUser($this->makeOrg('B'), 'admin');
        $answers = collect(['inconnu@example.test', $disabled->email, $known->email])
            ->map(fn ($email) => $this->postJson('/api/auth/forgot-password', ['email' => $email])->assertOk()->getContent());
        $this->assertCount(1, $answers->unique());
        $this->assertCount(1, $this->sent());
    }

    public function test_a_failed_send_is_reported_and_keeps_the_account(): void
    {
        Mail::shouldReceive('send')->andThrow(new \RuntimeException('SMTP'));
        $this->actAs($this->makeUser($this->makeOrg('A'), 'admin'))->postJson('/api/settings/users/invite', [
            'email' => 'u@example.test', 'password' => 'secret123', 'role' => 'viewer',
        ])->assertCreated()->assertJsonPath('mail_sent', false);
        $this->assertDatabaseHas('users', ['email' => 'u@example.test']);
    }
}
