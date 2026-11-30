<?php
$pageTitle = 'Manage Orders';
include("../includes/admin_header.php");
include_once("../includes/email_helper.php");

// ====== SHIP ORDER ACTION ======
if(isset($_POST['ship_order'])) {
    $oid = intval($_POST['order_id']);
    $now = date('Y-m-d H:i:s');
    
    // Set order as shipped
    $upd = $conn->prepare("UPDATE orders SET status='shipped', order_status='SHIPPED', shipped_date=?, last_updated_time=? WHERE id=?");
    $upd->bind_param("ssi", $now, $now, $oid); $upd->execute(); $upd->close();
    
    // Get user info for email
    $oq = $conn->prepare("SELECT o.*, u.full_name, u.email FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id=?");
    $oq->bind_param("i", $oid); $oq->execute();
    $order = $oq->get_result()->fetch_assoc(); $oq->close();
    
    if ($order && $order['email']) {
        $userName = $order['full_name'] ?? 'Customer';
        $userEmail = $order['email'];
        $userId = $order['user_id'];
        
        $emailBody = emailOrderShipped($userName, $oid);
        sendAndLog($conn, $userId, null, $userEmail, "Order #$oid Shipped — Readify", $emailBody,
            'order', '🚚 Order Shipped!', "Your order #$oid has been shipped and is on its way!");
    }
    
    echo "<script>window.location='manage_orders.php';</script>"; exit;
}

