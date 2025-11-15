<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: signin.php");
    exit;
}

$db = mysqli_connect('sql100.infinityfree.com', 'if0_40307839', 'Dsnparmar7805', 'if0_40307839_users');
if (!$db) die("Database connection failed");

$uid = $_SESSION['user_id'];
$error = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $city = trim($_POST['city']);
    $skill = trim($_POST['skill']);
    $description = trim($_POST['description']);
    $language = trim($_POST['language']);
    $photoPath = null;

    // Upload photo if provided
    if (!empty($_FILES['photo']['name'])) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($_FILES['photo']['type'], $allowed)) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $photoPath = "uploads/user_{$uid}_" . time() . ".{$ext}";
            if (!is_dir('uploads')) mkdir('uploads', 0755, true);
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $photoPath)) {
                $error = "Failed to upload photo.";
            }
        } else {
            $error = "Only JPG, PNG, and GIF images allowed.";
        }
    }

    if ($city && $skill && $description && $language && !$error) {
        if ($photoPath) {
            $stmt = $db->prepare("UPDATE users SET city=?, skill=?, description=?, language=?, profile_photo=? WHERE id=?");
            $stmt->bind_param("sssssi", $city, $skill, $description, $language, $photoPath, $uid);
        } else {
            $stmt = $db->prepare("UPDATE users SET city=?, skill=?, description=?, language=? WHERE id=?");
            $stmt->bind_param("ssssi", $city, $skill, $description, $language, $uid);
        }

        if ($stmt->execute()) {
            $_SESSION['flash_success'] = "Profile updated successfully!";
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Error updating information.";
        }
    } elseif (!$error) {
        $error = "Please fill all fields.";
    }
}

