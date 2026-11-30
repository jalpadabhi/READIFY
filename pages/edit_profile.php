<?php
session_start();
include("../includes/db.php");
if (!isset($_SESSION['user_id'])) { header("Location: ../user/login.php"); exit; }
$user_id = $_SESSION['user_id'];

$success = $error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');

    if (empty($full_name)) { $error = 'Name is required'; }
    elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Valid email required'; }
    else {
        // Check if email taken by another user
        $check = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
        $check->bind_param("si", $email, $user_id);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) { $error = 'Email already in use by another account'; }
        $check->close();

        // Handle profile image upload
        $profile_image = null;
        if (!empty($_FILES['profile_image']['name']) && $_FILES['profile_image']['error'] === 0) {
            $allowed = ['jpg','jpeg','png','gif','webp'];
            $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) { $error = 'Image must be jpg, png, gif, or webp'; }
            elseif ($_FILES['profile_image']['size'] > 5 * 1024 * 1024) { $error = 'Image must be under 5MB'; }
            else {
                $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
                $target = '../uploads/profiles/' . $filename;
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)) {
                    $profile_image = $filename;
                } else {
                    $error = 'Failed to upload image';
                }
            }
        }

        if (empty($error)) {
            if ($profile_image) {
                $upd = $conn->prepare("UPDATE users SET full_name=?, email=?, mobile=?, profile_image=? WHERE id=?");
                $upd->bind_param("ssssi", $full_name, $email, $mobile, $profile_image, $user_id);
            } else {
                $upd = $conn->prepare("UPDATE users SET full_name=?, email=?, mobile=? WHERE id=?");
                $upd->bind_param("sssi", $full_name, $email, $mobile, $user_id);
            }
            if ($upd->execute()) {
                $_SESSION['full_name'] = $full_name;
                if ($profile_image) $_SESSION['profile_image'] = $profile_image;
                $success = 'Profile updated successfully!';
            } else {
                $error = 'Update failed. Please try again.';
            }
            $upd->close();
        }
    }
}

// Fetch current data
$stmt = $conn->prepare("SELECT full_name, email, mobile, profile_image, created_at FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($full_name, $email, $mobile, $profile_image, $created_at);
$stmt->fetch();
$stmt->close();

include "../includes/header.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Profile — Readify</title>
<style>
  .edit-page { padding: 48px 0 64px; max-width: 640px; margin: 0 auto; }
  .edit-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 32px; }
  .edit-card h2 { font-family: var(--font-sans); margin-bottom: 8px; }
  .edit-card .subtitle { color: var(--text-muted); font-size: 0.88rem; margin-bottom: 32px; }
  .avatar-upload { text-align: center; margin-bottom: 32px; }
  .avatar-upload .avatar-preview { width: 100px; height: 100px; border-radius: 50%; overflow: hidden; margin: 0 auto 12px; background: var(--primary-100); display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 2.5rem; font-weight: 700; border: 3px solid var(--primary-200); }
  .avatar-upload .avatar-preview img { width: 100%; height: 100%; object-fit: cover; }
  .avatar-upload label { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: var(--gray-100); border-radius: var(--radius-md); cursor: pointer; font-size: 0.82rem; font-weight: 600; color: var(--text-secondary); transition: all 0.2s; }
  .avatar-upload label:hover { background: var(--primary-50); color: var(--primary); }
  .avatar-upload input[type="file"] { display: none; }
  .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .alert { padding: 12px 16px; border-radius: var(--radius-md); font-size: 0.85rem; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
  .alert-success { background: #D1FAE5; color: #059669; }
  .alert-error { background: #FEE2E2; color: #DC2626; }
  @media (max-width: 576px) { .form-row { grid-template-columns: 1fr; } .edit-page { padding: 24px 16px; } }
</style>
</head>
<body>
<section class="edit-page">
  <div class="container">
    <a href="profile.php" style="display:inline-flex;align-items:center;gap:6px;color:var(--text-muted);font-size:0.88rem;margin-bottom:20px;text-decoration:none;"><i class="fas fa-arrow-left"></i> Back to Profile</a>

    <div class="edit-card">
      <h2>Edit Profile</h2>
      <p class="subtitle">Update your personal information</p>

      <?php if($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success); ?></div>
      <?php endif; ?>
      <?php if($error): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <div class="avatar-upload">
          <div class="avatar-preview" id="avatarPreview">
            <?php if(!empty($profile_image)): ?>
              <img src="../uploads/profiles/<?= htmlspecialchars($profile_image); ?>" alt="Profile" id="previewImg">
            <?php else: ?>
              <span id="previewInitial"><?= strtoupper(substr($full_name,0,1)); ?></span>
            <?php endif; ?>
          </div>
          <label for="profileImageInput"><i class="fas fa-camera"></i> Change Photo</label>
          <input type="file" name="profile_image" id="profileImageInput" accept="image/*">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-input" value="<?= htmlspecialchars($full_name); ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-input" value="<?= htmlspecialchars($email); ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Mobile Number</label>
          <input type="tel" name="mobile" class="form-input" value="<?= htmlspecialchars($mobile ?? ''); ?>" placeholder="10-digit mobile">
        </div>

        <div class="form-group" style="padding-top:8px;">
          <label class="form-label">Member Since</label>
          <input type="text" class="form-input" value="<?= $created_at ? date('F d, Y', strtotime($created_at)) : 'N/A'; ?>" disabled>
        </div>

        <div style="display:flex;gap:12px;margin-top:24px;">
          <button type="submit" class="btn btn-primary btn-lg" style="flex:1;"><i class="fas fa-save"></i> Save Changes</button>
          <a href="profile.php" class="btn btn-secondary btn-lg" style="color: #FEE2E2;">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</section>

<!-- <a href="#" id="back-to-top"><i class="fas fa-arrow-up"></i></a> -->
<?php include "../includes/footer.php"; ?>
<script>
document.getElementById('profileImageInput').addEventListener('change', function(e) {
  const file = e.target.files[0];
  if(file) {
    const reader = new FileReader();
    reader.onload = function(ev) {
      const preview = document.getElementById('avatarPreview');
      const initial = document.getElementById('previewInitial');
      if(initial) initial.style.display = 'none';
      let img = document.getElementById('previewImg');
      if(!img) { img = document.createElement('img'); img.id='previewImg'; preview.appendChild(img); }
      img.src = ev.target.result;
      img.style.display = 'block';
    };
    reader.readAsDataURL(file);
  }
});
const scrollBtn = document.getElementById("back-to-top");
window.addEventListener('scroll',()=>{scrollBtn.classList.toggle('show',window.scrollY>300);});
scrollBtn.addEventListener("click",function(e){e.preventDefault();window.scrollTo({top:0,behavior:'smooth'});});
</script>
</body>
</html>
