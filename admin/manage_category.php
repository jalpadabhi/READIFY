<?php
$pageTitle = 'Categories';
include("../includes/admin_header.php");

// Add category
if(isset($_POST['add_cat'])) {
  $name = trim($_POST['cat_name']);
  if(!empty($name)) {
    $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
    $stmt->bind_param("s", $name); $stmt->execute(); $stmt->close();
  }
  echo "<script>window.location='manage_category.php';</script>"; exit;
}
// Edit category
if(isset($_POST['edit_cat'])) {
  $id = intval($_POST['cat_id']);
  $name = trim($_POST['cat_name']);
  $stmt = $conn->prepare("UPDATE categories SET name=? WHERE id=?");
  $stmt->bind_param("si", $name, $id); $stmt->execute(); $stmt->close();
  echo "<script>window.location='manage_category.php';</script>"; exit;
}
// Delete category
if(isset($_GET['delete_cat'])) {
  $id = intval($_GET['delete_cat']);
  $conn->query("DELETE FROM categories WHERE id=$id");
  echo "<script>window.location='manage_category.php';</script>"; exit;
}

$categories = [];
$cq = mysqli_query($conn, "SELECT c.*, (SELECT COUNT(*) FROM books WHERE category_id=c.id) as book_count FROM categories c ORDER BY c.id");
if($cq) while($c = mysqli_fetch_assoc($cq)) $categories[] = $c;
?>
<style>
  .content-card { background:#fff; border:1px solid #E2E8F0; border-radius:16px; overflow:hidden; }
  .add-form { display:flex; gap:10px; margin-bottom:24px; }
  .add-form input { flex:1; padding:10px 16px; border:1.5px solid #E2E8F0; border-radius:10px; font-size:0.88rem; font-family:inherit; outline:none; transition:all 0.2s; }
  .add-form input:focus { border-color:#818CF8; box-shadow:0 0 0 3px rgba(99,102,241,0.1); }
  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:12px 20px; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#94A3B8; background:#F8FAFC; }
  tbody td { padding:14px 20px; font-size:0.88rem; border-bottom:1px solid #F1F5F9; color:#334155; }
  tbody tr:hover { background:#F8FAFC; }
  .cat-badge { background:#EEF2FF; color:#6366F1; padding:4px 12px; border-radius:20px; font-size:0.75rem; font-weight:600; }
  .edit-form { display:flex; gap:6px; }
  .edit-form input { padding:6px 10px; border:1px solid #E2E8F0; border-radius:6px; font-size:0.82rem; width:160px; font-family:inherit; }
  .action-btn { padding:6px 12px; border-radius:8px; font-size:0.75rem; font-weight:600; border:none; cursor:pointer; transition:all 0.2s; display:inline-flex; align-items:center; gap:4px; text-decoration:none; font-family:inherit; }
  .action-btn.edit { background:#EFF6FF; color:#2563EB; } .action-btn.edit:hover { background:#2563EB; color:#fff; }
  .action-btn.delete { background:#FEE2E2; color:#DC2626; } .action-btn.delete:hover { background:#DC2626; color:#fff; }
  .action-btn.save { background:#D1FAE5; color:#059669; } .action-btn.save:hover { background:#059669; color:#fff; }
</style>

<form method="POST" class="add-form">
  <input type="text" name="cat_name" placeholder="Enter category name..." required>
  <button type="submit" name="add_cat" class="btn btn-primary"><i class="fas fa-plus"></i> Add Category</button>
</form>

<div class="content-card">
  <table>
    <thead><tr><th>ID</th><th>Category</th><th>Books</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($categories as $c): ?>
      <tr>
        <td style="font-weight:700;color:#94A3B8;">#<?= $c['id']; ?></td>
        <td>
          <?php if(isset($_GET['edit']) && intval($_GET['edit'])==$c['id']): ?>
          <form method="POST" class="edit-form">
            <input type="hidden" name="cat_id" value="<?= $c['id']; ?>">
            <input type="text" name="cat_name" value="<?= htmlspecialchars($c['name']); ?>" required>
            <button type="submit" name="edit_cat" class="action-btn save"><i class="fas fa-check"></i></button>
          </form>
          <?php else: ?>
          <span style="font-weight:600;"><?= htmlspecialchars($c['name']); ?></span>
          <?php endif; ?>
        </td>
        <td><span class="cat-badge"><?= $c['book_count']; ?> books</span></td>
        <td style="display:flex;gap:6px;">
          <a href="?edit=<?= $c['id']; ?>" class="action-btn edit"><i class="fas fa-edit"></i> Edit</a>
          <a href="?delete_cat=<?= $c['id']; ?>" class="action-btn delete" onclick="return confirm('Delete this category? Books won\'t be deleted.');"><i class="fas fa-trash"></i> Delete</a>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($categories)): ?><tr><td colspan="4" style="text-align:center;padding:32px;color:#94A3B8;">No categories yet</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

    </div></main></div>
</body></html>
