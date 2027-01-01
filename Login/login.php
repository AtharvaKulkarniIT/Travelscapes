<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$next = local_redirect_target(isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : '');
$errorCode = isset($_GET['error']) && is_string($_GET['error']) ? $_GET['error'] : '';
$errorMessages = [
    'emptyinput' => 'Fill in all fields.',
    'invaliduid' => 'Choose a username using letters and numbers only.',
    'invalidemail' => 'Enter a valid email address.',
    'passwordmismatch' => 'The passwords do not match.',
    'usernametaken' => 'That username or email is already in use.',
    'stmtfailed' => 'Something went wrong. Please try again.',
    'invalidcredentials' => 'The username/email or password is incorrect.',
    'weakpassword' => 'Choose a password with at least 12 characters.',
];
$error = isset($errorMessages[$errorCode]) ? $errorMessages[$errorCode] : '';
$notice = $errorCode === 'none' ? 'Account created. You can now sign in.' : '';
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <title>Dual Login / Signup Form</title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width" />
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.0.2/css/bootstrap.min.css'>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.1/css/all.min.css'>
    <link rel="stylesheet" href="../css/login.css" />

</head>
<body>

  <section>
      <div class="container" id="container">
          <div class="form-container sign-up-container">
              <form action="signup-inc.php" method="POST">
                  <h1>Sign Up</h1>
                  <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="next" value="<?= h($next) ?>">
                  <div class="social-container">
                      <a href="https://Github.com/AtharvaKulkarniIT" target="_blank" class="social"><i class="fab fa-github"></i></a>
                  </div>
                <span>Or use your Email for registration</span>
                <?php if ($error !== ''): ?><p class="form-message" role="alert"><?= h($error) ?></p><?php endif; ?>
                <?php if ($notice !== ''): ?><p class="form-message" role="status"><?= h($notice) ?></p><?php endif; ?>
                <label>
                    <input type="email" name="email" placeholder="Email" />
                </label>
                <label>
                    <input type="text" name="uid" placeholder="Username" />
                </label>
                <label>
                    <input type="password" name="pwd" placeholder="Password" />
                </label>
                <label>
                    <input type="password" name="pwdconfirm" placeholder="Confirm Password" />
                </label>
                  <button type="submit" name="submit" style="margin-top: 9px">Sign Up</button>
                  <button type="button" class="mobile-switch" id="mobileSignIn">Already have an account? Sign in</button>
              </form>
          </div>


          <div class="form-container sign-in-container">
              <form action="login-inc.php" method="POST">
                  <h1>Login</h1>
                  <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                  <div class="social-container">
                      <a href="https://Github.com/AtharvaKulkarniIT" target="_blank" class="social"><i class="fab fa-github"></i></a>
                        </div>
                  <label>
                      <input type="text" name="uid" placeholder="Username or Email"/>
                  </label>
                  <label>
                      <input type="password" name="pwd" placeholder="Password"/>
                  </label>
                  <input type="hidden" name="next" value="<?= h($next) ?>">
                  <?php if ($error !== ''): ?><p class="form-message" role="alert"><?= h($error) ?></p><?php endif; ?>
                  <?php if ($notice !== ''): ?><p class="form-message" role="status"><?= h($notice) ?></p><?php endif; ?>
                  <button name="login">Login</button>
                  <button type="button" class="mobile-switch" id="mobileSignUp">Create an account</button>
              </form>
          </div>
          <div class="overlay-container">
              <div class="overlay">
                  <div class="overlay-panel overlay-left">
                      <h1>Login</h1>
                      <p>Login here if you already have an account </p>
                      <button class="ghost mt-5" id="signIn">Login</button>
                  </div>
                  <div class="overlay-panel overlay-right">
                      <h1>Create an Account!</h1>
                      <p>Sign up if you still don't have an account ... </p>
                      <button class="ghost" id="signUp">Sign Up</button>
                  </div>
              </div>
          </div>
      </div>
  </section>
  <script src='https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.2.3/js/bootstrap.min.js'></script>
    <script src="../js/login.js"></script>

  </body>
</html>
