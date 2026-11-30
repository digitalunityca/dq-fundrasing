<?php

use App\Enums\CampaignStatus;
use App\Livewire\Storefront\CampaignPage;
use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\Category;
use App\Models\Design;
use App\Models\Flavour;
use App\Models\QrScan;
use App\Models\School;
use App\Models\Store;
use App\Models\Student;
use App\Support\Cart;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    $this->campaign = Campaign::factory()
        ->for(School::factory()->for(Store::factory()->withStripe()), 'school')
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

function storefrontUrl(string $path = ''): string
{
    return 'https://ecole-laurier.'.config('platform.root_domain').'/'.ltrim($path, '/');
}

it('shows the campaign designs grouped by category in French by default', function () {
    $this->get(storefrontUrl())
        ->assertOk()
        ->assertSee($this->campaign->school->name)
        ->assertSee('Merci de nous encourager !')
        ->assertSeeInOrder(['Gâteaux DQ', 'Arc-en-ciel', 'Gâteaux Blizzard', 'Classique', 'Oreo'])
        ->assertSee('39,99');
});

it('switches to English for the rest of the visit', function () {
    $this->get(storefrontUrl('langue/en'))->assertRedirect();

    $this->get(storefrontUrl())->assertOk()->assertSee('Thanks for your support!')->assertSee('Rainbow')->assertSee('$39.99');
});

it('answers with an info page outside the sale period', function (string $saleStart, string $expected) {
    $start = today()->modify($saleStart);
    $this->campaign->update(['sale_starts_on' => $start, 'sale_ends_on' => $start->copy()->addDays(3), 'pickup_starts_on' => $start->copy()->addDays(4), 'pickup_ends_on' => $start->copy()->addDays(5)]);

    $this->get(storefrontUrl())->assertOk()->assertSee($expected)->assertDontSee('Arc-en-ciel');
})->with([
    'not open yet' => ['+3 days', 'Les ventes ouvrent le'],
    'sales over' => ['-10 days', 'Les ventes sont terminées'],
]);

it('is a 404 for drafts and unknown subdomains, and leaves the admin alone', function () {
    $this->get('https://inconnue.'.config('platform.root_domain').'/')->assertNotFound()->assertSee('Page introuvable')->assertSee('Page not found');

    $this->campaign->update(['status' => CampaignStatus::Draft]);
    $this->get(storefrontUrl())->assertNotFound();

    $this->get('https://'.config('platform.admin_subdomain').'.'.config('platform.root_domain').'/login')->assertOk();
});

it('logs a QR scan and remembers the student until sales end', function () {
    $student = Student::factory()->for($this->campaign)->create();

    $this->get(storefrontUrl("r/{$student->code}"))
        ->assertRedirect(rtrim(storefrontUrl(), '/'))
        ->assertCookie(config('platform.referral.cookie'), $student->code);

    expect(QrScan::sole())->student_id->toBe($student->id)->campaign_id->toBe($this->campaign->id);
});

it('opens the shop without credit for an unknown code', function () {
    $other = Student::factory()->create();

    $this->get(storefrontUrl("r/{$other->code}"))
        ->assertRedirect(rtrim(storefrontUrl(), '/'))
        ->assertCookieMissing(config('platform.referral.cookie'));

    expect(QrScan::count())->toBe(0);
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

it('shows the sales and privacy policy, linked from every page', function () {
    $this->get(storefrontUrl())->assertSee(storefrontUrl('politique'))->assertSee('Toutes les ventes sont finales.');

    $this->get(storefrontUrl('politique'))
        ->assertOk()
        ->assertSee('Toutes les ventes sont finales')
        ->assertSee($this->campaign->store->name)
        ->assertSee('Stripe');
});
