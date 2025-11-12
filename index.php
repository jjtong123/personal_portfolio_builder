<?php
// index.php

session_start();


if (isset($_COOKIE['user_id']) && !empty($_COOKIE['user_id'])) {
    header("Location: home.php");
    exit;
} else {
    header("Location: login.php");
    exit;
}
?>