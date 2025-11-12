<?php
// home.php
session_start();

if (!isset($_COOKIE['user_id']) || empty($_COOKIE['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'db_connect.php';

if (isset($_COOKIE['user_id']) && !empty($_COOKIE['user_id'])) {
    $user_id = htmlspecialchars($_COOKIE['user_id']);
} else {
    $user_id = NULL;
}

if (isset($_COOKIE['profile_pic_path']) && !empty($_COOKIE['profile_pic_path'])) {
    $profile_pic_path = htmlspecialchars($_COOKIE['profile_pic_path']);
} else {
    $profile_pic_path = NULL;
}

$stmt = $conn->prepare("SELECT skill FROM user_skills WHERE user_id = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$skills = [];
while ($row = $result->fetch_assoc()) {
    $skills[] = $row['skill'];
}
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Home</title>
    <style>
        body {
            font-family: system-ui, sans-serif;
            background: #f5f6fa;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .card {
            background: white;
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            width: 400px;
        }
        h1 {
            color: #0077cc;
            margin-bottom: 10px;
        }
        p {
            color: #333;
        }
        .skills {
            margin-top: 16px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px;
        }
        .skill-tag {
            background: #0077cc;
            color: white;
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 13px;
        }
        a {
            display: inline-block;
            margin-top: 18px;
            color: #0077cc;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .avatar-wrapper {
            width: 120px;
            height: 120px;
            margin: 0 auto 12px;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid #0077cc22;
            background: #eee;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .avatar {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="avatar-wrapper">
            <?php if (!empty($profile_pic_path)): ?>
                <img src="<?= htmlspecialchars($profile_pic_path) ?>" class="avatar" alt="Profile Picture">
            <?php else: ?>
                <img src="uploads/icons8-user-default-96.png" class="avatar" alt="Default Avatar">
            <?php endif; ?>
        </div>

        <h1>Welcome! <?= $user_id ?></h1>

        <?php if (!empty($skills)): ?>
            <div class="skills">
                <?php foreach ($skills as $skill): ?>
                    <div class="skill-tag"><?= htmlspecialchars($skill) ?></div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color:#666; margin-top:16px;">No skills found.</p>
        <?php endif; ?>
        
        <a href="edit_profile.php">Edit Profile</a> | 
        <a href="logout.php">Logout</a>
    </div>
</body>
</html>