// ====== UPDATE STATUS ACTION ======
if(isset($_POST['update_status'])) {
    $oid = intval($_POST['order_id']);
    $status = $_POST['new_status'];
    $oldStatus = $_POST['old_status'] ?? '';
    $now = date('Y-m-d H:i:s');
    
    // Update legacy status
    $upd = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
    $upd->bind_param("si", $status, $oid); $upd->execute(); $upd->close();
    $conn->query("UPDATE payments SET status='$status' WHERE order_id=$oid");

    // Sync order_status field
    if ($status === 'shipped') {
        $conn->query("UPDATE orders SET order_status='SHIPPED', shipped_date='$now', last_updated_time='$now' WHERE id=$oid AND order_status != 'SHIPPED'");
    } elseif ($status === 'completed' || $status === 'delivered') {
        $conn->query("UPDATE orders SET order_status='DELIVERED', delivered_date='$now', last_updated_time='$now' WHERE id=$oid");
    }

    // Get user info for email
    $oq = $conn->prepare("SELECT o.*, u.full_name, u.email FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id=?");
    $oq->bind_param("i", $oid); $oq->execute();
    $order = $oq->get_result()->fetch_assoc(); $oq->close();

    if ($order && $order['email']) {
        $userName = $order['full_name'] ?? 'Customer';
        $userEmail = $order['email'];
        $userId = $order['user_id'];

        if ($status === 'shipped' && $oldStatus !== 'shipped') {
            $emailBody = emailOrderShipped($userName, $oid);
            sendAndLog($conn, $userId, null, $userEmail, "Order #$oid Shipped — Readify", $emailBody,
                'order', '🚚 Order Shipped!', "Your order #$oid has been shipped and is on its way!");
        } elseif ($status === 'completed') {
            // Trigger writer wallet earnings calculation
            $items = $conn->query("SELECT oi.*, b.writer_id, b.price as book_price, b.title FROM order_items oi JOIN books b ON oi.book_id = b.id WHERE oi.order_id = $oid");
            $holdingMinutes = 10;
            while ($item = $items->fetch_assoc()) {
                if (empty($item['writer_id'])) continue;
                // Get writer's commission_rate (writer gets this %, admin gets rest)
                $writerCommRate = 20.00;
                $crStmt = $conn->prepare("SELECT commission_rate FROM writer_applications WHERE id=?");
                $crStmt->bind_param("i", $item['writer_id']); $crStmt->execute();
                $crStmt->bind_result($fetchedRate);
                if($crStmt->fetch() && $fetchedRate >= 0) $writerCommRate = $fetchedRate;
                $crStmt->close();
                $writerEarning = ($item['book_price'] * $item['quantity']) * ($writerCommRate / 100);
                $adminRate = 100 - $writerCommRate;
                $writerId = $item['writer_id'];
                $existCheck = $conn->prepare("SELECT id FROM writer_wallet WHERE order_id=? AND book_id=?");
                $existCheck->bind_param("ii", $oid, $item['book_id']); $existCheck->execute();
                if ($existCheck->get_result()->num_rows > 0) { $existCheck->close(); continue; }
                $existCheck->close();
                $stmt2 = $conn->prepare("INSERT INTO writer_wallet (writer_id, order_id, book_id, amount, commission_rate, status, available_at) VALUES (?, ?, ?, ?, ?, 'Holding', DATE_ADD(NOW(), INTERVAL ? MINUTE))");
                $stmt2->bind_param("iiiddi", $writerId, $oid, $item['book_id'], $writerEarning, $adminRate, $holdingMinutes);
                $stmt2->execute(); $stmt2->close();
                addNotification($conn, null, $writerId, 'success', '💰 New Earning!', 'You earned ₹' . number_format($writerEarning, 0) . ' from order #' . $oid . ' for "' . $item['title'] . '". Available after holding period.');
            }
            // If COD, mark payment completed
            $conn->query("UPDATE orders SET payment_status='completed' WHERE id=$oid AND payment_method='cod'");
            $conn->query("UPDATE payments SET status='completed' WHERE order_id=$oid AND payment_method='cod'");

            $emailBody = emailOrderDelivered($userName, $oid);
            sendAndLog($conn, $userId, null, $userEmail, "Order #$oid Delivered — Readify", $emailBody,
                'success', '📦 Order Delivered!', "Your order #$oid has been delivered successfully!");
        } elseif ($status === 'delivered') {
            // If COD, mark payment completed on delivery
            $conn->query("UPDATE orders SET payment_status='completed' WHERE id=$oid AND payment_method='cod'");
            $conn->query("UPDATE payments SET status='completed' WHERE order_id=$oid AND payment_method='cod'");
            
            $emailBody = emailOrderDelivered($userName, $oid);
            sendAndLog($conn, $userId, null, $userEmail, "Order #$oid Delivered — Readify", $emailBody,
                'success', '📦 Order Delivered!', "Your order #$oid has been delivered successfully!");
        } elseif ($status === 'cancelled') {
            $emailBody = emailOrderCancelled($userName, $oid);
            sendAndLog($conn, $userId, null, $userEmail, "Order #$oid Cancelled — Readify", $emailBody,
                'warning', '🚫 Order Cancelled', "Your order #$oid has been cancelled.");
            if ($oldStatus === 'completed' || $oldStatus === 'shipped') {
                $refundBody = emailRefundProcessed($userName, $oid, $order['total_amount']);
                sendAndLog($conn, $userId, null, $userEmail, "Refund Processed — Order #$oid", $refundBody,
                    'info', '💸 Refund Processed', "A refund of ₹" . number_format($order['total_amount'],0) . " has been initiated for order #$oid.");
            }
        }
    }

    echo "<script>window.location='manage_orders.php';</script>"; exit;
}

