<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

include_once '../config.php';
include_once '../models/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', $path);
$action = end($path_parts);

// Get user ID from URL if present
$user_id = null;
if (is_numeric($action)) {
    $user_id = $action;
    $action = $path_parts[count($path_parts) - 2];
}

switch($method) {
    case 'GET':
        if ($action == 'users' || $action == 'api') {
            getUsers();
        } elseif ($action == 'stats') {
            getUserStats();
        } elseif ($action == 'profile') {
            getUserProfile();
        } elseif ($user_id) {
            getUser($user_id);
        } else {
            sendErrorResponse('Invalid endpoint', 404);
        }
        break;
    case 'POST':
        if ($action == 'users' || $action == 'api') {
            createUser();
        } elseif ($action == 'password') {
            updatePassword();
        } else {
            sendErrorResponse('Invalid endpoint', 404);
        }
        break;
    case 'PUT':
        if ($user_id) {
            updateUser($user_id);
        } elseif ($action == 'profile') {
            updateProfile();
        } else {
            sendErrorResponse('User ID required', 400);
        }
        break;
    case 'DELETE':
        if ($user_id) {
            deleteUser($user_id);
        } else {
            sendErrorResponse('User ID required', 400);
        }
        break;
    default:
        sendErrorResponse('Method not allowed', 405);
        break;
}

function getUsers() {
    requireAdmin();
    global $user;
    
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : ITEMS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    
    $stmt = $user->read($search, $limit, $offset);
    $users = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $users[] = $row;
    }
    
    $total = $user->getCount($search);
    $total_pages = ceil($total / $limit);
    
    sendSuccessResponse([
        'users' => $users,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_items' => $total,
            'items_per_page' => $limit
        ]
    ]);
}

function getUser($id) {
    requireAdmin();
    global $user;
    
    $user->id = $id;
    
    if ($user->readOne()) {
        $stats = $user->getStats($id);
        
        sendSuccessResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'is_admin' => $user->is_admin,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'stats' => $stats
            ]
        ]);
    } else {
        sendErrorResponse('User not found', 404);
    }
}

function createUser() {
    requireAdmin();
    global $user;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (empty($data->name) || empty($data->email) || empty($data->password)) {
        sendErrorResponse('Name, email and password are required');
    }
    
    if (!validateEmail($data->email)) {
        sendErrorResponse('Invalid email format');
    }
    
    if (strlen($data->password) < 6) {
        sendErrorResponse('Password must be at least 6 characters long');
    }
    
    $user->email = $data->email;
    
    if ($user->emailExists()) {
        sendErrorResponse('Email already exists');
    }
    
    $user->name = $data->name;
    $user->email = $data->email;
    $user->phone = isset($data->phone) ? $data->phone : '';
    $user->address = isset($data->address) ? $data->address : '';
    $user->password_hash = hashPassword($data->password);
    $user->is_admin = isset($data->is_admin) ? $data->is_admin : 0;
    
    if ($user->create()) {
        logActivity("User created: " . $user->email . " by " . getCurrentUser()['name']);
        
        sendSuccessResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'is_admin' => $user->is_admin
            ]
        ], 'User created successfully');
    } else {
        sendErrorResponse('Failed to create user', 500);
    }
}

function updateUser($id) {
    requireAdmin();
    global $user;
    
    $data = json_decode(file_get_contents("php://input"));
    
    $user->id = $id;
    if (!$user->readOne()) {
        sendErrorResponse('User not found', 404);
    }
    
    if (empty($data->name) || empty($data->email)) {
        sendErrorResponse('Name and email are required');
    }
    
    if (!validateEmail($data->email)) {
        sendErrorResponse('Invalid email format');
    }
    
    // Check if email exists for other users
    if ($data->email != $user->email) {
        $temp_user = new User($user->conn);
        $temp_user->email = $data->email;
        if ($temp_user->emailExists()) {
            sendErrorResponse('Email already exists');
        }
    }
    
    $user->name = $data->name;
    $user->email = $data->email;
    $user->phone = isset($data->phone) ? $data->phone : $user->phone;
    $user->address = isset($data->address) ? $data->address : $user->address;
    
    if ($user->update()) {
        logActivity("User updated: " . $user->email . " by " . getCurrentUser()['name']);
        
        sendSuccessResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'is_admin' => $user->is_admin
            ]
        ], 'User updated successfully');
    } else {
        sendErrorResponse('Failed to update user', 500);
    }
}

