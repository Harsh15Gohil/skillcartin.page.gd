<?php
session_start();

// Redirect to signin if not logged in or not active
if (!isset($_SESSION['status']) || $_SESSION['status'] !== 'active') {
    header('Location: signin.php');
    exit();
}

// At this point the user is authenticated and active
// Connect to database (use your own credentials)
$db = mysqli_connect(
    'sql100.infinityfree.com',
    'if0_40307839',
    'Dsnparmar7805',
    'if0_40307839_users'
);

if (!$db) {
    // Log error in real app, show a friendly message for now
    $_SESSION['flash_error'] = 'Server error. Please try again later.';
    // Optionally redirect or show an error page
}

// Handle search input safely
$searchQuery = '';
if (isset($_GET['search'])) {
    // Use filter_input to get the raw value, then trim
    $rawSearch = filter_input(INPUT_GET, 'search', FILTER_UNSAFE_RAW);
    $searchQuery = trim((string) $rawSearch);
}

// Prepare and execute appropriate query
// Prepare and execute appropriate query
$users = [];
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

if ($searchQuery !== '') {
    $search = "%{$searchQuery}%";
    // exclude users with status = 'blocked'
    $sql = "SELECT * FROM users WHERE id != ? AND (status IS NULL OR status != 'blocked') AND (name LIKE ? OR city LIKE ? OR skill LIKE ? OR language LIKE ?)";
    if ($stmt = $db->prepare($sql)) {
        $stmt->bind_param('issss', $userId, $search, $search, $search, $search);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $users = $result->fetch_all(MYSQLI_ASSOC);
        }
        $stmt->close();
    } else {
        $_SESSION['flash_error'] = 'Database query failed.';
    }
} else {
    $sql = "SELECT * FROM users WHERE id != ? AND (status IS NULL OR status != 'blocked')";
    if ($stmt = $db->prepare($sql)) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $users = $result->fetch_all(MYSQLI_ASSOC);
        }
        $stmt->close();
    } else {
        $_SESSION['flash_error'] = 'Database query failed.';
    }
}

// Close DB connection (you can also keep it open for later operations)
mysqli_close($db);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - SkillCart</title>

  <!-- External styles (optional) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
      margin-right: 0px;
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
 
.search-bar {
  text-align: center;
  margin: 25px 0;
}

.search-bar input[type="text"] {
  padding: 10px 15px;
  width: 300px;
  border-radius: 8px;
  border: 1px solid #ccc;
  outline: none;
  font-size: 14px;
}

.search-bar button {
  padding: 10px 15px;
  background: #0077b6;
  border: none;
  color: #fff;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  margin-left: 5px;
}

.search-bar button:hover {
  background: #005f8c;
}

/* Horizontal cards */
.users-container {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 0 20px 40px 20px;
  max-width: 1100px;
  margin: 0 auto;
}

.user-card {
  display: flex;
  align-items: center;
  background: #fff;
  border-radius: 12px;
  padding: 15px;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
  transition: transform 0.3s, box-shadow 0.3s;
}

.user-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.user-photo {
  flex: 0 0 80px;
  height: 80px;
  border-radius: 50%;
  border: 2px solid #0077b6;
  overflow: hidden;
  margin-right: 20px;
}

