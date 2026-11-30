<?php
$pageTitle = 'Writer Management';
include("../includes/admin_header.php");
include_once("../includes/email_helper.php");

// Handle approve/reject
if (isset($_GET['action']) && isset($_GET['id'])) {
    $wid = intval($_GET['id']);
    $action = $_GET['action'];
    if ($action === 'approve' || $action === 'reject') {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        $upd = $conn->prepare("UPDATE writer_applications SET status=? WHERE id=?");
        $upd->bind_param("si", $status, $wid);
        $upd->execute();
        $upd->close();

        $ws = $conn->prepare("SELECT full_name, email FROM writer_applications WHERE id=?");
        $ws->bind_param("i", $wid); $ws->execute();
        $ws->bind_result($wName, $wEmail); $ws->fetch(); $ws->close();

        if ($action === 'approve') {
            $emailBody = emailWriterApproved($wName);
            sendAndLog($conn, null, $wid, $wEmail, 'Writer Application Approved — Readify', $emailBody,
                'success', 'Application Approved! 🎉', 'Your writer application has been approved. You can now login and start publishing books!', '/writer/login.php');
            notifySubscribers($conn, 'info', '✍️ New Writer Joined!', $wName . ' has joined Readify as a writer! Stay tuned for their upcoming books.', null, 'writer');
        } else {
            $emailBody = emailWriterRejected($wName);
            sendAndLog($conn, null, $wid, $wEmail, 'Writer Application Update — Readify', $emailBody,
                'warning', 'Application Not Approved', 'Your writer application was not approved at this time. You may apply again with updated details.');
        }

        echo "<script>window.location='manage_writer.php';</script>";
        exit;
    }
}

// Handle block/unblock via AJAX
if (isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'toggle_block') {
    header('Content-Type: application/json');
    $wid = intval($_POST['writer_id'] ?? 0);
    $blocked = intval($_POST['is_blocked'] ?? 0);
    $stmt = $conn->prepare("UPDATE writer_applications SET is_blocked=? WHERE id=?");
    $stmt->bind_param("ii", $blocked, $wid); $stmt->execute(); $stmt->close();
    echo json_encode(['status' => 'ok', 'is_blocked' => $blocked]);
    exit;
}

// Handle commission rate update via AJAX
if (isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'update_commission') {
    header('Content-Type: application/json');
    $wid = intval($_POST['writer_id'] ?? 0);
    $rate = floatval($_POST['commission_rate'] ?? 80);
    if ($rate < 0) $rate = 0;
    if ($rate > 100) $rate = 100;
    $stmt = $conn->prepare("UPDATE writer_applications SET commission_rate=? WHERE id=?");
    $stmt->bind_param("di", $rate, $wid); $stmt->execute(); $stmt->close();
    echo json_encode(['status' => 'ok', 'commission_rate' => $rate]);
    exit;
}

