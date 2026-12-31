<?php

namespace App\Provisioning\Templates;

/**
 * Contenu de départ d'un nouveau client. Il est copié à la création :
 * modifier un modèle n'affecte pas les clients existants.
 */
abstract class ClientTemplate
{
    /** @return array<string, self> */
    public static function all(): array
    {
        return [
            'bank' => new BankTemplate,
            'airport' => new AirportTemplate,
            'blank' => new BlankTemplate,
        ];
    }

    abstract public function label(): string;

    abstract public function description(): string;

    /** @return array{0: string, 1: string} singulier, pluriel */
    abstract public function branchLabels(): array;

    /** @return list<array{name: string, city: ?string}> lieux de départ, à remplacer par les vrais */
    abstract public function branches(): array;

    /** Options de relance proposées après un avis positif. */
    abstract public function positiveOptions(): array;

    /** Options de relance proposées après un avis négatif. */
    abstract public function negativeOptions(): array;

    /** Espaces évalués sur le kiosque (table zone_configs). */
    public function areas(): array
    {
        return [];
    }

    public function welcomeMessage(): string
    {
        return "Comment s'est passée votre expérience aujourd'hui ?";
    }

    /** @return list<array{sentiment: string, emoji: string, label: string, question: string, options: list<string>}> */
    public function sentiments(): array
    {
        $liked = "Qu'avez-vous le plus apprécié ?";
        $disliked = "Qu'est-ce qui n'a pas été ?";

        return [
            ['sentiment' => 'very_happy', 'emoji' => '😍', 'label' => 'Très satisfait', 'question' => $liked, 'options' => $this->positiveOptions()],
            ['sentiment' => 'happy', 'emoji' => '🙂', 'label' => 'Satisfait', 'question' => $liked, 'options' => $this->positiveOptions()],
            ['sentiment' => 'unhappy', 'emoji' => '😕', 'label' => 'Insatisfait', 'question' => $disliked, 'options' => $this->negativeOptions()],
            ['sentiment' => 'very_unhappy', 'emoji' => '😡', 'label' => 'Très insatisfait', 'question' => $disliked, 'options' => $this->negativeOptions()],
        ];
    }

    public function thankYouMessages(): array
    {
        return [
            'very_happy' => 'Merci beaucoup ! Votre satisfaction nous motive chaque jour.',
            'happy' => 'Merci pour votre retour positif !',
            'unhappy' => 'Merci pour votre retour. Il nous aide à nous améliorer.',
            'very_unhappy' => 'Nous sommes désolés pour cette expérience. Merci de nous en avoir fait part.',
        ];
    }
}
