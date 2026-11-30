<?php
$pageTitle = 'Settings';
include("../includes/admin_header.php");

$msg = '';
// Update admin password
if(isset($_POST['update_pass'])) {
  $old = $_POST['old_pass'];
  $new = $_POST['new_pass'];
  $confirm = $_POST['confirm_pass'];
  if($new !== $confirm) { $msg = '<div style="color:#DC2626;background:#FEF2F2;padding:12px;border-radius:10px;margin-bottom:16px;">Passwords do not match</div>'; }
  elseif(strlen($new) < 6) { $msg = '<div style="color:#DC2626;background:#FEF2F2;padding:12px;border-radius:10px;margin-bottom:16px;">Password must be at least 6 characters</div>'; }
  else {
    // Update in session (or DB if admins table exists)
    $hash = password_hash($new, PASSWORD_DEFAULT);
    $aid = $_SESSION['admin_id'] ?? 0;
    if($aid > 0) {
      $conn->query("UPDATE admins SET password='$hash' WHERE id=$aid");
    }
    $msg = '<div style="color:#059669;background:#F0FDF4;padding:12px;border-radius:10px;margin-bottom:16px;"><i class="fas fa-check-circle"></i> Password updated successfully!</div>';
  }
}
?>
<style>
  .settings-grid { display:grid; grid-template-columns:1fr 1fr; gap:24px; }
  .settings-card { background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:24px; }
  .settings-card h3 { font-size:1rem; margin-bottom:16px; display:flex; align-items:center; gap:8px; color:#1E293B; }
  .settings-card h3 i { color:#6366F1; }
  .form-group { margin-bottom:16px; }
  .form-group label { display:block; font-size:0.82rem; font-weight:600; color:#64748B; margin-bottom:6px; }
  .form-group input { width:100%; padding:10px 14px; border:1.5px solid #E2E8F0; border-radius:10px; font-size:0.88rem; font-family:inherit; outline:none; transition:all 0.2s; background:#F8FAFC; }
  .form-group input:focus { border-color:#818CF8; box-shadow:0 0 0 3px rgba(99,102,241,0.1); }
  .info-row { display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid #F1F5F9; }
  .info-row:last-child { border-bottom:none; }
  .info-row .label { font-size:0.85rem; color:#94A3B8; }
  .info-row .value { font-size:0.85rem; font-weight:600; color:#1E293B; }
  @media(max-width:768px) { .settings-grid { grid-template-columns:1fr; } }
</style>

<div class="settings-grid">
  <div class="settings-card">
    <h3><i class="fas fa-user-shield"></i> Admin Info</h3>
    <div class="info-row"><span class="label">Name</span><span class="value"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span></div>
    <div class="info-row"><span class="label">Email</span><span class="value"><?= htmlspecialchars($_SESSION['admin_email'] ?? 'admin@readify.com'); ?></span></div>
    <div class="info-row"><span class="label">Role</span><span class="value">Super Admin</span></div>
    <div class="info-row"><span class="label">Status</span><span class="value" style="color:#059669;">Active</span></div>
  </div>

  <div class="settings-card">
    <h3><i class="fas fa-lock"></i> Change Password</h3>
    <?= $msg; ?>
    <form method="POST">
      <div class="form-group"><label>Current Password</label><input type="password" name="old_pass" required></div>
      <div class="form-group"><label>New Password</label><input type="password" name="new_pass" required minlength="6"></div>
      <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_pass" required></div>
      <button type="submit" name="update_pass" class="btn btn-primary"><i class="fas fa-key"></i> Update Password</button>
    </form>
  </div>

  <div class="settings-card">
    <h3><i class="fas fa-database"></i> Database Info</h3>
    <div class="info-row"><span class="label">Total Books</span><span class="value"><?= mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM books"))['c']; ?></span></div>
    <div class="info-row"><span class="label">Total Users</span><span class="value"><?= mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM users"))['c']; ?></span></div>
    <div class="info-row"><span class="label">Total Orders</span><span class="value"><?= mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM orders"))['c']; ?></span></div>
    <div class="info-row"><span class="label">Total Reviews</span><span class="value"><?= mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM book_reviews"))['c']; ?></span></div>
  </div>

  <div class="settings-card">
    <h3><i class="fas fa-globe"></i> Quick Actions</h3>
    <div style="display:flex;flex-direction:column;gap:10px;">
      <a href="../pages/home.php" class="btn btn-ghost" target="_blank"><i class="fas fa-external-link-alt"></i> View Website</a>
      <a href="manage_books.php" class="btn btn-ghost"><i class="fas fa-book"></i> Manage Books</a>
      <a href="manage_orders.php" class="btn btn-ghost"><i class="fas fa-box"></i> Manage Orders</a>
      <a href="manage_writer.php" class="btn btn-ghost"><i class="fas fa-pen-nib"></i> Writer Approvals</a>
    </div>
  </div>
</div>

    </div></main></div>
</body></html>
