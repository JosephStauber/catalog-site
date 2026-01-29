<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$demoMode = DEMO_MODE;
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;

if ($demoMode) {
    $data = demo_data();
    $announcements = [];
    foreach ($data['announcements'] as $announcement) {
        if ($announcement['active']) {
            $announcements[] = ['content' => $announcement['content']];
        }
    }
    $sales = demo_sales_map();
    $categories = array_values(array_filter($data['categories'], fn($category) => $category['active']));
    usort($categories, fn($a, $b) => ($a['display_order'] <=> $b['display_order']) ?: strcmp($a['name'], $b['name']));

    $featuredOrder = [];
    foreach ($data['featured_products'] as $item) {
        $featuredOrder[$item['product_id']] = $item['display_order'];
    }
    $featured = array_values(array_filter($data['products'], fn($product) => in_array($product['id'], array_keys($featuredOrder), true)));
    usort($featured, fn($a, $b) => ($featuredOrder[$a['id']] ?? 0) <=> ($featuredOrder[$b['id']] ?? 0));

    $products = array_values(array_filter($data['products'], function ($product) use ($categoryId) {
        if (!$product['active']) {
            return false;
        }
        if ($categoryId && (int)$product['category_id'] !== $categoryId) {
            return false;
        }
        return true;
    }));
    usort($products, fn($a, $b) => ($a['display_order'] <=> $b['display_order']) ?: strcmp($a['title'], $b['title']));

    foreach ($products as &$product) {
        $minPrice = null;
        foreach ($data['pricing_tiers'] as $tier) {
            if ((int)$tier['product_id'] === (int)$product['id']) {
                $price = (float)$tier['price'];
                $minPrice = $minPrice === null ? $price : min($minPrice, $price);
            }
        }
        $product['min_price'] = $minPrice;
    }
    unset($product);
} else {
    $pdo = db();
    $announcements = fetch_announcements($pdo);
    $sales = fetch_sales_map($pdo);

    $categoryStmt = $pdo->prepare('SELECT id, name FROM categories WHERE active = 1 ORDER BY display_order ASC, name ASC');
    $categoryStmt->execute();
    $categories = $categoryStmt->fetchAll();

    $featuredStmt = $pdo->prepare('SELECT p.id, p.title, p.image_path, p.active, p.description
        FROM featured_products f
        JOIN products p ON p.id = f.product_id
        WHERE p.active = 1
        ORDER BY f.display_order ASC, p.display_order ASC');
    $featuredStmt->execute();
    $featured = $featuredStmt->fetchAll();

    $params = [];
    $filterSql = '';
    if ($categoryId) {
        $filterSql = 'AND p.category_id = :category_id';
        $params[':category_id'] = $categoryId;
    }
    $productStmt = $pdo->prepare("SELECT p.id, p.title, p.image_path, p.category_id,
        (SELECT MIN(price) FROM pricing_tiers t WHERE t.product_id = p.id) AS min_price
        FROM products p
        WHERE p.active = 1 {$filterSql}
        ORDER BY p.display_order ASC, p.title ASC");
    $productStmt->execute($params);
    $products = $productStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalog</title>
    <link rel="stylesheet" href="/assets/styles.css">
</head>
<body>
    <div class="container">
        <header>
            <nav>
                <a href="/catalog.php">Catalog</a>
                <?php if (current_user()['role'] === 'admin'): ?>
                    <a href="/admin/inventory.php">Admin</a>
                <?php endif; ?>
                <a href="/logout.php">Logout</a>
            </nav>
            <h1>Catalog</h1>
        </header>

        <?php foreach ($announcements as $announcement): ?>
            <div class="announcement"><?php echo e($announcement['content']); ?></div>
        <?php endforeach; ?>

        <section class="section">
            <h2>Featured</h2>
            <?php if (!$featured): ?>
                <p class="notice">No featured items selected.</p>
            <?php else: ?>
                <div class="card-grid">
                    <?php foreach ($featured as $item): ?>
                        <?php $sale = $sales[$item['id']] ?? null; ?>
                        <a class="card" href="/product.php?id=<?php echo (int)$item['id']; ?>">
                            <?php if ($item['image_path']): ?>
                                <img src="<?php echo e($item['image_path']); ?>" alt="<?php echo e($item['title']); ?>">
                            <?php endif; ?>
                            <div>
                                <strong><?php echo e($item['title']); ?></strong>
                                <?php if ($sale): ?>
                                    <span class="badge-sale">SALE</span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <div class="category-buttons">
            <a class="button secondary" href="/catalog.php">All Products</a>
            <?php foreach ($categories as $category): ?>
                <a class="button secondary" href="/catalog.php?category=<?php echo (int)$category['id']; ?>">
                    <?php echo e($category['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <section class="section">
            <h2><?php echo $categoryId ? 'Products' : 'All Products'; ?></h2>
            <?php if (!$products): ?>
                <p class="notice">No products available.</p>
            <?php else: ?>
                <div class="card-grid">
                    <?php foreach ($products as $product): ?>
                        <?php $sale = $sales[$product['id']] ?? null; ?>
                        <a class="card" href="/product.php?id=<?php echo (int)$product['id']; ?>">
                            <?php if ($product['image_path']): ?>
                                <img src="<?php echo e($product['image_path']); ?>" alt="<?php echo e($product['title']); ?>">
                            <?php endif; ?>
                            <div>
                                <strong><?php echo e($product['title']); ?></strong>
                                <?php if ($sale): ?>
                                    <span class="badge-sale">SALE</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($product['min_price'] !== null): ?>
                                <?php
                                $displayPrice = (float)$product['min_price'];
                                if ($sale) {
                                    $displayPrice = compute_sale_price($sale, $displayPrice);
                                }
                                ?>
                                <div><?php echo e(format_price($displayPrice)); ?>+</div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>
