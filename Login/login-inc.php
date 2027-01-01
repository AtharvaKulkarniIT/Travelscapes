<?php

if (isset($_POST["login"])){

    require_once __DIR__ . '/../includes/bootstrap.php';
    verify_csrf();
    $username = isset($_POST["uid"]) ? trim((string) $_POST["uid"]) : '';
    $pwd = isset($_POST["pwd"]) ? (string) $_POST["pwd"] : '';

    require_once __DIR__ . '/dbh-inc.php';
    require_once __DIR__ . '/functions-inc.php';

    if(emptyInputLogin($username, $pwd) !== false){
        header("location: login.php?error=emptyinput");
        exit();
    }

    $next = isset($_POST['next']) ? (string) $_POST['next'] : '';
    loginUser($conn, $username, $pwd, $next);
}
    else{
        header("Location: login.php");
        exit();
    }
