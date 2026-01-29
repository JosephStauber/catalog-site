<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid credentials';
    } else {
        if (DEMO_MODE) {
            login_user([
                'id' => 1,
                'username' => 'demo-admin',
                'nickname' => 'Demo Admin',
                'role' => 'admin',
            ]);
            redirect('/catalog.php');
        }
        $pdo = db();
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        $now = new DateTimeImmutable('now');
        if ($user) {
            $lockUntil = $user['lock_until'] ? new DateTimeImmutable($user['lock_until']) : null;
            if ($lockUntil && $lockUntil > $now) {
                $error = 'Invalid credentials';
            } else {
                if (password_verify($password, $user['password_hash'])) {
                    $stmt = $pdo->prepare('UPDATE users SET failed_attempts = 0, last_failed_at = NULL, lock_until = NULL, updated_at = NOW() WHERE id = :id');
                    $stmt->execute([':id' => $user['id']]);
                    login_user($user);

                    $today = $now->format('Y-m-d');
                    $countStmt = $pdo->prepare('INSERT INTO login_daily_counts (`date`, `count`) VALUES (:date, 1) ON DUPLICATE KEY UPDATE `count` = `count` + 1');
                    $countStmt->execute([':date' => $today]);

                    redirect('/catalog.php');
                }

                $failedAttempts = (int)$user['failed_attempts'] + 1;
                $lockUntilValue = null;
                if ($failedAttempts >= 5) {
                    $lockUntilValue = $now->modify('+15 minutes')->format('Y-m-d H:i:s');
                }
                $stmt = $pdo->prepare('UPDATE users SET failed_attempts = :failed, last_failed_at = NOW(), lock_until = :lock_until, updated_at = NOW() WHERE id = :id');
                $stmt->execute([
                    ':failed' => $failedAttempts,
                    ':lock_until' => $lockUntilValue,
                    ':id' => $user['id'],
                ]);
                $error = 'Invalid credentials';
            }
        } else {
            $error = 'Invalid credentials';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="/assets/styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>Catalog Login</h1>
        </header>
        <?php if ($error): ?>
            <div class="notice"><?php echo e($error); ?></div>
        <?php endif; ?>
        <form method="post" class="section">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <div class="form-group">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required>
            </div>
            <button type="submit">Log In</button>
        </form>
    </div>
</body>
</html>
