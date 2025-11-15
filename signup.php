<?php
session_start();

/*
  register.php
  - Single-file registration form + processing
  - Required DB table columns: id, name, username, email, password (VARCHAR(255))
  - Adjust DB credentials and column names if your schema differs
*/

// DB connection (hostname, username, password, database)
$db = mysqli_connect('sql100.infinityfree.com', 'if0_40307839', 'Dsnparmar7805', 'if0_40307839_users');
if (!$db) {
    http_response_code(500);
    // don't reveal DB details to users in production
    $_SESSION['flash_error'] = 'Server database error.';
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// helper: password validation
function valid_password(string $password): bool {
    return (bool) preg_match('/^(?=.{8,}$)(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).*$/', $password);
}

// If form submitted, handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];

    // collect + sanitize
    $name = trim($_POST['name'] ?? '');
    $uname = trim($_POST['uname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $cnfpassword = $_POST['cnfpassword'] ?? '';

    // basic validation
    if ($name === '' || $uname === '' || $email === '' || $password === '') {
        $errors[] = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    } elseif (!valid_password($password)) {
        $errors[] = 'Password must be at least 8 characters and include at least one capital latter and one number and one special character.';
    } elseif ($password !== $cnfpassword) {
        $errors[] = 'Passwords do not match.';
    }

    // If validation passed, check uniqueness and insert
    if (empty($errors)) {
        // check if username or email already exists (limit 1)
        $check_sql = 'SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1';
        $stmt = $db->prepare($check_sql);
        if (!$stmt) {
            $errors[] = 'Database error.';
        } else {
            $stmt->bind_param('ss', $uname, $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = 'Username or email already exists.';
            }
            $stmt->close();
        }
    }

    // Insert user if still no errors
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        // IMPORTANT: this uses column name `password` — change if your table uses a different column
        $insert_sql = 'INSERT INTO users (name, username, email, password_hash) VALUES (?, ?, ?, ?)';
        $insert_stmt = $db->prepare($insert_sql);
        if (!$insert_stmt) {
            $errors[] = 'Database error during registration.';
        } else {
            $insert_stmt->bind_param('ssss', $name, $uname, $email, $hashed_password);
            if ($insert_stmt->execute()) {
                $_SESSION['flash_success'] = 'Registration successful. You can now sign in.';
                $insert_stmt->close();
                mysqli_close($db);
                // PRG pattern to prevent form resubmission
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
            } else {
                $errors[] = 'Error during registration. Please try again.';
            }
            $insert_stmt->close();
        }
    }

    // store errors in session and redirect (PRG)
    if (!empty($errors)) {
        // join errors with <br> and escape
        $safe = array_map(function($e){ return htmlspecialchars($e, ENT_QUOTES | ENT_SUBSTITUTE); }, $errors);
        $_SESSION['flash_error'] = implode('<br>', $safe);
        mysqli_close($db);
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// ---------- show form (GET or after redirect) ----------
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Register - SkillCart</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    /* Minimal styling for clarity */
    #register-heading { text-align: center;}
    body { font-family: Arial, Helvetica, sans-serif; background:#f6f8fa; color:#111; }
    .container { max-width:720px; margin:28px auto; padding:18px; }
    .flash { padding:12px; border-radius:6px; margin-bottom:16px; }
    .flash-success { background:#e6ffed; color:#054e2a; border:1px solid #b7f3c6; }
    .flash-error { background:#ffe6e6; color:#661010; border:1px solid #f3b7b7; }
    .card { background:#fff; padding:20px; border-radius:8px; box-shadow:0 6px 18px rgba(17,24,39,0.06); }
    label { display:block; margin-top:12px; font-weight:600; }
    input { width:100%; padding:8px 10px; margin-top:6px; box-sizing:border-box; border:1px solid #ccc; border-radius:4px; }
    button { margin-top:16px; padding:10px 16px; border:none; border-radius:6px; background:#0d1b2a; color:#fff; cursor:pointer; }
    nav { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
    nav a { text-decoration:none; color:inherit; display:flex; align-items:center; gap:8px; }
    .meta { margin-top:12px; font-size:14px; }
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
        <a href="index.html" class="logo"><img class="lo" src="logo.png" height="50px" width="50px"><h2>SkillCart</h2></a>
        <ul class="nav-links">
            <li><h2><a href="signin.php">Sign&nbsp;In</a></h2></li>
        </ul>
    </nav>
   <div class="container">
    

    <?php
    if (!empty($_SESSION['flash_success'])) {
        echo '<div class="flash flash-success">' . htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES | ENT_SUBSTITUTE) . '</div>';
        unset($_SESSION['flash_success']);
    }
    if (!empty($_SESSION['flash_error'])) {
        // flash_error contains escaped text with <br> separators
        $err = str_replace(['&lt;br&gt;','&lt;br /&gt;','&lt;br/&gt;'], '<br>', htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES | ENT_SUBSTITUTE));
        echo '<div class="flash flash-error">' . $err . '</div>';
        unset($_SESSION['flash_error']);
    }
    ?>

    <main class="card" role="main" aria-labelledby="register-heading">
      <h2 id="register-heading">Create an account</h2>

      <form action="<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES | ENT_SUBSTITUTE) ?>" method="POST" novalidate>
        <label for="name">Name</label>
        <input id="name" name="name" type="text" required autocomplete="name">

        <label for="uname">Username</label>
        <input id="uname" name="uname" type="text" required autocomplete="username">

        <label for="email">Email</label>
        <input id="email" name="email" type="email" required autocomplete="email">

        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="new-password" minlength="8">

        <label for="cnfpassword">Confirm Password</label>
        <input id="cnfpassword" name="cnfpassword" type="password" required autocomplete="new-password" minlength="8">

        <button type="submit">Sign Up</button>

        <p class="meta">Already have an account? <a href="signin.php">Sign In</a></p>
      </form>
    </main>

    <footer style="text-align:center;margin-top:18px;color:#666;">
      <p>&copy; 2025 SkillCart. All Rights Reserved.</p>
    </footer>
  </div>
</body>
</html>
