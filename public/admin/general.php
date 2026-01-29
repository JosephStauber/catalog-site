<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();

$demoMode = DEMO_MODE;
$notice = '';
$error = '';
$demoNotice = $demoMode ? 'Demo mode: changes are disabled.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($demoMode) {
        $error = 'Demo mode: changes are disabled.';
    } else {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'save_announcement') {
            $id = (int)($_POST['id'] ?? 0);
            $content = trim($_POST['content'] ?? '');
            $order = (int)($_POST['display_order'] ?? 0);
            $active = isset($_POST['active']) ? 1 : 0;
            if ($content === '') {
                $error = 'Announcement content is required.';
            } else {
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE announcements SET content = :content, display_order = :display_order, active = :active WHERE id = :id');
                    $stmt->execute([':content' => $content, ':display_order' => $order, ':active' => $active, ':id' => $id]);
                    $notice = 'Announcement updated.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO announcements (content, display_order, active) VALUES (:content, :display_order, :active)');
                    $stmt->execute([':content' => $content, ':display_order' => $order, ':active' => $active]);
                    $notice = 'Announcement added.';
                }
            }
        }
        if ($action === 'delete_announcement') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM announcements WHERE id = :id');
                $stmt->execute([':id' => $id]);
                $notice = 'Announcement deleted.';
            }
        }
        if ($action === 'save_sale') {
            $id = (int)($_POST['id'] ?? 0);
            $productId = (int)($_POST['product_id'] ?? 0);
            $discountType = $_POST['discount_type'] ?? 'percent';
            $percent = $_POST['percent_off'] !== '' ? (float)$_POST['percent_off'] : null;
            $salePrice = $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null;
            $active = isset($_POST['active']) ? 1 : 0;

            if ($productId <= 0 || !in_array($discountType, ['percent', 'set_price'], true)) {
                $error = 'Sale requires product and discount type.';
            } else {
                if ($discountType === 'percent' && ($percent === null || $percent <= 0)) {
                    $error = 'Percent off must be greater than 0.';
                }
                if ($discountType === 'set_price' && ($salePrice === null || $salePrice < 0)) {
                    $error = 'Sale price must be provided.';
                }
            }
            if (!$error) {
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE sales SET product_id = :product_id, discount_type = :discount_type, percent_off = :percent_off, sale_price = :sale_price, active = :active WHERE id = :id');
                    $stmt->execute([
                        ':product_id' => $productId,
                        ':discount_type' => $discountType,
                        ':percent_off' => $discountType === 'percent' ? $percent : null,
                        ':sale_price' => $discountType === 'set_price' ? $salePrice : null,
                        ':active' => $active,
                        ':id' => $id,
                    ]);
                    $notice = 'Sale updated.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO sales (product_id, discount_type, percent_off, sale_price, active) VALUES (:product_id, :discount_type, :percent_off, :sale_price, :active)');
                    $stmt->execute([
                        ':product_id' => $productId,
                        ':discount_type' => $discountType,
                        ':percent_off' => $discountType === 'percent' ? $percent : null,
                        ':sale_price' => $discountType === 'set_price' ? $salePrice : null,
                        ':active' => $active,
                    ]);
                    $notice = 'Sale added.';
                }
            }
        }
        if ($action === 'delete_sale') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM sales WHERE id = :id');
                $stmt->execute([':id' => $id]);
                $notice = 'Sale deleted.';
            }
        }
        if ($action === 'save_featured') {
            $id = (int)($_POST['id'] ?? 0);
            $productId = (int)($_POST['product_id'] ?? 0);
            $order = (int)($_POST['display_order'] ?? 0);
            if ($productId <= 0) {
                $error = 'Featured product required.';
            } else {
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE featured_products SET product_id = :product_id, display_order = :display_order WHERE id = :id');
                    $stmt->execute([':product_id' => $productId, ':display_order' => $order, ':id' => $id]);
                    $notice = 'Featured updated.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO featured_products (product_id, display_order) VALUES (:product_id, :display_order)');
                    $stmt->execute([':product_id' => $productId, ':display_order' => $order]);
                    $notice = 'Featured added.';
                }
            }
        }
        if ($action === 'delete_featured') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM featured_products WHERE id = :id');
                $stmt->execute([':id' => $id]);
                $notice = 'Featured removed.';
            }
        }
    }
}
}

