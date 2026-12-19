<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Get all grievances (admin) or user's grievances (regular user)
function getGrievances($userId = null, $isAdmin = false) {
    $conn = getDbConnection();
    
    if ($isAdmin) {
        $stmt = $conn->prepare("SELECT g.*, u.name as userName FROM grievances g JOIN users u ON g.userId = u.id ORDER BY g.dateFiled DESC");
    } else {
        $stmt = $conn->prepare("SELECT * FROM grievances WHERE userId = ? ORDER BY dateFiled DESC");
        $stmt->bind_param("i", $userId);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $grievances = [];
    while ($row = $result->fetch_assoc()) {
        $grievances[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    return $grievances;
}

// Get a single grievance by ID
function getGrievanceById($grievanceId, $userId = null, $isAdmin = false) {
    $conn = getDbConnection();
    
    $stmt = $conn->prepare("SELECT g.*, u.name as userName FROM grievances g JOIN users u ON g.userId = u.id WHERE g.id = ?");
    $stmt->bind_param("i", $grievanceId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $grievance = $result->fetch_assoc();
        
        // Check if user has access to this grievance
        if (!$isAdmin && $grievance['userId'] != $userId) {
            $stmt->close();
            $conn->close();
            return null;
        }
        
        $stmt->close();
        $conn->close();
        return $grievance;
    }
    
    $stmt->close();
    $conn->close();
    return null;
}

// Create a new grievance
function createGrievance($userId, $category, $description, $location, $imagePath = null) {
    $conn = getDbConnection();
    
    $stmt = $conn->prepare("INSERT INTO grievances (userId, category, description, location, imagePath) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $userId, $category, $description, $location, $imagePath);
    
    if ($stmt->execute()) {
        $grievanceId = $conn->insert_id;
        $stmt->close();
        $conn->close();
        return ["success" => true, "grievance_id" => $grievanceId];
    }
    
    $stmt->close();
    $conn->close();
    return ["success" => false, "message" => "Failed to create grievance"];
}

// Get responses for a grievance
function getResponses($grievanceId) {
    $conn = getDbConnection();
    
    $stmt = $conn->prepare("SELECT r.*, u.name as adminName FROM responses r JOIN users u ON r.adminId = u.id WHERE r.grievanceId = ? ORDER BY r.timestamp ASC");
    $stmt->bind_param("i", $grievanceId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $responses = [];
    while ($row = $result->fetch_assoc()) {
        $responses[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    return $responses;
}

// Add a response to a grievance
function addResponse($grievanceId, $adminId, $comment, $statusUpdated, $department) {
    $conn = getDbConnection();
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Add response
        $stmt = $conn->prepare("INSERT INTO responses (grievanceId, adminId, comment, statusUpdated, department) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $grievanceId, $adminId, $comment, $statusUpdated, $department);
        $stmt->execute();
        $responseId = $conn->insert_id;
        
        // Update grievance status and department
        $updateStmt = $conn->prepare("UPDATE grievances SET status = ?, department = ? WHERE id = ?");
        $updateStmt->bind_param("ssi", $statusUpdated, $department, $grievanceId);
        $updateStmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        $stmt->close();
        $updateStmt->close();
        $conn->close();
        
        return ["success" => true, "response_id" => $responseId];
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $conn->close();
        return ["success" => false, "message" => "Failed to add response"];
    }
}

// Get statistics for dashboard
function getStatistics($userId = null, $isAdmin = false) {
    $conn = getDbConnection();
    try {
        $sql = "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'pending'), 0) AS pending,
            COALESCE(SUM(status = 'in-progress'), 0) AS inProgress,
            COALESCE(SUM(status = 'resolved'), 0) AS resolved FROM grievances";
        if ($isAdmin) {
            $stmt = $conn->prepare($sql);
        } else {
            $stmt = $conn->prepare($sql . ' WHERE userId = ?');
            $stmt->bind_param('i', $userId);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    } finally {
        $conn->close();
    }
}

function uploadDirectory(): string {
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0700, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('Unable to create private evidence directory');
    }
    $dir = realpath(UPLOAD_DIR);
    $public = realpath(__DIR__ . '/public');
    if (!$dir || !$public || $dir === $public || str_starts_with($dir, $public . DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('Evidence storage must be outside the public web root');
    }
    return $dir;
}

function uploadImage(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        !isset($file['tmp_name'], $file['size']) || !is_uploaded_file($file['tmp_name']) ||
        $file['size'] <= 0 || $file['size'] > MAX_UPLOAD_BYTES) {
        throw new InvalidArgumentException('Upload a valid image no larger than 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new InvalidArgumentException('Only valid JPEG, PNG and GIF images are accepted.');
    }
    $filename = bin2hex(random_bytes(24)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], uploadDirectory() . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Unable to store image');
    }
    return $filename;
}

function evidenceFile(?string $name): ?string {
    // Legacy paths are intentionally not served until explicitly migrated.
    if (!$name || !preg_match('/\A[0-9a-f]{48}\.(jpg|png|gif)\z/', $name)) {
        return null;
    }
    $path = uploadDirectory() . DIRECTORY_SEPARATOR . $name;
    return is_file($path) && !is_link($path) ? $path : null;
}

function handleGrievanceSubmission(int $userId, array $input, array $files): array {
    $category = textInput($input, 'category');
    $description = trim(textInput($input, 'description'));
    $location = trim(textInput($input, 'location'));
    if (!validCategory($category) || $description === '' ||
        strlen($description) > 10000 || $location === '' || strlen($location) > 255) {
        return ['success' => false, 'message' => 'Enter a valid category, location and description.'];
    }
    $image = null;
    try {
        if (isset($files['image']) && ($files['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $image = uploadImage($files['image']);
        }
        $result = createGrievance($userId, $category, $description, $location, $image);
        if (!$result['success'] && $image) {
            unlink(uploadDirectory() . DIRECTORY_SEPARATOR . $image);
        }
        return $result;
    } catch (InvalidArgumentException $error) {
        return ['success' => false, 'message' => $error->getMessage()];
    } catch (Throwable $error) {
        if ($image) {
            @unlink(uploadDirectory() . DIRECTORY_SEPARATOR . $image);
        }
        error_log('Grievance submission failed');
        return ['success' => false, 'message' => 'Unable to submit grievance. Please try again.'];
    }
}

// Get category label
function getCategoryLabel($category) {
    $categories = [
        'road' => 'Road Repair',
        'water' => 'Water Supply',
        'garbage' => 'Garbage Disposal',
        'transport' => 'Public Transport',
        'other' => 'Other'
    ];
    
    return $categories[$category] ?? 'Unknown';
}

// Get department label
function getDepartmentLabel($department) {
    $departments = [
        'public-works' => 'Public Works Department',
        'water-authority' => 'Water Authority',
        'sanitation' => 'Sanitation Department',
        'transport-authority' => 'Transport Authority',
        'municipal-office' => 'Municipal Office',
        'other' => 'Other'
    ];
    
    return $departments[$department ?? ''] ?? 'Unassigned';
}

// Get status label and class
function getStatusInfo($status) {
    switch ($status) {
        case 'pending':
            return [
                'label' => 'Pending',
                'bgColor' => 'bg-red-100',
                'textColor' => 'text-red-800'
            ];
        case 'in-progress':
            return [
                'label' => 'In Progress',
                'bgColor' => 'bg-yellow-100',
                'textColor' => 'text-yellow-800'
            ];
        case 'resolved':
            return [
                'label' => 'Resolved',
                'bgColor' => 'bg-green-100',
                'textColor' => 'text-green-800'
            ];
        default:
            return [
                'label' => 'Unknown',
                'bgColor' => 'bg-gray-100',
                'textColor' => 'text-gray-800'
            ];
    }
}
?>