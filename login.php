<?php
// login.php
session_start();
if (isset($_COOKIE['sign_up_status']) && !empty($_COOKIE['sign_up_status'])) {
    $just_sign_up_succeed = TRUE;
} else {
    $just_sign_up_succeed = FALSE;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'db_connect.php';

    $email_user_id = $_POST['email_user_id'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT user_id, profile_pic_path FROM users WHERE (email = ? OR user_id = ?) AND password_md5 = md5(?)");
    $stmt->bind_param("sss", $email_user_id, $email_user_id, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();    

    if ($user) {
        if ($user['user_id']) {
            setcookie('user_id', $user['user_id'], time() + (7 * 24 * 60 * 60), "/");
        }
        if ($user['profile_pic_path']) {
            setcookie('profile_pic_path', $user['profile_pic_path'], time() + (7 * 24 * 60 * 60), "/");
        }
        header("Location: home.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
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
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            width: 300px;
        }
        input {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        button {
            width: 100%;
            padding: 10px;
            background: #0077cc;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover {
            background: #005fa3;
        }
        .link {
            text-align: center;
            margin-top: 10px;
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
        .ok {
            color: green;
            text-align: center;
        }
    </style>
</head>
<body>
    <form method="POST">
        <h2 style="text-align:center;">Login</h2>
        <?php if (isset($error)): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <?php if ($just_sign_up_succeed): ?>
            <p class="ok"><?= htmlspecialchars("Sign Up Successfully!") ?></p>
        <?php endif; ?>
        <input type="text" name="email_user_id" placeholder="Email/User ID" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
        <div class="link">
            <a href="signup.php">Don’t have an account? Sign up</a>
        </div>
    </form>
</body>
</html>
