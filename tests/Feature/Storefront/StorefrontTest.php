<?php

use App\Enums\CampaignStatus;
use App\Livewire\Storefront\CampaignPage;
use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\Category;
use App\Models\Design;
use App\Models\Flavour;
use App\Models\Organization;
use App\Models\Participant;
use App\Models\Store;
use App\Support\Cart;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    $this->campaign = Campaign::factory()
        ->for(Store::factory()->withStripe())->for(Organization::factory())
        ->create([
            'slug' => 'ecole-laurier',
            'status' => CampaignStatus::Scheduled,
            'sale_starts_on' => today()->subDay(),
            'sale_ends_on' => today()->addWeek(),
            'pickup_starts_on' => today()->addDays(9),
            'pickup_ends_on' => today()->addDays(11),
            'message_fr' => 'Merci de nous encourager !',
            'message_en' => 'Thanks for your support!',
        ]);

    $cakes = Category::factory()->withSizes()->create(['name_fr' => 'Gâteaux DQ', 'position' => 0]);
    $blizzard = Category::factory()->withSizes()->create(['name_fr' => 'Gâteaux Blizzard', 'position' => 1]);
    $this->oreo = Flavour::factory()->create(['name_fr' => 'Oreo']);

    $this->rainbow = CampaignDesign::create(['campaign_id' => $this->campaign->id, 'design_id' => Design::factory()->for($cakes)->create(['name_fr' => 'Arc-en-ciel', 'name_en' => 'Rainbow'])->id, 'position' => 1]);
    $this->rainbow->sizes()->attach($cakes->sizes->first());
    $this->classic = CampaignDesign::create(['campaign_id' => $this->campaign->id, 'design_id' => Design::factory()->for($blizzard)->create(['name_fr' => 'Classique'])->id, 'position' => 0]);
    $this->classic->sizes()->attach($blizzard->sizes);
    $this->classic->flavours()->attach($this->oreo);
});

/** A page of the public site, e.g. siteUrl('campagne/ecole-laurier'). */
function siteUrl(string $path = ''): string
{
    return 'https://'.config('platform.root_domain').'/'.ltrim($path, '/');
}

function storefrontUrl(string $path = ''): string
{
    return siteUrl('campagne/ecole-laurier/'.ltrim($path, '/'));
}

it('shows the campaign designs grouped by category in French by default', function () {
    $this->get(storefrontUrl())
        ->assertOk()
        ->assertSee($this->campaign->organization->name)
        ->assertSee('Merci de nous encourager !')
        ->assertSeeInOrder(['Gâteaux DQ', 'Arc-en-ciel', 'Gâteaux Blizzard', 'Classique', 'Oreo'])
        ->assertSee('39,99');
});

it('serves the campaign in English under /en/campaign, with a switch to the same page in the other language', function () {
    $this->get(siteUrl('en/campaign/ecole-laurier'))->assertOk()
        ->assertSee('Thanks for your support!')->assertSee('Rainbow')->assertSee('$39.99')
        ->assertSee(rtrim(storefrontUrl(), '/'));

    $this->get(storefrontUrl())->assertSee(siteUrl('en/campaign/ecole-laurier'))
        ->assertSee('href="'.rtrim(siteUrl(), '/').'" title="Toutes les campagnes"', false);
    $this->get(storefrontUrl('commande'))->assertOk()->assertSee(siteUrl('en/campaign/ecole-laurier/checkout'));
});

