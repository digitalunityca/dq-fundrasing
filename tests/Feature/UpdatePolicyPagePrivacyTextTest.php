<?php

use App\Models\Page;

function runPolicyTextOperation(): void
{
    (require base_path('operations/2026_12_06_092039_update_policy_page_privacy_text.php'))();
}

it('rewrites the student code paragraph of the policy page in both languages', function () {
    $policy = Page::query()->where('slug_en', 'policy')->sole();
    expect($policy->body_en)->toContain('per student code');

    runPolicyTextOperation();

    expect($policy->fresh())
        ->body_fr->toContain("L'organisme ne reçoit que les totaux des ventes par participant")->toContain('adresse de facturation')->not->toContain("code d'élève")
        ->body_en->toContain('The organization only receives sales totals per participant')->toContain('billing address')->not->toContain('student code');
});

it('leaves a policy page that staff already rewrote alone', function () {
    $policy = Page::query()->where('slug_en', 'policy')->sole();
    $policy->update(['body_en' => '<p>Our own wording about the school and student codes.</p>']);

    runPolicyTextOperation();

    expect($policy->fresh()->body_en)->toBe('<p>Our own wording about the school and student codes.</p>');
});
