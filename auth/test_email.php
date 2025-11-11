<?php
// TEST EMAIL WITH CORRECT API KEY

// ✅ CORRECT API KEY
$apiKey = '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';
$senderEmail = 'nochesky711@gmail.com';
$senderName = 'SERENE Test';

// Test email - CHANGE THIS TO YOUR EMAIL
$testEmail = 'nochesky07@gmail.com'; // ← CHANGE THIS

// Simple test message
$data = [
    "sender" => [
        "name" => $senderName,
        "email" => $senderEmail
    ],
    "to" => [
        ["email" => $testEmail]
    ],
    "subject" => "SERENE Test - Verification Code: 123456",
    "htmlContent" => "<h1>Test Email</h1><p>Your test code is: <strong>123456</strong></p>",
    "textContent" => "Test email from SERENE. Your test code is: 123456"
];

// Initialize cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.brevo.com/v3/smtp/email");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "api-key: $apiKey",
    "Content-Type: application/json"
]);

// Execute
$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Display results
echo "<h2>Email Test Results:</h2>";
echo "<pre>";
echo "HTTP Code: " . $httpcode . "\n";
echo "Response: " . $response . "\n";
echo "</pre>";

if ($httpcode == 201) {
    echo "<h3 style='color: green;'>✅ SUCCESS! Email sent to: " . $testEmail . "</h3>";
    echo "<p>Check your inbox for the test email!</p>";
} else {
    echo "<h3 style='color: red;'>❌ FAILED!</h3>";
    $error = json_decode($response, true);
    if (isset($error['message'])) {
        echo "<p>Error: " . $error['message'] . "</p>";
    }
}
?>