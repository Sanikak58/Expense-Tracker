<?php

session_start();

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit();
    }
}

function login_user($user_id) {
    $_SESSION['user_id'] = $user_id;
}

function logout_user() {
    session_unset();
    session_destroy();
} 