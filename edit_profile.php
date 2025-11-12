<?php
// edit_profile.php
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

$profile = [
    'name' => '',
    'bio' => '',
    'profile_pic' => null
];

$stmt = $conn->prepare("SELECT name, bio FROM users WHERE user_id = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $profile = $row;
}
$stmt->close();

$stmt = $conn->prepare("SELECT skill FROM user_skills WHERE user_id = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$skills = [];
while ($row = $result->fetch_assoc()) {
    $skills[] = $row['skill'];
}
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $new_skills = $_POST['skills'] ?? [];

    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $filename = 'profile_'. $user_id . '.' . strtolower($ext);
        $target_path = $upload_dir . $filename;
        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target_path)) {
            $profile_pic_path = 'uploads/' . $filename;
        }
    }

    $stmt = $conn->prepare("UPDATE users SET name = ?, bio = ? , profile_pic_path = ? WHERE user_id = ?");
    $stmt->bind_param("ssss", $name, $bio, $profile_pic_path, $user_id);
    $stmt->execute();
    $stmt->close();
    setcookie('profile_pic_path', $profile_pic_path, time() + (7 * 24 * 60 * 60), "/");

    if (!empty($new_skills)) {
        $stmt_delete = $conn->prepare("DELETE FROM user_skills WHERE user_id = ?");
        $stmt_delete->bind_param("s", $user_id);
        $stmt_delete->execute();
        $stmt_delete->close();

        $stmt_skill = $conn->prepare("INSERT INTO user_skills (user_id, skill) VALUES (?, ?)");
        foreach ($new_skills as $new_skill) {
            $stmt_skill->bind_param("ss", $user_id, $new_skill);
            $stmt_skill->execute();
        }
        $stmt_skill->close();
    }

    header("Location: home.php");
    exit;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile</title>
    <style>
        body {
            font-family: system-ui, sans-serif;
            background: #f5f6fa;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        form {
            background: white;
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            width: 400px;
            text-align: center;
        }
        h2 {
            color: #0077cc;
        }
        input, textarea {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }
        button {
            width: 100%;
            padding: 10px;
            background: #0077cc;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover {
            background: #005fa3;
        }

        .section-title {
            font-weight: bold;
            margin-top: 16px;
            margin-bottom: 6px;
        }
        .skills-bubbles {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .bubble {
            border: 1px solid #ccc;
            border-radius: 20px;
            padding: 6px 12px;
            cursor: pointer;
            user-select: none;
            transition: all 0.2s ease;
            background: #fafafa;
            font-size: 13px;
        }
        .bubble:hover {
            background: #f0f8ff;
            border-color: #0077cc;
        }
        .bubble.selected {
            background: #0077cc;
            color: white;
            border-color: #0077cc;
        }

        .avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 10px;
        }
        a {
            display: inline-block;
            margin-top: 12px;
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
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const bubbles = document.querySelectorAll(".bubble");
            bubbles.forEach(bubble => {
                bubble.addEventListener("click", (e) => {
                    e.preventDefault();
                    bubble.classList.toggle("selected");
                    const input = bubble.querySelector("input");
                    input.checked = !input.checked;
                    console.log(input.value)
                });
            });
        });
    </script>
</head>
<body>
    <form method="POST" enctype="multipart/form-data">
        <h2>Edit Profile</h2>

        <div class="avatar-wrapper">
            <?php if (!empty($profile_pic_path)): ?>
                <img src="<?= htmlspecialchars($profile_pic_path) ?>" class="avatar" alt="Profile Picture">
            <?php else: ?>
                <img src="uploads/icons8-user-default-96.png" class="avatar" alt="Default Avatar">
            <?php endif; ?>
        </div>

        <input type="text" name="name" value="<?= htmlspecialchars($profile['name']) ?>" placeholder="Name" required>
        <textarea name="bio" rows="3" placeholder="Bio"><?= htmlspecialchars($profile['bio']) ?></textarea>

        <div class="section-title">
            Select Your Skills:
        </div>
        <div class="skills-bubbles">
            <?php
            $avail_skills = ['MySQL','PostgreSQL','MongoDB','SQLite','Java','Python','JavaScript',
                    'HTML','CSS','C++','C','PHP','Django','SpringBoot','React','Vue','JQuery'];
            foreach ($avail_skills as $s): 
                $is_checked = in_array($s, $skills);            
            ?>
                <label class="bubble <?= $is_checked ? 'selected' : '' ?>">
                    <input type="checkbox" name="skills[]" value="<?= $s ?>" <?= $is_checked ? 'checked' : '' ?> hidden>
                    <?= $s ?>
                </label>
            <?php endforeach; ?>
        </div>

        <input type="file" name="profile_pic" accept="image/*">

        <button type="submit">Save Changes</button>
        <a href="home.php">← Back to Home</a>
    </form>
</body>
</html>
