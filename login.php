<?php
/**
 * Login Handler
 * Authenticates admin users and creates sessions
 */

require_once 'config.php';

// Set JSON response header
header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid request method'
    ]);
    exit();
}

// Get and sanitize input
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Validate input
if (empty($email)) {
    echo json_encode([
        'success' => false,
        'error' => 'Email is required'
    ]);
    exit();
}

if (empty($password)) {
    echo json_encode([
        'success' => false,
        'error' => 'Password is required'
    ]);
    exit();
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid email format'
    ]);
    exit();
}

try {
    // Prepare statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT id, email, password FROM admin_users WHERE email = ?");
    
    if (!$stmt) {
        throw new Exception('Database query preparation failed');
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Check if user exists
    if ($result->num_rows === 0) {
        // Log failed attempt (optional)
        error_log("Failed login attempt for email: " . $email);
        
        echo json_encode([
            'success' => false,
            'error' => 'Invalid email or password'
        ]);
        exit();
    }
    
    $admin = $result->fetch_assoc();
    
    // Verify password
    if (password_verify($password, $admin['password'])) {
        // Password is correct - create session
        
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        
        // Set session variables
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        
        // Optional: Set session timeout (30 minutes)
        $_SESSION['session_timeout'] = 1800; // 30 minutes in seconds
        
        // Log successful login (optional)
        error_log("Successful login for email: " . $email);
        
        // Send success response
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'redirect' => 'dashboard.php',
            'user' => [
                'email' => $admin['email']
            ]
        ]);
    } else {
        // Password is incorrect
        // Log failed attempt (optional)
        error_log("Failed login attempt (wrong password) for email: " . $email);
        
        echo json_encode([
            'success' => false,
            'error' => 'Invalid email or password'
        ]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    // Log the error
    error_log("Login error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => 'An error occurred during login. Please try again.'
    ]);
}

$conn->close();
?>