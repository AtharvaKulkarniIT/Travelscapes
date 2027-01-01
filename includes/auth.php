<?php

require_once __DIR__ . '/bootstrap.php';

function require_user()
{
    if (empty($_SESSION['usersid']) || !ctype_digit((string) $_SESSION['usersid'])) {
        $requestedPath = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : app_url('cities.php');
        header('Location: ' . app_url('Login/login.php') . '?next=' . rawurlencode($requestedPath));
        exit();
    }
}

function require_admin()
{
    if (empty($_SESSION['admin_id']) || !ctype_digit((string) $_SESSION['admin_id'])) {
        header('Location: ' . app_url('admin/adminlogin.php'));
        exit();
    }
}
