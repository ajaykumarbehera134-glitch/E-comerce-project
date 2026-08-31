<?php
/**
 * STARK TECHNOLOGIES — Admin Sector Categories Management
 * Categories: DESK//TECH, KITCHEN//TECH, ROOM//ENERGY, COMFORT//TECH, SMART//LIFE
 */

require_once __DIR__ . '/header.php';

$db = Database::getConnection();
$editCategory = null;
$editId = (int)($_GET['edit_id'] ?? 0);

if ($editId > 0 && $db) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
    $stmt->execute([$editId]);
    $editCategory = $stmt->fetch();
}

// Handle Add / Edit / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security token expired.');
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $slug = trim($_POST['slug'] ?? '');
            if (empty($slug)) {
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
            }
            $badge = trim($_POST['badge'] ?? 'TECH');
            $description = trim($_POST['description'] ?? '');

            if (empty($name)) {
                set_flash('error', 'Category name is required.');
            } else {
                if ($id > 0) {
                    $stmt = $db->prepare("UPDATE categories SET name = ?, slug = ?, badge = ?, description = ? WHERE id = ?");
                    $stmt->execute([$name, $slug, $badge, $description, $id]);
                    set_flash('success', "Sector category '{$name}' updated.");
                } else {
                    $stmt = $db->prepare("INSERT INTO categories (name, slug, badge, description) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$name, $slug, $badge, $description]);
                    set_flash('success', "New sector category '{$name}' created.");
                }
                header('Location: ' . BASE_URL . '/admin/categories.php');
                exit;
            }
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $del = $db->prepare("DELETE FROM categories WHERE id = ?");
                $del->execute([$id]);
                set_flash('success', "Category #{$id} deleted.");
                header('Location: ' . BASE_URL . '/admin/categories.php');
                exit;
            }
        }
    }
}

// Fetch all categories with product counts
$categories = [];
if ($db) {
    $stmt = $db->query("
        SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        GROUP BY c.id 
        ORDER BY c.sort_order ASC, c.id ASC
    ");
    $categories = $stmt->fetchAll();
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
    <h2 style="font-family:'Orbitron', Arial, sans-serif; font-size:2rem; font-weight:900; text-transform:uppercase; color:#ffffff;">
        SECTOR <span style="color:var(--stark-yellow);">CATEGORIES</span>
    </h2>
</div>

<div style="display:grid; grid-template-columns: 1fr 1.6fr; gap:2.5rem; align-items:start;">
    <!-- Add / Edit Category Form Card -->
    <div class="admin-form-card">
        <h3 style="font-family:'Orbitron', Arial, sans-serif; font-size:1.25rem; font-weight:900; text-transform:uppercase; color:var(--stark-lime); margin-bottom:1.5rem;">
            <?= $editCategory ? 'EDIT SECTOR' : 'INITIALIZE NEW SECTOR' ?>
        </h3>

        <form method="POST" action="<?= BASE_URL ?>/admin/categories.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editCategory['id'] ?? 0 ?>">

            <div class="form-group">
                <label class="form-label" for="cat-name">SECTOR NAME *</label>
                <input type="text" name="name" id="cat-name" required class="form-control" placeholder="e.g. DESK//TECH" value="<?= e($editCategory['name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="cat-slug">SLUG (URL KEY)</label>
                <input type="text" name="slug" id="cat-slug" class="form-control" placeholder="e.g. desk-tech" value="<?= e($editCategory['slug'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="cat-badge">BADGE LABEL</label>
                <input type="text" name="badge" id="cat-badge" class="form-control" placeholder="TECH" value="<?= e($editCategory['badge'] ?? 'TECH') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="cat-desc">DESCRIPTION</label>
                <textarea name="description" id="cat-desc" class="form-control" style="min-height:90px;" placeholder="Hardware sector scope and definitions..."><?= e($editCategory['description'] ?? '') ?></textarea>
            </div>

            <div style="display:flex; gap:0.75rem;">
                <button type="submit" class="btn-stark" style="flex:1;">
                    <?= $editCategory ? 'SAVE CHANGES ⚡' : 'ADD SECTOR ⚡' ?>
                </button>
                <?php if ($editCategory): ?>
                    <a href="<?= BASE_URL ?>/admin/categories.php" class="btn-action" style="padding:0 1.2rem;">CANCEL</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Category List Table -->
    <div class="admin-table-container">
        <table class="stark-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>SECTOR NAME</th>
                    <th>SLUG</th>
                    <th>PRODUCTS</th>
                    <th>ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td>#<?= $c['id'] ?></td>
                        <td>
                            <strong style="color:#ffffff; font-size:1.05rem;"><?= e($c['name']) ?></strong>
                            <p style="font-size:0.75rem; color:var(--stark-text-muted); margin-top:2px;"><?= e($c['description']) ?></p>
                        </td>
                        <td style="color:var(--stark-cyan); font-family:Arial, sans-serif; font-size:0.85rem;">
                            <?= e($c['slug']) ?>
                        </td>
                        <td>
                            <span class="stark-badge badge-dark"><?= (int)$c['product_count'] ?> Products</span>
                        </td>
                        <td>
                            <div style="display:flex; gap:0.5rem;">
                                <a href="<?= BASE_URL ?>/admin/categories.php?edit_id=<?= $c['id'] ?>" class="btn-action" style="color:var(--stark-cyan); border-color:var(--stark-cyan);">
                                    EDIT
                                </a>
                                <form method="POST" action="<?= BASE_URL ?>/admin/categories.php" onsubmit="return confirm('Decommission category <?= e(addslashes($c['name'])) ?>?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                    <button type="submit" class="btn-action btn-action-danger">
                                        DELETE
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
