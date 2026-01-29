<?php
function demo_data(): array {
    return [
        'categories' => [
            ['id' => 1, 'name' => 'Coffee', 'display_order' => 1, 'active' => 1],
            ['id' => 2, 'name' => 'Tea', 'display_order' => 2, 'active' => 1],
            ['id' => 3, 'name' => 'Pastries', 'display_order' => 3, 'active' => 1],
        ],
        'products' => [
            [
                'id' => 1,
                'category_id' => 1,
                'title' => 'House Blend',
                'description' => 'Balanced medium roast with notes of caramel.',
                'image_path' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=900&q=80',
                'display_order' => 1,
                'active' => 1,
            ],
            [
                'id' => 2,
                'category_id' => 1,
                'title' => 'Cold Brew',
                'description' => 'Slow-steeped for 18 hours.',
                'image_path' => 'https://images.unsplash.com/photo-1459755486867-b55449bb39ff?auto=format&fit=crop&w=900&q=80',
                'display_order' => 2,
                'active' => 1,
            ],
            [
                'id' => 3,
                'category_id' => 2,
                'title' => 'Earl Grey',
                'description' => 'Black tea with bergamot.',
                'image_path' => 'https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=900&q=80',
                'display_order' => 3,
                'active' => 1,
            ],
            [
                'id' => 4,
                'category_id' => 3,
                'title' => 'Butter Croissant',
                'description' => 'Flaky, warm, and baked daily.',
                'image_path' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=900&q=80',
                'display_order' => 4,
                'active' => 1,
            ],
        ],
        'pricing_tiers' => [
            ['product_id' => 1, 'quantity_amount' => 1, 'price' => 3.50],
            ['product_id' => 1, 'quantity_amount' => 10, 'price' => 30.00],
            ['product_id' => 2, 'quantity_amount' => 1, 'price' => 4.25],
            ['product_id' => 3, 'quantity_amount' => 1, 'price' => 2.75],
            ['product_id' => 4, 'quantity_amount' => 1, 'price' => 3.10],
        ],
        'announcements' => [
            ['id' => 1, 'content' => 'Demo mode: sample catalog data.', 'display_order' => 1, 'active' => 1],
        ],
        'featured_products' => [
            ['id' => 1, 'product_id' => 1, 'display_order' => 1],
            ['id' => 2, 'product_id' => 4, 'display_order' => 2],
        ],
        'sales' => [
            ['id' => 1, 'product_id' => 2, 'discount_type' => 'percent', 'percent_off' => 15, 'sale_price' => null, 'active' => 1],
        ],
        'users' => [
            ['id' => 1, 'username' => 'demo-admin', 'nickname' => 'Demo Admin', 'role' => 'admin', 'active' => 1],
            ['id' => 2, 'username' => 'demo-user', 'nickname' => 'Demo User', 'role' => 'user', 'active' => 1],
        ],
    ];
}

function demo_find_product(int $id): ?array {
    foreach (demo_data()['products'] as $product) {
        if ((int)$product['id'] === $id) {
            return $product;
        }
    }
    return null;
}

function demo_pricing_tiers(int $productId): array {
    $tiers = [];
    foreach (demo_data()['pricing_tiers'] as $tier) {
        if ((int)$tier['product_id'] === $productId) {
            $tiers[] = $tier;
        }
    }
    usort($tiers, fn($a, $b) => $a['quantity_amount'] <=> $b['quantity_amount']);
    return $tiers;
}

function demo_sales_map(): array {
    $map = [];
    foreach (demo_data()['sales'] as $sale) {
        if ($sale['active']) {
            $map[(int)$sale['product_id']] = $sale;
        }
    }
    return $map;
}
