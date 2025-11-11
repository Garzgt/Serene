<?php
/**
 * Password Hash Generator
 * Run this file once to generate a hashed password
 */

// Change this to your desired password
$plain_password = "admin";

// Generate hash
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

echo "<h2>Password Hash Generator</h2>";
echo "<strong>Plain Password:</strong> " . htmlspecialchars($plain_password) . "<br>";
echo "<strong>Hashed Password:</strong> " . $hashed_password . "<br><br>";
echo "<strong>Copy the hashed password above and use it in your SQL INSERT statement.</strong>";
?>