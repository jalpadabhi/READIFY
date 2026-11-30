<?php
/**
 * Readify — Chat System AJAX Handler
 * Admin <-> Writer WhatsApp-style chat with pre-approval support
 * Handles: send, fetch (incremental), contacts, search, delete, online status, tokens
 */
session_start();
include_once(__DIR__ . "/db.php");
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

// Determine current user role & ID
// 'caller' param disambiguates when both admin + writer sessions exist (same browser)
$myId = null; $myRole = null;
$tokenWriterId = null; // For pre-approval temp access
$callerHint = $_POST['caller'] ?? $_GET['caller'] ?? '';

if ($callerHint === 'writer' && isset($_SESSION['writer_id'])) {
    // Explicit writer context — prioritize writer session
    $myId = $_SESSION['writer_id'];
    $myRole = 'writer';
    $conn->query("UPDATE writer_applications SET last_seen=NOW() WHERE id=$myId");
} elseif ($callerHint === 'admin' && isset($_SESSION['admin'])) {
    // Explicit admin context
    $myId = $_SESSION['admin_id'] ?? 1;
    $myRole = 'admin';
    $conn->query("UPDATE admins SET last_seen=NOW() WHERE id=$myId");
} elseif (isset($_SESSION['admin'])) {
    $myId = $_SESSION['admin_id'] ?? 1;
    $myRole = 'admin';
    $conn->query("UPDATE admins SET last_seen=NOW() WHERE id=$myId");
} elseif (isset($_SESSION['writer_id'])) {
    $myId = $_SESSION['writer_id'];
    $myRole = 'writer';
    $conn->query("UPDATE writer_applications SET last_seen=NOW() WHERE id=$myId");
} else {
    // Check for token-based access (pre-approval)
    $token = $_POST['token'] ?? $_GET['token'] ?? '';
    if ($token) {
        $ts = $conn->prepare("SELECT writer_id FROM chat_tokens WHERE token=? AND expires_at > NOW()");
        $ts->bind_param("s", $token); $ts->execute();
        $ts->bind_result($tokenWriterId); $ts->fetch(); $ts->close();
        if ($tokenWriterId) {
            $myId = $tokenWriterId;
            $myRole = 'writer';
            $conn->query("UPDATE writer_applications SET last_seen=NOW() WHERE id=$myId");
        }
    }
}

// Token page render (GET with token — renders full HTML chat page)
if (isset($_GET['token']) && $_GET['action'] === 'token_page') {
    $token = $_GET['token'];
    $ts = $conn->prepare("SELECT ct.writer_id, ct.expires_at, wa.full_name, wa.email, wa.status FROM chat_tokens ct JOIN writer_applications wa ON ct.writer_id=wa.id WHERE ct.token=? AND ct.expires_at > NOW()");
    $ts->bind_param("s", $token); $ts->execute();
    $tokenData = $ts->get_result()->fetch_assoc(); $ts->close();

    if (!$tokenData) {
        header('Content-Type: text/html');
        echo '<!DOCTYPE html><html><head><title>Link Expired — Readify</title><link rel="stylesheet" href="../assets/css/theme.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></head><body style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:#F1F5F9;"><div style="text-align:center;padding:48px;background:#fff;border-radius:16px;box-shadow:0 10px 40px rgba(0,0,0,0.08);max-width:400px;"><i class="fas fa-link-slash" style="font-size:3rem;color:#EF4444;margin-bottom:16px;display:block;"></i><h2 style="margin-bottom:8px;">Link Expired</h2><p style="color:#64748B;">This temporary chat link has expired or is invalid.</p><a href="../pages/home.php" style="display:inline-block;margin-top:20px;padding:10px 24px;background:#2563EB;color:#fff;border-radius:10px;text-decoration:none;font-weight:600;">Go to Home</a></div></body></html>';
        exit;
    }
    // Render full chat page for temp access
    renderTempChatPage($token, $tokenData);
    exit;
}

