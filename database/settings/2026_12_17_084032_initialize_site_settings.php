<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    private const BLANK = ['en' => '', 'dv' => ''];

    private const DEFAULTS = [
        'general.timezone' => 'Indian/Maldives',
        'general.feedback_enabled_sections' => [
            'home' => false, 'about' => false, 'news' => false, 'events' => false,
            'podcast' => false, 'donate' => false, 'gallery' => false, 'fundraising' => false,
        ],
        'donation.account_holder_name' => self::BLANK,
        'donation.bank_name' => self::BLANK,
        'donation.account_number' => ['en' => '90101555001461000', 'dv' => '90101555001461000'],
        'donation.usd_account_number' => ['en' => '90101555001462000', 'dv' => '90101555001462000'],
        'donation.branch_routing' => self::BLANK,
        'donation.payment_instructions' => self::BLANK,
        'donation.inquiry_response_time_text' => self::BLANK,
        'donation.donations_inbox_email' => null,
        'feedback.feedback_inbox_email' => null,
        'receipt.organization_legal_name' => '',
        'receipt.registration_number' => '',
        'receipt.address' => '',
        'receipt.signatory' => null,
        'receipt.footer_note' => null,
        'receipt.receipt_number_prefix' => 'YOUN',
        'receipt.allowed_proof_mimes' => ['application/pdf', 'image/jpeg', 'image/png'],
        'receipt.max_proof_size_kb' => 5120,
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            $this->migrator->add($key, $value);
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            $this->migrator->delete($key);
        }
    }
};
