<?php
/**
 * Generate Employee ID
 * Creates unique employee IDs and stores employee records
 * Format: EMPXYYYYD01
 * X = P/T (Permanent/Temporary)
 * YYYY = Year of joining
 * D = Domain ID
 * 01 = Series number (auto-incremented per domain/year)
 */

require_once 'config.php';
requireLogin();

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

try {
    // Get and validate form inputs
    $full_name = trim($_POST['full_name'] ?? '');
    $year_of_joining = intval($_POST['year_of_joining'] ?? 0);
    $employee_type = strtoupper(trim($_POST['employee_type'] ?? ''));
    $domain_id = intval($_POST['domain_id'] ?? 0);
    
    // Validate full name
    if (empty($full_name)) {
        echo json_encode([
            'success' => false,
            'error' => 'Full name is required'
        ]);
        exit();
    }
    
    if (strlen($full_name) < 2 || strlen($full_name) > 255) {
        echo json_encode([
            'success' => false,
            'error' => 'Full name must be between 2 and 255 characters'
        ]);
        exit();
    }
    
    // Validate year of joining
    $current_year = date('Y');
    if ($year_of_joining < 1950 || $year_of_joining > $current_year + 1) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid year of joining'
        ]);
        exit();
    }
    
    // Validate employee type
    if (!in_array($employee_type, ['P', 'T'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Employee type must be P (Permanent) or T (Temporary)'
        ]);
        exit();
    }
    
    // Validate domain ID
    if ($domain_id < 1) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid domain ID'
        ]);
        exit();
    }
    
    // Verify domain exists in database
    $domain_check = $conn->prepare("SELECT id, domain_name FROM domains WHERE id = ?");
    $domain_check->bind_param("i", $domain_id);
    $domain_check->execute();
    $domain_result = $domain_check->get_result();
    
    if ($domain_result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Selected domain does not exist'
        ]);
        exit();
    }
    
    $domain_data = $domain_result->fetch_assoc();
    $domain_name = $domain_data['domain_name'];
    $domain_check->close();
    
    // Get next series number for this domain and year
    $series_query = $conn->prepare(
        "SELECT COALESCE(MAX(series_number), 0) + 1 AS next_series 
         FROM employees 
         WHERE domain_id = ? AND year_of_joining = ?"
    );
    $series_query->bind_param("ii", $domain_id, $year_of_joining);
    $series_query->execute();
    $series_result = $series_query->get_result()->fetch_assoc();
    $series_number = $series_result['next_series'];
    $series_query->close();
    
    // Generate Employee ID
    // Format: EMPXYYYYD01
    // For domain IDs >= 10, format may be EMPXYYYYDD01
    $employee_id = sprintf(
        "EMP%s%d%d%02d",
        $employee_type,      // P or T
        $year_of_joining,    // YYYY
        $domain_id,          // D or DD
        $series_number       // 01, 02, 03...
    );
    
    // Check if employee ID already exists (should never happen, but safety check)
    $id_check = $conn->prepare("SELECT employee_id FROM employees WHERE employee_id = ?");
    $id_check->bind_param("s", $employee_id);
    $id_check->execute();
    
    if ($id_check->get_result()->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Employee ID already exists. Please try again.'
        ]);
        exit();
    }
    $id_check->close();
    
    // Handle photo upload
    $photo_path = null;
    
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/photos/';
        
        // Create upload directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                echo json_encode([
                    'success' => false,
                    'error' => 'Failed to create upload directory'
                ]);
                exit();
            }
        }
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $file_type = $_FILES['photo']['type'];
        
        if (!in_array($file_type, $allowed_types)) {
            echo json_encode([
                'success' => false,
                'error' => 'Invalid file type. Only JPG, PNG, and GIF are allowed.'
            ]);
            exit();
        }
        
        // Validate file size (max 5MB)
        $max_size = 5 * 1024 * 1024; // 5MB in bytes
        if ($_FILES['photo']['size'] > $max_size) {
            echo json_encode([
                'success' => false,
                'error' => 'File size too large. Maximum size is 5MB.'
            ]);
            exit();
        }
        
        // Get file extension
        $file_extension = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($file_extension, $allowed_extensions)) {
            echo json_encode([
                'success' => false,
                'error' => 'Invalid file extension'
            ]);
            exit();
        }
        
        // Generate unique filename
        $new_filename = $employee_id . '_' . time() . '.' . $file_extension;
        $photo_path = $upload_dir . $new_filename;
        
        // Move uploaded file
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path)) {
            echo json_encode([
                'success' => false,
                'error' => 'Failed to upload photo'
            ]);
            exit();
        }
    }
    
    // Insert employee record into database
    $stmt = $conn->prepare(
        "INSERT INTO employees 
        (employee_id, full_name, year_of_joining, employee_type, domain_id, photo_path, series_number) 
        VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    
    $stmt->bind_param(
        "ssisssi",
        $employee_id,
        $full_name,
        $year_of_joining,
        $employee_type,
        $domain_id,
        $photo_path,
        $series_number
    );
    
    if ($stmt->execute()) {
        // Success - return employee data
        $employee_type_full = ($employee_type === 'P') ? 'Permanent' : 'Temporary';
        
        // Log the generation (optional)
        error_log("Employee ID generated: " . $employee_id . " for " . $full_name);
        
        echo json_encode([
            'success' => true,
            'message' => 'Employee ID generated successfully',
            'employee_id' => $employee_id,
            'full_name' => $full_name,
            'year_of_joining' => $year_of_joining,
            'employee_type' => $employee_type_full,
            'employee_type_code' => $employee_type,
            'domain_name' => $domain_name,
            'domain_id' => $domain_id,
            'photo_path' => $photo_path,
            'series_number' => $series_number,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    } else {
        // Database insertion failed
        // If photo was uploaded, delete it
        if ($photo_path && file_exists($photo_path)) {
            unlink($photo_path);
        }
        
        throw new Exception('Failed to save employee record: ' . $stmt->error);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    // Log the error
    error_log("Employee ID generation error: " . $e->getMessage());
    
    // Return error response
    echo json_encode([
        'success' => false,
        'error' => 'An error occurred while generating employee ID. Please try again.'
    ]);
}

$conn->close();
            