// Fetch applications
$pending = []; $approved = []; $rejected = [];
$all = mysqli_query($conn, "SELECT wa.*, 
    COALESCE((SELECT COUNT(*) FROM books WHERE writer_id=wa.id AND status != 'deleted'),0) as published_books,
    COALESCE((SELECT SUM(purchase_count) FROM books WHERE writer_id=wa.id),0) as total_sold,
    COALESCE((SELECT SUM(amount) FROM writer_wallet WHERE writer_id=wa.id),0) as wallet_total
    FROM writer_applications wa WHERE application_step >= 3 ORDER BY created_at DESC");
if($all) {
  while($w = mysqli_fetch_assoc($all)) {
    if($w['status']==='pending') $pending[] = $w;
    elseif($w['status']==='approved') $approved[] = $w;
    else $rejected[] = $w;
  }
}
$tab = $_GET['tab'] ?? 'pending';
?>
<style>
  .tabs { display:flex; gap:4px; margin-bottom:24px; background:var(--gray-50); border-radius:var(--radius-md); padding:4px; width:fit-content; }
  .tabs a { padding:8px 20px; border-radius:var(--radius-sm); font-size:0.85rem; font-weight:600; color:var(--text-secondary); text-decoration:none; transition:all 0.2s; }
  .tabs a.active { background:var(--bg-card); color:var(--primary); box-shadow:var(--shadow-sm); }
  .tabs a .count { background:var(--danger); color:#fff; font-size:0.68rem; padding:2px 6px; border-radius:var(--radius-full); margin-left:4px; }

  .writer-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:20px; margin-bottom:16px; }
  .writer-card-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:12px; }
  .writer-info { display:flex; align-items:center; gap:16px; flex:1; }
  .writer-avatar { width:48px; height:48px; border-radius:50%; background:var(--primary-100); display:flex; align-items:center; justify-content:center; color:var(--primary); font-weight:700; font-size:1.1rem; overflow:hidden; flex-shrink:0; }
  .writer-avatar img { width:100%; height:100%; object-fit:cover; }
  .writer-details h4 { font-size:0.95rem; margin-bottom:2px; }
  .writer-details p { font-size:0.82rem; color:var(--text-muted); }
  .writer-actions { display:flex; gap:8px; }
  .action-btn { padding:8px 16px; border-radius:var(--radius-md); font-size:0.82rem; font-weight:600; border:none; cursor:pointer; transition:all 0.2s; font-family:var(--font-sans); display:inline-flex; align-items:center; gap:6px; text-decoration:none; }
  .action-btn.approve { background:#D1FAE5; color:#059669; } .action-btn.approve:hover { background:#059669; color:#fff; }
  .action-btn.reject { background:#FEE2E2; color:#DC2626; } .action-btn.reject:hover { background:#DC2626; color:#fff; }

  .detail-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px, 1fr)); gap:12px; padding:12px 0; border-top:1px solid var(--border-color); }
  .detail-item .d-label { font-size:0.72rem; font-weight:600; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:2px; }
  .detail-item .d-value { font-size:0.85rem; color:var(--text-primary); word-break:break-word; }
  .detail-item .d-value.bio { max-height:60px; overflow:hidden; text-overflow:ellipsis; }

  .empty-state { text-align:center; padding:48px; color:var(--text-muted); }

  /* List view table for approved writers (#8) */
  .content-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); overflow:hidden; }
  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:12px 16px; font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); background:var(--gray-50); }
  tbody td { padding:12px 16px; font-size:0.85rem; border-bottom:1px solid var(--border-color); }
  tbody tr:hover { background:var(--gray-50); }

  .commission-input { width:70px; padding:6px 8px; border:1.5px solid var(--border-color); border-radius:var(--radius-sm); font-size:0.82rem; text-align:center; font-family:var(--font-sans); background:var(--bg-secondary); color:var(--text-primary); outline:none; }
  .commission-input:focus { border-color:var(--primary); box-shadow:0 0 0 2px rgba(37,99,235,0.1); }

  .toggle-switch { position:relative; display:inline-block; width:40px; height:22px; cursor:pointer; }
  .toggle-switch input { opacity:0; width:0; height:0; }
  .toggle-slider { position:absolute; cursor:pointer; top:0; left:0; right:0; bottom:0; background:#CBD5E1; border-radius:12px; transition:0.3s; }
  .toggle-slider::before { content:''; position:absolute; height:16px; width:16px; left:3px; bottom:3px; background:#fff; border-radius:50%; transition:0.3s; }
  .toggle-switch input:checked + .toggle-slider { background:#EF4444; }
  .toggle-switch input:checked + .toggle-slider::before { transform:translateX(18px); }
</style>

<?php if($tab !== 'chat'): ?>
<div class="tabs">
  <a href="?tab=pending" class="<?= $tab==='pending'?'active':''; ?>">Pending <?php if(count($pending)>0): ?><span class="count"><?= count($pending); ?></span><?php endif; ?></a>
  <a href="?tab=approved" class="<?= $tab==='approved'?'active':''; ?>">Approved (<?= count($approved); ?>)</a>
  <a href="?tab=rejected" class="<?= $tab==='rejected'?'active':''; ?>">Rejected (<?= count($rejected); ?>)</a>
</div>
<?php endif; ?>

<?php if($tab === 'approved'): ?>
  <!-- List/Table View for Approved Writers (#8) -->
  <div class="content-card">
    <table>
      <thead>
        <tr>
          <th>Writer</th>
          <th>Commission (%)</th>
          <th>Joined</th>
          <th>Books</th>
          <!-- <th>Total Sold</th> -->
          <th>Revenue</th>
          <th>Blocked</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($approved as $w): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:12px;">
              <div class="writer-avatar">
                <?php if(!empty($w['profile_image'])): ?><img src="../uploads/profiles/<?= htmlspecialchars($w['profile_image']); ?>"><?php else: ?><?= strtoupper(substr($w['full_name'],0,1)); ?><?php endif; ?>
              </div>
              <div>
                <div style="font-weight:600;font-size:0.88rem;"><?= htmlspecialchars($w['full_name']); ?> <?php if(!empty($w['pen_name'])): ?><span style="color:var(--text-muted);font-weight:400;font-size:0.78rem;">(<?= htmlspecialchars($w['pen_name']); ?>)</span><?php endif; ?></div>
                <div style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($w['email']); ?></div>
              </div>
            </div>
          </td>
          <td>
            <div style="display:flex;align-items:center;gap:4px;">
              <input type="number" class="commission-input" value="<?= number_format($w['commission_rate'] ?? 80, 0); ?>" min="0" max="100" data-writer-id="<?= $w['id']; ?>" onchange="updateCommission(this)">
              <span style="font-size:0.75rem;color:var(--text-muted);">%</span>
            </div>
          </td>
          <td style="font-size:0.82rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($w['created_at'])); ?></td>
          <td><strong><?= intval($w['published_books']); ?></strong></td>
          <td><strong><?= number_format($w['total_sold']); ?></strong></td>
          <td style="font-weight:700;color:#059669;">₹<?= number_format($w['wallet_total'] ?? 0, 0); ?></td>
          <td>
            <label class="toggle-switch" title="<?= ($w['is_blocked'] ?? 0) ? 'Blocked — click to unblock' : 'Active — click to block'; ?>">
              <input type="checkbox" <?= ($w['is_blocked'] ?? 0) ? 'checked' : ''; ?> data-writer-id="<?= $w['id']; ?>" onchange="toggleBlock(this)">
              <span class="toggle-slider"></span>
            </label>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($approved)): ?><tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-muted);">No approved writers</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

<?php elseif($tab === 'pending' || $tab === 'rejected'): ?>
  <!-- Card View for Pending/Rejected -->
  <?php
  $list = $tab==='pending' ? $pending : $rejected;
  if(empty($list)):
  ?>
  <div class="empty-state"><i class="fas fa-pen-nib" style="font-size:2rem;margin-bottom:12px;display:block;"></i><p>No <?= $tab; ?> writer applications</p></div>
  <?php else: foreach($list as $w): ?>
  <div class="writer-card">
    <div class="writer-card-header">
      <div class="writer-info">
        <div class="writer-avatar">
          <?php if(!empty($w['profile_image'])): ?><img src="../uploads/profiles/<?= htmlspecialchars($w['profile_image']); ?>"><?php else: ?><?= strtoupper(substr($w['full_name'],0,1)); ?><?php endif; ?>
        </div>
        <div class="writer-details">
          <h4><?= htmlspecialchars($w['full_name']); ?> <?php if(!empty($w['pen_name'])): ?><span style="color:var(--text-muted);font-weight:400;font-size:0.82rem;">(<?= htmlspecialchars($w['pen_name']); ?>)</span><?php endif; ?></h4>
          <p><?= htmlspecialchars($w['email']); ?></p>
        </div>
      </div>
      <div class="writer-actions">
        <?php if($w['status']==='pending'): ?>
          <a href="?action=approve&id=<?= $w['id']; ?>" class="action-btn approve" onclick="return confirm('Approve this writer?');"><i class="fas fa-check"></i> Approve</a>
          <a href="?action=reject&id=<?= $w['id']; ?>" class="action-btn reject" onclick="return confirm('Reject this writer?');"><i class="fas fa-times"></i> Reject</a>
          <button onclick="sendSuggestion(<?= $w['id']; ?>)" class="action-btn" style="background:#EFF6FF;color:#2563EB;" title="Open pre-approval chat"><i class="fas fa-comments"></i> Suggestion</button>
        <?php else: ?>
          <span class="badge <?= $w['status']==='approved'?'badge-success':'badge-danger'; ?>"><?= ucfirst($w['status']); ?></span>
        <?php endif; ?>
      </div>
    </div>
    <div class="detail-grid">
      <div class="detail-item"><div class="d-label">Pen Name</div><div class="d-value"><?= htmlspecialchars($w['pen_name'] ?? 'N/A'); ?></div></div>
      <div class="detail-item"><div class="d-label">Phone</div><div class="d-value"><?= htmlspecialchars($w['phone'] ?? $w['mobile'] ?? 'N/A'); ?></div></div>
      <div class="detail-item"><div class="d-label">Address</div><div class="d-value"><?= htmlspecialchars($w['address'] ?? 'N/A'); ?></div></div>
      <div class="detail-item"><div class="d-label">UPI ID</div><div class="d-value"><?= htmlspecialchars($w['upi_id'] ?? 'N/A'); ?></div></div>
      <div class="detail-item"><div class="d-label">Experience</div><div class="d-value"><?= htmlspecialchars($w['experience'] ?? 'N/A'); ?></div></div>
      <div class="detail-item"><div class="d-label">Applied On</div><div class="d-value"><?= date('M d, Y g:i A', strtotime($w['created_at'])); ?></div></div>
      <?php if(!empty($w['bio'])): ?>
      <div class="detail-item" style="grid-column:1/-1;"><div class="d-label">Bio</div><div class="d-value bio"><?= htmlspecialchars($w['bio']); ?></div></div>
      <?php endif; ?>
      <?php if(!empty($w['book_description'])): ?>
      <div class="detail-item" style="grid-column:1/-1;"><div class="d-label">Book Description</div><div class="d-value bio"><?= htmlspecialchars($w['book_description']); ?></div></div>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; endif; ?>
<?php elseif($tab === 'chat'): ?>
<!-- ==================== ADMIN CHAT UI ==================== -->
<style>
.admin-topbar { display:none !important; }
.admin-content { padding:0 !important; }
.chat-layout { display:flex; height:100vh; background:var(--bg-card); border-radius:0; border:none; overflow:hidden; }
.chat-sidebar { width:320px; border-right:1px solid var(--border-color); display:flex; flex-direction:column; background:var(--bg-card); flex-shrink:0; }
.chat-sidebar-header { padding:16px; border-bottom:1px solid var(--border-color); }
.chat-sidebar-header h3 { font-size:1rem; font-weight:700; margin-bottom:10px; }
.chat-search { width:100%; padding:10px 14px; border:1.5px solid var(--border-color); border-radius:var(--radius-full); font-size:0.85rem; font-family:var(--font-sans); outline:none; background:var(--bg-secondary); color:var(--text-primary); transition:border-color 0.2s; }
.chat-search:focus { border-color:var(--primary); }
.chat-contact-list { flex:1; overflow-y:auto; }
.chat-contact { display:flex; align-items:center; gap:12px; padding:14px 16px; cursor:pointer; transition:background 0.15s; border-bottom:1px solid var(--border-color); position:relative; }
.chat-contact:hover { background:var(--gray-50); }
.chat-contact.active { background:var(--primary-100); border-right:3px solid var(--primary); }
.chat-contact-av { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#818CF8,#6366F1); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:0.9rem; flex-shrink:0; position:relative; overflow:hidden; }
.chat-contact-av img { width:100%; height:100%; object-fit:cover; }
.chat-contact-av .online-dot { position:absolute; bottom:0; right:0; width:10px; height:10px; background:#10B981; border-radius:50%; border:2px solid var(--bg-card); }
.chat-contact-info { flex:1; min-width:0; }
.chat-contact-name { font-weight:600; font-size:0.88rem; color:var(--text-primary); display:flex; align-items:center; gap:6px; }
.chat-contact-name .status-dot { width:6px; height:6px; border-radius:50%; flex-shrink:0; }
.chat-contact-name .status-dot.pending { background:#F59E0B; }
.chat-contact-name .status-dot.approved { background:#10B981; }
.chat-contact-preview { font-size:0.78rem; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px; }
.chat-contact-meta { display:flex; flex-direction:column; align-items:flex-end; gap:4px; flex-shrink:0; }
.chat-contact-time { font-size:0.68rem; color:var(--text-muted); }
.chat-unread-badge { background:var(--primary); color:#fff; font-size:0.65rem; font-weight:700; min-width:18px; height:18px; border-radius:50%; display:flex; align-items:center; justify-content:center; padding:0 4px; }

.chat-main { flex:1; display:flex; flex-direction:column; background:#FAFBFC; }
.chat-main-header { padding:14px 20px; border-bottom:1px solid var(--border-color); display:flex; align-items:center; justify-content:space-between; background:var(--bg-card); }
.chat-main-header .chat-user-info { display:flex; align-items:center; gap:12px; }
.chat-main-header .chat-hdr-av { width:38px; height:38px; border-radius:50%; background:linear-gradient(135deg,#818CF8,#6366F1); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:0.85rem; }
.chat-main-header h4 { font-size:0.95rem; font-weight:600; }
.chat-main-header .online-text { font-size:0.72rem; color:#10B981; }
.chat-main-header .offline-text { font-size:0.72rem; color:var(--text-muted); }
.chat-header-actions { display:flex; gap:8px; }
.chat-header-actions button { background:none; border:none; cursor:pointer; color:var(--text-muted); font-size:0.95rem; padding:6px 8px; border-radius:var(--radius-sm); transition:all 0.2s; }
.chat-header-actions button:hover { background:var(--gray-100); color:var(--text-primary); }

.chat-messages { flex:1; overflow-y:auto; padding:20px; display:flex; flex-direction:column; gap:8px; }
.chat-msg { max-width:70%; padding:10px 16px; border-radius:16px; font-size:0.88rem; line-height:1.5; animation:fadeIn 0.15s ease; position:relative; }
.chat-msg.sent { align-self:flex-end; background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff; border-bottom-right-radius:4px; }
.chat-msg.received { align-self:flex-start; background:#fff; color:var(--text-primary); border:1px solid var(--border-color); border-bottom-left-radius:4px; }
.chat-msg .msg-time { font-size:0.65rem; opacity:0.7; margin-top:4px; display:flex; align-items:center; gap:4px; }
.chat-msg.sent .msg-time { justify-content:flex-end; }
.chat-date-divider { text-align:center; font-size:0.72rem; color:var(--text-muted); padding:8px; }
.chat-date-divider span { background:var(--gray-100); padding:4px 12px; border-radius:var(--radius-full); }

.chat-input-bar { padding:14px 20px; border-top:1px solid var(--border-color); display:flex; gap:12px; align-items:center; background:var(--bg-card); }
.chat-input-bar input { flex:1; padding:12px 18px; border:1.5px solid var(--border-color); border-radius:24px; font-size:0.9rem; font-family:var(--font-sans); outline:none; background:var(--bg-secondary); color:var(--text-primary); transition:border-color 0.2s; }
.chat-input-bar input:focus { border-color:var(--primary); }
.chat-send-btn { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff; border:none; cursor:pointer; font-size:1rem; display:flex; align-items:center; justify-content:center; transition:all 0.2s; flex-shrink:0; }
.chat-send-btn:hover { transform:scale(1.06); box-shadow:0 4px 12px rgba(37,99,235,0.3); }

.chat-empty { flex:1; display:flex; align-items:center; justify-content:center; flex-direction:column; gap:12px; color:var(--text-muted); }
.chat-empty i { font-size:3rem; opacity:0.3; }
.chat-empty p { font-size:0.9rem; }

@media(max-width:768px) { .chat-sidebar { width:100%; } .chat-main { display:none; } }
</style>

<div class="chat-layout" id="adminChatLayout">
  <!-- Sidebar -->
  <div class="chat-sidebar">
    <div class="chat-sidebar-header">
      <h3><i class="fas fa-comments" style="color:var(--primary);margin-right:6px;"></i> Messages</h3>
      <input type="text" class="chat-search" id="chatSearchInput" placeholder="Search writers..." oninput="searchChatContacts(this.value)">
    </div>
    <div class="chat-contact-list" id="chatContactList">
      <div style="text-align:center;padding:32px;color:var(--text-muted);font-size:0.85rem;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>
    </div>
  </div>
  <!-- Main Chat Area -->
  <div class="chat-main" id="chatMainArea">
    <div class="chat-empty">
      <i class="fas fa-comments"></i>
      <p>Select a writer to start chatting</p>
    </div>
  </div>
</div>

<script>
// ===== ADMIN CHAT SYSTEM =====
let activeContactId = null;
let activeContactRole = 'writer';
let lastChatMsgId = 0;
let chatPollInterval = null;
let statusPollInterval = null;

function loadContacts() {
  fetch('../includes/ajax_chat.php?action=get_contacts&caller=admin')
    .then(r=>r.json()).then(d=>{
      if(d.status==='success') renderContacts(d.contacts);
    });
}

function renderContacts(contacts) {
  const list = document.getElementById('chatContactList');
  if(contacts.length === 0) {
    list.innerHTML = '<div style="text-align:center;padding:32px;color:var(--text-muted);font-size:0.85rem;">No conversations yet</div>';
    return;
  }
  list.innerHTML = contacts.map(c => {
    const initial = (c.full_name||'?').charAt(0).toUpperCase();
    const statusDot = c.status === 'pending' ? 'pending' : 'approved';
    const imgHTML = c.profile_image ? `<img src="../uploads/profiles/${esc(c.profile_image)}">` : initial;
    const onlineDot = c.online ? '<div class="online-dot"></div>' : '';
    const unread = parseInt(c.unread_count) > 0 ? `<div class="chat-unread-badge">${c.unread_count}</div>` : '';
    const preview = c.last_message ? esc(c.last_message.substring(0,35)) + (c.last_message.length > 35 ? '...' : '') : '<em style="opacity:0.5;">No messages</em>';
    return `<div class="chat-contact ${c.id == activeContactId ? 'active' : ''}" onclick="openChat(${c.id},'writer','${esc(c.full_name)}'${c.profile_image ? ',\'' + esc(c.profile_image) + '\'' : ',null'})">
      <div class="chat-contact-av">${imgHTML}${onlineDot}</div>
      <div class="chat-contact-info">
        <div class="chat-contact-name">${esc(c.full_name)} <span class="status-dot ${statusDot}"></span></div>
        <div class="chat-contact-preview">${preview}</div>
      </div>
      <div class="chat-contact-meta">
        <span class="chat-contact-time">${c.last_message_ago || ''}</span>
        ${unread}
      </div>
    </div>`;
  }).join('');
}

function searchChatContacts(q) {
  if(!q.trim()) { loadContacts(); return; }
  fetch('../includes/ajax_chat.php?action=search_writers&caller=admin&q=' + encodeURIComponent(q))
    .then(r=>r.json()).then(d=>{
      if(d.status==='success') {
        const list = document.getElementById('chatContactList');
        if(d.writers.length === 0) { list.innerHTML = '<div style="text-align:center;padding:20px;color:var(--text-muted);font-size:0.85rem;">No writers found</div>'; return; }
        list.innerHTML = d.writers.map(c => {
          const initial = (c.full_name||'?').charAt(0).toUpperCase();
          const imgHTML = c.profile_image ? `<img src="../uploads/profiles/${esc(c.profile_image)}">` : initial;
          const onlineDot = c.online ? '<div class="online-dot"></div>' : '';
          return `<div class="chat-contact" onclick="openChat(${c.id},'writer','${esc(c.full_name)}'${c.profile_image ? ',\'' + esc(c.profile_image) + '\'' : ',null'})">
            <div class="chat-contact-av">${imgHTML}${onlineDot}</div>
            <div class="chat-contact-info"><div class="chat-contact-name">${esc(c.full_name)}</div><div class="chat-contact-preview">${esc(c.email)}</div></div>
          </div>`;
        }).join('');
      }
    });
}

function openChat(contactId, contactRole, name, profileImg) {
  activeContactId = contactId;
  activeContactRole = contactRole;
  lastChatMsgId = 0;

  const initial = (name||'?').charAt(0).toUpperCase();
  const avHTML = profileImg ? `<img src="../uploads/profiles/${esc(profileImg)}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">` : initial;

  const mainArea = document.getElementById('chatMainArea');
  mainArea.innerHTML = `
    <div class="chat-main-header">
      <div class="chat-user-info">
        <div class="chat-hdr-av">${avHTML}</div>
        <div><h4>${esc(name)}</h4><div id="chatOnlineStatus" class="offline-text">Checking...</div></div>
      </div>
      <div class="chat-header-actions">
        <button title="Clear messages" onclick="clearChatMessages()"><i class="fas fa-broom"></i></button>
        <button title="Delete conversation" onclick="deleteChatConversation()"><i class="fas fa-trash"></i></button>
      </div>
    </div>
    <div class="chat-messages" id="chatMessagesArea">
      <div style="text-align:center;padding:20px;color:var(--text-muted);"><i class="fas fa-spinner fa-spin"></i></div>
    </div>
    <div class="chat-input-bar">
      <input type="text" id="chatMsgInput" placeholder="Type a message..." onkeydown="if(event.key==='Enter')adminSendMessage()">
      <button class="chat-send-btn" onclick="adminSendMessage()" title="Send"><i class="fas fa-paper-plane"></i></button>
    </div>`;

  // Mark active in sidebar
  document.querySelectorAll('.chat-contact').forEach(el => el.classList.remove('active'));
  event.target.closest('.chat-contact')?.classList.add('active');

  // Load history
  fetch(`../includes/ajax_chat.php?action=fetch_old_messages&contact_id=${contactId}&contact_role=${contactRole}&caller=admin`)
    .then(r=>r.json()).then(d=>{
      const area = document.getElementById('chatMessagesArea');
      area.innerHTML = '';
      if(d.status==='success' && d.messages.length > 0) {
        d.messages.forEach(m => appendChatMsg(m));
        area.scrollTop = area.scrollHeight;
      } else {
        area.innerHTML = '<div style="text-align:center;padding:40px;color:var(--text-muted);font-size:0.85rem;"><i class="fas fa-comments" style="font-size:2rem;display:block;margin-bottom:8px;opacity:0.3;"></i>Start a conversation</div>';
      }
    });

  // Mark as seen
  const seenFd = new FormData();
  seenFd.append('action','mark_seen');
  seenFd.append('contact_id', contactId);
  seenFd.append('contact_role', contactRole);
  seenFd.append('caller','admin');
  fetch('../includes/ajax_chat.php', {method:'POST', body:seenFd});

  // Start polling
  if(chatPollInterval) clearInterval(chatPollInterval);
  if(statusPollInterval) clearInterval(statusPollInterval);
  chatPollInterval = setInterval(pollNewChatMessages, 5000);
  statusPollInterval = setInterval(checkContactOnline, 3000);
  checkContactOnline();
}

function appendChatMsg(m) {
  const area = document.getElementById('chatMessagesArea');
  if(!area) return;
  // Remove empty state
  const empty = area.querySelector('[style*="text-align:center"]');
  if(empty && empty.textContent.includes('Start')) empty.remove();

  const div = document.createElement('div');
  div.className = 'chat-msg ' + (m.is_mine ? 'sent' : 'received');
  const seenIcon = m.is_mine ? (m.is_seen == 1 ? ' <i class="fas fa-check-double" style="font-size:0.6rem;"></i>' : ' <i class="fas fa-check" style="font-size:0.6rem;"></i>') : '';
  div.innerHTML = esc(m.message) + `<div class="msg-time">${m.time}${seenIcon}</div>`;
  area.appendChild(div);
  if(m.id && m.id > lastChatMsgId) lastChatMsgId = m.id;
  area.scrollTop = area.scrollHeight;
}

function adminSendMessage() {
  if(!activeContactId) return;
  const input = document.getElementById('chatMsgInput');
  const msg = input.value.trim();
  if(!msg) return;
  input.value = '';

  const fd = new FormData();
  fd.append('action','send_message');
  fd.append('receiver_id', activeContactId);
  fd.append('receiver_role', activeContactRole);
  fd.append('message', msg);

  fd.append('caller','admin');
  fetch('../includes/ajax_chat.php', {method:'POST', body:fd})
    .then(r=>r.json()).then(d=>{
      if(d.status==='success') {
        d.message.is_mine = true;
        appendChatMsg(d.message);
        loadContacts(); // Refresh sidebar
      }
    });
}

function pollNewChatMessages() {
  if(!activeContactId) return;
  fetch(`../includes/ajax_chat.php?action=fetch_messages&contact_id=${activeContactId}&contact_role=${activeContactRole}&last_id=${lastChatMsgId}&caller=admin`)
    .then(r=>r.json()).then(d=>{
      if(d.status==='success' && d.messages.length > 0) {
        d.messages.forEach(m => {
          if(!m.is_mine) appendChatMsg(m);
          if(m.id > lastChatMsgId) lastChatMsgId = m.id;
        });
        // Mark as seen
        const fd = new FormData();
        fd.append('action','mark_seen');
        fd.append('contact_id', activeContactId);
        fd.append('contact_role', activeContactRole);
        fd.append('caller','admin');
        fetch('../includes/ajax_chat.php', {method:'POST', body:fd});
        loadContacts();
      }
    }).catch(()=>{});
}

function checkContactOnline() {
  if(!activeContactId) return;
  fetch(`../includes/ajax_chat.php?action=online_status&contact_id=${activeContactId}&contact_role=${activeContactRole}&caller=admin`)
    .then(r=>r.json()).then(d=>{
      const el = document.getElementById('chatOnlineStatus');
      if(el) {
        el.textContent = d.online ? 'Online' : 'Offline';
        el.className = d.online ? 'online-text' : 'offline-text';
      }
    }).catch(()=>{});
}

function clearChatMessages() {
  if(!activeContactId || !confirm('Clear all messages in this conversation?')) return;
  const fd = new FormData();
  fd.append('action','clear_messages');
  fd.append('contact_id', activeContactId);
  fd.append('contact_role', activeContactRole);
  fd.append('caller','admin');
  fetch('../includes/ajax_chat.php', {method:'POST', body:fd})
    .then(r=>r.json()).then(d=>{
      if(d.status==='success') {
        document.getElementById('chatMessagesArea').innerHTML = '<div style="text-align:center;padding:40px;color:var(--text-muted);font-size:0.85rem;">Messages cleared</div>';
        lastChatMsgId = 0;
        loadContacts();
      }
    });
}

function deleteChatConversation() {
  if(!activeContactId || !confirm('Delete this entire conversation?')) return;
  const fd = new FormData();
  fd.append('action','delete_chat');
  fd.append('contact_id', activeContactId);
  fd.append('contact_role', activeContactRole);
  fd.append('caller','admin');
  fetch('../includes/ajax_chat.php', {method:'POST', body:fd})
    .then(r=>r.json()).then(d=>{
      if(d.status==='success') {
        activeContactId = null;
        document.getElementById('chatMainArea').innerHTML = '<div class="chat-empty"><i class="fas fa-comments"></i><p>Select a writer to start chatting</p></div>';
        if(chatPollInterval) clearInterval(chatPollInterval);
        loadContacts();
      }
    });
}

function esc(s) { if(!s)return''; const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }

// Load contacts on page load
loadContacts();
setInterval(loadContacts, 5000); // Refresh sidebar every 5s
</script>

<?php endif; ?>

<script>
// Update commission rate via AJAX (#8)
function updateCommission(input) {
  const writerId = input.dataset.writerId;
  const rate = parseFloat(input.value);
  if (isNaN(rate) || rate < 0 || rate > 100) { alert('Commission must be 0-100'); input.value = 20; return; }

  const fd = new FormData();
  fd.append('ajax_action', 'update_commission');
  fd.append('writer_id', writerId);
  fd.append('commission_rate', rate);

  fetch('manage_writer.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if(data.status === 'ok') {
        input.style.borderColor = '#10B981';
        setTimeout(() => input.style.borderColor = '', 1500);
      }
    }).catch(() => alert('Failed to update'));
}

// Toggle block/unblock via AJAX (#20)
function toggleBlock(checkbox) {
  const writerId = checkbox.dataset.writerId;
  const isBlocked = checkbox.checked ? 1 : 0;

  const fd = new FormData();
  fd.append('ajax_action', 'toggle_block');
  fd.append('writer_id', writerId);
  fd.append('is_blocked', isBlocked);

  fetch('manage_writer.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if(data.status === 'ok') {
        checkbox.parentElement.title = isBlocked ? 'Blocked — click to unblock' : 'Active — click to block';
      }
    }).catch(() => alert('Failed to update'));
}

// Send suggestion / pre-approval chat token
function sendSuggestion(writerId) {
  if(!confirm('Send a chat invitation email to this writer for pre-approval discussion?')) return;
  const fd = new FormData();
  fd.append('action','create_suggestion_token');
  fd.append('writer_id', writerId);

  fd.append('caller','admin');
  fetch('../includes/ajax_chat.php', {method:'POST', body:fd})
    .then(r=>r.json()).then(d=>{
      if(d.status==='success') {
        alert('✅ Chat invitation sent! The writer will receive an email with a temporary chat link.\n\nLink: ' + d.link);
      } else {
        alert('Failed: ' + (d.message || 'Unknown error'));
      }
    }).catch(()=>alert('Failed to send'));
}
</script>

    </div></main></div>
</body></html>
