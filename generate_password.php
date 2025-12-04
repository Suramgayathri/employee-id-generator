<?php
// Generate Password Hash
// Access: http://localhost/employee_id_generator/generate_password.php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (!empty($password)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        echo "<h3>Password Hash Generated:</h3>";
        echo "<p><strong>Password:</strong> " . htmlspecialchars($password) . "</p>";
        echo "<p><strong>Hash:</strong> " . htmlspecialchars($hash) . "</p>";
        echo "<hr>";
        echo "<h4>SQL Query:</h4>";
        echo "<pre>INSERT INTO admin_users (email, password) VALUES ('your@email.com', '" . $hash . "');</pre>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Hash Generator</title>
</head>
<body>
    <h2>Generate Password Hash</h2>
    <form method="POST">
        <input type="text" name="password" placeholder="Enter password" required>
        <button type="submit">Generate Hash</button>
    </form>
</body>
</html>