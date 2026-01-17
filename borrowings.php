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
include_once '../models/Borrowing.php';
include_once '../models/Book.php';

$database = new Database();
$db = $database->getConnection();
$borrowing = new Borrowing($db);
$book = new Book($db);

$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', $path);
$action = end($path_parts);

// Get borrowing ID from URL if present
$borrowing_id = null;
if (is_numeric($action)) {
    $borrowing_id = $action;
    $action = $path_parts[count($path_parts) - 2];
}

switch($method) {
    case 'GET':
        if ($action == 'borrowings' || $action == 'api') {
            getBorrowings();
        } elseif ($action == 'current') {
            getCurrentBorrowings();
        } elseif ($action == 'history') {
            getBorrowingHistory();
        } elseif ($action == 'overdue') {
            getOverdueBorrowings();
        } elseif ($action == 'stats') {
            getBorrowingStats();
        } elseif ($borrowing_id) {
            getBorrowing($borrowing_id);
        } else {
            sendErrorResponse('Invalid endpoint', 404);
        }
        break;
    case 'POST':
        if ($action == 'borrowings' || $action == 'api') {
            createBorrowing();
        } elseif ($action == 'borrow') {
            borrowBook();
        } elseif ($action == 'return') {
            returnBook();
        } elseif ($action == 'extend') {
            extendDueDate();
        } else {
            sendErrorResponse('Invalid endpoint', 404);
        }
        break;
    case 'PUT':
        if ($borrowing_id && $action == 'return') {
            returnBorrowing($borrowing_id);
        } elseif ($borrowing_id && $action == 'extend') {
            extendBorrowingDueDate($borrowing_id);
        } else {
            sendErrorResponse('Invalid endpoint', 404);
        }
        break;
    default:
        sendErrorResponse('Method not allowed', 405);
        break;
}

function getBorrowings() {
    requireLogin();
    global $borrowing;
    
    $current_user = getCurrentUser();
    $user_id = $current_user['is_admin'] ? (isset($_GET['user_id']) ? $_GET['user_id'] : null) : $current_user['id'];
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : ITEMS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    
    $stmt = $borrowing->read($user_id, $status, $search, $limit, $offset);
    $borrowings = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $borrowings[] = $row;
    }
    
    $total = $borrowing->getCount($user_id, $status, $search);
    $total_pages = ceil($total / $limit);
    
    sendSuccessResponse([
        'borrowings' => $borrowings,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_items' => $total,
            'items_per_page' => $limit
        ]
    ]);
}

function getBorrowing($id) {
    requireLogin();
    global $borrowing;
    
    $borrowing->id = $id;
    $result = $borrowing->readOne();
    
    if ($result) {
        $current_user = getCurrentUser();
        // Check if user can access this borrowing
        if (!$current_user['is_admin'] && $result['user_id'] != $current_user['id']) {
            sendErrorResponse('Access denied', 403);
        }
        
        sendSuccessResponse(['borrowing' => $result]);
    } else {
        sendErrorResponse('Borrowing not found', 404);
    }
}

function createBorrowing() {
    requireAdmin();
    global $borrowing;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (empty($data->user_id) || empty($data->book_id)) {
        sendErrorResponse('User ID and Book ID are required');
    }
    
    // Check if user can borrow more books
    if (!$borrowing->canUserBorrow($data->user_id)) {
        sendErrorResponse('User has reached maximum borrowing limit');
    }
    
    $borrowing->user_id = $data->user_id;
    $borrowing->book_id = $data->book_id;
    $borrowing->borrow_date = isset($data->borrow_date) ? $data->borrow_date : date('Y-m-d');
    $borrowing->due_date = isset($data->due_date) ? $data->due_date : date('Y-m-d', strtotime('+14 days'));
    $borrowing->status = 'borrowed';
    
    if ($borrowing->create()) {
        logActivity("Book borrowed: Book ID " . $borrowing->book_id . " by User ID " . $borrowing->user_id . " (Admin: " . getCurrentUser()['name'] . ")");
        
        sendSuccessResponse([
            'borrowing' => [
                'id' => $borrowing->id,
                'user_id' => $borrowing->user_id,
                'book_id' => $borrowing->book_id,
                'borrow_date' => $borrowing->borrow_date,
                'due_date' => $borrowing->due_date,
                'status' => $borrowing->status
            ]
        ], 'Book borrowed successfully');
    } else {
        sendErrorResponse('Failed to borrow book. Book may not be available or user already has this book.');
    }
}

