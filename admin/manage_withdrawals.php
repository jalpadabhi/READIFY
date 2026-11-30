<?php
$pageTitle = 'Withdrawals';
include("../includes/admin_header.php");
include_once("../includes/email_helper.php");

// Process withdrawal
if(isset($_POST['process_wd'])) {
  $wid = intval($_POST['wd_id']);
  $action = $_POST['wd_action'];
  $stmt = $conn->prepare("UPDATE withdraw_requests SET status=?, processed_at=CURRENT_TIMESTAMP WHERE id=?");
  $stmt->bind_param("si", $action, $wid); $stmt->execute(); $stmt->close();

  // Get withdrawal details for email
  $wq = $conn->prepare("SELECT w.*, wa.full_name, wa.email FROM withdraw_requests w LEFT JOIN writer_applications wa ON w.writer_id = wa.id WHERE w.id=?");
  $wq->bind_param("i", $wid); $wq->execute();
  $wd = $wq->get_result()->fetch_assoc(); $wq->close();

  if ($wd) {
      $writerId = $wd['writer_id'];

      if ($action === 'completed') {
          // Approved — wallet entries stay as Withdrawn
          if ($wd['email']) {
              $emailBody = emailWithdrawalApproved($wd['full_name'], $wd['amount']);
              sendAndLog($conn, null, $writerId, $wd['email'], 'Withdrawal Approved — Readify', $emailBody,
                  'success', '💰 Withdrawal Approved', 'Your withdrawal request for ₹' . number_format($wd['amount'],0) . ' has been approved and processed.');
          }

          // Admin gets confirmation notification
          addNotification($conn, null, null, 'success', '✅ Withdrawal Processed',
              'Withdrawal #' . $wid . ' for ₹' . number_format($wd['amount'],0) . ' to ' . ($wd['full_name'] ?? 'Writer') . ' has been processed.');

      } elseif ($action === 'rejected') {
          // Rejected — restore wallet entries back to Available
          $restoreAmount = $wd['amount'];
          $walletEntries = $conn->query("SELECT id, amount FROM writer_wallet WHERE writer_id=$writerId AND status='Withdrawn' ORDER BY created_at DESC");
          while ($entry = $walletEntries->fetch_assoc()) {
              if ($restoreAmount <= 0) break;
              $conn->query("UPDATE writer_wallet SET status='Available' WHERE id=" . $entry['id']);
              $restoreAmount -= $entry['amount'];
          }

          if ($wd['email']) {
              $emailBody = emailWithdrawalRejected($wd['full_name'], $wd['amount']);
              sendAndLog($conn, null, $writerId, $wd['email'], 'Withdrawal Update — Readify', $emailBody,
                  'warning', '❌ Withdrawal Rejected', 'Your withdrawal request for ₹' . number_format($wd['amount'],0) . ' has been rejected. The amount has been restored to your wallet.');
          }
      }
  }

  echo "<script>window.location='manage_withdrawals.php';</script>"; exit;
}

$withdrawals = [];
$wq = mysqli_query($conn, "SELECT w.*, wa.full_name, wa.email FROM withdraw_requests w LEFT JOIN writer_applications wa ON w.writer_id = wa.id ORDER BY w.created_at DESC");
if($wq) while($w = mysqli_fetch_assoc($wq)) $withdrawals[] = $w;

