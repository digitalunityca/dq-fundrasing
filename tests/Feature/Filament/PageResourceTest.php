<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\CampaignStatus;
use App\Enums\Role;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Models\Campaign;
use App\Models\Page;
use App\Models\User;

use function Pest\Livewire\livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->admin = User::factory()->create()->assignRole(Role::SuperAdmin);
});

it('is for the super admin only', function () {
    $manager = User::factory()->create()->assignRole(Role::Manager);

    $this->actingAs($manager)->get(route('filament.admin.resources.pages.index'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('filament.admin.resources.pages.index'))->assertOk()->assertSee('Politique de vente et de confidentialité');
});

it('creates a page with French and English content and addresses', function () {
    $this->actingAs($this->admin);

    livewire(CreatePage::class)
        ->fillForm([
            'title_fr' => 'Questions fréquentes', 'slug_fr' => 'faq',
            'title_en' => 'FAQ', 'slug_en' => 'questions',
            'body_fr' => '<p>Bonjour</p>', 'body_en' => '<p>Hello</p>',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Page::firstWhere('slug_fr', 'faq'))->is_active->toBeTrue()->position->toBe(1);
});

it('refuses addresses the storefront uses or another page has', function () {
    $this->actingAs($this->admin);

    livewire(CreatePage::class)
        ->fillForm(['title_fr' => 'A', 'slug_fr' => 'commande', 'title_en' => 'B', 'slug_en' => 'politique', 'body_fr' => '<p>a</p>', 'body_en' => '<p>b</p>'])
        ->call('create')
        ->assertHasFormErrors(['slug_fr' => 'not_in', 'slug_en' => 'unique']);
});

it('shows active pages on the public site and links them in the footer, in order', function () {
    $campaign = Campaign::factory()->create(['slug' => 'laurier', 'status' => CampaignStatus::Scheduled, 'sale_starts_on' => today()->subDay(), 'sale_ends_on' => today()->addWeek()]);
    $faq = Page::factory()->create(['title_fr' => 'Questions fréquentes', 'slug_fr' => 'faq', 'body_fr' => '<p>Réponses <script>alert(1)</script></p>', 'position' => 5]);
    Page::factory()->create(['title_fr' => 'Brouillon', 'slug_fr' => 'brouillon', 'is_active' => false]);
    $url = fn (string $path = ''): string => 'https://'.config('platform.root_domain').'/'.$path;

    $this->get($url('campagne/laurier'))->assertOk()->assertSeeInOrder(['Politique de vente et de confidentialité', 'Questions fréquentes'])->assertDontSee('Brouillon');
    $this->get($url('faq'))->assertOk()->assertSee('Réponses')->assertDontSee('<script>alert(1)</script>', false);
    $this->get($url('politique'))->assertOk()->assertSee('Toutes les ventes sont finales');
    $this->get($url('brouillon'))->assertNotFound();
    $this->get($url('en/campaign/laurier'))->assertSee($url('en/policy'));
    $this->get($url('en/policy'))->assertOk()->assertSee($url('politique'));
});
