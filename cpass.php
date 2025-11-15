<?php
session_start();

/* CONFIG - change if needed */
$dbHost = 'sql100.infinityfree.com';
$dbUser = 'if0_40307839';
$dbPass = 'Dsnparmar7805';
$dbName = 'if0_40307839_users';
$usersPasswordColumn = 'password_hash'; // your column name

/* Helper: password policy */
function valid_password(string $password): bool {
    return (bool) preg_match('/^(?=.{8,}$)(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).*$/', $password);    
}

/* Require login (identify user by session user_id) */
if (empty($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit;
}

/* Connect to DB */
$db = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);
if (!$db) {
    http_response_code(500);
    $_SESSION['flash_error'] = 'Server error. Try again later.';
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

/* Handle POST (change password) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $errors = [];

    /* Basic validation */
    if ($current === '' || $new === '' || $confirm === '') {
        $errors[] = 'All fields are required.';
    } elseif ($new !== $confirm) {
        $errors[] = 'New passwords do not match.';
    } elseif (!valid_password($new)) {
        $errors[] = 'New password must be at least 8 characters and include at least one capital letter and one number and one special character.';
    }

    /* Verify current password */
    if (empty($errors)) {
        $userId = $_SESSION['user_id'];
        $stmt = $db->prepare("SELECT {$usersPasswordColumn} FROM users WHERE id = ? LIMIT 1");
        if (!$stmt) {
            $errors[] = 'Server error.';
        } else {
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $hash = $row[$usersPasswordColumn];
                if (!password_verify($current, $hash)) {
                    $errors[] = 'Current password is incorrect.';
                } else {
                    /* Optional: prevent reusing same password */
                    if (password_verify($new, $hash)) {
                        $errors[] = 'New password must be different from the current password.';
                    }
                }
            } else {
                $errors[] = 'User not found.';
            }
            $stmt->close();
        }
    }

    /* Update password if no errors */
    if (empty($errors)) {
        $new_hash = password_hash($new, PASSWORD_BCRYPT);
        $up = $db->prepare("UPDATE users SET {$usersPasswordColumn} = ? WHERE id = ?");
        if (!$up) {
            $_SESSION['flash_error'] = 'Server error during update.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
        $up->bind_param('si', $new_hash, $userId);
        if ($up->execute()) {
            $_SESSION['flash_success'] = 'Password changed successfully.';
            $up->close();
            mysqli_close($db);
            header("Refresh: 1; url=profile.php");
            exit;
        } else {
            $up->close();
            $errors[] = 'Could not update password. Please try again.';
        }
    }

    /* If errors exist, store in session and redirect (PRG) */
    if (!empty($errors)) {
        $safe = array_map(function($e){ return htmlspecialchars($e, ENT_QUOTES | ENT_SUBSTITUTE); }, $errors);
        $_SESSION['flash_error'] = implode('<br>', $safe);
        mysqli_close($db);
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

/* Show form (GET or after redirect) */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Change Password - SkillCart</title>
    <link rel="stylesheet" href="styles.css" />
  <style>
    body { font-family: Arial, Helvetica, sans-serif; background:#f6f8fa; color:#111; }
    .container { max-width:600px; margin:32px auto; padding:18px; }
    .card { background:#fff; padding:20px; border-radius:8px; box-shadow:0 6px 18px rgba(17,24,39,0.06); }
    label { display:block; margin-top:12px; font-weight:600; }
    input { width:100%; padding:8px 10px; margin-top:6px; box-sizing:border-box; border:1px solid #ccc; border-radius:4px; }
    button { margin-top:18px; padding:10px 16px; border:none; border-radius:6px; background:#0d6efd; color:#fff; cursor:pointer; }
    .flash { padding:12px; border-radius:6px; margin-bottom:16px; }
    .flash-success { background:#e6ffed; color:#054e2a; border:1px solid #b7f3c6; }
    .flash-error { background:#ffe6e6; color:#661010; border:1px solid #f3b7b7; }
    small { color:#666; display:block; margin-top:6px; }
  @media screen and (max-width: 400px) {
   .logo {
          margin-left: 0px;
          margin-right: 40px;
          font-family: 'Exo 2', sans-serif;
          font-weight: bold;
          color: #333;
          transition: color 0.3s ease, transform 0.3s ease;
          display: flex;
          align-items: center;
          gap: 1rem;
          text-decoration: none;
          cursor: pointer;
          font-size: 2rem;
        }
   .navbar a.logo {
    font-size: 1.5em;
    font-weight: bold;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 0px;
}    
}
  </style>
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="logo"><img class="lo" src="logo.png" height="50px" width="50px"><h2>SkillCart</h2></a>
        <ul class="nav-links">
            <li><h2><a href="profile.php">Profile</a></h2></li>
        </ul>
    </nav>
  <div class="container">
    <h2 style="text-align:center;">Change Password</h2>

    <?php
    if (!empty($_SESSION['flash_success'])) {
        echo '<div class="flash flash-success">' . htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES | ENT_SUBSTITUTE) . '</div>';
        unset($_SESSION['flash_success']);
    }
    if (!empty($_SESSION['flash_error'])) {
        $err = str_replace(['&lt;br&gt;','&lt;br /&gt;','&lt;br/&gt;'], '<br>', htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES | ENT_SUBSTITUTE));
        echo '<div class="flash flash-error">' . $err . '</div>';
        unset($_SESSION['flash_error']);
    }
    ?>

    <div class="card">
      <form action="<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES | ENT_SUBSTITUTE) ?>" method="POST" novalidate>
        <label for="current_password">Current Password</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password">

        <label for="new_password">New Password</label>
        <input id="new_password" name="new_password" type="password" required autocomplete="new-password" minlength="8">
        <small>Password must be at least 8 characters and include at least one capital letter and one number and one special character.</small>

        <label for="confirm_password">Confirm New Password</label>
        <input id="confirm_password" name="confirm_password" type="password" required autocomplete="new-password" minlength="8">

        <button type="submit">Change Password</button>
      </form>
    </div>
  </div>
</body>
</html>
```