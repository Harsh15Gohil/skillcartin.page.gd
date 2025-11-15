<?php
session_start();

// DB connection
$db = mysqli_connect('sql100.infinityfree.com', 'if0_40307839', 'Dsnparmar7805', 'if0_40307839_users');
if (!$db) { die('DB connection failed'); }

if (!isset($_SESSION['user_id'])) { die('Not logged in'); }
$recipient_id = (int) $_SESSION['user_id'];

$request_id = (int) ($_POST['request_id'] ?? 0);
$action = $_POST['action'] ?? ''; // accept or reject
$agreed_mode = $_POST['agreed_mode'] ?? null;
$response_note = trim($_POST['response_note'] ?? '');

if ($request_id <= 0 || !in_array($action, ['accept','reject'])) { die('Invalid request'); }

// Fetch request
$stmt = mysqli_prepare($db, "SELECT id, sender_id, recipient_id, status FROM requests WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $request_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $rid, $sender_id, $db_recipient_id, $status);
if (!mysqli_stmt_fetch($stmt)) { mysqli_stmt_close($stmt); die('Request not found'); }
mysqli_stmt_close($stmt);

if ($db_recipient_id != $recipient_id) { die('Not authorized'); }
if ($status !== 'pending') { die('Already handled'); }

$now = date('Y-m-d H:i:s');

if ($action === 'reject') {
    $stmt = mysqli_prepare($db, "UPDATE requests SET status='rejected', response_note=?, responded_at=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'ssi', $response_note, $now, $request_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: profile.php?user={$recipient_id}&msg=rejected");
    exit;
}

// accept path
// If agreed_mode invalid, fallback to sender requested_mode
if ($agreed_mode !== 'online' && $agreed_mode !== 'offline') {
    $stmt = mysqli_prepare($db, "SELECT requested_mode FROM requests WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $request_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $requested_mode_db);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    $agreed_mode = $requested_mode_db ?? 'online';
}

// Update request status
$stmt = mysqli_prepare($db, "UPDATE requests SET status='accepted', agreed_mode=?, response_note=?, responded_at=? WHERE id=?");
mysqli_stmt_bind_param($stmt, 'sssi', $agreed_mode, $response_note, $now, $request_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// Insert connection (prevent duplicate)
$user_a = min($sender_id, $recipient_id);
$user_b = max($sender_id, $recipient_id);

// check exists
$stmt = mysqli_prepare($db, "SELECT id FROM connections WHERE user_a = ? AND user_b = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'ii', $user_a, $user_b);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
$exists = mysqli_stmt_num_rows($stmt) > 0;
mysqli_stmt_close($stmt);

if (!$exists) {
    $stmt = mysqli_prepare($db, "INSERT INTO connections (user_a, user_b, mode) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'iis', $user_a, $user_b, $agreed_mode);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

header("Location: profile.php?user={$recipient_id}&msg=accepted");
exit;
