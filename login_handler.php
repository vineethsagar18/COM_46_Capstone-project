<?php
$xmlFile = 'users.xml';

// Get POST data
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if (!$username || !$password) {
    header('Location: login.html?error=missing');
    exit;
}

// Check for admin login credentials
if ($username === 'Mentor' && $password === 'Dashboard') {
    session_start();
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_username'] = 'Mentor';
    header('Location: admin.php');
    exit;
}

if (!file_exists($xmlFile)) {
    header('Location: login.html?error=no_users');
    exit;
}

$xml = simplexml_load_file($xmlFile);

$foundUser = null;
foreach ($xml->user as $user) {
    if ((string)$user->name === $username) {
        $foundUser = $user;
        break;
    }
}

if (!$foundUser) {
    // Invalid username
    header('Location: login.html?error=not_found');
    exit;
}

$hashedPassword = (string)$foundUser->password;

if (password_verify($password, $hashedPassword)) {
    // Successful login, start session and redirect to quiz
    session_start();
    $_SESSION['username'] = $username;
    $_SESSION['user_type'] = 'registered';
    header('Location: quiz.html?name=' . urlencode($username) . '&type=registered');
    exit;
} else {
    // Invalid password
    header('Location: login.html?error=invalid_password');
    exit;
}
?>
