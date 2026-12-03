<?php

declare(strict_types=1);

/**
 * Pinned metadata for the reduced commerce schema.
 * No credentials, row data, or SQL text.
 */
return [
    'version' => '2',
    'harness_id' => 'bighouz-commerce-harness',
    'baseline_table_count' => 118,
    'schema_file' => 'bighouz_db_schema.sql',
    'schema_bytes' => 105599,
    'schema_sha256' => 'c6d57d7a0d378c54b8042c982fcc94afdb6d4252d72463c882e2d2280b6518ac',
    'migrations' => [
        [
            'path' => 'database/migrations/2026_10_27_110000_create_delivery_earning_operations.php',
            'sha256' => '305fe715ab006608550ad325a05672fe62d01e40325244aac604aed3a4f4a5ed',
        ],
        [
            'path' => 'database/migrations/2026_11_06_104531_add_commission_type_to_shops_table.php',
            'sha256' => '04029c1bf4f82232bc997efc13da37b103c55c2d26b0a9de673fb2825ad3670a',
        ],
        [
            'path' => 'database/migrations/2026_11_11_120000_add_commission_unconfigured_to_order_details.php',
            'sha256' => '0b3facb3590b753dcd0ea1bee8bba36ad2de753181d284d3244be55b29ecd8d7',
        ],
        [
            'path' => 'database/migrations/2026_11_11_140000_add_seller_map_commercial_prices.php',
            'sha256' => 'cf1d0392f6841716684a3218def2ca6cbdbf9af81bf8efbe074396b94c684b8d',
        ],
        [
            'path' => 'database/migrations/2026_12_02_100000_add_offline_wallet_request_fields.php',
            'sha256' => '72b40577d7e46d2de01bbca318e878e8264b850cd5c574957ae514faf51acdb7',
        ],
    ],
    'forbidden_migration' => 'database/migrations/2014_10_12_000000_create_users_table.php',
    'extra_tables' => [
        'migrations' => 'Already one of the 118 baseline tables. Artisan records the five pinned migrations here.',
        'delivery_earning_operations' => 'Absent from the baseline dump. Created by the first pinned migration.',
        'customer_wallet_deposit_requests' => 'Absent from the baseline dump. Created by the offline wallet request migration.',
        'commerce_harness_marker' => 'Written only by this harness on the same connection after preparation. Not part of the baseline dump.',
    ],
    'known_constraints' => [
        'product_stocks.variant is NOT NULL and has no default',
        'products.category_id is NOT NULL',
        'candidate schema has no foreign keys on the commerce tables used by the six feature tests',
    ],
];
