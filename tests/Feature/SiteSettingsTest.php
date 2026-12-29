<?php

use App\Filament\Pages\DonationSettings;
use App\Filament\Pages\FeedbackSettings;
use App\Filament\Pages\GeneralSettings;
use App\Filament\Pages\ReceiptSettings;
use App\Models\User;
use Filament\Facades\Filament;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('settings are restricted to enabled editors', function () {
    $this->get('/admin/general-settings')->assertRedirect('/admin/login');
    $this->actingAs(User::factory()->create())->get('/admin/donation-settings')->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'admin', 'disabled_at' => now()]))->get('/admin/receipt-settings')->assertForbidden();
});

test('administrators can configure time, feedback and private receipt rules', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));
    Livewire::test(GeneralSettings::class)->fillForm(['timezone' => 'Invalid/Zone'])->call('save')->assertHasFormErrors(['timezone'])
        ->fillForm(['timezone' => 'Asia/Colombo', 'feedback_enabled_sections.podcast' => true])->call('save')->assertHasNoFormErrors();
    expect(app(App\Settings\GeneralSettings::class)->refresh()->timezone)->toBe('Asia/Colombo')
        ->and(app(App\Settings\GeneralSettings::class)->feedback_enabled_sections['podcast'])->toBeTrue();

    Livewire::test(FeedbackSettings::class)->fillForm(['feedback_inbox_email' => 'wrong'])->call('save')->assertHasFormErrors(['feedback_inbox_email'])
        ->fillForm(['feedback_inbox_email' => 'feedback@example.org'])->call('save')->assertHasNoFormErrors();

    Livewire::test(ReceiptSettings::class)->fillForm([
        'organization_legal_name' => 'Test Org', 'address' => 'Malé', 'registration_number' => 'T123',
        'max_proof_size_kb' => 0, 'allowed_proof_mimes' => ['text/html'],
    ])->call('save')->assertHasFormErrors(['max_proof_size_kb', 'allowed_proof_mimes'])
        ->fillForm(['max_proof_size_kb' => 2048, 'allowed_proof_mimes' => ['image/jpeg']])
        ->call('save')->assertHasNoFormErrors();
    expect(app(App\Settings\ReceiptSettings::class)->refresh()->max_proof_size_kb)->toBe(2048);
})->with(['admin', 'super_admin']);

test('donations require bilingual details and a valid private inbox', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    Livewire::test(DonationSettings::class)->fillForm(['donations_inbox_email' => 'invalid'])
        ->call('save')->assertHasFormErrors(['donations_inbox_email', 'bank_name.dv'])
        ->fillForm([
            'account_holder_name' => ['en' => 'Test Org', 'dv' => 'ޖަމިއްޔާ'],
            'bank_name' => ['en' => 'Test Bank', 'dv' => 'ބޭންކު'],
            'inquiry_response_time_text' => ['en' => 'Two days', 'dv' => 'ދެ ދުވަސް'],
            'donations_inbox_email' => 'private@example.org',
        ])->call('save')->assertHasNoFormErrors();
    auth()->forgetGuards();
    $this->get('/dv/Donate')->assertOk()->assertInertia(fn (Assert $page) => $page->where('donation.bank_name', 'ބޭންކު')->missing('donation.donations_inbox_email'))->assertDontSee('private@example.org');
    $this->get('/Donate')->assertOk()->assertSee('Test Bank')->assertDontSee('private@example.org')->assertDontSee('Two days');
});
