<?php

namespace App\Mail;

use App\Models\Organization;
use Illuminate\Support\Facades\Mail;

/** Tout e-mail de l'application part au nom et à la couleur du client concerné. */
class ClientMail
{
    public static function send(?Organization $organization, string $to, string $subject, string $view, array $data = []): void
    {
        $name = $organization?->name ?? 'QualiMoji';

        Mail::send($view, [
            ...$data,
            'orgName' => $name,
            'brandColor' => $organization?->primary_color ?? '#1B4F72',
        ], fn ($message) => $message
            ->from(config('mail.from.address'), $name)
            ->to($to)
            ->subject("{$name} : {$subject}"));
    }

    /** Adresse absolue tirée de la configuration, jamais de l'en-tête Host d'une requête. */
    public static function url(string $path): string
    {
        return rtrim(config('app.url'), '/').$path;
    }

    public static function loginUrl(?Organization $organization): string
    {
        return self::url($organization ? "/c/{$organization->slug}" : '/login');
    }
}