function deleteUser($id) {
    requireAdmin();
    global $user;
    
    $current_user = getCurrentUser();
    if ($current_user['id'] == $id) {
        sendErrorResponse('Cannot delete your own account', 400);
    }
    
    $user->id = $id;
    if (!$user->readOne()) {
        sendErrorResponse('User not found', 404);
    }
    
    $email = $user->email;
    
    if ($user->delete()) {
        logActivity("User deleted: " . $email . " by " . getCurrentUser()['name']);
        sendSuccessResponse([], 'User deleted successfully');
    } else {
        sendErrorResponse('Cannot delete user with active borrowings', 400);
    }
}

function getUserProfile() {
    requireLogin();
    global $user;
    
    $current_user = getCurrentUser();
    $user->id = $current_user['id'];
    
    if ($user->readOne()) {
        $stats = $user->getStats($current_user['id']);
        
        sendSuccessResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'is_admin' => $user->is_admin,
                'created_at' => $user->created_at,
                'stats' => $stats
            ]
        ]);
    } else {
        sendErrorResponse('User not found', 404);
    }
}

function updateProfile() {
    requireLogin();
    global $user;
    
    $data = json_decode(file_get_contents("php://input"));
    $current_user = getCurrentUser();
    
    $user->id = $current_user['id'];
    if (!$user->readOne()) {
        sendErrorResponse('User not found', 404);
    }
    
    if (empty($data->name) || empty($data->email)) {
        sendErrorResponse('Name and email are required');
    }
    
    if (!validateEmail($data->email)) {
        sendErrorResponse('Invalid email format');
    }
    
    // Check if email exists for other users
    if ($data->email != $user->email) {
        $temp_user = new User($user->conn);
        $temp_user->email = $data->email;
        if ($temp_user->emailExists()) {
            sendErrorResponse('Email already exists');
        }
    }
    
    $user->name = $data->name;
    $user->email = $data->email;
    $user->phone = isset($data->phone) ? $data->phone : $user->phone;
    $user->address = isset($data->address) ? $data->address : $user->address;
    
    if ($user->update()) {
        // Update session data
        startSession();
        $_SESSION['user_name'] = $user->name;
        $_SESSION['user_email'] = $user->email;
        
        logActivity("Profile updated: " . $user->email);
        
        sendSuccessResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'is_admin' => $user->is_admin
            ]
        ], 'Profile updated successfully');
    } else {
        sendErrorResponse('Failed to update profile', 500);
    }
}

function updatePassword() {
    requireLogin();
    global $user;
    
    $data = json_decode(file_get_contents("php://input"));
    $current_user = getCurrentUser();
    
    if (empty($data->current_password) || empty($data->new_password)) {
        sendErrorResponse('Current password and new password are required');
    }
    
    if (strlen($data->new_password) < 6) {
        sendErrorResponse('New password must be at least 6 characters long');
    }
    
    $user->id = $current_user['id'];
    if (!$user->readOne()) {
        sendErrorResponse('User not found', 404);
    }
    
    if (!verifyPassword($data->current_password, $user->password_hash)) {
        sendErrorResponse('Current password is incorrect', 401);
    }
    
    $user->password_hash = hashPassword($data->new_password);
    
    if ($user->updatePassword()) {
        logActivity("Password updated: " . $user->email);
        sendSuccessResponse([], 'Password updated successfully');
    } else {
        sendErrorResponse('Failed to update password', 500);
    }
}

function getUserStats() {
    requireAdmin();
    global $user;
    
    // Get total users count
    $total_users = $user->getCount();
    
    // Get recent registrations (last 30 days)
    $query = "SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $stmt = $user->conn->prepare($query);
    $stmt->execute();
    $recent_registrations = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    sendSuccessResponse([
        'stats' => [
            'total_users' => $total_users,
            'recent_registrations' => $recent_registrations
        ]
    ]);
}
?>

