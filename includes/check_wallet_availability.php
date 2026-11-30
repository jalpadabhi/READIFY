<?php
/**
 * Check and update writer wallet entries from Holding to Available
 * Called on writer dashboard page load and can be called via AJAX
 * Updates entries where available_at <= NOW() and status = 'Holding'
 */
include_once(__DIR__ . '/db.php');
include_once(__DIR__ . '/email_helper.php');

function checkAndUpdateWalletAvailability($conn, $writerId = null) {
    $updated = 0;

    // Find entries that should become available
    $where = "status='Holding' AND available_at <= NOW()";
    if ($writerId) $where .= " AND writer_id=" . intval($writerId);

    $result = $conn->query("SELECT id, writer_id, order_id, amount FROM writer_wallet WHERE $where");

    if ($result && $result->num_rows > 0) {
        $writersToNotify = [];

        while ($row = $result->fetch_assoc()) {
            // Update status to Available
            $conn->query("UPDATE writer_wallet SET status='Available' WHERE id=" . $row['id']);
            $updated++;

            // Track writers to notify
            $wid = $row['writer_id'];
            if (!isset($writersToNotify[$wid])) {
                $writersToNotify[$wid] = 0;
            }
            $writersToNotify[$wid] += $row['amount'];
        }

        // Send notifications + emails to writers
        foreach ($writersToNotify as $wid => $totalAmount) {
            addNotification($conn, null, $wid, 'success', '💵 Earnings Available!',
                '₹' . number_format($totalAmount, 0) . ' is now available for withdrawal. Go to your Earnings tab to withdraw.');

            // Send email if writer has email
            $we = $conn->prepare("SELECT full_name, email FROM writer_applications WHERE id=?");
            $we->bind_param("i", $wid); $we->execute();
            $writerInfo = $we->get_result()->fetch_assoc(); $we->close();
            if ($writerInfo && $writerInfo['email'] && function_exists('emailEarningsAvailable')) {
                $emailBody = emailEarningsAvailable($writerInfo['full_name'], $totalAmount);
                sendEmail($writerInfo['email'], 'Earnings Available — Readify', $emailBody);
            }
        }
    }

    return $updated;
}

// If called directly via AJAX
if (basename($_SERVER['PHP_SELF']) === 'check_wallet_availability.php') {
    session_start();
    header('Content-Type: application/json');

    $writerId = null;
    if (isset($_SESSION['writer_id'])) {
        $writerId = $_SESSION['writer_id'];
    }

    $count = checkAndUpdateWalletAvailability($conn, $writerId);
    echo json_encode(['success' => true, 'updated' => $count]);
}
