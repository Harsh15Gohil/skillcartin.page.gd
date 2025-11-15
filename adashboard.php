<?php
session_start();

if (!isset($_SESSION['status']) || $_SESSION['status'] !== 'activated') {
    header('Location: asignin.php');
    exit();
}

// Database connection details
$host = 'sql100.infinityfree.com';
$user = 'if0_40307839';
$pass = 'Dsnparmar7805';
$dbname = 'if0_40307839_users';

// Connect to database
$db = mysqli_connect($host, $user, $pass, $dbname);

// Check connection
if (!$db) {
    die("Connection failed: " . mysqli_connect_error());
}

// Handle delete request
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $delete_sql = "DELETE FROM users WHERE id = ?";
    $stmt = mysqli_prepare($db, $delete_sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo "<script>alert('User deleted successfully!'); window.location='adashboard.php';</script>";
    exit();
}

// Handle block request
if (isset($_GET['block'])) {
    $id = intval($_GET['block']);
    $update_sql = "UPDATE users SET status = 'blocked' WHERE id = ?";
    $stmt = mysqli_prepare($db, $update_sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo "<script>alert('User blocked successfully!'); window.location='adashboard.php';</script>";
    exit();
}

// Handle unblock request
if (isset($_GET['unblock'])) {
    $id = intval($_GET['unblock']);
    $update_sql = "UPDATE users SET status = 'active' WHERE id = ?";
    $stmt = mysqli_prepare($db, $update_sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo "<script>alert('User unblocked successfully!'); window.location='adashboard.php';</script>";
    exit();
}

// Handle search input safely
$searchQuery = '';
if (isset($_GET['search'])) {
    $rawSearch = filter_input(INPUT_GET, 'search', FILTER_UNSAFE_RAW);
    $searchQuery = trim((string)$rawSearch);
}

// Fetch users
$users = [];
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

if ($searchQuery !== '') {
    $search = "%{$searchQuery}%";
    $sql = "SELECT * FROM users WHERE id != ? AND (name LIKE ? OR city LIKE ? OR skill LIKE ? OR language LIKE ?)";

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
    $sql = "SELECT * FROM users WHERE id != ?";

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Users</title>
    <link rel="stylesheet" href="styles.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Exo 2', sans-serif;
            background: #f4f7fb;
            color: #333;
            line-height: 1.5;
        }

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
                margin: 0;
                font-family: 'Exo 2', sans-serif;
                font-weight: bold;
                color: #333;
                display: flex;
                align-items: center;
                gap: 1rem;
                text-decoration: none;
                cursor: pointer;
                font-size: 2rem;
            }

            .nav-links li a {
                font-size: 15px;
            }
        }

        .menu-toggle {
            display: none;
        }

        .menu-icon {
            display: none;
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

        @media (max-width: 768px) {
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

            .menu-icon {
                display: block;
            }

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

        h1, h3 {
            text-align: center;
        }

        tr.blocked-user {
            background-color: #ffe6e6;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            justify-content: center;
        }

        .action-btn {
            padding: 6px 12px;
            border-radius: 5px;
            text-decoration: none;
            color: #fff;
            font-weight: 500;
            font-size: 14px;
            transition: 0.3s;
        }

        .edit-btn {
            background-color: #007bff;
            color: #000;
        }

        .edit-btn:hover {
            background-color: #65a6ff;
        }

        .block-btn {
            background-color: #ffc107;
            color: #000;
        }

        .block-btn:hover {
            background-color: #e0a800;
        }

        .unblock-btn {
            background-color: #28a745;
        }

        .unblock-btn:hover {
            background-color: #218838;
        }

        .delete-btn {
            background-color: #dc3545;
        }

        .delete-btn:hover {
            background-color: #c82333;
        }

        table {
            width: 95%;
            margin: 20px auto;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        th, td {
            padding: 10px 15px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #0d1b2a;
            color: white;
        }

        tr:nth-child(even) {
            background: #f2f2f2;
        }

        .flash {
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 12px;
            font-weight: 600;
            text-align: center;
        }

        .flash-success {
            background: #e6f5ee;
            color: #0a6b34;
        }

        .flash-error {
            background: #fff3f3;
            color: #b23a3a;
        }
    </style>
</head>

<body>

<nav class="navbar">
    <a class="nav-left" href="adashboard.php">
        <img src="logo.png" alt="Logo" class="logo">
        <span class="site-name">SkillCart</span>
    </a>

    <input type="checkbox" id="menu-toggle" class="menu-toggle">
    <label for="menu-toggle" class="menu-icon">☰ Menu</label>

    <ul class="nav-links">
        <li><a href="logout.php">Logout</a></li>
    </ul>
</nav>

<h1 class="welcome-banner">
    <?php
    $displayName = $_SESSION['username'] ?? $_SESSION['name'] ?? 'User';
    echo 'Welcome ' . htmlspecialchars($displayName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ', to SkillCart Admin Panel';
    ?>
</h1>

<h3 class="welcome-banner">
    <?php
    $displayEmail = $_SESSION['email'] ?? $_SESSION['email'] ?? 'Email';
    echo 'Your Email is : ' . htmlspecialchars($displayEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '.';
    ?>
</h3>

<?php
if (!empty($_SESSION['flash_success'])) {
    echo '<div class="flash flash-success">' . htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES | ENT_SUBSTITUTE) . '</div>';
    unset($_SESSION['flash_success']);
}

if (!empty($_SESSION['flash_error'])) {
    $err = str_replace(['&lt;br&gt;', '&lt;br /&gt;', '&lt;br/&gt;'], '<br>', htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES | ENT_SUBSTITUTE));
    echo '<div class="flash flash-error">' . $err . '</div>';
    unset($_SESSION['flash_error']);
}
?>

<div class="search-bar">
    <form method="GET" action="">
        <input type="text" name="search" placeholder="Search by name, city, skill, language..."
               value="<?= htmlspecialchars($searchQuery, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <button type="submit"><i class="fas fa-search"></i> Search</button>
    </form>
</div>

<table>
    <tr>
        <th>ID</th>
        <th>Username</th>
        <th>Email</th>
        <th>Name</th>
        <th>City</th>
        <th>Skill</th>
        <th>Description</th>
        <th>Language</th>
        <th>Status</th>
        <th>Profile Photo</th>
        <th>Action</th>
    </tr>

    <?php foreach ($users as $row): ?>
        <tr class="<?= $row['status'] === 'blocked' ? 'blocked-user' : '' ?>">
            <td><?= htmlspecialchars($row['id']) ?></td>
            <td><?= htmlspecialchars($row['username']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['city']) ?></td>
            <td><?= htmlspecialchars($row['skill']) ?></td>
            <td><?= htmlspecialchars($row['description']) ?></td>
            <td><?= htmlspecialchars($row['language']) ?></td>
            <td><?= htmlspecialchars($row['status']) ?></td>

            <td>
                <?php if (!empty($row['profile_photo'])): ?>
                    <img src="<?= htmlspecialchars($row['profile_photo']) ?>" alt="Profile" width="50">
                <?php else: ?>
                    N/A
                <?php endif; ?>
            </td>

            <td>
                <div class="action-buttons">

                    <a class="action-btn edit-btn"
                       href="aedit.php?id=<?= (int)$row['id'] ?>">Edit</a>

                    <?php if ($row['status'] === 'active'): ?>
                        <a class="action-btn block-btn"
                           href="adashboard.php?block=<?= (int)$row['id'] ?>"
                           onclick="return confirm('Are you sure you want to block this user?');">
                            Block
                        </a>
                    <?php else: ?>
                        <a class="action-btn unblock-btn"
                           href="adashboard.php?unblock=<?= (int)$row['id'] ?>"
                           onclick="return confirm('Are you sure you want to unblock this user?');">
                            Unblock
                        </a>
                    <?php endif; ?>

                    <a class="action-btn delete-btn"
                       href="adashboard.php?delete=<?= (int)$row['id'] ?>"
                       onclick="return confirm('Are you sure you want to delete this user?');">
                        Delete
                    </a>

                </div>
            </td>

        </tr>
    <?php endforeach; ?>
</table>

</body>
</html>

<?php
mysqli_close($db);
?>
