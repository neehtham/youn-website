<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class ReceiptSettings extends Settings
{
    public const PROOF_FORMATS = [
        'application/pdf' => 'PDF', 'image/jpeg' => 'JPEG', 'image/png' => 'PNG', 'image/webp' => 'WebP',
    ];

    public string $organization_legal_name;

    public string $registration_number;

    public string $address;

    public ?string $signatory;

    public ?string $footer_note;

    public string $receipt_number_prefix;

    public array $allowed_proof_mimes;

    public int $max_proof_size_kb;

    public static function group(): string
    {
        return 'receipt';
    }
}