function borrowBook() {
    requireLogin();
    global $borrowing;
    
    $data = json_decode(file_get_contents("php://input"));
    $current_user = getCurrentUser();
    
    if (empty($data->book_id)) {
        sendErrorResponse('Book ID is required');
    }
    
    // Check if user can borrow more books
    if (!$borrowing->canUserBorrow($current_user['id'])) {
        sendErrorResponse('You have reached maximum borrowing limit (5 books)');
    }
    
    $borrowing->user_id = $current_user['id'];
    $borrowing->book_id = $data->book_id;
    $borrowing->borrow_date = date('Y-m-d');
    $borrowing->due_date = date('Y-m-d', strtotime('+14 days')); // 2 weeks default
    $borrowing->status = 'borrowed';
    
    if ($borrowing->create()) {
        logActivity("Book borrowed: Book ID " . $borrowing->book_id . " by " . $current_user['name']);
        
        sendSuccessResponse([
            'borrowing' => [
                'id' => $borrowing->id,
                'book_id' => $borrowing->book_id,
                'borrow_date' => $borrowing->borrow_date,
                'due_date' => $borrowing->due_date,
                'status' => $borrowing->status
            ]
        ], 'Book borrowed successfully');
    } else {
        sendErrorResponse('Failed to borrow book. Book may not be available or you already have this book.');
    }
}

function returnBook() {
    requireLogin();
    global $borrowing;
    
    $data = json_decode(file_get_contents("php://input"));
    $current_user = getCurrentUser();
    
    if (empty($data->borrowing_id)) {
        sendErrorResponse('Borrowing ID is required');
    }
    
    $borrowing->id = $data->borrowing_id;
    $borrowing_data = $borrowing->readOne();
    
    if (!$borrowing_data) {
        sendErrorResponse('Borrowing not found', 404);
    }
    
    // Check if user can return this book
    if (!$current_user['is_admin'] && $borrowing_data['user_id'] != $current_user['id']) {
        sendErrorResponse('Access denied', 403);
    }
    
    if ($borrowing_data['status'] != 'borrowed') {
        sendErrorResponse('Book is not currently borrowed');
    }
    
    if ($borrowing->returnBook()) {
        logActivity("Book returned: Borrowing ID " . $borrowing->id . " by " . $current_user['name']);
        
        sendSuccessResponse([], 'Book returned successfully');
    } else {
        sendErrorResponse('Failed to return book', 500);
    }
}

function returnBorrowing($id) {
    requireAdmin();
    global $borrowing;
    
    $borrowing->id = $id;
    $borrowing_data = $borrowing->readOne();
    
    if (!$borrowing_data) {
        sendErrorResponse('Borrowing not found', 404);
    }
    
    if ($borrowing_data['status'] != 'borrowed') {
        sendErrorResponse('Book is not currently borrowed');
    }
    
    if ($borrowing->returnBook()) {
        logActivity("Book returned: Borrowing ID " . $borrowing->id . " by admin " . getCurrentUser()['name']);
        
        sendSuccessResponse([], 'Book returned successfully');
    } else {
        sendErrorResponse('Failed to return book', 500);
    }
}

