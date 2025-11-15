<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../signin.php");
    exit;
}

$db = mysqli_connect('sql100.infinityfree.com', 'if0_40307839', 'Dsnparmar7805', 'if0_40307839_users');
if (!$db) die("Database connection failed");

$uid = $_SESSION['user_id'];

// Step 1: Delete the user record
$sql = "DELETE FROM users WHERE id=?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $uid);

if ($stmt->execute()) {
    // Step 2: Destroy session and logout user
    session_unset();
    session_destroy();

    // Step 3: Redirect to sign-in page or homepage
    header("Location: ../signin.php?deleted=1");
    exit;
} else {
    echo "Error deleting account: " . $stmt->error;
}
?>
