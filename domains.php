<?php
/**
 * Domain Management API
 * Handles CRUD operations for domains
 * GET: Retrieve all domains
 * POST: Add new domain
 * DELETE: Remove domain
 */

require_once 'config.php';
requireLogin();

// Set JSON response header
header('Content-Type: application/json');

// GET - Retrieve all domains
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    try {
        // Optional: Filter by search query
        $search = trim($_GET['search'] ?? '');
        
        if (!empty($search)) {
            // Search by domain name or ID
            $stmt = $conn->prepare(
                "SELECT id, domain_name, created_at 
                 FROM domains 
                 WHERE domain_name LIKE ? OR id = ? 
                 ORDER BY id ASC"
            );
            $search_param = "%{$search}%";
            $search_id = is_numeric($search) ? intval($search) : 0;
            $stmt->bind_param("si", $search_param, $search_id);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            // Get all domains
            $result = $conn->query("SELECT id, domain_name, created_at FROM domains ORDER BY id ASC");
        }
        
        $domains = [];
        while ($row = $result->fetch_assoc()) {
            $domains[] = [
                'id' => intval($row['id']),
                'domain_name' => $row['domain_name'],
                'created_at' => $row['created_at']
            ];
        }
        
        // Get employee counts per domain (optional additional info)
        $count_query = "SELECT domain_id, COUNT(*) as employee_count FROM employees GROUP BY domain_id";
        $count_result = $conn->query($count_query);
        $employee_counts = [];
        
        while ($count_row = $count_result->fetch_assoc()) {
            $employee_counts[$count_row['domain_id']] = intval($count_row['employee_count']);
        }
        
        // Add employee count to each domain
        foreach ($domains as &$domain) {
            $domain['employee_count'] = $employee_counts[$domain['id']] ?? 0;
        }
        
        echo json_encode([
            'success' => true,
            'domains' => $domains,
            'total' => count($domains),
            'message' => 'Domains retrieved successfully'
        ]);
        
        if (isset($stmt)) {
            $stmt->close();
        }
        
    } catch (Exception $e) {
        error_log("Domain retrieval error: " . $e->getMessage());
        
        echo json_encode([
            'success' => false,
            'error' => 'Failed to retrieve domains'
        ]);
    }
}

// POST - Add new domain
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    try {
        $domain_name = trim($_POST['domain_name'] ?? '');
        $domain_id = intval($_POST['domain_id'] ?? 0);
        
        // Validate domain name
        if (empty($domain_name)) {
            echo json_encode([
                'success' => false,
                'error' => 'Domain name is required'
            ]);
            exit();
        }
        
        if (strlen($domain_name) < 2 || strlen($domain_name) > 100) {
            echo json_encode([
                'success' => false,
                'error' => 'Domain name must be between 2 and 100 characters'
            ]);
            exit();
        }
        
        // Validate domain ID
        if ($domain_id < 1 || $domain_id > 999) {
            echo json_encode([
                'success' => false,
                'error' => 'Domain ID must be between 1 and 999'
            ]);
            exit();
        }
        
        // Check if domain ID already exists
        $id_check = $conn->prepare("SELECT id FROM domains WHERE id = ?");
        $id_check->bind_param("i", $domain_id);
        $id_check->execute();
        
        if ($id_check->get_result()->num_rows > 0) {
            echo json_encode([
                'success' => false,
                'error' => 'Domain ID already exists. Please use a different ID.'
            ]);
            exit();
        }
        $id_check->close();
        
        // Check if domain name already exists
        $name_check = $conn->prepare("SELECT id FROM domains WHERE domain_name = ?");
        $name_check->bind_param("s", $domain_name);
        $name_check->execute();
        
        if ($name_check->get_result()->num_rows > 0) {
            echo json_encode([
                'success' => false,
                'error' => 'Domain name already exists. Please use a different name.'
            ]);
            exit();
        }
        $name_check->close();
        
        // Insert new domain
        $stmt = $conn->prepare("INSERT INTO domains (id, domain_name) VALUES (?, ?)");
        $stmt->bind_param("is", $domain_id, $domain_name);
        
        if ($stmt->execute()) {
            // Log the action
            error_log("New domain added: ID=" . $domain_id . ", Name=" . $domain_name . " by " . $_SESSION['admin_email']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Domain added successfully',
                'domain' => [
                    'id' => $domain_id,
                    'domain_name' => $domain_name,
                    'created_at' => date('Y-m-d H:i:s')
                ]
            ]);
        } else {
            throw new Exception('Failed to insert domain: ' . $stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Domain addition error: " . $e->getMessage());
        
        echo json_encode([
            'success' => false,
            'error' => 'Failed to add domain. Please try again.'
        ]);
    }
}

