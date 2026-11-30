<?php
$pageTitle = 'Payments';
include("../includes/admin_header.php");

// Update payment status (order payments only)
if(isset($_POST['update_pay'])) {
  $pid = intval($_POST['pay_id']);
  $status = $_POST['pay_status'];
  $conn->query("UPDATE payments SET status='$status' WHERE id=$pid");
  echo "<script>window.location='manage_payments.php';</script>"; exit;
}

// Fetch order payments
$payments = [];
$pq = mysqli_query($conn, "SELECT p.*, u.full_name, u.email, 'Order' as pay_type FROM payments p LEFT JOIN orders o ON p.order_id = o.id LEFT JOIN users u ON o.user_id = u.id ORDER BY p.created_at DESC");
if($pq) while($p = mysqli_fetch_assoc($pq)) $payments[] = $p;

// Fetch subscription payments
$subPayments = [];
$spq = mysqli_query($conn, "SELECT sp.*, u.full_name, u.email, 'Subscription' as pay_type FROM subscription_payments sp LEFT JOIN users u ON sp.user_id = u.id ORDER BY sp.created_at DESC");
if($spq) while($sp = mysqli_fetch_assoc($spq)) $subPayments[] = $sp;

// Merge and sort all payments by date
$allPayments = [];
foreach($payments as $p) {
  $allPayments[] = [
    'id' => $p['id'],
    'full_name' => $p['full_name'] ?? 'N/A',
    'email' => $p['email'] ?? '',
    'ref' => '#' . ($p['order_id'] ?? 'N/A'),
    'amount' => $p['amount'],
    'method' => ucfirst($p['payment_method'] ?? 'online'),
    'status' => $p['status'],
    'date' => $p['created_at'],
    'type' => 'Order',
    'is_order' => true,
    'raw_id' => $p['id']
  ];
}
foreach($subPayments as $sp) {
  $allPayments[] = [
    'id' => 'S' . $sp['id'],
    'full_name' => $sp['full_name'] ?? 'N/A',
    'email' => $sp['email'] ?? '',
    'ref' => ucfirst($sp['plan_name'] ?? 'Plan'),
    'amount' => $sp['amount'],
    'method' => 'Razorpay',
    'status' => $sp['status'] ?? 'completed',
    'date' => $sp['created_at'],
    'type' => 'Subscription',
    'is_order' => false,
    'raw_id' => $sp['id']
  ];
}

// Sort by date descending
usort($allPayments, function($a, $b) { return strtotime($b['date']) - strtotime($a['date']); });

$totalPaid = 0; $totalPending = 0;
foreach($allPayments as $p) {
  if($p['status']==='completed') $totalPaid += $p['amount'];
  else $totalPending += $p['amount'];
}
?>
<style>
  .pay-stats { display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px; margin-bottom:24px; }
  .pay-stat { background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:20px; }
  .pay-stat .label { font-size:0.78rem; color:#94A3B8; font-weight:600; margin-bottom:4px; }
  .pay-stat .value { font-size:1.3rem; font-weight:800; }
  .content-card { background:#fff; border:1px solid #E2E8F0; border-radius:16px; overflow:hidden; }
  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:12px 18px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:#94A3B8; background:#F8FAFC; }
  tbody td { padding:12px 18px; font-size:0.85rem; border-bottom:1px solid #F1F5F9; vertical-align:middle; }
  tbody tr:hover { background:#F8FAFC; }
  .status-select { padding:6px 10px; border-radius:8px; border:1px solid #E2E8F0; font-size:0.82rem; font-family:inherit; background:#F8FAFC; }
  .update-btn { padding:6px 12px; border-radius:8px; font-size:0.78rem; font-weight:600; border:none; cursor:pointer; background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff; font-family:inherit; }
  .type-badge { padding:4px 10px; border-radius:20px; font-size:0.72rem; font-weight:600; }
  .type-badge.order { background:#DBEAFE; color:#2563EB; }
  .type-badge.subscription { background:#F3E8FF; color:#7C3AED; }
</style>

<div class="pay-stats">
  <div class="pay-stat"><div class="label">Total Payments</div><div class="value" style="color:#1E293B;"><?= count($allPayments); ?></div></div>
  <div class="pay-stat"><div class="label">Completed</div><div class="value" style="color:#059669;">₹<?= number_format($totalPaid,0); ?></div></div>
  <div class="pay-stat"><div class="label">Pending</div><div class="value" style="color:#D97706;">₹<?= number_format($totalPending,0); ?></div></div>
</div>

<div class="content-card">
  <table>
    <thead><tr><th>ID</th><th>Customer</th><th>Ref</th><th>Amount</th><th>Type</th><th>Method</th><th>Status</th><th>Date</th><th>Update</th></tr></thead>
    <tbody>
      <?php foreach($allPayments as $p): ?>
      <tr>
        <td style="font-weight:700;color:#94A3B8;"><?= $p['id']; ?></td>
        <td><strong><?= htmlspecialchars($p['full_name']); ?></strong><br><span style="font-size:0.72rem;color:#94A3B8;"><?= htmlspecialchars($p['email']); ?></span></td>
        <td><?= htmlspecialchars($p['ref']); ?></td>
        <td style="font-weight:700;">₹<?= number_format($p['amount'],0); ?></td>
        <td><span class="type-badge <?= $p['type']==='Order'?'order':'subscription'; ?>"><?= $p['type']; ?></span></td>
        <td><?= $p['method']; ?></td>
        <td><span class="badge <?= $p['status']==='completed'?'badge-success':'badge-warning'; ?>"><?= ucfirst($p['status']); ?></span></td>
        <td style="font-size:0.78rem;color:#94A3B8;"><?= date('M d, Y', strtotime($p['date'])); ?></td>
        <td>
          <?php if($p['is_order']): ?>
          <form method="POST" style="display:flex;gap:4px;">
            <input type="hidden" name="pay_id" value="<?= $p['raw_id']; ?>">
            <select name="pay_status" class="status-select">
              <option value="pending" <?= $p['status']==='pending'?'selected':''; ?>>Pending</option>
              <option value="completed" <?= $p['status']==='completed'?'selected':''; ?>>Completed</option>
              <option value="failed" <?= $p['status']==='failed'?'selected':''; ?>>Failed</option>
            </select>
            <button type="submit" name="update_pay" class="update-btn">Update</button>
          </form>
          <?php else: ?>
          <span style="font-size:0.75rem;color:#94A3B8;">—</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($allPayments)): ?><tr><td colspan="9" style="text-align:center;padding:32px;color:#94A3B8;">No payments yet</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

    </div></main></div>
</body></html>