$orders = [];
$oq = mysqli_query($conn, "SELECT o.*, u.full_name, u.email FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC");
if($oq) while($o = mysqli_fetch_assoc($oq)) $orders[] = $o;
?>
<style>
  .content-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); overflow:hidden; }
  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:12px 16px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); background:var(--gray-50); letter-spacing:0.5px; }
  tbody td { padding:12px 16px; font-size:0.85rem; border-bottom:1px solid var(--border-color); vertical-align:middle; }
  tbody tr:hover { background:var(--gray-50); }
  .status-select { padding:6px 10px; border-radius:var(--radius-sm); border:1px solid var(--border-color); font-size:0.82rem; font-family:var(--font-sans); background:var(--bg-secondary); color:var(--text-primary); }
  .update-btn { padding:6px 12px; border-radius:var(--radius-sm); font-size:0.78rem; font-weight:600; border:none; cursor:pointer; background:var(--primary); color:#fff; }
  .ship-btn { 
    padding:8px 16px; border-radius:8px; font-size:0.82rem; font-weight:700; border:none; cursor:pointer; 
    background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff; font-family:var(--font-sans);
    display:inline-flex; align-items:center; gap:6px; transition:all 0.2s;
    box-shadow:0 2px 8px rgba(37,99,235,0.3);
  }
  .ship-btn:hover { transform:translateY(-1px); box-shadow:0 4px 12px rgba(37,99,235,0.4); }
  .badge-pay { padding:4px 10px; border-radius:20px; font-size:0.72rem; font-weight:700; display:inline-block; text-transform:uppercase; letter-spacing:0.5px; }
  .badge-pay-completed { background:#D1FAE5; color:#059669; }
  .badge-pay-pending { background:#FEF3C7; color:#D97706; }
  .badge-pay-failed { background:#FEE2E2; color:#DC2626; }
  .badge-method { padding:4px 10px; border-radius:20px; font-size:0.72rem; font-weight:700; display:inline-block; }
  .badge-method-upi { background:#EDE9FE; color:#7C3AED; }
  .badge-method-cod { background:#DBEAFE; color:#2563EB; }
  .order-stage { font-size:0.72rem; color:var(--text-muted); margin-top:2px; }
</style>

<h3 style="margin-bottom:24px;"><?= count($orders); ?> Orders</h3>

<div class="content-card">
  <table>
    <thead><tr><th>Order</th><th>Customer</th><th>Amount</th><th>Payment</th><th>Order Status</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($orders as $o): 
        $oStatus = strtolower($o['status']);
        $orderStatus = $o['order_status'] ?? 'PENDING';
        $payMethod = strtolower($o['payment_method'] ?? 'cod');
        $payStatus = strtolower($o['payment_status'] ?? 'pending');
      ?>
      <tr>
        <td style="font-weight:700;">#<?= $o['id']; ?></td>
        <td><?= htmlspecialchars($o['full_name'] ?? 'N/A'); ?><br><span style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($o['email'] ?? ''); ?></span></td>
        <td style="font-weight:600;">₹<?= number_format($o['total_amount'],0); ?></td>
        <td>
          <span class="badge-method badge-method-<?= $payMethod; ?>"><?= strtoupper($payMethod); ?></span><br>
          <span class="badge-pay badge-pay-<?= $payStatus; ?>" style="margin-top:4px;"><?= ucfirst($payStatus); ?></span>
        </td>
        <td>
          <span class="badge <?= $oStatus==='completed'||$oStatus==='delivered'?'badge-success':($oStatus==='cancelled'?'badge-danger':($oStatus==='shipped'?'badge-info':'badge-warning')); ?>"><?= ucfirst($oStatus); ?></span>
          <?php if($orderStatus !== 'PENDING'): ?>
            <div class="order-stage"><?= $orderStatus; ?></div>
          <?php endif; ?>
        </td>
        <td style="font-size:0.82rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($o['created_at'])); ?></td>
        <td>
          <?php if($orderStatus === 'PENDING' && $oStatus !== 'cancelled'): ?>
            <!-- SHIP BUTTON — Only for pending orders -->
            <form method="POST" style="margin-bottom:6px;">
              <input type="hidden" name="order_id" value="<?= $o['id']; ?>">
              <button type="submit" name="ship_order" class="ship-btn" onclick="return confirm('Ship this order? Tracking will start automatically.');">
                <i class="fas fa-truck"></i> Ship Order
              </button>
            </form>
          <?php endif; ?>
          <?php if($oStatus !== 'cancelled'): ?>
          <form method="POST" style="display:flex;gap:6px;">
            <input type="hidden" name="order_id" value="<?= $o['id']; ?>">
            <input type="hidden" name="old_status" value="<?= $o['status']; ?>">
            <select name="new_status" class="status-select">
              <option value="pending" <?= $oStatus==='pending'?'selected':''; ?>>Pending</option>
              <option value="shipped" <?= $oStatus==='shipped'?'selected':''; ?>>Shipped</option>
              <option value="completed" <?= $oStatus==='completed'?'selected':''; ?>>Completed</option>
              <option value="delivered" <?= $oStatus==='delivered'?'selected':''; ?>>Delivered</option>
              <option value="cancelled">Cancelled</option>
            </select>
            <button type="submit" name="update_status" class="update-btn">Update</button>
          </form>
          <?php else: ?>
            <span style="font-size:0.82rem;color:var(--text-muted);"><i class="fas fa-ban"></i> Cancelled</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($orders)): ?><tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-muted);">No orders yet</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

    </div></main></div>
</body></html>
