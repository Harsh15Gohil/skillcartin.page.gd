<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: signin.php");
    exit;
}

// Database connection
$db = mysqli_connect('sql100.infinityfree.com', 'if0_40307839', 'Dsnparmar7805', 'if0_40307839_users');
if (!$db) {
    die("Database connection failed: " . mysqli_connect_error());
}

$uid = (int) $_SESSION['user_id'];

// Fetch user info
$stmt = $db->prepare("SELECT name, city, skill, description, language, profile_photo FROM users WHERE id = ?");
if ($stmt === false) {
    die("Prepare failed: " . htmlspecialchars($db->error));
}
$stmt->bind_param("i", $uid);
$stmt->execute();
$result = $stmt->get_result();
$user = $result ? $result->fetch_assoc() : null;
$stmt->close();

$error = "";
$success = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Trim inputs and protect against nulls
    $name = trim($_POST['name'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $skill = trim($_POST['skill'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $language = trim($_POST['language'] ?? '');
    $photoPath = null;

    // Validate required fields
    if ($name === '' || $city === '' || $skill === '' || $description === '' || $language === '') {
        $error = "Please fill all fields.";
    }

    // Handle photo upload if provided
    if (isset($_FILES['photo']) && !empty($_FILES['photo']['name'])) {
        if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            $error = "File upload error (code " . intval($_FILES['photo']['error']) . ").";
        } else {
            // Validate MIME type using Fileinfo
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $_FILES['photo']['tmp_name']);
            finfo_close($finfo);

            $allowed = ['image/jpeg', 'image/png', 'image/gif'];
            if (!in_array($mime, $allowed, true)) {
                $error = "Only JPG, PNG, and GIF images allowed.";
            } else {
                // Create uploads dir if not exists
                if (!is_dir(__DIR__ . '/uploads')) {
                    if (!mkdir(__DIR__ . '/uploads', 0755, true)) {
                        $error = "Failed to create uploads directory.";
                    }
                }

                if (!$error) {
                    $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $safeName = 'user_' . $uid . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                    $destination = __DIR__ . '/uploads/' . $safeName;

                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
                        // store path relative to web root (adjust if your app uses different structure)
                        $photoPath = 'uploads/' . $safeName;
                    } else {
                        $error = "Failed to move uploaded file.";
                    }
                }
            }
        }
    }

    // If no validation errors, update DB
    if (!$error) {
        if ($photoPath) {
            $stmt = $db->prepare("UPDATE users SET name = ?, city = ?, skill = ?, description = ?, language = ?, profile_photo = ? WHERE id = ?");
            if ($stmt === false) {
                $error = "Prepare failed: " . htmlspecialchars($db->error);
            } else {
                $stmt->bind_param("ssssssi", $name, $city, $skill, $description, $language, $photoPath, $uid);
            }
        } else {
            $stmt = $db->prepare("UPDATE users SET name = ?, city = ?, skill = ?, description = ?, language = ? WHERE id = ?");
            if ($stmt === false) {
                $error = "Prepare failed: " . htmlspecialchars($db->error);
            } else {
                $stmt->bind_param("sssssi", $name, $city, $skill, $description, $language, $uid);
            }
        }

        if (empty($error)) {
            if ($stmt->execute()) {
                $_SESSION['flash_success'] = "Profile updated successfully!";
                // Redirect to profile page (adjust path if needed)
                header("Location: ../profile.php");
                exit;
            } else {
                $error = "Error updating profile: " . htmlspecialchars($stmt->error);
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile - SkillCart</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="styles.css" />
    <style>
        :root{
            --brand: #0d1b2a;
            --accent: #0077b6;
            --bg: #f4f7fb;
            --card-bg: #ffffff;
            --radius: 10px;
            --gap: 14px;
            --max-width: 1100px;
        }

        *{box-sizing: border-box}
        body{
            margin:0;
            font-family: "Poppins", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
            background: var(--bg);
            color: #122;
            -webkit-font-smoothing:antialiased;
        }

        /* NAVBAR - kept same structure/markup as requested */
        .navbar{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            padding:12px 18px;
        }
        .navbar .logo{
            display:flex;
            align-items:center;
            gap:12px;
            text-decoration:none;
            color:#ffffff;
        }
        .navbar .logo img.lo{
            height:50px;
            width:50px;
            object-fit:cover;
            border-radius:50%;
            display:block;
        }
        .navbar .logo h2{
            margin:0;
            font-size:2rem;
            color:#ffffff;
        }
        .nav-links{
            list-style:none;
            margin:0;
            padding:0;
            display:flex;
            align-items:center;
            gap:12px;
        }
        .nav-links a{
            text-decoration:none;
            color:var(--brand);
            font-weight:600;
        }
       .nav-links li a {
            font-size: x-large;
        }

        /* Page container */
        .wrap{
            max-width: var(--max-width);
            margin: 22px auto;
            padding: 0 18px;
        }

        .container {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: 0 6px 20px rgba(18,34,56,0.06);
        }

        h2{
            margin:0 0 8px;
            font-size:1.4rem;
            color:var(--brand);
        }

        .flash{
            padding:10px 12px;
            border-radius:8px;
            margin-bottom:12px;
            font-weight:600;
        }
        .flash-success{
            background: #e6f5ee;
            color: #0a6b34;
        }
        .flash-error{
            background: #fff3f3;
            color: #b23a3a;
        }

        /* Form layout - mobile first */
        form{
            display:grid;
            grid-template-columns: 1fr;
            gap: var(--gap);
        }

        .form-row{
            display:flex;
            flex-direction:column;
            gap:6px;
        }

        label{ font-weight:600; color:#333; font-size:0.95rem; }
        input[type="text"], textarea{
            padding:10px 12px;
            border:1px solid #dcdfe6;
            border-radius:8px;
            font-size:15px;
            width:100%;
            background: #fff;
        }
        textarea{ min-height:100px; resize:vertical; }

        /* profile photo area */
        .profile-photo-wrapper{
            display:flex;
            align-items:center;
            gap:12px;
            flex-direction:column;
            text-align:center;
        }
        .profile-photo{
            width:150px;
            height:150px;
            object-fit:cover;
            border-radius:50%;
            border:3px solid var(--brand);
            display:block;
            background:#fafafa;
        }
        .photo-actions{
            display:flex;
            gap:8px;
            align-items:center;
        }
        .btn{
            display:inline-block;
            padding:10px 12px;
            border-radius:8px;
            border:none;
            background:var(--accent);
            color:#fff;
            cursor:pointer;
            font-weight:600;
        }
        .btn.secondary{
            background:#efefef;
            color:#222;
            border:1px solid #ddd;
        }

        .error{
            color:#b23a3a;
            font-weight:600;
            text-align:center;
        }

        footer{ text-align:center; padding:18px 0; color:#666; font-size:14px; margin-top:18px; }

        /* Wider screens: show form + photo side-by-side */
        @media(min-width:768px){
            .container{
                padding:24px;
            }
            form{
                grid-template-columns: 1fr 320px;
                align-items:start;
            }
            .profile-photo-wrapper{ align-self:start; }
        }

        /* Larger screens: comfortable widths */
        @media(min-width:1100px){
            .wrap{ padding:0 24px; }
            .container{ padding:30px; }
        }

        /* Small tweaks for very small devices */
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
            gap: 0px;
          }  
         .navbar .logo h2{
            margin:0;
            font-size:2rem;
            color:#ffffff;
        }
         .nav-links li a {
            font-size: x-large;
        }
      }

        /* visually hide file input but keep it accessible */
        input[type="file"]{
            position:absolute;
            left:-9999px;
            width:1px;
            height:1px;
            overflow:hidden;
        }

        /* helper layout for submit button when in two-column */
        .actions{
            margin-top:6px;
        }
        .actions .btn{
            width:100%;
        }
        @media(min-width:768px){
            .actions .btn{ width:100%; }
        }
    </style>
</head>

<body>
    <nav class="navbar" role="navigation" aria-label="Main navigation">
        <!-- keep same navbar markup as requested -->
        <a href="dashboard.php" class="logo"><img class="lo" src="logo.png" height="50" width="50" alt="SkillCart logo"><h2>SkillCart</h2></a>
        <ul class="nav-links">
            <li><a href="profile.php">Profile</a></li>
        </ul>
    </nav>

    <div class="wrap">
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

        <div class="container" role="main" aria-labelledby="edit-profile-heading">
            <h2 id="edit-profile-heading">Edit Profile</h2>

            <?php if ($error) : ?>
                <p class="error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" novalidate>
                <!-- left column: inputs -->
                <div class="profile-photo-wrapper" aria-label="Profile photo">
                    <?php
                    $photo = !empty($user['profile_photo']) ? $user['profile_photo'] : 'https://t4.ftcdn.net/jpg/03/32/59/65/360_F_332596535_lAdLhf6KzbW6PWXBWeIFTovTii1drkbT.jpg';
                    ?>
                    <img id="profilePreview" src="<?= htmlspecialchars($photo) ?>" alt="Profile Photo" class="profile-photo">

                    <div class="photo-actions">
                        <label for="photoInput" class="btn" style="cursor:pointer;">Choose Photo</label>
                        <input id="photoInput" type="file" name="photo" accept="image/*" aria-label="Upload profile photo">
                    </div>
                    <small style="color:#666; margin-top:8px; display:block;">Recommended: square image, at least 300×300px.</small>
                </div>
                <div>
                    <div class="form-row">
                        <label for="name">Name</label>
                        <input id="name" type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
                    </div>

                    <div class="form-row">
                        <label for="city">City</label>
                        <input id="city" type="text" name="city" value="<?= htmlspecialchars($user['city'] ?? '') ?>" required>
                    </div>

                    <div class="form-row">
                        <label for="skill">Skill</label>
                        <input id="skill" type="text" name="skill" value="<?= htmlspecialchars($user['skill'] ?? '') ?>" required>
                    </div>

                    <div class="form-row">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" maxlength="100" rows="4" required><?= htmlspecialchars($user['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <label for="language">Preferred Language</label>
                        <input id="language" type="text" name="language" value="<?= htmlspecialchars($user['language'] ?? '') ?>" required>
                    </div>

                    <div class="actions">
                        <button type="submit" class="btn">Save Changes</button>
                    </div>
                </div>

                <!-- right column: profile photo + upload -->
                    
            </form>
        </div>

        <footer>&copy; <?= date('Y') ?> SkillCart. All Rights Reserved.</footer>
    </div>

    <script>
        // Small client-side preview for a better UX (optional, unobtrusive)
        (function(){
            const input = document.getElementById('photoInput');
            const preview = document.getElementById('profilePreview');
            if (!input || !preview) return;

            input.addEventListener('change', function(e){
                const file = input.files && input.files[0];
                if (!file) return;
                if (!file.type.startsWith('image/')) return;

                const reader = new FileReader();
                reader.onload = function(evt){
                    preview.src = evt.target.result;
                };
                reader.readAsDataURL(file);
            });
        })();
    </script>
</body>
</html>