$today = (new DateTimeImmutable('now'))->format('Y-m-d');
if ($demoMode) {
    $data = demo_data();
    $dayCount = 12;
    $weekCount = 84;
    $monthCount = 240;
    $announcements = $data['announcements'];
    $featured = [];
    foreach ($data['featured_products'] as $item) {
        $product = demo_find_product((int)$item['product_id']);
        $featured[] = [
            'id' => $item['id'],
            'display_order' => $item['display_order'],
            'title' => $product ? $product['title'] : 'Unknown',
            'product_id' => $item['product_id'],
        ];
    }
    $sales = [];
    foreach ($data['sales'] as $sale) {
        $product = demo_find_product((int)$sale['product_id']);
        $sale['title'] = $product ? $product['title'] : 'Unknown';
        $sales[] = $sale;
    }
    $products = array_map(fn($product) => ['id' => $product['id'], 'title' => $product['title']], $data['products']);
} else {
    $pdo = db();
    $dayStmt = $pdo->prepare('SELECT count FROM login_daily_counts WHERE date = :date');
    $dayStmt->execute([':date' => $today]);
    $dayCount = (int)($dayStmt->fetch()['count'] ?? 0);

    $weekStmt = $pdo->prepare('SELECT SUM(count) AS total FROM login_daily_counts WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
    $weekStmt->execute();
    $weekCount = (int)($weekStmt->fetch()['total'] ?? 0);

    $monthStmt = $pdo->prepare('SELECT SUM(count) AS total FROM login_daily_counts WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)');
    $monthStmt->execute();
    $monthCount = (int)($monthStmt->fetch()['total'] ?? 0);

    $announcements = $pdo->query('SELECT * FROM announcements ORDER BY display_order ASC, id ASC')->fetchAll();
    $featured = $pdo->query('SELECT f.id, f.display_order, p.title FROM featured_products f JOIN products p ON p.id = f.product_id ORDER BY f.display_order ASC')->fetchAll();
    $sales = $pdo->query('SELECT s.*, p.title FROM sales s JOIN products p ON p.id = s.product_id ORDER BY p.title ASC')->fetchAll();
    $products = $pdo->query('SELECT id, title FROM products ORDER BY title ASC')->fetchAll();
}

$editAnnouncement = null;
if (isset($_GET['edit_announcement'])) {
    $id = (int)$_GET['edit_announcement'];
    foreach ($announcements as $announcement) {
        if ((int)$announcement['id'] === $id) {
            $editAnnouncement = $announcement;
            break;
        }
    }
}

$editSale = null;
if (isset($_GET['edit_sale'])) {
    $id = (int)$_GET['edit_sale'];
    foreach ($sales as $sale) {
        if ((int)$sale['id'] === $id) {
            $editSale = $sale;
            break;
        }
    }
}

$editFeatured = null;
if (isset($_GET['edit_featured'])) {
    $id = (int)$_GET['edit_featured'];
    foreach ($featured as $item) {
        if ((int)$item['id'] === $id) {
            $editFeatured = $item;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - General</title>
    <link rel="stylesheet" href="/assets/styles.css">
</head>
<body>
<div class="container">
    <header>
        <?php include __DIR__ . '/nav.php'; ?>
        <h1>General</h1>
    </header>

    <?php if ($notice): ?>
        <div class="notice"><?php echo e($notice); ?></div>
    <?php endif; ?>
    <?php if ($demoNotice): ?>
        <div class="notice"><?php echo e($demoNotice); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="notice"><?php echo e($error); ?></div>
    <?php endif; ?>

    <section class="section">
        <h2>Login Activity (Aggregated)</h2>
        <table class="table">
            <tr><th>Today</th><td><?php echo $dayCount; ?></td></tr>
            <tr><th>Last 7 Days</th><td><?php echo $weekCount; ?></td></tr>
            <tr><th>Last 30 Days</th><td><?php echo $monthCount; ?></td></tr>
        </table>
    </section>

    <section class="section">
        <h2><?php echo $editAnnouncement ? 'Edit Announcement' : 'Add Announcement'; ?></h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="save_announcement">
            <input type="hidden" name="id" value="<?php echo (int)($editAnnouncement['id'] ?? 0); ?>">
            <div class="form-group">
                <label>Content</label>
                <textarea name="content" rows="2" required><?php echo e($editAnnouncement['content'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label>Display Order</label>
                <input name="display_order" type="number" value="<?php echo e($editAnnouncement['display_order'] ?? 0); ?>">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="active" <?php echo !isset($editAnnouncement) || ($editAnnouncement['active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
            </div>
            <button type="submit">Save Announcement</button>
        </form>
        <table class="table">
            <thead>
                <tr>
                    <th>Content</th>
                    <th>Order</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($announcements as $announcement): ?>
                    <tr>
                        <td><?php echo e($announcement['content']); ?></td>
                        <td><?php echo (int)$announcement['display_order']; ?></td>
                        <td><?php echo $announcement['active'] ? 'Yes' : 'No'; ?></td>
                        <td>
                            <a class="button secondary" href="/admin/general.php?edit_announcement=<?php echo (int)$announcement['id']; ?>">Edit</a>
                            <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this announcement?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="action" value="delete_announcement">
                                <input type="hidden" name="id" value="<?php echo (int)$announcement['id']; ?>">
                                <button type="submit" class="button secondary">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="section">
        <h2><?php echo $editSale ? 'Edit Sale' : 'Add Sale'; ?></h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="save_sale">
            <input type="hidden" name="id" value="<?php echo (int)($editSale['id'] ?? 0); ?>">
            <div class="form-group">
                <label>Product</label>
                <select name="product_id" required>
                    <option value="">Select product</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo (int)$product['id']; ?>" <?php echo ($editSale['product_id'] ?? 0) == $product['id'] ? 'selected' : ''; ?>>
                            <?php echo e($product['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Discount Type</label>
                <select name="discount_type">
                    <option value="percent" <?php echo ($editSale['discount_type'] ?? '') === 'percent' ? 'selected' : ''; ?>>Percent Off</option>
                    <option value="set_price" <?php echo ($editSale['discount_type'] ?? '') === 'set_price' ? 'selected' : ''; ?>>Set Price</option>
                </select>
            </div>
            <div class="form-group">
                <label>Percent Off</label>
                <input name="percent_off" type="number" step="0.01" value="<?php echo e($editSale['percent_off'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Sale Price</label>
                <input name="sale_price" type="number" step="0.01" value="<?php echo e($editSale['sale_price'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="active" <?php echo !isset($editSale) || ($editSale['active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
            </div>
            <button type="submit">Save Sale</button>
        </form>
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Type</th>
                    <th>Percent</th>
                    <th>Sale Price</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td><?php echo e($sale['title']); ?></td>
                        <td><?php echo e($sale['discount_type']); ?></td>
                        <td><?php echo e($sale['percent_off']); ?></td>
                        <td><?php echo e($sale['sale_price']); ?></td>
                        <td><?php echo $sale['active'] ? 'Yes' : 'No'; ?></td>
                        <td>
                            <a class="button secondary" href="/admin/general.php?edit_sale=<?php echo (int)$sale['id']; ?>">Edit</a>
                            <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this sale?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="action" value="delete_sale">
                                <input type="hidden" name="id" value="<?php echo (int)$sale['id']; ?>">
                                <button type="submit" class="button secondary">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="section">
        <h2><?php echo $editFeatured ? 'Edit Featured' : 'Add Featured'; ?></h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="save_featured">
            <input type="hidden" name="id" value="<?php echo (int)($editFeatured['id'] ?? 0); ?>">
            <div class="form-group">
                <label>Product</label>
                <select name="product_id" required>
                    <option value="">Select product</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo (int)$product['id']; ?>" <?php echo ($editFeatured['product_id'] ?? 0) == $product['id'] ? 'selected' : ''; ?>>
                            <?php echo e($product['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Display Order</label>
                <input name="display_order" type="number" value="<?php echo e($editFeatured['display_order'] ?? 0); ?>">
            </div>
            <button type="submit">Save Featured</button>
        </form>
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Order</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($featured as $item): ?>
                    <tr>
                        <td><?php echo e($item['title']); ?></td>
                        <td><?php echo (int)$item['display_order']; ?></td>
                        <td>
                            <a class="button secondary" href="/admin/general.php?edit_featured=<?php echo (int)$item['id']; ?>">Edit</a>
                            <form method="post" style="display:inline-block" onsubmit="return confirm('Remove from featured?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="action" value="delete_featured">
                                <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">
                                <button type="submit" class="button secondary">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
</body>
</html>
