<?php
// Path to XML file for storing users
$xmlFile = 'users.xml';

// Get POST data
$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phone'] ?? '';
$password = $_POST['password'] ?? '';

// Basic validation
if (!$name || !$email || !$phone || !$password) {
    die('Please fill all required fields.');
}

// Hash password for storage
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Load or create XML
if (file_exists($xmlFile)) {
    $xml = simplexml_load_file($xmlFile);
} else {
    $xml = new SimpleXMLElement('<users></users>');
}

// Check if email or username already exists
foreach ($xml->user as $user) {
    if ((string)$user->email === $email) {
        die('Email already registered. Please use another email or login.');
    }
}

// Add new user
$newUser = $xml->addChild('user');
$newUser->addChild('name', htmlspecialchars($name));
$newUser->addChild('email', htmlspecialchars($email));
$newUser->addChild('phone', htmlspecialchars($phone));
$newUser->addChild('password', htmlspecialchars($hashedPassword));

// Save XML
$xml->asXML($xmlFile);

// Redirect to login page with success message
header('Location: login.html?signup=success');
exit;
?>
