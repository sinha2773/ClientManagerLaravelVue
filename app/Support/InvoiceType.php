<?php

namespace App\Support;

class InvoiceType
{
    /**
     * Invoice types for manual invoices. Add a line here to offer a new one.
     */
    public const LABELS = [
        'bulk_sms' => 'Bulk SMS Invoice',
        'facebook_ads' => 'Facebook Ads Invoice',
        'google_ads' => 'Google Ads Invoice',
        'website_development' => 'Website Development Invoice',
        'software_development' => 'Software Development Invoice',
        'graphic_design' => 'Graphic Design Invoice',
        'other' => 'Other Invoice',
    ];

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys(self::LABELS),
            self::LABELS,
        );
    }
}
