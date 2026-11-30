@php
    $campaign = app(\App\Models\Campaign::class);
    $store = $campaign->store;
    $contact = $store->contact_email ?: $store->phone;
@endphp
@component('storefront.layout', ['title' => __('Sales and privacy policy').' · '.$campaign->school->name])
    <article class="mx-auto max-w-3xl rounded-3xl bg-white p-6 sm:p-10">
        <a href="{{ route('storefront.home') }}" class="text-sm text-muted hover:text-ink">← {{ __('Back to the cakes') }}</a>

        @if (app()->getLocale() === 'fr')
            <h1 class="mt-3 text-2xl font-bold">Politique de vente et de confidentialité</h1>

            <h2 class="mt-8 text-lg font-bold">Toutes les ventes sont finales</h2>
            <p class="mt-2 text-muted">Une commande payée ne peut être ni annulée, ni remboursée, ni modifiée (produits, quantités ou date de ramassage). Vérifiez votre panier et votre date de ramassage avant de payer. Pour toute question, contactez {{ $store->name }}{{ $contact ? ' ('.$contact.')' : '' }}.</p>

            <h2 class="mt-8 text-lg font-bold">Ramassage</h2>
            <p class="mt-2 text-muted">Les gâteaux se ramassent chez {{ $store->name }}, {{ $store->full_address }}, à la date choisie à la commande, pendant les heures d'ouverture. Présentez votre numéro de commande au comptoir. Un gâteau qui n'est pas ramassé n'est pas remboursé.</p>

            <h2 class="mt-8 text-lg font-bold">Paiement</h2>
            <p class="mt-2 text-muted">Le paiement se fait en ligne, en dollars canadiens, par Stripe (carte de crédit ou de débit Visa/Mastercard, Apple Pay, Google Pay). Nous ne voyons ni ne conservons votre numéro de carte.</p>

            <h2 class="mt-8 text-lg font-bold">Vos renseignements personnels</h2>
            <p class="mt-2 text-muted">Nous recueillons votre nom, votre courriel et votre téléphone uniquement pour traiter votre commande, vous envoyer la confirmation et vous joindre au besoin pour le ramassage. Ils sont chiffrés dans notre base de données. L'école ne reçoit que les totaux des ventes par code d'élève, jamais vos coordonnées.</p>
            <p class="mt-2 text-muted">Nous faisons appel à Stripe (paiement), à Resend (envoi des courriels) et à Cloudflare (protection contre les robots), qui traitent ces renseignements pour notre compte.</p>
            <p class="mt-2 text-muted">La personne responsable de la protection des renseignements personnels est la direction de {{ $store->name }}. Pour consulter, corriger ou faire supprimer vos renseignements, écrivez-lui{{ $store->contact_email ? ' à '.$store->contact_email : '' }}.</p>
        @else
            <h1 class="mt-3 text-2xl font-bold">Sales and privacy policy</h1>

            <h2 class="mt-8 text-lg font-bold">All sales are final</h2>
            <p class="mt-2 text-muted">A paid order can't be cancelled, refunded or changed (items, quantities or pickup date). Please check your cart and pickup date before paying. For any question, contact {{ $store->name }}{{ $contact ? ' ('.$contact.')' : '' }}.</p>

            <h2 class="mt-8 text-lg font-bold">Pickup</h2>
            <p class="mt-2 text-muted">Cakes are picked up at {{ $store->name }}, {{ $store->full_address }}, on the date chosen when ordering, during opening hours. Show your order number at the counter. A cake that isn't picked up is not refunded.</p>

            <h2 class="mt-8 text-lg font-bold">Payment</h2>
            <p class="mt-2 text-muted">Payment is made online, in Canadian dollars, through Stripe (credit card, Visa/Mastercard debit, Apple Pay, Google Pay). We never see or keep your card number.</p>

            <h2 class="mt-8 text-lg font-bold">Your personal information</h2>
            <p class="mt-2 text-muted">We collect your name, email and phone only to process your order, send the confirmation and reach you about pickup if needed. They are encrypted in our database. The school only receives sales totals per student code, never your contact details.</p>
            <p class="mt-2 text-muted">We use Stripe (payment), Resend (email delivery) and Cloudflare (bot protection), which process this information on our behalf.</p>
            <p class="mt-2 text-muted">The person responsible for personal information is the management of {{ $store->name }}. To access, correct or delete your information, write to them{{ $store->contact_email ? ' at '.$store->contact_email : '' }}.</p>
        @endif
    </article>
@endcomponent
