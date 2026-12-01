<?php

use App\Actions\Campaigns\BuildQrArchive;
use App\Actions\Campaigns\BuildQrCardsPdf;
use App\Actions\Campaigns\SendQrArchiveToOrganization;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Mail\QrArchiveMail;
use App\Models\Campaign;
use App\Models\Organization;
use App\Models\Store;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create(['contact_email' => 'laval@dq.example']);
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->organization = Organization::factory()->for($this->store)->create(['contact_email' => 'direction@laurier.example']);
    $this->campaign = Campaign::factory()->for($this->organization)->create(['slug' => 'laurier']);
});

it('packs the printable cards, the code list and one QR image per code, named by the code', function () {
    Student::factory()->for($this->campaign)->create(['code' => 'K7M2QP']);
    Student::factory()->for($this->campaign)->create(['code' => 'ABCDEF']);

    $path = BuildQrArchive::run($this->campaign);
    $zip = new ZipArchive;
    $zip->open($path);

    expect($zip->numFiles)->toBe(4)
        ->and($zip->getFromName('cartes-qr-laurier.pdf'))->toStartWith('%PDF')
        ->and(getimagesizefromstring($zip->getFromName('qr/K7M2QP.png'))['mime'])->toBe('image/png')
        ->and($zip->getFromName('qr/ABCDEF.png'))->not->toBeFalse()
        ->and($zip->getFromName('codes-laurier.csv'))->toContain('K7M2QP,laurier.'.config('platform.root_domain'));

    $zip->close();
    unlink($path);
});

it('queues the archive to the organization contact, in French, with the store as reply address', function () {
    Mail::fake();
    Student::factory()->for($this->campaign)->count(3)->create();

    expect(SendQrArchiveToOrganization::run($this->manager, $this->campaign))->toBe('direction@laurier.example');

    Mail::assertQueued(QrArchiveMail::class, fn (QrArchiveMail $mail): bool => $mail->hasTo('direction@laurier.example')
        && $mail->hasReplyTo('laval@dq.example')
        && $mail->locale === 'fr');
});

it('attaches the archive and says how many codes it holds when the mail goes out', function () {
    Student::factory()->for($this->campaign)->count(3)->create();
    $mail = (new QrArchiveMail($this->campaign))->locale('fr');

    $mail->assertSeeInHtml('3 codes élèves');
    expect($mail->rawAttachments)->toHaveCount(1)
        ->and($mail->rawAttachments[0])->toMatchArray(['name' => 'codes-qr-laurier.zip', 'options' => ['mime' => 'application/zip']]);
});

it('refuses to send without an organization email or without codes', function (bool $hasEmail, bool $hasCodes) {
    Mail::fake();
    $this->organization->update(['contact_email' => $hasEmail ? 'direction@laurier.example' : null]);
    $hasCodes && Student::factory()->for($this->campaign)->create();

    expect(fn () => SendQrArchiveToOrganization::run($this->manager, $this->campaign))->toThrow(ValidationException::class);
    Mail::assertNothingQueued();
})->with([
    'no email' => [false, true],
    'no codes' => [true, false],
]);

it('refuses to send the archive of another store\'s campaign', function () {
    SendQrArchiveToOrganization::run($this->manager, Campaign::factory()->create());
})->throws(AuthorizationException::class);

it('prints one card per code, eight to a page', function () {
    Student::factory()->for($this->campaign)->count(9)->create();

    $pdf = BuildQrCardsPdf::run($this->campaign);

    expect($pdf)->toStartWith('%PDF')
        ->and(preg_match_all('/\/Type\s*\/Page[^s]/', $pdf))->toBe(2);
});

it('packs only the selected codes when asked', function () {
    $students = Student::factory()->for($this->campaign)->count(3)->create();

    $path = BuildQrArchive::run($this->campaign, [$students->first()->id]);
    $zip = new ZipArchive;
    $zip->open($path);

    expect($zip->numFiles)->toBe(3)
        ->and($zip->getFromName("qr/{$students->first()->code}.png"))->not->toBeFalse()
        ->and($zip->getFromName("qr/{$students->last()->code}.png"))->toBeFalse();

    $zip->close();
    unlink($path);
});
