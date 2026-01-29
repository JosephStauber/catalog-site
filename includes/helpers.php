<?php
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function format_price(float $value): string {
    return '$' . number_format($value, 2);
}

function fetch_announcements(PDO $pdo): array {
    if (DEMO_MODE) {
        $items = [];
        foreach (demo_data()['announcements'] as $announcement) {
            if ($announcement['active']) {
                $items[] = ['content' => $announcement['content']];
            }
        }
        return $items;
    }
    $stmt = $pdo->prepare('SELECT content FROM announcements WHERE active = 1 ORDER BY display_order ASC, id ASC');
    $stmt->execute();
    return $stmt->fetchAll();
}

function fetch_sales_map(PDO $pdo): array {
    if (DEMO_MODE) {
        return demo_sales_map();
    }
    $stmt = $pdo->prepare('SELECT product_id, discount_type, percent_off, sale_price FROM sales WHERE active = 1');
    $stmt->execute();
    $rows = $stmt->fetchAll();
    $map = [];
    foreach ($rows as $row) {
        $map[(int)$row['product_id']] = $row;
    }
    return $map;
}

function compute_sale_price(array $sale, float $basePrice): float {
    if ($sale['discount_type'] === 'percent') {
        $percent = (float)$sale['percent_off'];
        return max(0, $basePrice * (1 - ($percent / 100)));
    }
    return (float)$sale['sale_price'];
}

function handle_image_upload(string $field, int $maxSize = 5242880): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed.');
    }
    if ($file['size'] > $maxSize) {
        throw new RuntimeException('File is too large.');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Invalid file type.');
    }

    $ext = $allowed[$mime];
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $uploadDir = __DIR__ . '/../uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $destination = $uploadDir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Failed to move upload.');
    }
    return '/uploads/' . $name;
}

function ensure_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method Not Allowed');
    }
}