it('lists the campaigns selling today on the home page, the soonest to end first', function () {
    $later = Campaign::factory()->create(['name' => 'Hiver', 'status' => CampaignStatus::Scheduled, 'sale_starts_on' => today()->subDay(), 'sale_ends_on' => today()->addWeeks(3)]);
    $soon = Campaign::factory()->create(['name' => 'Automne', 'status' => CampaignStatus::Scheduled, 'sale_starts_on' => today()->subDay(), 'sale_ends_on' => today()->addDays(2)]);
    $ended = Campaign::factory()->create(['name' => 'Terminée', 'status' => CampaignStatus::Scheduled, 'sale_starts_on' => today()->subWeeks(3), 'sale_ends_on' => today()->subWeek()]);
    $draft = Campaign::factory()->create(['name' => 'Brouillon', 'status' => CampaignStatus::Draft, 'sale_starts_on' => today()->subDay(), 'sale_ends_on' => today()->addWeek()]);

    $this->get(siteUrl())->assertOk()
        ->assertSee('Campagnes de financement')
        ->assertSeeInOrder(['Automne', $this->campaign->name, 'Hiver'])
        ->assertSee($soon->url())
        ->assertDontSee('Terminée')
        ->assertDontSee('Brouillon');

    $this->get(siteUrl('en'))->assertOk()->assertSee('Fundraising campaigns')->assertSee($later->url('en'));
});

it('shows category photos in the heroes: the catalogue on the home page, only what the campaign offers on its page', function () {
    Storage::fake('public');
    $photo = fn (Category $category, string $name) => $category->addMedia(UploadedFile::fake()->image($name, 660, 660))->toMediaCollection('image');
    $photo(Category::firstWhere('name_fr', 'Gâteaux DQ'), 'gateaux-dq.jpg');
    $photo(Category::factory()->create(['name_fr' => 'Bûches', 'position' => 2]), 'buches.jpg');
    $photo(Category::factory()->create(['name_fr' => 'Retirée', 'is_active' => false]), 'retiree.jpg');

    $this->get(siteUrl())->assertOk()
        ->assertSee('gateaux-dq.jpg')->assertSee('buches.jpg')->assertDontSee('retiree.jpg');

    $this->get(storefrontUrl())->assertOk()
        ->assertSee('gateaux-dq.jpg')->assertSee('alt="Gâteaux DQ"', false)->assertDontSee('buches.jpg');
});

it('answers with an info page outside the sale period', function (string $saleStart, string $expected) {
    $start = today()->modify($saleStart);
    $this->campaign->update(['sale_starts_on' => $start, 'sale_ends_on' => $start->copy()->addDays(3), 'pickup_starts_on' => $start->copy()->addDays(4), 'pickup_ends_on' => $start->copy()->addDays(5)]);

    $this->get(storefrontUrl())->assertOk()->assertSee($expected)->assertDontSee('Arc-en-ciel');
})->with([
    'not open yet' => ['+3 days', 'Les ventes ouvrent le'],
    'sales over' => ['-10 days', 'Campagne terminée'],
]);

it('is a 404 for drafts and unknown campaigns, and leaves the admin alone', function () {
    $this->get(siteUrl('campagne/inconnue'))->assertNotFound()->assertSee('Page introuvable')->assertSee('Page not found');

    $this->campaign->update(['status' => CampaignStatus::Draft]);
    $this->get(storefrontUrl())->assertNotFound();

    $this->get('https://'.config('platform.admin_subdomain').'.'.config('platform.root_domain').'/login')->assertOk();
});

it('asks who the buyer supports first and keeps the choice with the cart', function () {
    Participant::factory()->for($this->campaign)->create(['name' => 'Marie-Ève Tremblay']);

    Livewire::test(CampaignPage::class, ['campaign' => $this->campaign])
        ->assertSee('Qui encouragez-vous ?')
        ->assertSee('Marie-Ève T.')
        ->assertDontSee('Tremblay')
        ->call('chooseParticipant', Cart::GENERAL);

    expect(Cart::for($this->campaign)->participantLabel())->toBe('Pour l\'organisation (général)');
});

it('does not ask who the buyer supports when the campaign has no participants', function () {
    Livewire::test(CampaignPage::class, ['campaign' => $this->campaign])
        ->assertDontSee('Qui encouragez-vous ?');
});

