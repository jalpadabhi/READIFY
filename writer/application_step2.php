<?php
ob_start();

session_start();
include("../includes/db.php");

// Must have writer app session from Stage 1
if (!isset($_SESSION['writer_app_id'])) {
  header("Location: register.php");
  exit;
}

$app_id = $_SESSION['writer_app_id'];
$error = '';

// echo "APP ID: " . $app_id;

// Load existing data
$existing = [];
$stmt = $conn->prepare("SELECT * FROM writer_applications WHERE id=?");
$stmt->bind_param("i", $app_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
  $existing = $result->fetch_assoc();
}
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $pen_name = trim($_POST['pen_name'] ?? '');
  $bio = trim($_POST['bio'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $address = trim($_POST['address'] ?? '');
  $country = trim($_POST['country'] ?? '');
  $zone_code = trim($_POST['zone_code'] ?? '');
  $city = trim($_POST['city'] ?? '');
  $upi_id = trim($_POST['upi_id'] ?? '');
  $experience = trim($_POST['experience'] ?? '');

  // Validation
  if (empty($pen_name))
    $error = "Pen name is required";
  elseif (empty($bio))
    $error = "Bio is required";
  elseif (empty($country))
    $error = "Country is required";
  elseif (empty($zone_code))
    $error = "Zone code is required";
  elseif (empty($city))
    $error = "City is required";

  if (empty($error)) {

    // Handle profile photo upload
    $profile_image = $existing['profile_image'] ?? '';
    if (!empty($_FILES['profile_photo']['name']) && $_FILES['profile_photo']['error'] === 0) {
      $ext = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
      if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        $filename = 'writer_profile_' . $app_id . '_' . time() . '.' . $ext;
        $uploadDir = '../uploads/profiles/';
        if (!is_dir($uploadDir))
          mkdir($uploadDir, 0777, true);
        move_uploaded_file($_FILES['profile_photo']['tmp_name'], $uploadDir . $filename);
        $profile_image = $filename;
      }
    }

    $step = 2;
    $upd = $conn->prepare("UPDATE writer_applications SET pen_name=?, bio=?, phone=?, address=?, country=?, zone_code=?, city=?, upi_id=?, profile_image=?, experience=?, application_step=? WHERE id=?");
    $upd->bind_param("ssssssssssii", $pen_name, $bio, $phone, $address, $country, $zone_code, $city, $upi_id, $profile_image, $experience, $step, $app_id);

    if ($upd->execute()) {
      header("Location: application_step3.php");
      exit;
    }
    // if ($upd->execute()) {
    //   echo "<script>window.location.href='application_step3.php';</script>";
    //   exit;
    // }
    else {
      $error = "Failed to save. Please try again.";
    }
    $upd->close();
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Writer Application — Step 2</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  body { min-height:100vh; background:linear-gradient(135deg,#0F172A,#1E293B,#312E81); padding:24px 16px; display:flex; justify-content:center; }
  .step-container { max-width:800px; width:100%; margin:0 auto; }

  /* Progress Bar */
  .progress-wrap { display:flex; align-items:center; justify-content:center; gap:0; margin-bottom:32px; padding:24px; background:rgba(255,255,255,0.06); border-radius:var(--radius-xl); backdrop-filter:blur(10px); }
  .p-step { display:flex; align-items:center; gap:8px; }
  .p-step .circle { width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:0.85rem; font-weight:700; border:2px solid rgba(255,255,255,0.2); color:rgba(255,255,255,0.4); transition:all 0.3s; }
  .p-step.done .circle { background:#10B981; color:#fff; border-color:#10B981; }
  .p-step.active .circle { background:#7C3AED; color:#fff; border-color:#7C3AED; box-shadow:0 0 0 4px rgba(124,58,237,0.3); }
  .p-step .lbl { font-size:0.8rem; color:rgba(255,255,255,0.5); font-weight:500; }
  .p-step.done .lbl, .p-step.active .lbl { color:#fff; }
  .p-line { width:60px; height:2px; background:rgba(255,255,255,0.15); margin:0 8px; }
  .p-line.done { background:#10B981; }

  .form-card { background:var(--bg-card); border-radius:var(--radius-xl); padding:36px; box-shadow:0 25px 50px rgba(0,0,0,0.25); animation:fadeInUp 0.5s ease; }
  .form-card h2 { font-size:1.4rem; margin-bottom:4px; color:var(--text-primary); }
  .form-card .subtitle { color:var(--text-muted); font-size:0.85rem; margin-bottom:28px; }

  .section-title { font-size:0.92rem; font-weight:700; color:#7C3AED; margin:24px 0 12px; display:flex; align-items:center; gap:8px; padding-bottom:8px; border-bottom:1px solid var(--border-color); }
  .section-title:first-of-type { margin-top:0; }
  .section-title i { font-size:0.85rem; }

  .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
  .form-grid.full { grid-template-columns:1fr; }
  .field { margin-bottom:0; }
  .field label { display:block; font-size:0.82rem; font-weight:600; color:var(--text-primary); margin-bottom:4px; }
  .field label .req { color:#DC2626; }
  .field input, .field textarea, .field select { width:100%; padding:11px 16px; border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.88rem; font-family:var(--font-sans); color:var(--text-primary); background:var(--bg-secondary); outline:none; transition:all var(--transition-fast); }
  .field input:focus, .field textarea:focus { border-color:#7C3AED; box-shadow:0 0 0 3px rgba(124,58,237,0.08); }
  .field textarea { min-height:80px; resize:vertical; }
  .field input[type="file"] { padding:8px 12px; }
  .field .hint { font-size:0.75rem; color:var(--text-muted); margin-top:4px; }

  .btn-row { display:flex; gap:12px; margin-top:24px; }
  .btn-next { flex:1; padding:13px; background:#7C3AED; color:#fff; border:none; border-radius:var(--radius-md); font-size:0.95rem; font-weight:600; cursor:pointer; transition:all 0.2s; font-family:var(--font-sans); display:flex; align-items:center; justify-content:center; gap:8px; }
  .btn-next:hover { background:#6D28D9; transform:translateY(-1px); }
  .btn-back { padding:13px 24px; background:var(--bg-secondary); color:var(--text-primary); border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.95rem; font-weight:500; cursor:pointer; transition:all 0.2s; font-family:var(--font-sans); text-decoration:none; display:flex; align-items:center; gap:6px; }
  .btn-back:hover { border-color:#7C3AED; }

  .alert { padding:12px 16px; border-radius:var(--radius-md); font-size:0.82rem; font-weight:500; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
  .alert-error { background:#FEE2E2; color:#DC2626; }

  .auto-save-badge { position:fixed; bottom:24px; left:24px; background:#10B981; color:#fff; padding:8px 16px; border-radius:var(--radius-full); font-size:0.78rem; font-weight:600; display:none; align-items:center; gap:6px; z-index:999; box-shadow:0 4px 14px rgba(16,185,129,0.4); animation:fadeInUp 0.3s ease; }
  .auto-save-badge.show { display:flex; }

  @media (max-width:600px) { .form-grid { grid-template-columns:1fr; } .form-card { padding:24px; } }
</style>
</head>
<body>
<div class="step-container">
  <!-- Progress Bar -->
  <div class="progress-wrap">
    <div class="p-step done"><div class="circle"><i class="fas fa-check"></i></div><span class="lbl">Account</span></div>
    <div class="p-line done"></div>
    <div class="p-step active"><div class="circle">2</div><span class="lbl">Profile & Location</span></div>
    <div class="p-line"></div>
    <div class="p-step"><div class="circle">3</div><span class="lbl">Terms</span></div>
  </div>

  <div class="form-card">
    <h2><i class="fas fa-user-edit" style="color:#7C3AED;margin-right:8px;"></i>Step 2: Writer Profile & Location</h2>
    <p class="subtitle">Fill in your writer details and location information. Fields marked with * are required.</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error); ?></div>
    <?php
endif; ?>

    <form method="POST" enctype="multipart/form-data" id="step2Form" novalidate>
      <!-- Section 1: Basic Info -->
      <div class="section-title"><i class="fas fa-id-card"></i> Basic Information</div>
      <div class="form-grid">
        <div class="field">
          <label>Pen Name <span class="req">*</span></label>
          <input type="text" name="pen_name" id="pen_name" value="<?= htmlspecialchars($existing['pen_name'] ?? ''); ?>" placeholder="Your author pen name" required>
        </div>
        <div class="field">
          <label>Phone Number</label>
          <input type="tel" name="phone" id="phone" value="<?= htmlspecialchars($existing['phone'] ?? ''); ?>" placeholder="Your phone number">
        </div>
      </div>
      <div class="form-grid full" style="margin-top:16px;">
        <div class="field">
          <label>Bio <span class="req">*</span></label>
          <textarea name="bio" id="bio" placeholder="Tell us about yourself, your writing journey, and what inspires you..." required><?= htmlspecialchars($existing['bio'] ?? ''); ?></textarea>
        </div>
      </div>
      <div class="form-grid full" style="margin-top:16px;">
        <div class="field">
          <label>Address</label>
          <input type="text" name="address" id="address" value="<?= htmlspecialchars($existing['address'] ?? ''); ?>" placeholder="Your address (optional)">
        </div>
      </div>

      <!-- Section 2: Location Details -->
      <div class="section-title"><i class="fas fa-map-marker-alt"></i> Location Details</div>
      <div class="form-grid">
        <div class="field">
          <label>Country <span class="req">*</span></label>
          <select name="country" id="country" required>
            <option value="">Select Country</option>
            <?php
$countries = ['India', 'United States', 'United Kingdom', 'Canada', 'Australia', 'Germany', 'France', 'Japan', 'China', 'Brazil', 'South Africa', 'Russia', 'Italy', 'Spain', 'Mexico', 'South Korea', 'Indonesia', 'Turkey', 'Saudi Arabia', 'Argentina', 'Nigeria', 'Egypt', 'Pakistan', 'Bangladesh', 'Other'];
foreach ($countries as $c):
  $sel = (($existing['country'] ?? '') === $c) ? 'selected' : '';
?>
            <option value="<?= $c; ?>" <?= $sel; ?>><?= $c; ?></option>
            <?php
endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Zone Code <span class="req">*</span></label>
          <input type="text" name="zone_code" id="zone_code" value="<?= htmlspecialchars($existing['zone_code'] ?? ''); ?>" placeholder="e.g., IN-GJ, US-CA" required>
          <div class="hint">Your region/state code</div>
        </div>
      </div>
      <div class="form-grid full" style="margin-top:16px;">
        <div class="field">
          <label>City <span class="req">*</span></label>
          <input type="text" name="city" id="city" value="<?= htmlspecialchars($existing['city'] ?? ''); ?>" placeholder="e.g., Ahmedabad, New York" required>
        </div>
      </div>

      <!-- Section 3: Payment Info -->
      <div class="section-title"><i class="fas fa-credit-card"></i> Payment Information</div>
      <div class="form-grid full">
        <div class="field">
          <label>UPI ID</label>
          <input type="text" name="upi_id" id="upi_id" value="<?= htmlspecialchars($existing['upi_id'] ?? ''); ?>" placeholder="e.g., yourname@upi">
          <div class="hint">You can update this later from your dashboard</div>
        </div>
      </div>

      <!-- Section 4: Optional -->
      <div class="section-title"><i class="fas fa-star"></i> Optional Details</div>
      <div class="form-grid">
        <div class="field">
          <label>Profile Photo</label>
          <input type="file" name="profile_photo" accept="image/*">
          <?php if (!empty($existing['profile_image'])): ?>
            <div class="hint"><i class="fas fa-check-circle" style="color:#10B981;"></i> Photo already uploaded</div>
          <?php
endif; ?>
        </div>
        <div class="field">
          <label>Experience</label>
          <input type="text" name="experience" id="experience" value="<?= htmlspecialchars($existing['experience'] ?? ''); ?>" placeholder="e.g., 5 years in fiction writing">
        </div>
      </div>

      <div class="btn-row">
        <a href="register.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
        <button type="submit" class="btn-next"><i class="fas fa-arrow-right"></i> Continue to Step 3</button>
      </div>
    </form>
  </div>
</div>

<!-- Auto-save Badge -->
<div class="auto-save-badge" id="autoSaveBadge"><i class="fas fa-save"></i> Auto-saved</div>

<script>
// ===== AUTO-SAVE with localStorage =====
const STORAGE_KEY = 'writer_app_step2_<?= $app_id; ?>';
const textFields = ['pen_name', 'bio', 'phone', 'address', 'country', 'zone_code', 'city', 'upi_id', 'experience'];

// Restore saved data on load
document.addEventListener('DOMContentLoaded', () => {
  const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
  textFields.forEach(id => {
    const el = document.getElementById(id);
    if (el && saved[id] && !el.value) {
      el.value = saved[id];
    }
  });
});

// Save on input change
let saveTimeout;
document.getElementById('step2Form').addEventListener('input', (e) => {
  clearTimeout(saveTimeout);
  saveTimeout = setTimeout(() => {
    const data = {};
    textFields.forEach(id => {
      const el = document.getElementById(id);
      if (el) data[id] = el.value;
    });
    localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
    // Show badge
    const badge = document.getElementById('autoSaveBadge');
    badge.classList.add('show');
    setTimeout(() => badge.classList.remove('show'), 2000);
  }, 500);
});

// Clear auto-save on successful submission
document.getElementById('step2Form').addEventListener('submit', () => {
  localStorage.removeItem(STORAGE_KEY);
});
</script>
</body>
</html>
