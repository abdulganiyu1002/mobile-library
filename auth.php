<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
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

switch($method) {
    case 'POST':
        if ($action == 'login') {
            login();
        } elseif ($action == 'register') {
            register();
        } elseif ($action == 'logout') {
            logout();
        } else {
            sendErrorResponse('Invalid endpoint', 404);
        }
        break;
    case 'GET':
        if ($action == 'profile') {
            getProfile();
        } elseif ($action == 'check') {
            checkAuth();
        } else {
            sendErrorResponse('Invalid endpoint', 404);
        }
        break;
    default:
        sendErrorResponse('Method not allowed', 405);
        break;
}

function login() {
    global $user;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (empty($data->email) || empty($data->password)) {
        sendErrorResponse('Email and password are required');
    }
    
    $user->email = $data->email;
    
    if ($user->emailExists()) {
        if (verifyPassword($data->password, $user->password_hash)) {
            startSession();
            $_SESSION['user_id'] = $user->id;
            $_SESSION['user_name'] = $user->name;
            $_SESSION['user_email'] = $user->email;
            $_SESSION['is_admin'] = $user->is_admin;
            
            logActivity("User logged in: " . $user->email);
            
            sendSuccessResponse([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_admin' => $user->is_admin
                ]
            ], 'Login successful');
        } else {
            sendErrorResponse('Invalid credentials', 401);
        }
    } else {
        sendErrorResponse('Invalid credentials', 401);
    }
}

function register() {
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
    $user->is_admin = 0; // Regular user by default
    
    if ($user->create()) {
        logActivity("New user registered: " . $user->email);
        
        sendSuccessResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_admin' => $user->is_admin
            ]
        ], 'Registration successful');
    } else {
        sendErrorResponse('Registration failed', 500);
    }
}

function logout() {
    startSession();
    $email = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : 'Unknown';
    
    logout();
    
    logActivity("User logged out: " . $email);
    sendSuccessResponse([], 'Logout successful');
}

function getProfile() {
    requireLogin();
    global $user;
    
    $current_user = getCurrentUser();
    $user->id = $current_user['id'];
    
    if ($user->readOne()) {
        sendSuccessResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'is_admin' => $user->is_admin,
                'created_at' => $user->created_at
            ]
        ]);
    } else {
        sendErrorResponse('User not found', 404);
    }
}

function checkAuth() {
    if (isLoggedIn()) {
        $current_user = getCurrentUser();
        sendSuccessResponse([
            'authenticated' => true,
            'user' => $current_user
        ]);
    } else {
        sendSuccessResponse([
            'authenticated' => false
        ]);
    }
}
?>

