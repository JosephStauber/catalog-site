<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();

$demoMode = DEMO_MODE;
$notice = '';
$error = '';
$demoNotice = $demoMode ? 'Demo mode: inventory changes are disabled.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($demoMode) {
        $error = 'Demo mode: changes are disabled.';
    } else {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'save_category') {
                $id = (int)($_POST['id'] ?? 0);
                $name = trim($_POST['name'] ?? '');
                $order = (int)($_POST['display_order'] ?? 0);
                $active = isset($_POST['active']) ? 1 : 0;
                if ($name === '') {
                    $error = 'Category name is required.';
                } else {
                    if ($id > 0) {
                        $stmt = $pdo->prepare('UPDATE categories SET name = :name, display_order = :display_order, active = :active WHERE id = :id');
                        $stmt->execute([':name' => $name, ':display_order' => $order, ':active' => $active, ':id' => $id]);
                        $notice = 'Category updated.';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO categories (name, display_order, active) VALUES (:name, :display_order, :active)');
                        $stmt->execute([':name' => $name, ':display_order' => $order, ':active' => $active]);
                        $notice = 'Category added.';
                    }
                }
            }
            if ($action === 'delete_category') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
                    $stmt->execute([':id' => $id]);
                    $notice = 'Category deleted.';
                }
            }
            if ($action === 'save_product') {
                $id = (int)($_POST['id'] ?? 0);
                $title = trim($_POST['title'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $categoryId = (int)($_POST['category_id'] ?? 0);
                $order = (int)($_POST['display_order'] ?? 0);
                $active = isset($_POST['active']) ? 1 : 0;

                if ($title === '' || $categoryId <= 0) {
                    $error = 'Product title and category are required.';
                } else {
                    $imagePath = null;
                    if (!empty($_FILES['image']['name'])) {
                        $imagePath = handle_image_upload('image');
                    }
                    if ($id > 0) {
                        if ($imagePath) {
                            $stmt = $pdo->prepare('UPDATE products SET title = :title, description = :description, category_id = :category_id, display_order = :display_order, active = :active, image_path = :image_path WHERE id = :id');
                            $stmt->execute([
                                ':title' => $title,
                                ':description' => $description,
                                ':category_id' => $categoryId,
                                ':display_order' => $order,
                                ':active' => $active,
                                ':image_path' => $imagePath,
                                ':id' => $id,
                            ]);
                        } else {
                            $stmt = $pdo->prepare('UPDATE products SET title = :title, description = :description, category_id = :category_id, display_order = :display_order, active = :active WHERE id = :id');
                            $stmt->execute([
                                ':title' => $title,
                                ':description' => $description,
                                ':category_id' => $categoryId,
                                ':display_order' => $order,
                                ':active' => $active,
                                ':id' => $id,
                            ]);
                        }
                        $notice = 'Product updated.';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO products (category_id, title, description, image_path, display_order, active) VALUES (:category_id, :title, :description, :image_path, :display_order, :active)');
                        $stmt->execute([
                            ':category_id' => $categoryId,
                            ':title' => $title,
                            ':description' => $description,
                            ':image_path' => $imagePath,
                            ':display_order' => $order,
                            ':active' => $active,
                        ]);
                        $notice = 'Product added.';
                    }
                }
            }
            if ($action === 'delete_product') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
                    $stmt->execute([':id' => $id]);
                    $notice = 'Product deleted.';
                }
            }
            if ($action === 'add_tier') {
                $productId = (int)($_POST['product_id'] ?? 0);
                $quantity = (int)($_POST['quantity_amount'] ?? 0);
                $price = (float)($_POST['price'] ?? 0);
                if ($productId > 0 && $quantity > 0 && $price >= 0) {
                    $stmt = $pdo->prepare('INSERT INTO pricing_tiers (product_id, quantity_amount, price) VALUES (:product_id, :quantity_amount, :price)');
                    $stmt->execute([
                        ':product_id' => $productId,
                        ':quantity_amount' => $quantity,
                        ':price' => $price,
                    ]);
                    $notice = 'Pricing tier added.';
                }
            }
            if ($action === 'delete_tier') {
                $id = (int)($_POST['tier_id'] ?? 0);
                if ($id > 0) {
                    $stmt = $pdo->prepare('DELETE FROM pricing_tiers WHERE id = :id');
                    $stmt->execute([':id' => $id]);
                    $notice = 'Pricing tier deleted.';
                }
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }
}
}

$editCategory = null;
$editProduct = null;
$editProductTiers = [];