// PUT - Update domain (optional feature)
elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    
    try {
        // Parse PUT data
        parse_str(file_get_contents("php://input"), $_PUT);
        
        $domain_id = intval($_PUT['domain_id'] ?? 0);
        $domain_name = trim($_PUT['domain_name'] ?? '');
        
        // Validate inputs
        if ($domain_id < 1) {
            echo json_encode([
                'success' => false,
                'error' => 'Invalid domain ID'
            ]);
            exit();
        }
        
        if (empty($domain_name)) {
            echo json_encode([
                'success' => false,
                'error' => 'Domain name is required'
            ]);
            exit();
        }
        
        if (strlen($domain_name) < 2 || strlen($domain_name) > 100) {
            echo json_encode([
                'success' => false,
                'error' => 'Domain name must be between 2 and 100 characters'
            ]);
            exit();
        }
        
        // Check if domain exists
        $check = $conn->prepare("SELECT id FROM domains WHERE id = ?");
        $check->bind_param("i", $domain_id);
        $check->execute();
        
        if ($check->get_result()->num_rows === 0) {
            echo json_encode([
                'success' => false,
                'error' => 'Domain not found'
            ]);
            exit();
        }
        $check->close();
        
        // Check if new name conflicts with existing domain
        $name_check = $conn->prepare("SELECT id FROM domains WHERE domain_name = ? AND id != ?");
        $name_check->bind_param("si", $domain_name, $domain_id);
        $name_check->execute();
        
        if ($name_check->get_result()->num_rows > 0) {
            echo json_encode([
                'success' => false,
                'error' => 'Domain name already exists'
            ]);
            exit();
        }
        $name_check->close();
        
        // Update domain
        $stmt = $conn->prepare("UPDATE domains SET domain_name = ? WHERE id = ?");
        $stmt->bind_param("si", $domain_name, $domain_id);
        
        if ($stmt->execute()) {
            error_log("Domain updated: ID=" . $domain_id . ", New Name=" . $domain_name . " by " . $_SESSION['admin_email']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Domain updated successfully',
                'domain' => [
                    'id' => $domain_id,
                    'domain_name' => $domain_name
                ]
            ]);
        } else {
            throw new Exception('Failed to update domain: ' . $stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Domain update error: " . $e->getMessage());
        
        echo json_encode([
            'success' => false,
            'error' => 'Failed to update domain'
        ]);
    }
}

// DELETE - Remove domain
elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    
    try {
        // Parse DELETE data
        parse_str(file_get_contents("php://input"), $_DELETE);
        $domain_id = intval($_DELETE['domain_id'] ?? 0);
        
        // Validate domain ID
        if ($domain_id < 1) {
            echo json_encode([
                'success' => false,
                'error' => 'Invalid domain ID'
            ]);
            exit();
        }
        
        // Check if domain exists
        $check = $conn->prepare("SELECT domain_name FROM domains WHERE id = ?");
        $check->bind_param("i", $domain_id);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode([
                'success' => false,
                'error' => 'Domain not found'
            ]);
            exit();
        }
        
        $domain_name = $result->fetch_assoc()['domain_name'];
        $check->close();
        
        // Check if domain has employees
        $employee_check = $conn->prepare("SELECT COUNT(*) as count FROM employees WHERE domain_id = ?");
        $employee_check->bind_param("i", $domain_id);
        $employee_check->execute();
        $employee_count = $employee_check->get_result()->fetch_assoc()['count'];
        $employee_check->close();
        
        if ($employee_count > 0) {
            echo json_encode([
                'success' => false,
                'error' => "Cannot delete domain. {$employee_count} employee(s) are assigned to this domain.",
                'employee_count' => $employee_count
            ]);
            exit();
        }
        
        // Delete domain
        $stmt = $conn->prepare("DELETE FROM domains WHERE id = ?");
        $stmt->bind_param("i", $domain_id);
        
        if ($stmt->execute()) {
            // Log the deletion
            error_log("Domain deleted: ID=" . $domain_id . ", Name=" . $domain_name . " by " . $_SESSION['admin_email']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Domain deleted successfully',
                'deleted_domain' => [
                    'id' => $domain_id,
                    'domain_name' => $domain_name
                ]
            ]);
        } else {
            throw new Exception('Failed to delete domain: ' . $stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Domain deletion error: " . $e->getMessage());
        
        echo json_encode([
            'success' => false,
            'error' => 'Failed to delete domain'
        ]);
    }
}

// Invalid request method
else {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid request method. Supported: GET, POST, PUT, DELETE'
    ]);
}

$conn->close();
?>