// Fetch existing user data
$stmt = $db->prepare("SELECT city, skill, description, language, profile_photo FROM users WHERE id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Additional Info - SkillCart</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap');
        /* Mobile-first responsive styles */
        :root{
            --brand: #0d1b2a;
            --brand-2: #1b263b;
            --bg-1: linear-gradient(135deg, #e3f2fd, #bbdefb);
            --radius: 12px;
            --gap: 1rem;
        }
        *{box-sizing: border-box}
        body {
                font-family: 'Exo 2', sans-serif;
            margin: 0;
            padding: 0;
            background: var(--bg-1);
            color: #0d1b2a;
            -webkit-font-smoothing:antialiased;
        }

        /* Header with centered logo */
        .navbar{
            display:flex;
            align-items:center;
            justify-content:center; /* center the logo */
            background: #0d1b2a;
            padding: 7px;
        }
        .logo{
            display:flex;
            align-items:center;
            gap:12px;
            text-decoration:none;
            color:var(--brand);
            user-select:none;
        }
        .logo img{
            height:70px;
            width:auto;
            display:block;
            border-radius: 50%;
        }
        .logo .brand-text{
            font-weight:700;
            font-size:3rem;
            letter-spacing:0.3px;
            color:#ffffff;
        }

        .logo:hover {
            transform: scale(1.05);
}

        /* Container */
        .container{
            width: clamp(320px, 92%, 900px);
            margin: 28px auto;
            background: #fff;
            padding: 28px 22px;
            border-radius: var(--radius);
            box-shadow: 0 6px 20px rgba(13,27,42,0.08);
            animation: fadeIn 0.45s ease-in-out;
        }

        @keyframes fadeIn{from{opacity:0; transform:translateY(12px)} to{opacity:1; transform:none}}

        h2{ text-align:center; color:var(--brand); margin:0 0 18px; font-size:1.4rem }

        form{ display:block }

        /* form grid: inputs + photo preview on larger screens */
        .form-grid{
            display:grid;
            grid-template-columns: 1fr;
            gap: var(--gap);
        }

        .left, .right{ }

        label{ display:block; font-weight:600; color:#333; margin-bottom:6px }

        input[type='text'], textarea, .file-input-label{
            width:100%;
            padding:12px 14px;
            border-radius:10px;
            border:1px solid #d4d9df;
            font-size:15px;
            background:#fff;
        }

        textarea{ min-height:100px; resize:vertical }

        input[type='file']{ display:none }

        /* custom file label */
        .file-input-label{
            display:inline-block;
            cursor:pointer;
            text-align:center;
        }

        .profile-photo{
            display:block;
            margin:10px auto 8px;
            max-width:160px;
            width:40%;
            aspect-ratio:1/1;
            object-fit:cover;
            border-radius:50%;
            border:3px solid var(--brand);
        }

        .photo-box{ text-align:center }

        button{
            background:var(--brand);
            color:#fff;
            font-size:16px;
            padding:12px 16px;
            border:none;
            border-radius:10px;
            cursor:pointer;
            width:100%;
            transition:transform .18s ease, background .18s ease;
        }
        button:hover{ transform:translateY(-2px); background:var(--brand-2) }

        p.error{
            background:#ffe6e6;
            padding:10px;
            border-radius:8px;
            border-left:5px solid #d32f2f;
            color:#d32f2f;
            font-weight:600;
        }

        footer{ text-align:center; margin-top:20px; color:#555; font-size:13px }

        /* Larger screens: make two-column layout */


        /* Small screens tweaks */
        @media(max-width:400px){
            .logo img{ height:50px; margin-left: 0px; }
            .logo .brand-text{ font-size:2.51rem }
            .container{ padding:20px }
            h2{ font-size:1.15rem }
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <!-- Replaced anchor with centered logo (image + text) -->
        <div class="logo" aria-label="SkillCart logo">
            <img src="logo.png" alt="SkillCart Logo">
            <div class="brand-text">SkillCart</div>
        </div>
    </nav>

    <div class="container">
        <h2>Complete Your Profile</h2>
        <?php if ($error) echo "<p class='error'>" . htmlspecialchars($error) . "</p>"; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="left">
                                        <div class="photo-box">
                        <label for="photo" class="file-input-label">
                            <?php if (!empty($userData['profile_photo'])): ?>
                                <img src="<?= htmlspecialchars($userData['profile_photo']) ?>" alt="Profile Photo" class="profile-photo">
                                <div style="margin-top:8px; font-weight:600; color:#333">Change Photo</div>
                            <?php else: ?>
                                <img src="pro.png" alt="Upload placeholder" class="profile-photo">
                                <div style="margin-top:8px; font-weight:600; color:#333">Upload Photo</div>
                            <?php endif; ?>
                        </label>
                        <input id="photo" type="file" name="photo" accept="image/*">
                        <div style="margin-top:12px; font-size:13px; color:#555">Recommended: square image, at least 300×300px.</div>
                    </div>
                    <div style="margin-bottom:14px">
                        <label for="city">City:</label>
                        <input id="city" type="text" name="city" placeholder="Enter your city" value="<?= htmlspecialchars($userData['city'] ?? '') ?>" required>
                    </div>

                    <div style="margin-bottom:14px">
                        <label for="skill">Your Skill:</label>
                        <input id="skill" type="text" name="skill" placeholder="Enter your primary skill" value="<?= htmlspecialchars($userData['skill'] ?? '') ?>" required>
                    </div>

                    <div style="margin-bottom:14px">
                        <label for="description">Description:</label>
                        <textarea id="description" maxlength="100" name="description" rows="4" placeholder="Write a short bio..." required><?= htmlspecialchars($userData['description'] ?? '') ?></textarea>
                    </div>

                    <div style="margin-bottom:18px">
                        <label for="language">Preferred Language:</label>
                        <input id="language" type="text" name="language" placeholder="e.g., English, Hindi" value="<?= htmlspecialchars($userData['language'] ?? '') ?>" required>
                    </div>


                                        <div>
                        <button type="submit">Save &amp; Continue</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <footer>&copy; 2025 SkillCart. All Rights Reserved.</footer>
</body>

</html>
