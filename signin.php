<?php
session_start();

$db = mysqli_connect('sql100.infinityfree.com', 'if0_40307839', 'Dsnparmar7805', 'if0_40307839_users');
if (!$db) {
    $_SESSION['flash_error'] = 'Server error. Please try again later.';
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $uname = trim($_POST['uname'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($uname === '' || $password === '') {
            $_SESSION['flash_error'] = 'Both fields are required.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }

        // Fetch user by username or email
        $sql = 'SELECT id, username, email, password_hash, skill, city, status 
                FROM users 
                WHERE username = ? OR email = ? 
                LIMIT 1';
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            $_SESSION['flash_error'] = 'Server database error.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }

        $stmt->bind_param('ss', $uname, $uname);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $row = $result->fetch_assoc()) {
            $hash = $row['password_hash'];

            // ✅ Step 4: Check if user is blocked before verifying password
            if ($row['status'] === 'blocked') {
                $_SESSION['flash_error'] = 'Your account has been blocked by the admin. Please contact support.';
                $stmt->close();
                mysqli_close($db);
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
            }

            // Verify password
            if (password_verify($password, $hash)) {
                session_regenerate_id(true); // prevents session fixation

                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['status'] = 'active';

                $stmt->close();
                mysqli_close($db);

                // Redirect based on missing info
                if (empty($row['city']) || empty($row['skill'])) {
                    header('Location: additional_info.php');
                    exit;
                } else {
                    header('Location: dashboard.php');
                    exit;
                }
            } else {
                $_SESSION['flash_error'] = 'Invalid credentials.';
            }
        } else {
            $_SESSION['flash_error'] = 'Invalid credentials.';
        }

        $stmt->close();
        mysqli_close($db);
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}
?>
<html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Sign In - SkillCart</title>
  <link rel="stylesheet" href="incss.css" />
  <style>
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
      #admin{border: 1; border-radius: 48%; color: white; background-color: #0d1b2a; text-decoration: none; margin-left: 230px;}  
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
       #admin{
              border: 1; border-radius: 48%; color: white; background-color: #0d1b2a; text-decoration: none; margin-left: 70px;
          }
     }
  </style>
</head>

<body>
    <nav class="navbar">
        <a href="index.html" class="logo"><img class="lo" src="logo.png" height="50px" width="50px"><h2>SkillCart</h2></a>
        <ul class="nav-links">
            <li><h2><a href="signup.php">Register</a></h2></li>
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
      <h2 id="register-heading">User Login</h2>

      <form action="<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES | ENT_SUBSTITUTE) ?>" method="POST" novalidate>
        
        <label for="uname">Email - Username</label>
        <input id="uname" name="uname" type="text" placeholder="Enter email or username" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="new-password" minlength="8">

        <button type="submit">Sign In</button>

        <p class="meta">Don't have an account? <a href="signup.php">Sign Up</a></p>
      </form>
    </main>
               <br><h2><a href="asignin.php" id="admin">&nbsp;&nbsp;&nbsp;&nbsp;Admin Sign In&nbsp;&nbsp;&nbsp;&nbsp;</a></h2>

    <footer style="text-align:center;margin-top:18px;color:#666;">
      <p>&copy; 2025 SkillCart. All Rights Reserved.</p>
    </footer>
  </div>
</body>
</html>