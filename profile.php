<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: signin.php");
    exit;
}

// Connect to database
$db = mysqli_connect(
    'sql100.infinityfree.com',
    'if0_40307839',
    'Dsnparmar7805',
    'if0_40307839_users'
);
if (!$db) die("Database connection failed");

// -------------------- NEW: If admin blocked this account, force logout --------------------
// This runs on every page load. If user's status in DB is "blocked",
// destroy their session and redirect to signin with a flag.
$userId = (int) ($_SESSION['user_id'] ?? 0);
if ($userId > 0) {
    $checkSql = "SELECT status FROM users WHERE id = ? LIMIT 1";
    if ($checkStmt = $db->prepare($checkSql)) {
        $checkStmt->bind_param('i', $userId);
        $checkStmt->execute();
        $res = $checkStmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $status = $row['status'] ?? '';
            if ($status === 'blocked') {
                // Destroy session and redirect to signin with a 'blocked' flag
                // Close DB first
                $checkStmt->close();
                mysqli_close($db);

                // Clear session
                $_SESSION = [];
                if (ini_get("session.use_cookies")) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000,
                        $params["path"], $params["domain"],
                        $params["secure"], $params["httponly"]
                    );
                }
                session_destroy();

                // Redirect to signin with a flag so signin.php can show a message
                header("Location: signin.php?blocked=1");
                exit;
            }
        }
        $checkStmt->close();
    }
}
// -------------------- END NEW CODE --------------------


// helper: human-readable "time ago"
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    foreach ($string as $k => & $v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}

// Which section to show "all" for? expected values: 'incoming','accepted','sent'
$showSection = isset($_GET['show']) ? trim($_GET['show']) : '';

// Fetch user data (current logged-in user's own profile)
$query = "SELECT username, email, name, city, skill, description, language, profile_photo FROM users WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// ========== Incoming requests (pending) - default latest 3, unless show=incoming ==========
$incoming = [];
$incomingLimitSql = ($showSection === 'incoming') ? "" : "LIMIT 3";
$reqSql = "
    SELECT 
        r.id AS request_id,
        r.sender_id,
        r.requested_mode,
        r.sender_note,
        r.created_at,
        u.username AS sender_username,
        u.name      AS sender_name,
        u.city      AS sender_city,
        u.skill     AS sender_skill,
        u.language  AS sender_lang,
        u.profile_photo AS sender_photo
    FROM requests r
    JOIN users u ON u.id = r.sender_id
    WHERE r.recipient_id = ? AND r.status = 'pending'
    ORDER BY r.created_at DESC
    $incomingLimitSql
";
if ($reqStmt = $db->prepare($reqSql)) {
    $reqStmt->bind_param('i', $userId);
    $reqStmt->execute();
    $reqRes = $reqStmt->get_result();
    if ($reqRes) {
        $incoming = $reqRes->fetch_all(MYSQLI_ASSOC);
    }
    $reqStmt->close();
}

// ========== Requests you accepted (recipient view) - default latest 3, unless show=accepted ==========
$acceptedByMe = [];
$acceptedLimitSql = ($showSection === 'accepted') ? "" : "LIMIT 3";
$accSql = "
    SELECT
      r.id AS request_id,
      r.sender_id,
      r.requested_mode,
      r.sender_note,
      r.status,
      r.agreed_mode,
      r.response_note,
      r.created_at,
      r.responded_at,
      u.username AS sender_username,
      u.name     AS sender_name,
      u.profile_photo AS sender_photo
    FROM requests r
    JOIN users u ON u.id = r.sender_id
    WHERE r.recipient_id = ? AND r.status = 'accepted'
    ORDER BY r.responded_at DESC, r.created_at DESC
    $acceptedLimitSql
";
if ($accStmt = mysqli_prepare($db, $accSql)) {
    mysqli_stmt_bind_param($accStmt, 'i', $userId);
    mysqli_stmt_execute($accStmt);
    $accRes = mysqli_stmt_get_result($accStmt);
    if ($accRes) $acceptedByMe = mysqli_fetch_all($accRes, MYSQLI_ASSOC);
    mysqli_stmt_close($accStmt);
}