it('adds only what the campaign offers to the cart', function () {
    URL::defaults(['campaignSlug' => $this->campaign->slug]);
    $small = $this->rainbow->sizes->first();
    $notOffered = $this->rainbow->design->category->sizes->last();
    $blizzardSize = $this->classic->sizes->first();

    Livewire::test(CampaignPage::class, ['campaign' => $this->campaign])
        ->call('add', $this->rainbow->id, $small->id, null, 2)
        ->assertDispatched('cart-updated')
        ->call('add', $this->rainbow->id, $small->id, null, 1)
        ->call('add', $this->rainbow->id, $notOffered->id, null, 1)
        ->call('add', $this->classic->id, $blizzardSize->id, null, 1)
        ->call('add', $this->classic->id, $blizzardSize->id, $this->oreo->id, 1);

    $cart = Cart::for($this->campaign);

    expect($cart->lines()->map(fn ($line) => $line->description('fr'))->all())->toBe(['Arc-en-ciel — 8 po rond', 'Classique — 8 po rond, Oreo'])
        ->and($cart->itemCount())->toBe(4)
        ->and($cart->totalCents())->toBe(4 * 3999);
});

it('has no quantity limit beyond a typo guard', function () {
    $cart = Cart::for($this->campaign);
    $cart->add($this->rainbow->id, $this->rainbow->sizes->first()->id, null, 40);
    $key = $cart->lines()->first()->key;

    $cart->update($key, 120);
    expect($cart->itemCount())->toBe(120);

    $cart->update($key, 0);
    expect($cart->isEmpty())->toBeTrue();
});

it('keeps a cart to one campaign: another campaign\'s products must be ordered or emptied first', function () {
    $other = Campaign::factory()->create(['name' => 'Hiver', 'status' => CampaignStatus::Scheduled, 'sale_starts_on' => today()->subDay(), 'sale_ends_on' => today()->addWeek()]);
    $otherOffer = CampaignDesign::create(['campaign_id' => $other->id, 'design_id' => Design::factory()->for(Category::factory()->withSizes())->create()->id, 'position' => 0]);
    $otherOffer->sizes()->attach($otherOffer->design->category->sizes->first());
    Cart::for($other)->add($otherOffer->id, $otherOffer->sizes->first()->id);
    $offer = $this->campaign->designs()->with('flavours')->get()->first(fn (CampaignDesign $offer): bool => $offer->flavours->isEmpty());

    expect(Cart::for($this->campaign)->add($offer->id, $offer->sizes->first()->id))->toBeFalse();

    Livewire::test(CampaignPage::class, ['campaign' => $this->campaign])
        ->assertSee('Votre panier contient des produits d\'une autre campagne')
        ->call('emptyOtherCart')
        ->assertDontSee('Votre panier contient des produits d\'une autre campagne');

    expect(Cart::for($other)->isEmpty())->toBeTrue()
        ->and(Cart::for($this->campaign)->add($offer->id, $offer->sizes->first()->id))->toBeTrue();
});

it('lists the campaigns on now on the page of a campaign that has ended', function () {
    $selling = Campaign::factory()->create(['name' => 'Hiver', 'status' => CampaignStatus::Scheduled, 'sale_starts_on' => today()->subDay(), 'sale_ends_on' => today()->addWeek()]);
    $this->campaign->update(['sale_starts_on' => today()->subWeeks(3), 'sale_ends_on' => today()->subWeek()]);

    $this->get(storefrontUrl())->assertOk()
        ->assertSee('Campagne terminée')
        ->assertSee('Campagnes en cours')
        ->assertSee($selling->url());
});

it('shows the cart on the home page with the campaign it belongs to, and ignores a cart left on an ended campaign', function () {
    $offer = $this->campaign->designs()->with('flavours')->get()->first(fn (CampaignDesign $offer): bool => $offer->flavours->isEmpty());

    $this->get(siteUrl())->assertDontSee('Panier pour');

    Cart::for($this->campaign)->add($offer->id, $offer->sizes->first()->id);

    $this->get(siteUrl())->assertOk()
        ->assertSee('Panier pour')
        ->assertSee($this->campaign->organization->name.' · '.$this->campaign->name)
        ->assertSee(storefrontUrl('commande'));

    $this->campaign->update(['sale_starts_on' => today()->subWeeks(3), 'sale_ends_on' => today()->subWeek()]);

    $this->get(siteUrl())->assertDontSee('Panier pour');
    expect(Cart::activeCampaign())->toBeNull();
});
