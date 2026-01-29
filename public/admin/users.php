<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();

$demoMode = DEMO_MODE;
$notice = '';
$error = '';
$demoNotice = $demoMode ? 'Demo mode: user management is read-only.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($demoMode) {
        $error = 'Demo mode: changes are disabled.';
    } else {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $username = trim($_POST['username'] ?? '');
            $nickname = trim($_POST['nickname'] ?? '');
            $role = $_POST['role'] ?? 'user';
            $password = $_POST['password'] ?? '';
            $active = isset($_POST['active']) ? 1 : 0;

            if ($username === '' || !in_array($role, ['admin', 'user'], true)) {
                $error = 'Please fill in required fields.';
            } else {
                if ($id > 0) {
                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare('UPDATE users SET username = :username, nickname = :nickname, role = :role, password_hash = :hash, active = :active, updated_at = NOW() WHERE id = :id');
                        $stmt->execute([
                            ':username' => $username,
                            ':nickname' => $nickname,
                            ':role' => $role,
                            ':hash' => $hash,
                            ':active' => $active,
                            ':id' => $id,
                        ]);
                    } else {
                        $stmt = $pdo->prepare('UPDATE users SET username = :username, nickname = :nickname, role = :role, active = :active, updated_at = NOW() WHERE id = :id');
                        $stmt->execute([
                            ':username' => $username,
                            ':nickname' => $nickname,
                            ':role' => $role,
                            ':active' => $active,
                            ':id' => $id,
                        ]);
                    }
                    $notice = 'User updated.';
                } else {
                    if ($password === '') {
                        $error = 'Password is required for new users.';
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, nickname, role, active, created_at, updated_at) VALUES (:username, :hash, :nickname, :role, :active, NOW(), NOW())');
                        $stmt->execute([
                            ':username' => $username,
                            ':hash' => $hash,
                            ':nickname' => $nickname,
                            ':role' => $role,
                            ':active' => $active,
                        ]);
                        $notice = 'User added.';
                    }
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $stmt->execute([':id' => $id]);
                $notice = 'User deleted.';
            }
        }
    }
}
}

$editUser = null;
if ($demoMode) {
    $users = demo_data()['users'];
} else {
    $pdo = db();
    if (isset($_GET['edit'])) {
        $id = (int)$_GET['edit'];
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $editUser = $stmt->fetch();
        }
    }

    $stmt = $pdo->prepare('SELECT id, username, nickname, role, active FROM users ORDER BY username ASC');
    $stmt->execute();
    $users = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Users</title>
    <link rel="stylesheet" href="/assets/styles.css">
</head>
<body>
<div class="container">
    <header>
        <?php include __DIR__ . '/nav.php'; ?>
        <h1>Users</h1>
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
        <h2><?php echo $editUser ? 'Edit User' : 'Add User'; ?></h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?php echo (int)($editUser['id'] ?? 0); ?>">
            <div class="form-group">
                <label>Username</label>
                <input name="username" required value="<?php echo e($editUser['username'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Password <?php echo $editUser ? '(leave blank to keep)' : ''; ?></label>
                <input name="password" type="password" <?php echo $editUser ? '' : 'required'; ?>>
            </div>
            <div class="form-group">
                <label>Nickname</label>
                <input name="nickname" value="<?php echo e($editUser['nickname'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role">
                    <option value="user" <?php echo ($editUser['role'] ?? '') === 'user' ? 'selected' : ''; ?>>User</option>
                    <option value="admin" <?php echo ($editUser['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="active" <?php echo !isset($editUser) || ($editUser['active'] ?? 1) ? 'checked' : ''; ?>> Active
                </label>
            </div>
            <button type="submit">Save User</button>
        </form>
    </section>

    <section class="section">
        <h2>Existing Users</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Nickname</th>
                    <th>Role</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo e($user['username']); ?></td>
                        <td><?php echo e($user['nickname']); ?></td>
                        <td><?php echo e($user['role']); ?></td>
                        <td><?php echo $user['active'] ? 'Yes' : 'No'; ?></td>
                        <td>
                            <a class="button secondary" href="/admin/users.php?edit=<?php echo (int)$user['id']; ?>">Edit</a>
                            <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this user?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int)$user['id']; ?>">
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