function extendDueDate() {
    requireLogin();
    global $borrowing;
    
    $data = json_decode(file_get_contents("php://input"));
    $current_user = getCurrentUser();
    
    if (empty($data->borrowing_id) || empty($data->new_due_date)) {
        sendErrorResponse('Borrowing ID and new due date are required');
    }
    
    $borrowing->id = $data->borrowing_id;
    $borrowing_data = $borrowing->readOne();
    
    if (!$borrowing_data) {
        sendErrorResponse('Borrowing not found', 404);
    }
    
    // Check if user can extend this borrowing
    if (!$current_user['is_admin'] && $borrowing_data['user_id'] != $current_user['id']) {
        sendErrorResponse('Access denied', 403);
    }
    
    if ($borrowing_data['status'] != 'borrowed') {
        sendErrorResponse('Book is not currently borrowed');
    }
    
    if ($borrowing->extendDueDate($data->new_due_date)) {
        logActivity("Due date extended: Borrowing ID " . $borrowing->id . " to " . $data->new_due_date . " by " . $current_user['name']);
        
        sendSuccessResponse([], 'Due date extended successfully');
    } else {
        sendErrorResponse('Failed to extend due date', 500);
    }
}

function extendBorrowingDueDate($id) {
    requireAdmin();
    global $borrowing;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (empty($data->new_due_date)) {
        sendErrorResponse('New due date is required');
    }
    
    $borrowing->id = $id;
    $borrowing_data = $borrowing->readOne();
    
    if (!$borrowing_data) {
        sendErrorResponse('Borrowing not found', 404);
    }
    
    if ($borrowing_data['status'] != 'borrowed') {
        sendErrorResponse('Book is not currently borrowed');
    }
    
    if ($borrowing->extendDueDate($data->new_due_date)) {
        logActivity("Due date extended: Borrowing ID " . $borrowing->id . " to " . $data->new_due_date . " by admin " . getCurrentUser()['name']);
        
        sendSuccessResponse([], 'Due date extended successfully');
    } else {
        sendErrorResponse('Failed to extend due date', 500);
    }
}

function getCurrentBorrowings() {
    requireLogin();
    global $borrowing;
    
    $current_user = getCurrentUser();
    $user_id = $current_user['is_admin'] ? (isset($_GET['user_id']) ? $_GET['user_id'] : $current_user['id']) : $current_user['id'];
    
    $stmt = $borrowing->getUserCurrentBorrowings($user_id);
    $borrowings = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $borrowings[] = $row;
    }
    
    sendSuccessResponse(['borrowings' => $borrowings]);
}

function getBorrowingHistory() {
    requireLogin();
    global $borrowing;
    
    $current_user = getCurrentUser();
    $user_id = $current_user['is_admin'] ? (isset($_GET['user_id']) ? $_GET['user_id'] : $current_user['id']) : $current_user['id'];
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : ITEMS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    
    $stmt = $borrowing->getUserHistory($user_id, $limit, $offset);
    $borrowings = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $borrowings[] = $row;
    }
    
    $total = $borrowing->getCount($user_id);
    $total_pages = ceil($total / $limit);
    
    sendSuccessResponse([
        'borrowings' => $borrowings,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_items' => $total,
            'items_per_page' => $limit
        ]
    ]);
}

function getOverdueBorrowings() {
    requireAdmin();
    global $borrowing;
    
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : ITEMS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    
    // Update overdue status first
    $borrowing->updateOverdueStatus();
    
    $stmt = $borrowing->getOverdue($limit, $offset);
    $borrowings = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $borrowings[] = $row;
    }
    
    // Get total overdue count
    $count_stmt = $borrowing->getOverdue();
    $total = 0;
    while ($count_stmt->fetch()) {
        $total++;
    }
    $total_pages = ceil($total / $limit);
    
    sendSuccessResponse([
        'borrowings' => $borrowings,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_items' => $total,
            'items_per_page' => $limit
        ]
    ]);
}

function getBorrowingStats() {
    requireAdmin();
    global $borrowing;
    
    $stats = $borrowing->getStats();
    sendSuccessResponse(['stats' => $stats]);
}
?>

