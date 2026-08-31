<?php
/**
 * STARK TECHNOLOGIES — Admin Review Moderation Terminal
 * Columns: Customer, Product, Rating, Review, Date, Status
 * Actions: Approve, Hide, Delete
 */

require_once __DIR__ . '/header.php';

$db = Database::getConnection();

// Handle Actions (Approve, Hide, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $actionType = $_POST['action_type'] ?? '';
        $reviewId = (int)($_POST['review_id'] ?? 0);

        if ($reviewId > 0) {
            if ($actionType === 'delete') {
                $del = $db->prepare("DELETE FROM reviews WHERE id = ?");
                $del->execute([$reviewId]);
                set_flash('success', "Review #{$reviewId} permanently deleted.");
            } elseif ($actionType === 'set_status') {
                $status = $_POST['status'] === 'approved' ? 'approved' : 'pending';
                $up = $db->prepare("UPDATE reviews SET status = ? WHERE id = ?");
                $up->execute([$status, $reviewId]);
                set_flash('success', "Review #{$reviewId} status set to {$status}.");
            }
            header('Location: ' . BASE_URL . '/admin/reviews.php');
            exit;
        }
    }
}

// Fetch all reviews
$reviews = [];
if ($db) {
    $stmt = $db->query("
        SELECT r.*, p.name as product_name, p.slug as product_slug, p.image as product_image
        FROM reviews r
        JOIN products p ON r.product_id = p.id
        ORDER BY r.created_at DESC
    ");
    $reviews = $stmt->fetchAll();
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
    <h2 style="font-family:'Orbitron', Arial, sans-serif; font-size:2rem; font-weight:900; text-transform:uppercase; color:#ffffff;">
        CUSTOMER <span style="color:var(--stark-pink);">REVIEWS & MODERATION (<?= count($reviews) ?>)</span>
    </h2>
</div>

<div class="admin-table-container">
    <table class="stark-table">
        <thead>
            <tr>
                <th>PRODUCT</th>
                <th>CUSTOMER</th>
                <th>RATING</th>
                <th>REVIEW</th>
                <th>DATE</th>
                <th>STATUS</th>
                <th>ACTIONS</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($reviews)): ?>
                <tr>
                    <td colspan="7" style="text-align:center; padding:3rem; color:var(--stark-text-muted);">
                        No customer reviews logged in database yet.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                    <tr>
                        <td>
                            <strong style="color:var(--stark-lime); font-size:0.95rem;"><?= e($rev['product_name']) ?></strong>
                        </td>
                        <td>
                            <strong style="color:#ffffff;"><?= e($rev['user_name']) ?></strong>
                        </td>
                        <td>
                            <span style="color:var(--stark-yellow); font-size:0.95rem;">
                                <?= str_repeat('★', (int)$rev['rating']) ?><?= str_repeat('☆', 5 - (int)$rev['rating']) ?>
                            </span>
                        </td>
                        <td style="max-width:320px;">
                            <strong style="color:#ffffff; font-size:0.9rem; display:block;"><?= e($rev['title']) ?></strong>
                            <p style="font-size:0.8rem; color:var(--stark-text-muted); line-height:1.4; margin-top:3px;"><?= nl2br(e($rev['comment'])) ?></p>
                        </td>
                        <td style="font-size:0.75rem; color:var(--stark-text-muted);">
                            <?= date('M d, Y', strtotime($rev['created_at'])) ?>
                        </td>
                        <td>
                            <span class="stark-badge <?= $rev['status'] === 'approved' ? 'badge-lime' : 'badge-pink' ?>">
                                <?= strtoupper($rev['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex; gap:0.4rem;">
                                <?php if ($rev['status'] === 'approved'): ?>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/reviews.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action_type" value="set_status">
                                        <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                                        <input type="hidden" name="status" value="pending">
                                        <button type="submit" class="btn-action" style="color:var(--stark-yellow); border-color:var(--stark-yellow); font-size:0.75rem;">
                                            HIDE
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/reviews.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action_type" value="set_status">
                                        <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="btn-action" style="color:var(--stark-lime); border-color:var(--stark-lime); font-size:0.75rem;">
                                            APPROVE
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <form method="POST" action="<?= BASE_URL ?>/admin/reviews.php" onsubmit="return confirm('Delete review #<?= $rev['id'] ?>?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action_type" value="delete">
                                    <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                                    <button type="submit" class="btn-action btn-action-danger" style="font-size:0.75rem;">
                                        DELETE
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
