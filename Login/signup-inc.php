<?php

if (isset($_POST["submit"])){
    require_once __DIR__ . '/../includes/bootstrap.php';
    verify_csrf();
    $next = local_redirect_target(isset($_POST['next']) && is_string($_POST['next']) ? $_POST['next'] : '');
    $nextQuery = '&next=' . rawurlencode($next);
    
    $email = isset($_POST["email"]) && is_string($_POST["email"]) ? trim($_POST["email"]) : '';
    $username = isset($_POST["uid"]) && is_string($_POST["uid"]) ? trim($_POST["uid"]) : '';
    $pwd = isset($_POST["pwd"]) && is_string($_POST["pwd"]) ? $_POST["pwd"] : '';
    $pwdconfirm = isset($_POST["pwdconfirm"]) && is_string($_POST["pwdconfirm"]) ? $_POST["pwdconfirm"] : '';

    require_once __DIR__ . '/dbh-inc.php';
    require_once __DIR__ . '/functions-inc.php';

    if(emptyInputSignup($email, $username, $pwd, $pwdconfirm) !== false){
        header("Location: login.php?error=emptyinput" . $nextQuery);
        exit();
    }

    if(invalidUid($username) !== false){
        header("Location: login.php?error=invaliduid" . $nextQuery);
        exit();
    }

    if(invalidEmail($email) !== false){
        header("Location: login.php?error=invalidemail" . $nextQuery);
        exit();
    }

    if(weakPassword($pwd)){
        header("Location: login.php?error=weakpassword" . $nextQuery);
        exit();
    }

    if(pwdMatch($pwd, $pwdconfirm) !== false){
        header("Location: login.php?error=passwordmismatch" . $nextQuery);
        exit();
    }

    if(uidExists($conn, $username, $email) !== false){
        header("Location: login.php?error=usernametaken" . $nextQuery);
        exit();
    }

    try {
        createUser($conn, $email, $username, $pwd, $next);
    } catch (mysqli_sql_exception $exception) {
        if ((int) $exception->getCode() !== 1062) {
            throw $exception;
        }
        header("Location: login.php?error=usernametaken" . $nextQuery);
        exit();
    }

}
else{
    header("Location: login.php");
    exit();
}