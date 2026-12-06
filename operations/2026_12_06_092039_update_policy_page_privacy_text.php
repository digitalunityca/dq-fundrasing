<?php

declare(strict_types=1);

use DragonCode\LaravelDeployOperations\Operation;
use Illuminate\Support\Facades\DB;

/**
 * The policy page created by the pages migration still says the school
 * gets sales totals per student code, and leaves out the billing address
 * now asked at checkout. Replaces that paragraph where it is unchanged, so
 * a page staff already rewrote is left alone.
 */
return new class extends Operation
{
    /** @var array<string, array{string, string}> old and new paragraph, per body column */
    private const array PARAGRAPHS = [
        'body_fr' => [
            "<p>Nous recueillons votre nom, votre courriel et votre téléphone uniquement pour traiter votre commande, vous envoyer la confirmation et vous joindre au besoin pour le ramassage. Ils sont chiffrés dans notre base de données. L'école ne reçoit que les totaux des ventes par code d'élève, jamais vos coordonnées.</p>",
            "<p>Nous recueillons votre nom, votre courriel, votre téléphone et votre adresse de facturation uniquement pour traiter votre commande, vous envoyer la confirmation et vous joindre au besoin pour le ramassage. Ils sont chiffrés dans notre base de données. L'organisme ne reçoit que les totaux des ventes par participant, jamais vos coordonnées.</p>",
        ],
        'body_en' => [
            '<p>We collect your name, email and phone only to process your order, send the confirmation and reach you about pickup if needed. They are encrypted in our database. The school only receives sales totals per student code, never your contact details.</p>',
            '<p>We collect your name, email, phone and billing address only to process your order, send the confirmation and reach you about pickup if needed. They are encrypted in our database. The organization only receives sales totals per participant, never your contact details.</p>',
        ],
    ];

    public function __invoke(): void
    {
        DB::table('pages')->orderBy('id')->each(function (object $page): void {
            $changes = [];

            foreach (self::PARAGRAPHS as $column => [$old, $new]) {
                if (str_contains($page->{$column}, $old)) {
                    $changes[$column] = str_replace($old, $new, $page->{$column});
                }
            }

            if ($changes !== []) {
                DB::table('pages')->where('id', $page->id)->update($changes + ['updated_at' => now()]);
            }
        });
    }
};
