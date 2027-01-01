<?php

return [
    // Shown on screens and receipts.
    'currency' => env('CLINIC_CURRENCY', '₦'),

    // A stock level at or below this counts as low unless the item sets its own threshold.
    'low_stock_default' => 10,

    // Items expiring within this many days are flagged.
    'expiry_warn_days' => 90,

    // The seller may open and print their own receipt for this long after the sale without the reprint permission.
    'receipt_grace_minutes' => 15,

    'receipt_footer' => 'Thank you for choosing us. Please keep this receipt.',

    'categories' => [
        'medication' => 'Medication',
        'optical' => 'Optical (frames, lenses)',
        'consumable' => 'Clinical consumables',
        'equipment' => 'Equipment & parts',
        'other' => 'Other',
    ],

    'units' => ['piece', 'bottle', 'tube', 'box', 'pack', 'pair', 'vial', 'sachet', 'strip', 'roll', 'kit'],

    'write_off_reasons' => [
        'broken' => 'Broken',
        'spoiled' => 'Spoiled / contaminated',
        'expired' => 'Expired',
        'lost' => 'Lost / missing',
        'clinic_use' => 'Used in clinic (procedure, sample)',
        'complimentary' => 'Given free',
        'other' => 'Other',
    ],

    'payment_methods' => ['cash' => 'Cash', 'transfer' => 'Bank transfer', 'pos' => 'POS / card'],

    'vendor_terms' => ['immediate' => 'Pay on delivery', 'net7' => 'Net 7 days', 'net14' => 'Net 14 days', 'net30' => 'Net 30 days', 'monthly' => 'Monthly'],
];
