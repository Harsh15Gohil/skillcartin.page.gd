<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// DB connection
$db = mysqli_connect('sql100.infinityfree.com', 'if0_40307839', 'Dsnparmar7805', 'if0_40307839_users');
if (!$db) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'DB connection failed']);
    exit;
}

// require login
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}

$sender_id = (int) $_SESSION['user_id'];
$recipient_id = (int) ($_POST['recipient_id'] ?? 0);
$requested_mode = $_POST['requested_mode'] ?? '';
$sender_note = trim($_POST['sender_note'] ?? '');

if ($recipient_id <= 0 || $recipient_id === $sender_id) {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'Invalid recipient']);
    exit;
}
if ($requested_mode !== 'online' && $requested_mode !== 'offline') {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'Invalid mode']);
    exit;
}

// Prevent duplicate pending request
$stmt = mysqli_prepare($db, "SELECT id FROM requests WHERE sender_id = ? AND recipient_id = ? AND status = 'pending' LIMIT 1");
mysqli_stmt_bind_param($stmt, 'ii', $sender_id, $recipient_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    echo json_encode(['success'=>false,'message'=>'You already have a pending request to this user.']);
    exit;
}
mysqli_stmt_close($stmt);

// Insert request
$stmt = mysqli_prepare($db, "INSERT INTO requests (sender_id, recipient_id, requested_mode, sender_note) VALUES (?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, 'iiss', $sender_id, $recipient_id, $requested_mode, $sender_note);
$ok = mysqli_stmt_execute($stmt);
if (!$ok) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Failed to create request']);
    exit;
}
$request_id = mysqli_insert_id($db);
mysqli_stmt_close($stmt);

echo json_encode(['success'=>true,'message'=>'Request sent','request_id'=>$request_id]);
exit;
