<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Content pages (policy, FAQ…) shown on every storefront and linked in
 * its footer, edited by the Super Admin. Starts with the sales and
 * privacy policy, which used to be a fixed view.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title_fr');
            $table->string('title_en');
            $table->string('slug_fr')->unique();
            $table->string('slug_en')->unique();
            $table->longText('body_fr');
            $table->longText('body_en');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('pages')->insert([
            'title_fr' => 'Politique de vente et de confidentialité',
            'title_en' => 'Sales and privacy policy',
            'slug_fr' => 'politique',
            'slug_en' => 'policy',
            'body_fr' => <<<'HTML'
                <h2>Toutes les ventes sont finales</h2>
                <p>Une commande payée ne peut être ni annulée, ni remboursée, ni modifiée (produits, quantités ou date de ramassage). Vérifiez votre panier et votre date de ramassage avant de payer. Pour toute question, contactez la succursale dont les coordonnées figurent au bas de la page.</p>
                <h2>Ramassage</h2>
                <p>Les gâteaux se ramassent à la succursale indiquée sur la page de la campagne, à la date choisie à la commande, pendant les heures d'ouverture. Présentez votre numéro de commande au comptoir. Un gâteau qui n'est pas ramassé n'est pas remboursé.</p>
                <h2>Paiement</h2>
                <p>Le paiement se fait en ligne, en dollars canadiens, par Stripe (carte de crédit ou de débit Visa/Mastercard, Apple Pay, Google Pay). Nous ne voyons ni ne conservons votre numéro de carte.</p>
                <h2>Vos renseignements personnels</h2>
                <p>Nous recueillons votre nom, votre courriel et votre téléphone uniquement pour traiter votre commande, vous envoyer la confirmation et vous joindre au besoin pour le ramassage. Ils sont chiffrés dans notre base de données. L'école ne reçoit que les totaux des ventes par code d'élève, jamais vos coordonnées.</p>
                <p>Nous faisons appel à Stripe (paiement), à Resend (envoi des courriels) et à Cloudflare (protection contre les robots), qui traitent ces renseignements pour notre compte.</p>
                <p>La personne responsable de la protection des renseignements personnels est la direction de la succursale. Pour consulter, corriger ou faire supprimer vos renseignements, écrivez-lui à l'adresse indiquée au bas de la page.</p>
                HTML,
            'body_en' => <<<'HTML'
                <h2>All sales are final</h2>
                <p>A paid order can't be cancelled, refunded or changed (items, quantities or pickup date). Please check your cart and pickup date before paying. For any question, contact the store whose details appear at the bottom of the page.</p>
                <h2>Pickup</h2>
                <p>Cakes are picked up at the store shown on the campaign page, on the date chosen when ordering, during opening hours. Show your order number at the counter. A cake that isn't picked up is not refunded.</p>
                <h2>Payment</h2>
                <p>Payment is made online, in Canadian dollars, through Stripe (credit card, Visa/Mastercard debit, Apple Pay, Google Pay). We never see or keep your card number.</p>
                <h2>Your personal information</h2>
                <p>We collect your name, email and phone only to process your order, send the confirmation and reach you about pickup if needed. They are encrypted in our database. The school only receives sales totals per student code, never your contact details.</p>
                <p>We use Stripe (payment), Resend (email delivery) and Cloudflare (bot protection), which process this information on our behalf.</p>
                <p>The person responsible for personal information is the store's management. To access, correct or delete your information, write to them at the address shown at the bottom of the page.</p>
                HTML,
            'is_active' => true,
            'position' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