.user-photo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.user-info {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.user-info h3 {
  margin: 0;
  color: #0077b6;
  font-size: 18px;
}

.user-details {
  display: flex;
  flex-wrap: wrap;
  gap: 15px;
  font-size: 14px;
  color: #0d1b2a;
}

.user-details span {
  display: flex;
  align-items: center;
  gap: 5px;
}

.user-details i {
  color: #0077b6;
}

.description {
  font-size: 13px;
  color: #333;
  margin-top: 5px;
  line-height: 1.2em;
  max-height: 2.4em; /* two lines */
  overflow: hidden;
  text-overflow: ellipsis;
}

.connect-btn {
  background: #f9d342;
  border: none;
  padding: 10px 15px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.3s;
  margin-left: 15px;
  white-space: nowrap;
}

.connect-btn:hover {
  background: #e6c200;
}

.connect-form {
  margin-top: 10px;
  padding: 10px;
  border-radius: 8px;
  background: #f7f7f7;
  border: 1px solid #eee;
  width: 100%;
  box-sizing: border-box;
}

.connect-form textarea {
  width: 100%;
  box-sizing: border-box;
  border-radius: 6px;
  padding: 6px;
  resize: vertical;
  font-family: inherit;
}

.connect-msg {
  margin-top: 8px;
  font-size: 14px;
}

/* welcome banner right after navbar */
.welcome-banner {
  text-align: center;
  padding: 12px 16px;
  background: #f0fbff;
  color: #0077b6;
  font-weight: 600;
  border-bottom: 1px solid #e6f2f8;
}

@media screen and (max-width: 400px) {
  .user-card {
    flex-direction: column;
    align-items: flex-start;
  }

  .connect-btn {
    margin-left: 0;
    margin-top: 10px;
  }

  .search-bar input[type="text"] {
    width: 90%;
    max-width: 420px;
  }

  /* Logo styles */
  .logo {
    margin-left: 0px;
    margin-right: 5px;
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
}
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
    <li><a href="profile.php">Profile</a></li>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</nav>

  <!-- Welcome message placed after the navbar -->
  <?php
    // Use session username (fallback to name or generic 'User')
    $displayName = $_SESSION['username'] ?? $_SESSION['name'] ?? 'User';
  ?>
  <h1 class="welcome-banner">
    <?= 'Welcome ' . htmlspecialchars($displayName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ', to SkillCart' ?>
  </h1>

  <div class="search-bar">
    <form method="GET" action="">
      <input
        type="text"
        name="search"
        style = "margin-bottom: 4px;"
        placeholder="Search by name, city, skill, language..."
        value="<?= htmlspecialchars($searchQuery, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
      >
      <button type="submit"><i class="fas fa-search"></i> Search</button>
    </form>
  </div>

  <div class="users-container">
    <?php if (!empty($users)): ?>
      <?php foreach ($users as $user): ?>
        <div class="user-card" data-user-id="<?= (int)$user['id'] ?>">
          <div class="user-photo">
            <?php
            $photo = !empty($user['profile_photo'])
              ? $user['profile_photo']
              : 'https://t4.ftcdn.net/jpg/03/32/59/65/360_F_332596535_lAdLhf6KzbW6PWXBWeIFTovTii1drkbT.jpg';
            ?>
            <img src="<?= htmlspecialchars($photo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="Profile">
          </div>

          <div class="user-info">
            <h3><?= htmlspecialchars($user['name'] ?? 'Unnamed', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>

            <div class="user-details">
              <span><i class="fas fa-city"></i> <?= htmlspecialchars($user['city'] ?? '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
              <span><i class="fas fa-tools"></i> <?= htmlspecialchars($user['skill'] ?? '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
              <span><i class="fas fa-language"></i> <?= htmlspecialchars($user['language'] ?? '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            </div>

            <p class="description"><?= htmlspecialchars($user['description'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
          </div>

          <?php if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] !== (int)$user['id']): ?>
            <div style="display:flex; flex-direction:column; align-items:flex-end;">
              <button class="connect-btn" data-recipient="<?= (int)$user['id'] ?>">Connect</button>

              <!-- Hidden inline connect form (will be toggled visible) -->
              <div class="connect-form" id="connect-form-<?= (int)$user['id'] ?>" style="display:none; width:320px;">
                <form class="send-request-form" data-recipient="<?= (int)$user['id'] ?>">
                  <input type="hidden" name="recipient_id" value="<?= (int)$user['id'] ?>">
                  <div style="margin-bottom:6px;">
                    <label style="margin-right:8px;"><input type="radio" name="requested_mode" value="online" checked> Online</label>
                    <label><input type="radio" name="requested_mode" value="offline"> Offline</label>
                  </div>
                  <div style="margin-bottom:6px;">
                    <textarea name="sender_note" placeholder="Optional note (what you'd like to learn/teach)" rows="3"></textarea>
                  </div>
                  <div style="display:flex; gap:6px;">
                    <button type="submit" style="background:#0077b6; color:#fff; border:none; padding:8px 10px; border-radius:6px; cursor:pointer;">Send</button>
                    <button type="button" class="cancel-request" style="background:#eee; border:none; padding:8px 10px; border-radius:6px; cursor:pointer;">Cancel</button>
                  </div>
                  <div class="connect-msg" style="display:none;"></div>
                </form>
              </div>
            </div>
          <?php else: ?>
            <!-- Optionally hide connect button for self or show something else -->
            <div style="width:120px; text-align:center; color:#666; font-size:13px;">This is you</div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p style="text-align:center;">No users found.</p>
    <?php endif; ?>
  </div>

  <!-- --- Connect JS: toggling + AJAX send_request --- -->
  <script>
    (function(){
      // Toggle connect form visibility
      document.addEventListener('click', function(e){
        // Open form
        if (e.target && e.target.classList.contains('connect-btn')) {
          const recipient = e.target.dataset.recipient;
          const form = document.getElementById('connect-form-' + recipient);
          if (form) {
            form.style.display = (form.style.display === 'none' || form.style.display === '') ? 'block' : 'none';
          }
        }

        // Cancel
        if (e.target && e.target.classList.contains('cancel-request')) {
          const formParent = e.target.closest('.connect-form');
          if (formParent) formParent.style.display = 'none';
        }
      });

      // Delegate submit for all send-request-form
      document.addEventListener('submit', function(evt){
        const form = evt.target;
        if (!form.classList.contains('send-request-form')) return;
        evt.preventDefault();

        const formData = new FormData(form);
        const msgDiv = form.querySelector('.connect-msg');
        if (msgDiv) { msgDiv.style.display = 'block'; msgDiv.innerText = 'Sending...'; }

        fetch('send_request.php', {
          method: 'POST',
          credentials: 'same-origin',
          body: formData
        }).then(function(res){
          return res.json();
        }).then(function(json){
          if (msgDiv) {
            if (json && json.success) {
              msgDiv.style.color = 'green';
              msgDiv.innerText = 'Request sent ✔';
              // hide form after a moment
              setTimeout(function(){
                const container = form.closest('.connect-form');
                if (container) {
                  container.style.display = 'none';
                  msgDiv.style.display = 'none';
                  msgDiv.style.color = '';
                  form.reset();
                }
              }, 900);
            } else {
              msgDiv.style.color = 'crimson';
              msgDiv.innerText = 'Error: ' + (json && json.message ? json.message : 'Could not send request');
            }
          }
        }).catch(function(err){
          if (msgDiv) {
            msgDiv.style.display = 'block';
            msgDiv.style.color = 'crimson';
            msgDiv.innerText = 'Network error';
          }
        });
      });
    })();
  </script>
</body>
</html>
