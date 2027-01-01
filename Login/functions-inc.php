<?php

function emptyInputSignup($email, $username, $pwd, $pwdconfirm){
    $result;
    if (empty($email) || empty($username) || empty($pwd) || empty($pwdconfirm)){
        $result = true;
    }
    else{
        $result = false;
    }
    return $result;
}

function invalidUid($username){
    $result;
    if (strlen($username) < 3 || strlen($username) > 128 || !preg_match("/^[a-zA-Z0-9]*$/", $username)) {
        $result = true;
    }
    else{
        $result = false;
    }
    return $result;
}

function invalidEmail($email){
    $result;
    if (strlen($email) > 128 || !filter_var($email, FILTER_VALIDATE_EMAIL)){
        $result = true;
    }
    else{
        $result = false;
    }
    return $result;
}

function pwdMatch($pwd, $pwdconfirm){
    $result;
    if ($pwd !== $pwdconfirm){
        $result = true;
    }
    else{
        $result = false;
    }
    return $result;
}

function weakPassword($pwd){
    return strlen($pwd) < 12;
}

function uidExists($conn, $username, $email){
  $sql = "SELECT usersid, usersuid, userspwd FROM login WHERE usersuid = ? OR usersEmail = ? LIMIT 1";
  $stmt = mysqli_stmt_init($conn);
  if (!mysqli_stmt_prepare($stmt, $sql)){
    throw new RuntimeException('Could not prepare account lookup.');
  }

  mysqli_stmt_bind_param($stmt, "ss", $username, $email);
  mysqli_stmt_execute($stmt);

  $resultData = mysqli_stmt_get_result($stmt);

  $row = mysqli_fetch_assoc($resultData);
  mysqli_stmt_close($stmt);
  return $row ?: false;
}

function createUser($conn, $email, $username, $pwd, $next = ''){
    $sql = "INSERT INTO login (usersEmail, usersuid, userspwd) VALUES (?, ?, ?);";
    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $sql)){
      throw new RuntimeException('Could not prepare account creation.');
    }

    $hashedpwd = password_hash($pwd, PASSWORD_DEFAULT);
  
    mysqli_stmt_bind_param($stmt, "sss", $email,  $username, $hashedpwd);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $target = local_redirect_target($next !== '' ? $next : app_url('cities.php'));
    header("Location: login.php?error=none&next=" . rawurlencode($target));
    exit();
  
  }

  function emptyInputLogin($username, $pwd){
    $result;
    if (empty($username) || empty($pwd)){
        $result = true;
    }
    else{
        $result = false;
    }
    return $result;
}

function loginUser($conn, $username, $pwd, $next = ''){
    $uidExists = uidExists($conn, $username, $username);

    if ($uidExists === false){
        $target = local_redirect_target($next !== '' ? $next : app_url('cities.php'));
        header("Location: login.php?error=invalidcredentials&next=" . rawurlencode($target));
        exit();
    }

    $pwdHashed = $uidExists["userspwd"];
    $checkpwd = password_verify($pwd, $pwdHashed);

    if ($checkpwd === false){
        $target = local_redirect_target($next !== '' ? $next : app_url('cities.php'));
        header("Location: login.php?error=invalidcredentials&next=" . rawurlencode($target));
        exit();
    }
    else if ($checkpwd === true){
        session_regenerate_id(true);
        $_SESSION["usersid"] = $uidExists["usersid"];
        $_SESSION["usersuid"] = $uidExists["usersuid"];
        require_once __DIR__ . '/../includes/bootstrap.php';
        header("Location: " . local_redirect_target($next !== '' ? $next : app_url('cities.php')));
        exit();
    }
}