if ($demoMode) {
    $data = demo_data();
    $categories = $data['categories'];
    $products = [];
    foreach ($data['products'] as $product) {
        $categoryName = '';
        foreach ($data['categories'] as $category) {
            if ((int)$category['id'] === (int)$product['category_id']) {
                $categoryName = $category['name'];
                break;
            }
        }
        $product['category_name'] = $categoryName;
        $products[] = $product;
    }
    usort($categories, fn($a, $b) => ($a['display_order'] <=> $b['display_order']) ?: strcmp($a['name'], $b['name']));
    usort($products, fn($a, $b) => ($a['display_order'] <=> $b['display_order']) ?: strcmp($a['title'], $b['title']));
} else {
    $pdo = db();
    if (isset($_GET['edit_category'])) {
        $id = (int)$_GET['edit_category'];
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $editCategory = $stmt->fetch();
    }

    if (isset($_GET['edit_product'])) {
        $id = (int)$_GET['edit_product'];
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $editProduct = $stmt->fetch();
        if ($editProduct) {
            $tierStmt = $pdo->prepare('SELECT * FROM pricing_tiers WHERE product_id = :id ORDER BY quantity_amount ASC');
            $tierStmt->execute([':id' => $id]);
            $editProductTiers = $tierStmt->fetchAll();
        }
    }

    $categoriesStmt = $pdo->prepare('SELECT * FROM categories ORDER BY display_order ASC, name ASC');
    $categoriesStmt->execute();
    $categories = $categoriesStmt->fetchAll();

    $productsStmt = $pdo->prepare('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.display_order ASC, p.title ASC');
    $productsStmt->execute();
    $products = $productsStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Inventory</title>
    <link rel="stylesheet" href="/assets/styles.css">
</head>
<body>
<div class="container">
    <header>
        <?php include __DIR__ . '/nav.php'; ?>
        <h1>Inventory</h1>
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
        <h2><?php echo $editCategory ? 'Edit Category' : 'Add Category'; ?></h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="save_category">
            <input type="hidden" name="id" value="<?php echo (int)($editCategory['id'] ?? 0); ?>">
            <div class="form-group">
                <label>Name</label>
                <input name="name" required value="<?php echo e($editCategory['name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Display Order</label>
                <input name="display_order" type="number" value="<?php echo e($editCategory['display_order'] ?? 0); ?>">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="active" <?php echo !isset($editCategory) || ($editCategory['active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
            </div>
            <button type="submit">Save Category</button>
        </form>
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Order</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?php echo e($category['name']); ?></td>
                        <td><?php echo (int)$category['display_order']; ?></td>
                        <td><?php echo $category['active'] ? 'Yes' : 'No'; ?></td>
                        <td>
                            <a class="button secondary" href="/admin/inventory.php?edit_category=<?php echo (int)$category['id']; ?>">Edit</a>
                            <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this category?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="id" value="<?php echo (int)$category['id']; ?>">
                                <button type="submit" class="button secondary">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="section">
        <h2><?php echo $editProduct ? 'Edit Product' : 'Add Product'; ?></h2>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="save_product">
            <input type="hidden" name="id" value="<?php echo (int)($editProduct['id'] ?? 0); ?>">
            <div class="form-group">
                <label>Title</label>
                <input name="title" required value="<?php echo e($editProduct['title'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3"><?php echo e($editProduct['description'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category_id" required>
                    <option value="">Select category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int)$category['id']; ?>" <?php echo ($editProduct['category_id'] ?? 0) == $category['id'] ? 'selected' : ''; ?>>
                            <?php echo e($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Display Order</label>
                <input name="display_order" type="number" value="<?php echo e($editProduct['display_order'] ?? 0); ?>">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="active" <?php echo !isset($editProduct) || ($editProduct['active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
            </div>
            <div class="form-group">
                <label>Image Upload</label>
                <input name="image" type="file" accept="image/png,image/jpeg,image/webp">
            </div>
            <button type="submit">Save Product</button>
        </form>

        <?php if ($editProduct): ?>
            <div class="section">
                <h3>Pricing Tiers</h3>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="action" value="add_tier">
                    <input type="hidden" name="product_id" value="<?php echo (int)$editProduct['id']; ?>">
                    <div class="form-group">
                        <label>Quantity Amount</label>
                        <input name="quantity_amount" type="number" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Price</label>
                        <input name="price" type="number" step="0.01" min="0" required>
                    </div>
                    <button type="submit">Add Tier</button>
                </form>
                <?php if ($editProductTiers): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($editProductTiers as $tier): ?>
                                <tr>
                                    <td><?php echo (int)$tier['quantity_amount']; ?></td>
                                    <td><?php echo e(format_price((float)$tier['price'])); ?></td>
                                    <td>
                                        <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this tier?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                            <input type="hidden" name="action" value="delete_tier">
                                            <input type="hidden" name="tier_id" value="<?php echo (int)$tier['id']; ?>">
                                            <button type="submit" class="button secondary">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="notice">No pricing tiers yet.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <h3>Products</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Order</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?php echo e($product['title']); ?></td>
                        <td><?php echo e($product['category_name']); ?></td>
                        <td><?php echo (int)$product['display_order']; ?></td>
                        <td><?php echo $product['active'] ? 'Yes' : 'No'; ?></td>
                        <td>
                            <a class="button secondary" href="/admin/inventory.php?edit_product=<?php echo (int)$product['id']; ?>">Edit</a>
                            <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this product?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="action" value="delete_product">
                                <input type="hidden" name="id" value="<?php echo (int)$product['id']; ?>">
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
