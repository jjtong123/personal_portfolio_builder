<?php
// signup.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'db_connect.php';

    $user_id = trim($_POST['user_id'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $skills = $_POST['skills'] ?? [];

    if (!$user_id || !$name || !$email || !$password) {
        $error = "Please fill in all required fields.";
    } else {
        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? OR user_id = ?");
        $check->bind_param("ss", $email, $user_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Email or user id already registered.";
        } else {
            $profile_pic_path = null;
            if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/uploads/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
                $filename = 'profile_' . $user_id . '.' . strtolower($ext);
                $target_path = $upload_dir . $filename;
                if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target_path)) {
                    $profile_pic_path = 'uploads/' . $filename;
                }
            }
            $stmt=$conn->prepare("INSERT INTO users (user_id, name, email, password_md5, bio, profile_pic_path)
                                    VALUES (?, ?, ?, md5(?), ?, ?)");
            $stmt->bind_param("ssssss", $user_id, $name, $email, $password, $bio, $profile_pic_path);
            $stmt->execute();
            $stmt->close();

            if (!empty($skills)) {
                $stmt_skill = $conn->prepare("INSERT INTO user_skills (user_id, skill) VALUES (?, ?)");
                foreach ($skills as $skill) {
                    $stmt_skill->bind_param("ss", $user_id, $skill);
                    $stmt_skill->execute();
                }
                $stmt_skill->close();
            }
            setcookie('sign_up_status', 'Succeed', time() + (15), "/");

            header("Location: login.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Sign Up</title>
        <style>
            body {
                font-family: system-ui, sans-serif;
                background: #f5f6fa;
                display: flex;
                align-items: center;
                justify-content: center;
                height: 100vh;
            }
            form {
                background: #fff;
                padding: 30px;
                border-radius: 14px;
                box-shadow: 0 3px 15px rgba(0,0,0,0.1);
                width: 420px;
                overflow-y: auto;
                max-height: 90vh;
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
            input[type="file"] {
                margin-top: 8px;
            }
            .link {
                text-align: center;
                margin-top: 12px;
            }
            a {
                color: #0077cc;
                text-decoration: none;
            }
            a:hover {
                text-decoration: underline;
            }
            .error {
                color: red;
                text-align: center;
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
            <h2 style="text-align:center;">Sign Up</h2>
            <?php if (isset($error)): ?>
                <p class="error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <input type="text" name="user_id" placeholder="* User ID" required>
            <input type="text" name="name" placeholder="* Full Name" required>
            <input type="email" name="email" placeholder="* Email" required>
            <input type="password" name="password" placeholder="* Password" required>
            <textarea name="bio" placeholder="Short bio (optional)" rows="3"></textarea>

            <div class="section-title">
                Select Your Skills:
            </div>
            <div class="skills-bubbles">
                <?php
                $skills = ['MySQL','PostgreSQL','MongoDB','SQLite','Java','Python','JavaScript',
                        'HTML','CSS','C++','C','PHP','Django','SpringBoot','React','Vue','JQuery'];
                foreach ($skills as $s): ?>
                    <label class="bubble">
                        <input type="checkbox" name="skills[]" value="<?= $s ?>" hidden>
                        <?= $s ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="section-title">Upload Profile Picture:</div>
            <input type="file" name="profile_pic" accept="image/*">

            <button type="submit">Create Account</button>
            <div class="link">
                <a href="login.php">Already have an account? Log in</a>
            </div>
        </form>
    </body>
</html>
