<?php
/**
 * Search and Manage Employees API
 * Handles employee record retrieval and deletion
 * GET: Search/retrieve employee records
 * DELETE: Remove employee record
 */

require_once 'config.php';
requireLogin();

// Set JSON response header
header('Content-Type: application/json');

// GET - Search and retrieve employees
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    try {
        $search = trim($_GET['search'] ?? '');
        $domain_id = intval($_GET['domain_id'] ?? 0);
        $year = intval($_GET['year'] ?? 0);
        $employee_type = strtoupper(trim($_GET['type'] ?? ''));
        $limit = intval($_GET['limit'] ?? 100);
        $offset = intval($_GET['offset'] ?? 0);
        
        // Validate limit
        if ($limit < 1 || $limit > 500) {
            $limit = 100;
        }
        
        // Build dynamic query
        $query = "SELECT e.*, d.domain_name 
                  FROM employees e 
                  JOIN domains d ON e.domain_id = d.id 
                  WHERE 1=1";
        
        $params = [];
        $types = "";
        
        // Add search filter
        if (!empty($search)) {
            $query .= " AND (e.employee_id LIKE ? OR e.full_name LIKE ? OR d.domain_name LIKE ?)";
            $search_param = "%{$search}%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
            $types .= "sss";
        }
        
        // Add domain filter
        if ($domain_id > 0) {
            $query .= " AND e.domain_id = ?";
            $params[] = $domain_id;
            $types .= "i";
        }
        
        // Add year filter
        if ($year > 0) {
            $query .= " AND e.year_of_joining = ?";
            $params[] = $year;
            $types .= "i";
        }
        
        // Add employee type filter
        if (in_array($employee_type, ['P', 'T'])) {
            $query .= " AND e.employee_type = ?";
            $params[] = $employee_type;
            $types .= "s";
        }
        
        // Add ordering and pagination
        $query .= " ORDER BY e.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";
        
        // Prepare and execute query
        $stmt = $conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $employees = [];
        while ($row = $result->fetch_assoc()) {
            $employees[] = [
                'id' => intval($row['id']),
                'employee_id' => $row['employee_id'],
                'full_name' => $row['full_name'],
                'year_of_joining' => intval($row['year_of_joining']),
                'employee_type' => $row['employee_type'],
                'employee_type_full' => $row['employee_type'] === 'P' ? 'Permanent' : 'Temporary',
                'domain_id' => intval($row['domain_id']),
                'domain_name' => $row['domain_name'],
                'photo_path' => $row['photo_path'],
                'series_number' => intval($row['series_number']),
                'created_at' => $row['created_at']
            ];
        }
        
        // Get total count (without pagination)
        $count_query = "SELECT COUNT(*) as total FROM employees e JOIN domains d ON e.domain_id = d.id WHERE 1=1";
        
        if (!empty($search)) {
            $count_query .= " AND (e.employee_id LIKE ? OR e.full_name LIKE ? OR d.domain_name LIKE ?)";
        }
        if ($domain_id > 0) {
            $count_query .= " AND e.domain_id = ?";
        }
        if ($year > 0) {
            $count_query .= " AND e.year_of_joining = ?";
        }
        if (in_array($employee_type, ['P', 'T'])) {
            $count_query .= " AND e.employee_type = ?";
        }
        
        $count_stmt = $conn->prepare($count_query);
        
        // Remove limit and offset from params for count query
        $count_params = array_slice($params, 0, -2);
        $count_types = substr($types, 0, -2);
        
        if (!empty($count_params)) {
            $count_stmt->bind_param($count_types, ...$count_params);
        }
        
        $count_stmt->execute();
        $total_count = $count_stmt->get_result()->fetch_assoc()['total'];
        
        echo json_encode([
            'success' => true,
            'employees' => $employees,
            'total' => intval($total_count),
            'count' => count($employees),
            'limit' => $limit,
            'offset' => $offset,
            'message' => 'Employees retrieved successfully'
        ]);
        
        $stmt->close();
        $count_stmt->close();
        
    } catch (Exception $e) {
        error_log("Employee search error: " . $e->getMessage());
        
        echo json_encode([
            'success' => false,
            'error' => 'Failed to retrieve employees'
        ]);
    }
}

