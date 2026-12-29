<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class DonationSettings extends Settings
{
    public array $account_holder_name;

    public array $bank_name;

    public array $account_number;

    public array $usd_account_number;

    public array $branch_routing;

    public array $payment_instructions;

    public array $inquiry_response_time_text;

    public ?string $donations_inbox_email;

    public function publicDetails(string $locale): array
    {
        return [
            'account_holder_name' => $this->account_holder_name[$locale],
            'bank_name' => $this->bank_name[$locale],
            'account_number' => $this->account_number[$locale],
            'usd_account_number' => $this->usd_account_number[$locale],
            'branch_routing' => $this->branch_routing[$locale],
            'payment_instructions' => $this->payment_instructions[$locale],
        ];
    }

    public static function group(): string
    {
        return 'donation';
    }
}