// All other actions require auth
if (!$myId || !$myRole) {
    header('Content-Type: application/json');
    echo json_encode(['status'=>'error','message'=>'Not authorized']);
    exit;
}

header('Content-Type: application/json');
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ============ SEND MESSAGE ============
    case 'send_message':
        $receiverId = intval($_POST['receiver_id'] ?? 0);
        $receiverRole = $_POST['receiver_role'] ?? '';
        $message = trim($_POST['message'] ?? '');

        if (!$receiverId || !in_array($receiverRole, ['admin','writer']) || empty($message)) {
            echo json_encode(['status'=>'error','message'=>'Invalid data']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO chats (sender_id, sender_role, receiver_id, receiver_role, message) VALUES (?,?,?,?,?)");
        $stmt->bind_param("isiss", $myId, $myRole, $receiverId, $receiverRole, $message);
        $stmt->execute();
        $msgId = $stmt->insert_id;
        $stmt->close();

        // Fetch created message
        $msg = $conn->prepare("SELECT id, sender_id, sender_role, receiver_id, receiver_role, message, is_seen, created_at FROM chats WHERE id=?");
        $msg->bind_param("i", $msgId); $msg->execute();
        $newMsg = $msg->get_result()->fetch_assoc(); $msg->close();
        $newMsg['time'] = date('g:i A', strtotime($newMsg['created_at']));

        echo json_encode(['status'=>'success','message'=>$newMsg]);
        break;

    // ============ FETCH NEW MESSAGES (incremental) ============
    case 'fetch_messages':
        $contactId = intval($_GET['contact_id'] ?? 0);
        $contactRole = $_GET['contact_role'] ?? '';
        $lastMsgId = intval($_GET['last_id'] ?? 0);

        if (!$contactId || !in_array($contactRole, ['admin','writer'])) {
            echo json_encode(['status'=>'error','message'=>'Invalid params']);
            exit;
        }

        $stmt = $conn->prepare("SELECT id, sender_id, sender_role, receiver_id, receiver_role, message, is_seen, created_at FROM chats
            WHERE id > ? AND (
                (sender_id=? AND sender_role=? AND receiver_id=? AND receiver_role=?) OR
                (sender_id=? AND sender_role=? AND receiver_id=? AND receiver_role=?)
            ) ORDER BY id ASC");
        $stmt->bind_param("iisisisis", $lastMsgId,
            $myId, $myRole, $contactId, $contactRole,
            $contactId, $contactRole, $myId, $myRole);
        $stmt->execute();
        $result = $stmt->get_result();
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            $row['time'] = date('g:i A', strtotime($row['created_at']));
            $row['is_mine'] = ($row['sender_id'] == $myId && $row['sender_role'] == $myRole);
            $messages[] = $row;
        }
        $stmt->close();

        echo json_encode(['status'=>'success','messages'=>$messages]);
        break;

    // ============ FETCH OLD MESSAGES (initial load) ============
    case 'fetch_old_messages':
        $contactId = intval($_GET['contact_id'] ?? 0);
        $contactRole = $_GET['contact_role'] ?? '';

        if (!$contactId || !in_array($contactRole, ['admin','writer'])) {
            echo json_encode(['status'=>'error','message'=>'Invalid params']);
            exit;
        }

        $stmt = $conn->prepare("SELECT id, sender_id, sender_role, receiver_id, receiver_role, message, is_seen, created_at FROM chats
            WHERE (
                (sender_id=? AND sender_role=? AND receiver_id=? AND receiver_role=?) OR
                (sender_id=? AND sender_role=? AND receiver_id=? AND receiver_role=?)
            ) ORDER BY id DESC LIMIT 50");
        $stmt->bind_param("isisisis",
            $myId, $myRole, $contactId, $contactRole,
            $contactId, $contactRole, $myId, $myRole);
        $stmt->execute();
        $result = $stmt->get_result();
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            $row['time'] = date('g:i A', strtotime($row['created_at']));
            $row['is_mine'] = ($row['sender_id'] == $myId && $row['sender_role'] == $myRole);
            $messages[] = $row;
        }
        $stmt->close();
        $messages = array_reverse($messages); // Oldest first

        echo json_encode(['status'=>'success','messages'=>$messages]);
        break;

    // ============ MARK MESSAGES AS SEEN ============
    case 'mark_seen':
        $contactId = intval($_POST['contact_id'] ?? 0);
        $contactRole = $_POST['contact_role'] ?? '';

        if ($contactId && in_array($contactRole, ['admin','writer'])) {
            $stmt = $conn->prepare("UPDATE chats SET is_seen=1 WHERE sender_id=? AND sender_role=? AND receiver_id=? AND receiver_role=? AND is_seen=0");
            $stmt->bind_param("isis", $contactId, $contactRole, $myId, $myRole);
            $stmt->execute(); $stmt->close();
        }
        echo json_encode(['status'=>'success']);
        break;

    // ============ GET CONTACTS LIST ============
    case 'get_contacts':
        $contacts = [];

        if ($myRole === 'admin') {
            // Admin sees: all approved writers + pending writers who have chat tokens
            $sql = "SELECT wa.id, wa.full_name, wa.email, wa.status, wa.profile_image, wa.last_seen,
                    (SELECT message FROM chats WHERE
                        ((sender_id=wa.id AND sender_role='writer' AND receiver_id=? AND receiver_role='admin') OR
                         (sender_id=? AND sender_role='admin' AND receiver_id=wa.id AND receiver_role='writer'))
                        ORDER BY id DESC LIMIT 1) as last_message,
                    (SELECT created_at FROM chats WHERE
                        ((sender_id=wa.id AND sender_role='writer' AND receiver_id=? AND receiver_role='admin') OR
                         (sender_id=? AND sender_role='admin' AND receiver_id=wa.id AND receiver_role='writer'))
                        ORDER BY id DESC LIMIT 1) as last_message_time,
                    (SELECT COUNT(*) FROM chats WHERE sender_id=wa.id AND sender_role='writer' AND receiver_id=? AND receiver_role='admin' AND is_seen=0) as unread_count
                    FROM writer_applications wa
                    WHERE wa.application_step >= 3 AND (
                        wa.status = 'approved'
                        OR wa.id IN (SELECT writer_id FROM chat_tokens WHERE expires_at > NOW())
                        OR wa.id IN (SELECT DISTINCT sender_id FROM chats WHERE sender_role='writer' AND receiver_id=? AND receiver_role='admin')
                        OR wa.id IN (SELECT DISTINCT receiver_id FROM chats WHERE receiver_role='writer' AND sender_id=? AND sender_role='admin')
                    )
                    ORDER BY last_message_time DESC, wa.full_name ASC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiiiiii", $myId, $myId, $myId, $myId, $myId, $myId, $myId);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $row['online'] = ($row['last_seen'] && (time() - strtotime($row['last_seen'])) < 10);
                $row['last_message_ago'] = $row['last_message_time'] ? chatTimeAgo($row['last_message_time']) : '';
                $contacts[] = $row;
            }
            $stmt->close();
        } else {
            // Writer sees: only admin(s)
            $sql = "SELECT a.id, 'Admin' as full_name, a.email, 'admin' as role, a.last_seen,
                    (SELECT message FROM chats WHERE
                        ((sender_id=? AND sender_role='writer' AND receiver_id=a.id AND receiver_role='admin') OR
                         (sender_id=a.id AND sender_role='admin' AND receiver_id=? AND receiver_role='writer'))
                        ORDER BY id DESC LIMIT 1) as last_message,
                    (SELECT created_at FROM chats WHERE
                        ((sender_id=? AND sender_role='writer' AND receiver_id=a.id AND receiver_role='admin') OR
                         (sender_id=a.id AND sender_role='admin' AND receiver_id=? AND receiver_role='writer'))
                        ORDER BY id DESC LIMIT 1) as last_message_time,
                    (SELECT COUNT(*) FROM chats WHERE sender_id=a.id AND sender_role='admin' AND receiver_id=? AND receiver_role='writer' AND is_seen=0) as unread_count
                    FROM admins a
                    ORDER BY a.id ASC LIMIT 5";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiiii", $myId, $myId, $myId, $myId, $myId);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $row['online'] = ($row['last_seen'] && (time() - strtotime($row['last_seen'])) < 10);
                $row['last_message_ago'] = $row['last_message_time'] ? chatTimeAgo($row['last_message_time']) : '';
                $contacts[] = $row;
            }
            $stmt->close();
        }

        echo json_encode(['status'=>'success','contacts'=>$contacts]);
        break;

    // ============ SEARCH WRITERS (admin only) ============
    case 'search_writers':
        if ($myRole !== 'admin') { echo json_encode(['status'=>'error']); exit; }
        $query = '%' . ($conn->real_escape_string($_GET['q'] ?? '')) . '%';

        $stmt = $conn->prepare("SELECT wa.id, wa.full_name, wa.email, wa.status, wa.profile_image, wa.last_seen,
            (SELECT COUNT(*) FROM chats WHERE sender_id=wa.id AND sender_role='writer' AND receiver_id=? AND receiver_role='admin' AND is_seen=0) as unread_count
            FROM writer_applications wa
            WHERE wa.application_step >= 3 AND wa.full_name LIKE ?
            ORDER BY wa.full_name ASC LIMIT 20");
        $stmt->bind_param("is", $myId, $query);
        $stmt->execute();
        $result = $stmt->get_result();
        $writers = [];
        while ($row = $result->fetch_assoc()) {
            $row['online'] = ($row['last_seen'] && (time() - strtotime($row['last_seen'])) < 10);
            $writers[] = $row;
        }
        $stmt->close();

        echo json_encode(['status'=>'success','writers'=>$writers]);
        break;

    // ============ ONLINE STATUS ============
    case 'online_status':
        $contactId = intval($_GET['contact_id'] ?? 0);
        $contactRole = $_GET['contact_role'] ?? '';
        $online = false;

        if ($contactRole === 'writer') {
            $stmt = $conn->prepare("SELECT last_seen FROM writer_applications WHERE id=?");
            $stmt->bind_param("i", $contactId); $stmt->execute();
            $stmt->bind_result($lastSeen); $stmt->fetch(); $stmt->close();
            $online = ($lastSeen && (time() - strtotime($lastSeen)) < 10);
        } elseif ($contactRole === 'admin') {
            $stmt = $conn->prepare("SELECT last_seen FROM admins WHERE id=?");
            $stmt->bind_param("i", $contactId); $stmt->execute();
            $stmt->bind_result($lastSeen); $stmt->fetch(); $stmt->close();
            $online = ($lastSeen && (time() - strtotime($lastSeen)) < 10);
        }

        echo json_encode(['status'=>'success','online'=>$online,'last_seen'=>$lastSeen ?? null]);
        break;

    // ============ HEARTBEAT (update last_seen) ============
    case 'heartbeat':
        // Already updated at top of file
        echo json_encode(['status'=>'success']);
        break;

    // ============ DELETE CHAT ============
    case 'delete_chat':
        $contactId = intval($_POST['contact_id'] ?? 0);
        $contactRole = $_POST['contact_role'] ?? '';

        $stmt = $conn->prepare("DELETE FROM chats WHERE
            (sender_id=? AND sender_role=? AND receiver_id=? AND receiver_role=?) OR
            (sender_id=? AND sender_role=? AND receiver_id=? AND receiver_role=?)");
        $stmt->bind_param("isissisis",
            $myId, $myRole, $contactId, $contactRole,
            $contactId, $contactRole, $myId, $myRole);
        $stmt->execute(); $stmt->close();

        echo json_encode(['status'=>'success']);
        break;

    // ============ CLEAR MESSAGES ============
    case 'clear_messages':
        $contactId = intval($_POST['contact_id'] ?? 0);
        $contactRole = $_POST['contact_role'] ?? '';

        $stmt = $conn->prepare("DELETE FROM chats WHERE
            (sender_id=? AND sender_role=? AND receiver_id=? AND receiver_role=?) OR
            (sender_id=? AND sender_role=? AND receiver_id=? AND receiver_role=?)");
        $stmt->bind_param("isissisis",
            $myId, $myRole, $contactId, $contactRole,
            $contactId, $contactRole, $myId, $myRole);
        $stmt->execute(); $stmt->close();

        echo json_encode(['status'=>'success']);
        break;

    // ============ CREATE SUGGESTION TOKEN (admin only) ============
    case 'create_suggestion_token':
        if ($myRole !== 'admin') { echo json_encode(['status'=>'error']); exit; }
        $writerId = intval($_POST['writer_id'] ?? 0);
        if (!$writerId) { echo json_encode(['status'=>'error','message'=>'Invalid writer']); exit; }

        // Generate token
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

        $stmt = $conn->prepare("INSERT INTO chat_tokens (writer_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $writerId, $token, $expiresAt);
        $stmt->execute(); $stmt->close();

        // Get writer info for email
        $ws = $conn->prepare("SELECT full_name, email FROM writer_applications WHERE id=?");
        $ws->bind_param("i", $writerId); $ws->execute();
        $ws->bind_result($writerName, $writerEmail); $ws->fetch(); $ws->close();

        // Build chat link
        $chatLink = "http://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "/demo/includes/ajax_chat.php?action=token_page&token=$token";

        // Send email
        include_once(__DIR__ . "/email_helper.php");
        $emailBody = emailWriterSuggestion($writerName, $chatLink);
        $emailSent = sendEmail($writerEmail, 'Discussion Required — Readify Application', $emailBody);

        // Add notification
        addNotification($conn, null, $writerId, 'info', '💬 Admin wants to chat', 'The admin has sent you a chat invitation regarding your application. Check your email for the link.', null);

        echo json_encode(['status'=>'success','token'=>$token,'email_sent'=>$emailSent,'link'=>$chatLink]);
        break;

    // ============ TOTAL UNREAD COUNT ============
    case 'get_unread_total':
        $total = 0;
        $stmt = $conn->prepare("SELECT COUNT(*) FROM chats WHERE receiver_id=? AND receiver_role=? AND is_seen=0");
        $stmt->bind_param("is", $myId, $myRole);
        $stmt->execute();
        $stmt->bind_result($total); $stmt->fetch(); $stmt->close();

        echo json_encode(['status'=>'success','total'=>(int)$total]);
        break;

    default:
        echo json_encode(['status'=>'error','message'=>'Unknown action']);
}

// Helper: time ago for chat
function chatTimeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'now';
    if ($diff < 3600) return floor($diff/60) . 'm';
    if ($diff < 86400) return floor($diff/3600) . 'h';
    if ($diff < 172800) return 'Yesterday';
    return date('M d', strtotime($datetime));
}

// ============ RENDER TEMP CHAT PAGE ============
function renderTempChatPage($token, $data) {
    $writerId = $data['writer_id'];
    $writerName = htmlspecialchars($data['full_name']);
    $writerEmail = htmlspecialchars($data['email']);
    $appStatus = htmlspecialchars($data['status']);
    header('Content-Type: text/html');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chat with Admin — Readify</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Inter',var(--font-sans),sans-serif; background:#F1F5F9; min-height:100vh; display:flex; flex-direction:column; }
  .temp-header { background:linear-gradient(135deg,#0F172A,#1E293B); color:#F1F5F9; padding:20px 32px; display:flex; align-items:center; gap:16px; }
  .temp-header .logo-icon { width:40px; height:40px; background:linear-gradient(135deg,#2563EB,#7C3AED); border-radius:12px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1rem; }
  .temp-header h1 { font-size:1.2rem; font-weight:700; }
  .temp-header h1 span { color:#818CF8; }
  .status-bar { background:#fff; border-bottom:1px solid #E2E8F0; padding:16px 32px; display:flex; align-items:center; gap:16px; }
  .status-badge { padding:4px 12px; border-radius:20px; font-size:0.78rem; font-weight:600; }
  .status-badge.pending { background:#FEF3C7; color:#D97706; }
  .status-badge.approved { background:#D1FAE5; color:#059669; }
  .status-badge.rejected { background:#FEE2E2; color:#DC2626; }
  .temp-chat-container { flex:1; display:flex; flex-direction:column; max-width:800px; width:100%; margin:24px auto; background:#fff; border-radius:16px; box-shadow:0 4px 24px rgba(0,0,0,0.06); overflow:hidden; }
  .temp-chat-header { padding:16px 24px; border-bottom:1px solid #E2E8F0; display:flex; align-items:center; gap:12px; }
  .temp-chat-header .admin-av { width:40px; height:40px; background:linear-gradient(135deg,#2563EB,#7C3AED); border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; }
  .temp-chat-header h3 { font-size:1rem; font-family:var(--font-sans); }
  .temp-chat-header .online-dot { width:8px; height:8px; background:#10B981; border-radius:50%; margin-left:4px; }
  .temp-messages { flex:1; padding:24px; overflow-y:auto; display:flex; flex-direction:column; gap:12px; min-height:400px; max-height:500px; background:#FAFBFC; }
  .chat-bubble { max-width:75%; padding:12px 16px; border-radius:16px; font-size:0.88rem; line-height:1.5; position:relative; animation:fadeIn 0.2s ease; }
  .chat-bubble.sent { align-self:flex-end; background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff; border-bottom-right-radius:4px; }
  .chat-bubble.received { align-self:flex-start; background:#fff; color:#1E293B; border:1px solid #E2E8F0; border-bottom-left-radius:4px; }
  .chat-bubble .bubble-time { font-size:0.68rem; opacity:0.7; margin-top:4px; }
  .chat-bubble.sent .bubble-time { text-align:right; }
  .temp-input { padding:16px 24px; border-top:1px solid #E2E8F0; display:flex; gap:12px; background:#fff; }
  .temp-input input { flex:1; padding:12px 18px; border:1.5px solid #E2E8F0; border-radius:24px; font-size:0.9rem; font-family:inherit; outline:none; transition:border-color 0.2s; }
  .temp-input input:focus { border-color:#2563EB; }
  .temp-input button { width:44px; height:44px; border-radius:50%; background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff; border:none; cursor:pointer; font-size:1rem; transition:all 0.2s; display:flex; align-items:center; justify-content:center; }
  .temp-input button:hover { transform:scale(1.05); }
  @keyframes fadeIn { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }
</style>
</head>
<body>
<div class="temp-header">
  <div class="logo-icon"><i class="fas fa-book-open"></i></div>
  <h1>Read<span>ify</span> — Application Chat</h1>
</div>
<div class="status-bar">
  <span style="font-size:0.88rem;color:#64748B;">Application Status:</span>
  <span class="status-badge <?= $appStatus ?>"><?= ucfirst($appStatus) ?></span>
  <span style="font-size:0.82rem;color:#94A3B8;margin-left:auto;">Welcome, <?= $writerName ?></span>
</div>
<div class="temp-chat-container">
  <div class="temp-chat-header">
    <div class="admin-av">A</div>
    <div>
      <h3>Admin <span class="online-dot" id="adminOnlineDot" style="display:none;"></span></h3>
      <div style="font-size:0.75rem;color:#64748B;" id="adminOnlineText">Offline</div>
    </div>
  </div>
  <div class="temp-messages" id="tempMessages">
    <div style="text-align:center;color:#94A3B8;font-size:0.82rem;padding:20px;">Loading messages...</div>
  </div>
  <div class="temp-input">
    <input type="text" id="tempMsgInput" placeholder="Type a message..." onkeydown="if(event.key==='Enter')tempSendMessage()">
    <button onclick="tempSendMessage()" title="Send"><i class="fas fa-paper-plane"></i></button>
  </div>
</div>

<script>
const TOKEN = '<?= htmlspecialchars($token) ?>';
const WRITER_ID = <?= $writerId ?>;
let lastMsgId = 0;

function tempSendMessage() {
  const input = document.getElementById('tempMsgInput');
  const msg = input.value.trim();
  if (!msg) return;
  input.value = '';

  const fd = new FormData();
  fd.append('action','send_message');
  fd.append('token', TOKEN);
  fd.append('receiver_id', '1');
  fd.append('receiver_role', 'admin');
  fd.append('message', msg);

  fetch('ajax_chat.php', {method:'POST', body:fd})
    .then(r=>r.json()).then(d=>{
      if(d.status==='success') appendMessage(d.message, true);
    });
}

function appendMessage(msg, isMine) {
  const container = document.getElementById('tempMessages');
  const emptyMsg = container.querySelector('[style*="text-align:center"]');
  if(emptyMsg && emptyMsg.textContent.includes('Loading')) emptyMsg.remove();

  const div = document.createElement('div');
  div.className = 'chat-bubble ' + (isMine ? 'sent' : 'received');
  div.innerHTML = escHtml(msg.message) + '<div class="bubble-time">' + escHtml(msg.time) + (isMine && msg.is_seen ? ' ✓✓' : '') + '</div>';
  container.appendChild(div);
  container.scrollTop = container.scrollHeight;
  if (msg.id && msg.id > lastMsgId) lastMsgId = msg.id;
}

function loadInitialMessages() {
  fetch('ajax_chat.php?action=fetch_old_messages&contact_id=1&contact_role=admin&token='+TOKEN)
    .then(r=>r.json()).then(d=>{
      if(d.status==='success') {
        const container = document.getElementById('tempMessages');
        container.innerHTML = '';
        if(d.messages.length === 0) {
          container.innerHTML = '<div style="text-align:center;color:#94A3B8;font-size:0.85rem;padding:40px;"><i class="fas fa-comments" style="font-size:2rem;display:block;margin-bottom:8px;"></i>Start a conversation with admin</div>';
        }
        d.messages.forEach(m => {
          appendMessage(m, m.is_mine);
        });
        // Mark as seen
        const fd = new FormData();
        fd.append('action','mark_seen');
        fd.append('token',TOKEN);
        fd.append('contact_id','1');
        fd.append('contact_role','admin');
        fetch('ajax_chat.php',{method:'POST',body:fd});
      }
    });
}

function pollNewMessages() {
  fetch('ajax_chat.php?action=fetch_messages&contact_id=1&contact_role=admin&last_id='+lastMsgId+'&token='+TOKEN)
    .then(r=>r.json()).then(d=>{
      if(d.status==='success' && d.messages.length > 0) {
        d.messages.forEach(m => {
          if(!m.is_mine) appendMessage(m, false);
          if(m.id > lastMsgId) lastMsgId = m.id;
        });
        // Mark as seen
        const fd = new FormData();
        fd.append('action','mark_seen');
        fd.append('token',TOKEN);
        fd.append('contact_id','1');
        fd.append('contact_role','admin');
        fetch('ajax_chat.php',{method:'POST',body:fd});
      }
    }).catch(()=>{});
}

function checkOnline() {
  fetch('ajax_chat.php?action=online_status&contact_id=1&contact_role=admin&token='+TOKEN)
    .then(r=>r.json()).then(d=>{
      document.getElementById('adminOnlineDot').style.display = d.online ? 'inline-block' : 'none';
      document.getElementById('adminOnlineText').textContent = d.online ? 'Online' : 'Offline';
    }).catch(()=>{});
  // Heartbeat
  const fd = new FormData(); fd.append('action','heartbeat'); fd.append('token',TOKEN);
  fetch('ajax_chat.php',{method:'POST',body:fd});
}

function escHtml(s) { const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }

loadInitialMessages();
setInterval(pollNewMessages, 5000);
setInterval(checkOnline, 3000);
checkOnline();
</script>
</body>
</html>
<?php
}
?>