// POST - Get single employee by ID
elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_employee') {
    
    try {
        $employee_id = trim($_POST['employee_id'] ?? '');
        
        if (empty($employee_id)) {
            echo json_encode([
                'success' => false,
                'error' => 'Employee ID is required'
            ]);
            exit();
        }
        
        $stmt = $conn->prepare(
            "SELECT e.*, d.domain_name 
             FROM employees e 
             JOIN domains d ON e.domain_id = d.id 
             WHERE e.employee_id = ?"
        );
        
        $stmt->bind_param("s", $employee_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode([
                'success' => false,
                'error' => 'Employee not found'
            ]);
            exit();
        }
        
        $row = $result->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'employee' => [
                'id' => intval($row['id']),
                'employee_id' => $row['employee_id'],
                'full_name' => $row['full_name'],
                'year_of_joining' => intval($row['year_of_joining']),
                'employee_type' => $row['employee_type'],
                'employee_type_full' => $row['employee_type'] === 'P' ? 'Permanent' : 'Temporary',
                'domain_id' => intval($row['domain_id']),
                'domain_name' => $row['domain_name'],
                'photo_path' => $row['photo_path'],
                'series_number' => intval($row['series_number']),
                'created_at' => $row['created_at']
            ]
        ]);
        
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Employee retrieval error: " . $e->getMessage());
        
        echo json_encode([
            'success' => false,
            'error' => 'Failed to retrieve employee'
        ]);
    }
}

// DELETE - Remove employee record
elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    
    try {
        // Parse DELETE data
        parse_str(file_get_contents("php://input"), $_DELETE);
        $employee_id = trim($_DELETE['employee_id'] ?? '');
        
        // Validate employee ID
        if (empty($employee_id)) {
            echo json_encode([
                'success' => false,
                'error' => 'Employee ID is required'
            ]);
            exit();
        }
        
        // Get employee data before deleting
        $stmt = $conn->prepare(
            "SELECT employee_id, full_name, photo_path 
             FROM employees 
             WHERE employee_id = ?"
        );
        
        $stmt->bind_param("s", $employee_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode([
                'success' => false,
                'error' => 'Employee not found'
            ]);
            exit();
        }
        
        $employee_data = $result->fetch_assoc();
        $photo_path = $employee_data['photo_path'];
        $full_name = $employee_data['full_name'];
        $stmt->close();
        
        // Delete from id_card_logs first (if table exists)
        $log_delete = $conn->prepare("DELETE FROM id_card_logs WHERE employee_id = ?");
        $log_delete->bind_param("s", $employee_id);
        $log_delete->execute();
        $log_delete->close();
        
        // Delete employee record
        $delete_stmt = $conn->prepare("DELETE FROM employees WHERE employee_id = ?");
        $delete_stmt->bind_param("s", $employee_id);
        
        if ($delete_stmt->execute()) {
            // Delete photo file if exists
            if (!empty($photo_path) && file_exists($photo_path)) {
                if (unlink($photo_path)) {
                    error_log("Photo deleted: " . $photo_path);
                } else {
                    error_log("Failed to delete photo: " . $photo_path);
                }
            }
            
            // Log the deletion
            error_log("Employee deleted: ID=" . $employee_id . ", Name=" . $full_name . " by " . $_SESSION['admin_email']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Employee record deleted successfully',
                'deleted_employee' => [
                    'employee_id' => $employee_id,
                    'full_name' => $full_name
                ]
            ]);
        } else {
            throw new Exception('Failed to delete employee: ' . $delete_stmt->error);
        }
        
        $delete_stmt->close();
        
    } catch (Exception $e) {
        error_log("Employee deletion error: " . $e->getMessage());
        
        echo json_encode([
            'success' => false,
            'error' => 'Failed to delete employee record'
        ]);
    }
}

// Invalid request method
else {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid request method. Supported: GET, DELETE'
    ]);
}

$conn->close();
?>