// ========== Requests I Sent (sender view) - default latest 3, unless show=sent ==========
$sentRequests = [];
$sentLimitSql = ($showSection === 'sent') ? "" : "LIMIT 3";
$sentSql = "
    SELECT
      r.id AS request_id,
      r.recipient_id,
      r.requested_mode,
      r.sender_note,
      r.status,
      r.agreed_mode,
      r.response_note,
      r.created_at,
      r.responded_at,
      u.username AS recipient_username,
      u.name     AS recipient_name,
      u.profile_photo AS recipient_photo
    FROM requests r
    JOIN users u ON u.id = r.recipient_id
    WHERE r.sender_id = ?
    ORDER BY r.created_at DESC
    $sentLimitSql
";
if ($sentStmt = $db->prepare($sentSql)) {
    $sentStmt->bind_param('i', $userId);
    $sentStmt->execute();
    $sentRes = $sentStmt->get_result();
    if ($sentRes) $sentRequests = $sentRes->fetch_all(MYSQLI_ASSOC);
    $sentStmt->close();
}

// Optional: banner after action
$actionMsg = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'accepted') $actionMsg = 'Request accepted successfully.';
    if ($_GET['msg'] === 'rejected') $actionMsg = 'Request rejected.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - SkillCart</title>
    <link rel="stylesheet" href="styles.css">
    <style>
                @import url('https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap');

/* Reset default styles and set box-sizing */


/* RESET */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

/* BASE BODY */
body {
    font-family: 'Exo 2', sans-serif;
    background: #f4f7fb;
    color: #333;
    line-height: 1.5;
    margin: 0;
    padding: 0;
}

/* NAVBAR */
/* ========== Responsive Navbar (Pure CSS Dropdown) ========== */
/* ===== Navbar Base ===== */
.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #0d1b2a;
  padding: 12px 20px;
  color: #fff;
  position: sticky;
  top: 0;
  z-index: 1000;
}

/* Left side: logo + text */
.nav-left {
  display: flex;
  align-items: center;
  gap: 5px;
  text-decoration: none;  
}

.logo {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  object-fit: cover;
}

.site-name {
  font-size: 2rem;
  font-weight: 700;
  color: #fff;
  font-family: 'Exo 2', sans-serif;
}

/* Right side: menu links */
.nav-links {
  list-style: none;
  display: flex;
}
        
   

.nav-links li a {
  color: #fff;
  text-decoration: none;
  font-weight: 500;
  transition: color 0.3s ease;
  display: block;
  text-align: center;
  font-size: 1.5em;
  
}

.nav-links li a:hover {
  color: #00f2fe;
}