// Count pending
$pendingCount = 0;
foreach($withdrawals as $w) { if($w['status'] === 'pending') $pendingCount++; }
?>
<style>
  .content-card { background:#fff; border:1px solid #E2E8F0; border-radius:16px; overflow:hidden; }
  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:12px 18px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:#94A3B8; background:#F8FAFC; }
  tbody td { padding:14px 18px; font-size:0.85rem; border-bottom:1px solid #F1F5F9; vertical-align:middle; }
  tbody tr:hover { background:#F8FAFC; }
  .action-btn { padding:6px 14px; border-radius:8px; font-size:0.78rem; font-weight:600; border:none; cursor:pointer; transition:all 0.2s; font-family:inherit; }
  .action-btn.approve { background:#D1FAE5; color:#059669; } .action-btn.approve:hover { background:#059669; color:#fff; }
  .action-btn.reject { background:#FEE2E2; color:#DC2626; } .action-btn.reject:hover { background:#DC2626; color:#fff; }
  .detail-pill { display:inline-flex; align-items:center; gap:4px; padding:4px 10px; background:#F1F5F9; border-radius:6px; font-size:0.75rem; color:#475569; }
</style>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
  <h3><?= count($withdrawals); ?> Withdrawal Requests <?php if($pendingCount > 0): ?><span class="badge badge-warning" style="margin-left:8px;"><?= $pendingCount; ?> Pending</span><?php endif; ?></h3>
</div>

<div class="content-card">
  <table>
    <thead><tr><th>ID</th><th>Writer</th><th>Amount</th><th>Method</th><th>Details</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($withdrawals as $w): ?>
      <tr>
        <td style="font-weight:700;color:#94A3B8;">#<?= $w['id']; ?></td>
        <td><strong><?= htmlspecialchars($w['full_name'] ?? 'N/A'); ?></strong><br><span style="font-size:0.72rem;color:#94A3B8;"><?= htmlspecialchars($w['email'] ?? ''); ?></span></td>
        <td style="font-weight:700;font-size:1rem;">₹<?= number_format($w['amount'],0); ?></td>
        <td><span class="badge badge-info"><?= strtoupper($w['payment_method'] ?? 'UPI'); ?></span></td>
        <td>
          <?php if(($w['payment_method'] ?? 'upi') === 'upi'): ?>
            <div class="detail-pill"><i class="fas fa-mobile-alt"></i> <?= htmlspecialchars($w['upi_id'] ?? '—'); ?></div>
          <?php else: ?>
            <div class="detail-pill"><i class="fas fa-university"></i> <?= htmlspecialchars($w['bank_name'] ?? ''); ?></div>
            <div class="detail-pill" style="margin-top:4px;"><i class="fas fa-hashtag"></i> <?= htmlspecialchars($w['bank_account'] ?? ''); ?></div>
            <?php if(!empty($w['bank_ifsc'])): ?>
              <div class="detail-pill" style="margin-top:4px;">IFSC: <?= htmlspecialchars($w['bank_ifsc']); ?></div>
            <?php endif; ?>
          <?php endif; ?>
        </td>
        <td><span class="badge <?= $w['status']==='completed'?'badge-success':($w['status']==='rejected'?'badge-danger':'badge-warning'); ?>"><?= ucfirst($w['status']); ?></span></td>
        <td style="font-size:0.78rem;color:#94A3B8;"><?= date('M d, Y', strtotime($w['created_at'])); ?></td>
        <td>
          <?php if($w['status']==='pending'): ?>
          <form method="POST" style="display:flex;gap:4px;">
            <input type="hidden" name="wd_id" value="<?= $w['id']; ?>">
            <button type="submit" name="process_wd" class="action-btn approve" onclick="this.form.querySelector('[name=wd_action]').value='completed';"><i class="fas fa-check"></i> Approve</button>
            <input type="hidden" name="wd_action" value="completed">
            <button type="button" class="action-btn reject" onclick="this.closest('form').querySelector('[name=wd_action]').value='rejected'; this.closest('form').submit();"><i class="fas fa-times"></i> Reject</button>
          </form>
          <?php else: ?>
          <span style="font-size:0.78rem;color:#94A3B8;"><?= $w['processed_at'] ? date('M d', strtotime($w['processed_at'])) : '—'; ?></span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($withdrawals)): ?><tr><td colspan="8" style="text-align:center;padding:32px;color:#94A3B8;">No withdrawal requests</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

    </div></main></div>
</body></html>
