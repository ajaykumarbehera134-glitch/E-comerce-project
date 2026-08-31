<?php
/**
 * STARK TECHNOLOGIES — Admin Customer Management
 * Columns: Customer ID, Name, Email, Role, Registration date, Status, Actions
 * Security: NEVER expose password hashes or plaintext credentials.
 */

require_once __DIR__ . '/header.php';

$db = Database::getConnection();

// Handle Role Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_role'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $userId = (int)($_POST['user_id'] ?? 0);
        $newRole = $_POST['new_role'] === 'admin' ? 'admin' : 'customer';

        if ($userId > 0 && $userId !== (int)$_SESSION['user_id']) {
            $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$newRole, $userId]);
            set_flash('success', "User clearance updated to {$newRole}.");
            header('Location: ' . BASE_URL . '/admin/users.php');
            exit;
        }
    }
}

// Fetch all users with order counts and spent totals
$users = [];
if ($db) {
    $stmt = $db->query("
        SELECT u.id, u.name, u.email, u.role, u.phone, u.created_at, 
               COUNT(o.id) as order_count, COALESCE(SUM(o.total_amount), 0) as total_spent
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id
        GROUP BY u.id
        ORDER BY u.id ASC
    ");
    $users = $stmt->fetchAll();
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
    <h2 style="font-family:'Orbitron', Arial, sans-serif; font-size:2rem; font-weight:900; text-transform:uppercase; color:#ffffff;">
        CUSTOMER IDENTITIES <span style="color:var(--stark-lime);">// CLEARANCE MATRIX (<?= count($users) ?>)</span>
    </h2>
</div>

<div class="admin-table-container">
    <table class="stark-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>NAME</th>
                <th>EMAIL</th>
                <th>ROLE</th>
                <th>REGISTRATION DATE</th>
                <th>ORDERS PLACED</th>
                <th>TOTAL SPENT</th>
                <th>ACTIONS</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>#<?= $u['id'] ?></td>
                    <td>
                        <strong style="color:#ffffff; font-size:1rem;"><?= e($u['name']) ?></strong>
                        <?php if (!empty($u['phone'])): ?>
                            <span style="font-size:0.75rem; color:var(--stark-text-muted); display:block;"><?= e($u['phone']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="color:var(--stark-cyan); font-family:Arial, sans-serif; font-size:0.85rem;">
                        <?= e($u['email']) ?>
                    </td>
                    <td>
                        <span class="stark-badge <?= $u['role'] === 'admin' ? 'badge-pink' : 'badge-lime' ?>">
                            <?= strtoupper($u['role']) ?>
                        </span>
                    </td>
                    <td style="font-size:0.8rem; color:var(--stark-text-muted);">
                        <?= date('M d, Y', strtotime($u['created_at'])) ?>
                    </td>
                    <td>
                        <span class="stark-badge badge-dark"><?= (int)$u['order_count'] ?> Orders</span>
                    </td>
                    <td>
                        <strong style="color:var(--stark-lime); font-size:1rem;"><?= format_price($u['total_spent']) ?></strong>
                    </td>
                    <td>
                        <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                            <form method="POST" action="<?= BASE_URL ?>/admin/users.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="toggle_role" value="1">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <input type="hidden" name="new_role" value="<?= $u['role'] === 'admin' ? 'customer' : 'admin' ?>">
                                <button type="submit" class="btn-action" style="font-size:0.75rem;">
                                    MAKE <?= $u['role'] === 'admin' ? 'CUSTOMER' : 'ADMIN' ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <span style="font-size:0.75rem; color:var(--stark-lime); font-weight:bold;">(ACTIVE ROOT SESSION)</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
