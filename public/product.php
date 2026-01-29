<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    redirect('/catalog.php');
}

if (DEMO_MODE) {
    $product = demo_find_product($id);
    if (!$product || !$product['active']) {
        redirect('/catalog.php');
    }
    $tiers = demo_pricing_tiers($id);
    $sales = demo_sales_map();
    $sale = $sales[$id] ?? null;
} else {
    $pdo = db();
    $productStmt = $pdo->prepare('SELECT * FROM products WHERE id = :id AND active = 1');
    $productStmt->execute([':id' => $id]);
    $product = $productStmt->fetch();
    if (!$product) {
        redirect('/catalog.php');
    }

    $tierStmt = $pdo->prepare('SELECT quantity_amount, price FROM pricing_tiers WHERE product_id = :id ORDER BY quantity_amount ASC');
    $tierStmt->execute([':id' => $id]);
    $tiers = $tierStmt->fetchAll();

    $saleStmt = $pdo->prepare('SELECT discount_type, percent_off, sale_price FROM sales WHERE product_id = :id AND active = 1 LIMIT 1');
    $saleStmt->execute([':id' => $id]);
    $sale = $saleStmt->fetch();
}

$backLink = $_SERVER['HTTP_REFERER'] ?? '/catalog.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($product['title']); ?></title>
    <link rel="stylesheet" href="/assets/styles.css">
</head>
<body>
    <div class="container">
        <a class="back-link" href="<?php echo e($backLink); ?>">&larr; Back</a>
        <h1>
            <?php echo e($product['title']); ?>
            <?php if ($sale): ?>
                <span class="badge-sale">SALE</span>
            <?php endif; ?>
        </h1>
        <?php if (!empty($product['image_path'])): ?>
            <img src="<?php echo e($product['image_path']); ?>" alt="<?php echo e($product['title']); ?>" style="width:100%;max-width:520px;border:1px solid var(--border);margin:16px 0;">
        <?php endif; ?>
        <?php if (!empty($product['description'])): ?>
            <p class="section"><?php echo nl2br(e($product['description'])); ?></p>
        <?php endif; ?>

        <?php if ($tiers): ?>
            <h2>Pricing Tiers</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Quantity</th>
                        <th>Price</th>
                        <?php if ($sale): ?>
                            <th>Sale Price</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tiers as $tier): ?>
                        <?php
                        $basePrice = (float)$tier['price'];
                        $salePrice = $sale ? compute_sale_price($sale, $basePrice) : null;
                        ?>
                        <tr>
                            <td><?php echo (int)$tier['quantity_amount']; ?></td>
                            <td><?php echo e(format_price($basePrice)); ?></td>
                            <?php if ($sale): ?>
                                <td><?php echo e(format_price($salePrice)); ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="notice">Pricing details are not available.</p>
        <?php endif; ?>
    </div>
</body>
</html>