@media screen and (max-width: 400px) {
         .logo {
          margin-left: 0px;
          margin-right: 10px;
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
    
        .nav-links li a {
  color: #fff;
  text-decoration: none;
  font-weight: 500;
  transition: color 0.3s ease;
  display: block;
  text-align: center;
  font-size: 15px;
  
}
}         
/* ===== Menu Button for Mobile ===== */
.menu-toggle {
  display: none; /* hidden checkbox */
}

.menu-icon {
  display: none; /* hidden on desktop */
  color: #fff;
  font-weight: 600;
  border: 2px solid #fff;
  padding: 6px 12px;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.menu-icon:hover {
  background: #00f2fe;
  color: #0d1b2a;
}

/* ===== Responsive ===== */
@media (max-width: 768px) {
            .nav-links li a {
  color: #fff;
  text-decoration: none;
  font-weight: 500;
  transition: color 0.3s ease;
  display: block;
  text-align: center;
  font-size: 15px;
  
}
  /* Hide links by default */
  .nav-links {
    display: none;
    position: absolute;
    top: 60px;
    right: -60px;
    background: #0d1b2a;
    flex-direction: column;
    width: 100px;
    border-radius: 8px;
    border: 1px solid #1b2b4a;
  }
   
  /* Show menu icon instead */
  .menu-icon {
    display: block;
  }

  /* Show links when checkbox is checked */
  .menu-toggle:checked ~ .nav-links {
    display: flex;
  }

  .nav-links li {
    text-align: center;
    width: 100%;
  }

  .nav-links li a {
    display: block;
    padding: 10px;
  }
}

/* CONTAINER */
.container {
    width: 90%;
    max-width: 1000px;
    margin: 40px auto;
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
    animation: fadeIn 0.6s ease-in-out;
}

/* BANNER */
.banner {
    margin: -10px auto 18px auto;
    max-width: 1000px;
    padding: 12px 16px;
    border-radius: 8px;
    background: #e8f7ee;
    color: #176b39;
    border: 1px solid #c6ebd3;
}

/* PROFILE PHOTO */
.profile-photo-wrapper {
    text-align: center;
    margin-bottom: 30px;
}
.profile-photo {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    cursor: pointer;
    transition: transform .3s ease;
}
.profile-photo-wrapper:hover .profile-photo {
    transform: scale(1.05);
}

/* PROFILE INFO */
.profile-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px 40px;
    margin-bottom: 30px;
}
.info-item {
    background: #f8fafc;
    padding: 15px 20px;
    border-radius: 8px;
    border: 1px solid #e0e6ed;
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}
.info-item strong {
    display: block;
    font-weight: 700;
    margin-bottom: 6px;
    color: #0077b6;
}
.info-item span {
    font-size: 16px;
    color: #333;
}

/* PROFILE ACTIONS */
.profile-actions {
    text-align: center;
    margin-top: 30px;
}
.btn {
    padding: 12px 25px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: all .3s ease;
    margin: 5px 10px;
    font-weight: 600;
}
.btn-edit { background: #0077b6; color: #fff; }
.btn-edit:hover { background: #005f8c; }
.btn-delete { background: #dc3545; color: #fff; }
.btn-delete:hover { background: #b02a37; }
.btn-cpass { background: #0077b6; color: #fff; }
.btn-cpass:hover { background: #005f8c; }

/* REQUEST SECTIONS */
.requests-section {
    margin-top: 38px;
}
.requests-header {
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:12px;
    flex-wrap: wrap;
    gap: 10px;
}
.requests-header h2 {
    margin: 0;
    color:#0d1b2a;
    font-size: 1.4rem;
}
.request-card {
    display:flex;
    flex-wrap: wrap;
    gap:16px;
    padding:14px;
    border-radius:10px;
    border:1px solid #e7ecf3;
    background:#fdfdfd;
    margin-bottom:12px;
}
.rq-photo {
    width:56px;
    height:56px;
    border-radius:50%;
    overflow:hidden;
    border:2px solid #0077b6;
    flex:0 0 56px;
}
.rq-photo img {
    width:100%;
    height:100%;
    object-fit:cover;
}
.rq-body { flex:1; min-width: 200px; }
.rq-row1 {
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    align-items:center;
}
.rq-name { font-weight:700; color:#0d1b2a; }
.rq-badge {
    font-size:12px;
    padding:3px 8px;
    border-radius:999px;
    background:#e6f1fb;
    color:#0b59a1;
    border:1px solid #cfe5fb;
}
.rq-meta { font-size:12px; color:#666; }
.rq-note {
    margin-top:6px;
    font-size:14px;
    color:#333;
    white-space:pre-wrap;
}
.rq-actions { margin-top:8px; }
.rq-actions .row {
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    align-items:center;
    margin-bottom:8px;
}
.rq-actions textarea {
    width:100%;
    min-height:60px;
    padding:8px;
    border-radius:8px;
    border:1px solid #e0e6ed;
    resize:vertical;
    font-family: inherit;
}
.rq-actions button {
    padding:10px 14px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    font-weight:600;
}
.rq-accept { background:#1b9c54; color:#fff; }
.rq-accept:hover { background:#158147; }
.rq-reject { background:#dc3545; color:#fff; }
.rq-reject:hover { background:#b02a37; }

/* VIEW ALL LINK */
.section-heading {
    display:flex;
    align-items:center;
    gap:12px;
    flex-wrap: wrap;
}
.view-all {
    margin-left:auto;
    font-size:14px;
    color:#0077b6;
    text-decoration:none;
    font-weight:600;
}
.view-all:hover { text-decoration:underline; }

/* FOOTER */
.footer {
    text-align: center;
    padding: 20px;
    margin-top: 40px;
    background: #0d1b2a;
    color: #fff;
}

/* ANIMATIONS */
@keyframes fadeIn {
    from { opacity:0; transform: translateY(20px); }
    to   { opacity:1; transform: translateY(0); }
}

/* ------------------- RESPONSIVE BREAKPOINTS ------------------- */

/* Medium screens (tablets) */
@media (max-width: 992px) {
    .profile-info {
        grid-template-columns: 1fr;
    }
    .btn {
        padding: 10px 20px;
    }
    .container {
        padding: 20px;
    }
}

/* Small screens (phones) */
@media (max-width: 300px) {
    .navbar {
        justify-content: center;
    }
    .nav-links {
        justify-content: center;
        gap: 10px;
        margin: 10px 0 0 0;
    }
    .container {
        width: 95%;
        padding: 15px;
    }
    .profile-photo {
        width: 100px;
        height: 100px;
    }
    .profile-info {
        grid-template-columns: 1fr;
    }
    .info-item span {
        font-size: 15px;
    }
    .btn {
        display: block;
        width: 100%;
        margin: 8px 0;
    }
    .request-card {
        flex-direction: column;
        align-items: flex-start;
    }
    .rq-photo {
        margin: 0 auto;
    }
    .rq-row1 {
        flex-direction: column;
        align-items: flex-start;
    }
    .requests-header h2 {
        font-size: 1.2rem;
    }
}

        /* reuse existing request badge styles if you need */
    </style>
</head>
<body>

 <nav class="navbar">
  <a class="nav-left" href="dashboard.php">
    <img src="logo.png" alt="Logo" class="logo">
    <span class="site-name">SkillCart</span>
  </a>

  <!-- Hidden checkbox to toggle menu -->
  <input type="checkbox" id="menu-toggle" class="menu-toggle">
  <label for="menu-toggle" class="menu-icon">☰ Menu</label>

  <ul class="nav-links">
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</nav>


    <?php if (!empty($actionMsg)): ?>
        <div class="banner"><?= htmlspecialchars($actionMsg, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="container">
        <h2>Your Profile</h2>

        <!-- Profile Photo -->
        <div class="profile-photo-wrapper">
            <?php
            $photo = !empty($user['profile_photo'])
                ? $user['profile_photo']
                : 'https://t4.ftcdn.net/jpg/03/32/59/65/360_F_332596535_lAdLhf6KzbW6PWXBWeIFTovTii1drkbT.jpg';
            ?>
            <img src="<?= htmlspecialchars($photo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="Profile Photo" class="profile-photo">
        </div>

        <div class="profile-info">
            <?php
            $fields = [
                'Username' => 'username',
                'Email' => 'email',
                'Name' => 'name',
                'City' => 'city',
                'Skill' => 'skill',
                'Description' => 'description',
                'Language' => 'language'
            ];
            foreach ($fields as $label => $key) {
                $value = !empty($user[$key]) ? $user[$key] : 'Not provided';
                echo "<div class='info-item'><strong>{$label}:</strong><span>" . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</span></div>";
            }
            ?>
        </div>

        <div class="profile-actions">
            <button class="btn btn-edit" onclick="window.location.href='edit.php'">✏️ Edit Profile</button>
            <button class="btn btn-delete" onclick="confirmDelete()">🗑️ Delete Account</button>
            <button class="btn btn-cpass" onclick="window.location.href='cpass.php'">🔐 Change Password</button>
        </div>

        <!-- ====================== Incoming Requests (section) ====================== -->
        <div id="incoming" class="requests-section" style="margin-top:28px;">
            <div class="requests-header section-heading">
                <h2>Incoming Requests</h2>
                <?php
                // If not already showing all, show View all; if already showing all, show "Show latest 3"
                if ($showSection === 'incoming') {
                    echo '<a class="view-all" href="#incoming" onclick="history.replaceState(null,\'\',window.location.pathname);">Show latest 3</a>';
                } else {
                    echo '<a class="view-all" href="?show=incoming#incoming">View all</a>';
                }
                ?>
            </div>

            <?php if (!empty($incoming)): ?>
                <?php foreach ($incoming as $rq): ?>
                    <div class="request-card">
                        <div class="rq-photo">
                            <?php
                            $sp = !empty($rq['sender_photo'])
                                ? $rq['sender_photo']
                                : 'https://t4.ftcdn.net/jpg/03/32/59/65/360_F_332596535_lAdLhf6KzbW6PWXBWeIFTovTii1drkbT.jpg';
                            ?>
                            <img src="<?= htmlspecialchars($sp, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="Sender">
                        </div>

                        <div class="rq-body">
                            <div class="rq-row1">
                                <div class="rq-name">
                                    <?= htmlspecialchars($rq['sender_name'] ?: $rq['sender_username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </div>
                                <div class="rq-badge">Requested: <?= htmlspecialchars($rq['requested_mode'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                                <div class="rq-meta">on <?= htmlspecialchars($rq['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                            </div>

                            <?php if (!empty($rq['sender_note'])): ?>
                                <div class="rq-note"><strong>Note:</strong> <?= nl2br(htmlspecialchars($rq['sender_note'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></div>
                            <?php endif; ?>

                            <form class="rq-actions" action="handle_request.php" method="post">
                                <input type="hidden" name="request_id" value="<?= (int)$rq['request_id'] ?>">

                                <div class="row">
                                    <label><input type="radio" name="agreed_mode" value="online" checked> Accept as Online</label>
                                    <label><input type="radio" name="agreed_mode" value="offline" style="margin-left:12px;"> Accept as Offline</label>
                                </div>

                                <div class="row">
                                    <textarea name="response_note" placeholder="Optional response note (schedule, location, clarifications)"></textarea>
                                </div>

                                <div class="row">
                                    <button type="submit" class="rq-accept" name="action" value="accept">Accept</button>
                                    <button type="submit" class="rq-reject" name="action" value="reject">Reject</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if ($showSection !== 'incoming' && count($incoming) > 0): ?>
                    <div style="text-align:center; margin-top:6px;">
                        <a href="?show=incoming#incoming" class="view-all">View all incoming requests</a>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <p style="color:#555;">No incoming requests.</p>
            <?php endif; ?>
        </div>
        <!-- ====================== /Incoming Requests ====================== -->

        <!-- ====================== Requests you accepted (section) ====================== -->
        <div id="accepted" class="accepted-requests-section" style="margin-top:30px;">
            <div class="section-heading requests-header">
                <h2>Requests you accepted</h2>
                <?php
                if ($showSection === 'accepted') {
                    echo '<a class="view-all" href="#accepted" onclick="history.replaceState(null,\'\',window.location.pathname);">Show latest 3</a>';
                } else {
                    echo '<a class="view-all" href="?show=accepted#accepted">View all</a>';
                }
                ?>
            </div>

            <?php if (!empty($acceptedByMe)): ?>
                <?php foreach ($acceptedByMe as $a): ?>
                    <?php
                        $sp = !empty($a['sender_photo']) ? $a['sender_photo'] : 'https://t4.ftcdn.net/jpg/03/32/59/65/360_F_332596535_lAdLhf6KzbW6PWXBWeIFTovTii1drkbT.jpg';
                        $who = htmlspecialchars($a['sender_name'] ?: $a['sender_username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $requested_mode = htmlspecialchars($a['requested_mode'] ?? '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $agreed_mode = htmlspecialchars($a['agreed_mode'] ?? $a['requested_mode'] ?? '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $sender_note = $a['sender_note'] ? nl2br(htmlspecialchars($a['sender_note'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) : '';
                        $response_note = $a['response_note'] ? nl2br(htmlspecialchars($a['response_note'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) : '';
                        $responded_at = $a['responded_at'] ?? $a['created_at'];
                        $timeago = time_elapsed_string($responded_at);
                    ?>
                    <div class="accepted-card" style="display:flex; gap:12px; padding:12px; border-radius:8px; border:1px solid #e7ecf3; background:#fff; margin-bottom:12px; align-items:flex-start;">
                        <div style="width:56px; height:56px; border-radius:50%; overflow:hidden; flex:0 0 56px; border:2px solid #0077b6;">
                            <a href="profile.php?user=<?= (int)$a['sender_id'] ?>" style="display:block; width:100%; height:100%;">
                                <img src="<?= htmlspecialchars($sp, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="photo" style="width:100%; height:100%; object-fit:cover;">
                            </a>
                        </div>

                        <div style="flex:1;">
                            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                <a href="profile.php?user=<?= (int)$a['sender_id'] ?>" style="text-decoration:none; color:inherit;">
                                    <strong style="font-size:15px;"><?= $who ?></strong>
                                </a>
                                <div style="font-size:12px; color:#0b59a1; background:#e6f1fb; padding:4px 8px; border-radius:999px; border:1px solid #cfe5fb;">
                                    Agreed: <?= $agreed_mode ?>
                                </div>
                                <div style="font-size:12px; color:#666; margin-left:auto;"><?= htmlspecialchars(date('d M Y, H:i', strtotime($responded_at)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> · <?= htmlspecialchars($timeago, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                            </div>

                            <?php if ($sender_note): ?>
                                <div style="margin-top:8px; color:#333;"><strong>Sender note:</strong> <div style="margin-top:6px;"><?= $sender_note ?></div></div>
                            <?php endif; ?>

                            <?php if ($response_note): ?>
                                <div style="margin-top:8px; color:#2d3748;"><strong>Your response:</strong> <div style="margin-top:6px;"><?= $response_note ?></div></div>
                            <?php endif; ?>

                            <div style="margin-top:10px; font-size:13px; color:#555;">
                                Requested: <?= $requested_mode ?>
                                <?php if (!empty($a['created_at'])): ?>
                                    · Requested on <?= htmlspecialchars(date('d M Y', strtotime($a['created_at'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if ($showSection !== 'accepted' && count($acceptedByMe) > 0): ?>
                    <div style="text-align:center; margin-top:6px;">
                        <a href="?show=accepted#accepted" class="view-all">View all accepted requests</a>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <p style="color:#555;">You haven't accepted any requests yet.</p>
            <?php endif; ?>
        </div>
        <!-- ====================== /Requests you accepted ====================== -->

        <!-- ====================== Requests I Sent (section) ====================== -->
        <div id="sent" class="sent-requests-section" style="margin-top:30px;">
            <div class="section-heading requests-header">
                <h2>Requests you sent</h2>
                <?php
                if ($showSection === 'sent') {
                    echo '<a class="view-all" href="#sent" onclick="history.replaceState(null,\'\',window.location.pathname);">Show latest 3</a>';
                } else {
                    echo '<a class="view-all" href="?show=sent#sent">View all</a>';
                }
                ?>
            </div>

            <?php if (!empty($sentRequests)): ?>
                <?php foreach ($sentRequests as $s): ?>
                    <?php
                        $rp = !empty($s['recipient_photo']) ? $s['recipient_photo'] : 'https://t4.ftcdn.net/jpg/03/32/59/65/360_F_332596535_lAdLhf6KzbW6PWXBWeIFTovTii1drkbT.jpg';
                        $who = htmlspecialchars($s['recipient_name'] ?: $s['recipient_username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $requested_mode = htmlspecialchars($s['requested_mode'] ?? '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $status = $s['status'] ?? 'pending';
                        $response_note = !empty($s['response_note']) ? nl2br(htmlspecialchars($s['response_note'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) : '';
                        $agreed_mode = htmlspecialchars($s['agreed_mode'] ?? '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $created_at = $s['created_at'] ?? null;
                        $responded_at = $s['responded_at'] ?? null;
                        $timeago = $responded_at ? time_elapsed_string($responded_at) : ($created_at ? time_elapsed_string($created_at) : '');
                    ?>
                    <div class="request-card" style="display:flex; gap:16px; padding:14px; border-radius:10px; border:1px solid #e7ecf3; background:#fff; margin-bottom:12px;">
                        <div class="rq-photo" style="flex:0 0 56px; width:56px; height:56px; border-radius:50%; overflow:hidden; border:2px solid #0077b6;">
                            <a href="profile.php?user=<?= (int)$s['recipient_id'] ?>" style="display:block; width:100%; height:100%;">
                                <img src="<?= htmlspecialchars($rp, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="Recipient" style="width:100%; height:100%; object-fit:cover;">
                            </a>
                        </div>

                        <div class="rq-body" style="flex:1;">
                            <div class="rq-row1" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                                <div class="rq-name" style="font-weight:700; color:#0d1b2a;">
                                    <a href="profile.php?user=<?= (int)$s['recipient_id'] ?>" style="text-decoration:none; color:inherit;"><?= $who ?></a>
                                </div>

                                <!-- status badge -->
                                <?php
                                    if ($status === 'pending') {
                                        echo '<div class="rq-badge" style="font-size:12px; padding:3px 8px; border-radius:999px; background:#fff4d6; color:#8a6500; border:1px solid #f0dca6;">Pending</div>';
                                    } elseif ($status === 'accepted') {
                                        echo '<div class="rq-badge" style="font-size:12px; padding:3px 8px; border-radius:999px; background:#e8f7ee; color:#176b39; border:1px solid #c6ebd3;">Accepted</div>';
                                    } else {
                                        echo '<div class="rq-badge" style="font-size:12px; padding:3px 8px; border-radius:999px; background:#fdecea; color:#7a1f12; border:1px solid #f5c6cb;">Rejected</div>';
                                    }
                                ?>

                                <div class="rq-meta" style="font-size:12px; color:#666; margin-left:auto;">
                                    <?= $created_at ? htmlspecialchars(date('d M Y, H:i', strtotime($created_at)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '' ?>
                                    <?= $timeago ? ' · ' . htmlspecialchars($timeago, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '' ?>
                                </div>
                            </div>

                            <div style="margin-top:8px; color:#333;">
                                <strong>Requested:</strong> <?= $requested_mode ?>
                            </div>

                            <?php if (!empty($s['sender_note'])): ?>
                                <div class="rq-note" style="margin-top:8px;"><strong>Your note:</strong> <?= nl2br(htmlspecialchars($s['sender_note'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></div>
                            <?php endif; ?>

                            <?php if ($status === 'pending'): ?>
                                <div style="margin-top:8px; font-size:14px; color:#555;">
                                    Waiting for recipient's response...
                                </div>
                            <?php else: ?>
                                <?php if ($status === 'accepted'): ?>
                                    <div style="margin-top:8px; font-size:14px; color:#176b39;"><strong>Recipient accepted</strong> (Agreed mode: <?= $agreed_mode ?>)</div>
                                <?php else: ?>
                                    <div style="margin-top:8px; font-size:14px; color:#7a1f12;"><strong>Recipient rejected this request</strong></div>
                                <?php endif; ?>

                                <?php if ($response_note): ?>
                                    <div style="margin-top:8px;"><strong>Recipient's message:</strong>
                                        <div style="margin-top:6px; color:#333;"><?= $response_note ?></div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($responded_at): ?>
                                    <div style="margin-top:8px; font-size:12px; color:#666;">
                                        Responded on <?= htmlspecialchars(date('d M Y, H:i', strtotime($responded_at)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if ($showSection !== 'sent' && count($sentRequests) > 0): ?>
                    <div style="text-align:center; margin-top:6px;">
                        <a href="?show=sent#sent" class="view-all">View all sent requests</a>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <p style="color:#555;">You haven't sent any requests yet.</p>
            <?php endif; ?>
        </div>
        <!-- ====================== /Requests I Sent ====================== -->

    </div> <!-- /.container -->

    <footer class="footer">
        <p>&copy; <?= date('Y') ?> SkillCart. All Rights Reserved.</p>
    </footer>

    <script>
        // simple helper to smooth-scroll to anchor if present
        (function(){
            if (window.location.hash) {
                var id = window.location.hash.substring(1);
                var el = document.getElementById(id);
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        })();

        function confirmDelete() {
            if (confirm("Are you sure you want to delete your account? This action cannot be undone.")) {
                window.location.href = "delete.php";
            }
        }
    </script>
</body>
</html>
