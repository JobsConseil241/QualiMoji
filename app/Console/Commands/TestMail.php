<?php

namespace App\Console\Commands;

use App\Mail\ClientMail;
use App\Models\Organization;
use Illuminate\Console\Command;

class TestMail extends Command
{
    protected $signature = 'qualimoji:test-mail {email} {--client= : identifiant du client, par exemple bgfi}';

    protected $description = "Envoie un e-mail d'essai et affiche l'erreur éventuelle";

    public function handle(): int
    {
        $slug = $this->option('client');
        $organization = $slug ? Organization::firstWhere('slug', $slug) : null;
        if ($slug && ! $organization) {
            $this->error("Client inconnu : {$slug}");

            return self::FAILURE;
        }

        try {
            ClientMail::send($organization, $this->argument('email'), "E-mail d'essai", 'emails.alert-notification', [
                'type' => 'test', 'data' => ['message' => "L'envoi d'e-mails fonctionne."],
            ]);
        } catch (\Throwable $e) {
            $this->error("Échec de l'envoi : {$e->getMessage()}");

            return self::FAILURE;
        }
        $this->info('E-mail remis au service « '.config('mail.default').' ».');

        return self::SUCCESS;
    }
}
