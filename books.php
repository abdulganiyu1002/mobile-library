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
include_once '../models/Book.php';

$database = new Database();
$db = $database->getConnection();
$book = new Book($db);

$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', $path);
$action = end($path_parts);

// Get book ID from URL if present
$book_id = null;
if (is_numeric($action)) {
    $book_id = $action;
    $action = $path_parts[count($path_parts) - 2];
}

switch($method) {
    case 'GET':
        if ($action == 'books' || $action == 'api') {
            getBooks();
        } elseif ($action == 'genres') {
            getGenres();
        } elseif ($action == 'stats') {
            getStats();
        } elseif ($action == 'popular') {
            getPopularBooks();
        } elseif ($book_id) {
            getBook($book_id);
        } else {
            sendErrorResponse('Invalid endpoint', 404);
        }
        break;
    case 'POST':
        if ($action == 'books' || $action == 'api') {
            createBook();
        } else {
            sendErrorResponse('Invalid endpoint', 404);
        }
        break;
    case 'PUT':
        if ($book_id) {
            updateBook($book_id);
        } else {
            sendErrorResponse('Book ID required', 400);
        }
        break;
    case 'DELETE':
        if ($book_id) {
            deleteBook($book_id);
        } else {
            sendErrorResponse('Book ID required', 400);
        }
        break;
    default:
        sendErrorResponse('Method not allowed', 405);
        break;
}

function getBooks() {
    global $book;
    
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $genre = isset($_GET['genre']) ? $_GET['genre'] : '';
    $available_only = isset($_GET['available']) ? filter_var($_GET['available'], FILTER_VALIDATE_BOOLEAN) : false;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : ITEMS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    
    $stmt = $book->read($search, $genre, $available_only, $limit, $offset);
    $books = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $books[] = $row;
    }
    
    $total = $book->getCount($search, $genre, $available_only);
    $total_pages = ceil($total / $limit);
    
    sendSuccessResponse([
        'books' => $books,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_items' => $total,
            'items_per_page' => $limit
        ]
    ]);
}

function getBook($id) {
    global $book;
    
    $book->id = $id;
    
    if ($book->readOne()) {
        sendSuccessResponse([
            'book' => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'isbn' => $book->isbn,
                'publication_year' => $book->publication_year,
                'genre' => $book->genre,
                'copies' => $book->copies,
                'available_copies' => $book->available_copies,
                'description' => $book->description,
                'cover_image' => $book->cover_image,
                'created_at' => $book->created_at,
                'updated_at' => $book->updated_at
            ]
        ]);
    } else {
        sendErrorResponse('Book not found', 404);
    }
}

function createBook() {
    requireAdmin();
    global $book;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (empty($data->title) || empty($data->author) || empty($data->isbn)) {
        sendErrorResponse('Title, author and ISBN are required');
    }
    
    $book->isbn = $data->isbn;
    if ($book->isbnExists()) {
        sendErrorResponse('ISBN already exists');
    }
    
    $book->title = $data->title;
    $book->author = $data->author;
    $book->isbn = $data->isbn;
    $book->publication_year = isset($data->publication_year) ? $data->publication_year : null;
    $book->genre = isset($data->genre) ? $data->genre : '';
    $book->copies = isset($data->copies) ? $data->copies : 1;
    $book->available_copies = $book->copies;
    $book->description = isset($data->description) ? $data->description : '';
    $book->cover_image = isset($data->cover_image) ? $data->cover_image : '';
    
    if ($book->create()) {
        logActivity("Book created: " . $book->title . " by " . getCurrentUser()['name']);
        
        sendSuccessResponse([
            'book' => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'isbn' => $book->isbn,
                'publication_year' => $book->publication_year,
                'genre' => $book->genre,
                'copies' => $book->copies,
                'available_copies' => $book->available_copies,
                'description' => $book->description,
                'cover_image' => $book->cover_image
            ]
        ], 'Book created successfully');
    } else {
        sendErrorResponse('Failed to create book', 500);
    }
}

function updateBook($id) {
    requireAdmin();
    global $book;
    
    $data = json_decode(file_get_contents("php://input"));
    
    $book->id = $id;
    if (!$book->readOne()) {
        sendErrorResponse('Book not found', 404);
    }
    
    if (empty($data->title) || empty($data->author) || empty($data->isbn)) {
        sendErrorResponse('Title, author and ISBN are required');
    }
    
    // Check if ISBN exists for other books
    if ($data->isbn != $book->isbn) {
        $temp_book = new Book($book->conn);
        $temp_book->isbn = $data->isbn;
        $temp_book->id = $id;
        if ($temp_book->isbnExists()) {
            sendErrorResponse('ISBN already exists');
        }
    }
    
    $book->title = $data->title;
    $book->author = $data->author;
    $book->isbn = $data->isbn;
    $book->publication_year = isset($data->publication_year) ? $data->publication_year : $book->publication_year;
    $book->genre = isset($data->genre) ? $data->genre : $book->genre;
    $book->copies = isset($data->copies) ? $data->copies : $book->copies;
    $book->available_copies = isset($data->available_copies) ? $data->available_copies : $book->available_copies;
    $book->description = isset($data->description) ? $data->description : $book->description;
    $book->cover_image = isset($data->cover_image) ? $data->cover_image : $book->cover_image;
    
    if ($book->update()) {
        logActivity("Book updated: " . $book->title . " by " . getCurrentUser()['name']);
        
        sendSuccessResponse([
            'book' => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'isbn' => $book->isbn,
                'publication_year' => $book->publication_year,
                'genre' => $book->genre,
                'copies' => $book->copies,
                'available_copies' => $book->available_copies,
                'description' => $book->description,
                'cover_image' => $book->cover_image
            ]
        ], 'Book updated successfully');
    } else {
        sendErrorResponse('Failed to update book', 500);
    }
}

function deleteBook($id) {
    requireAdmin();
    global $book;
    
    $book->id = $id;
    if (!$book->readOne()) {
        sendErrorResponse('Book not found', 404);
    }
    
    $title = $book->title;
    
    if ($book->delete()) {
        logActivity("Book deleted: " . $title . " by " . getCurrentUser()['name']);
        sendSuccessResponse([], 'Book deleted successfully');
    } else {
        sendErrorResponse('Cannot delete book with active borrowings', 400);
    }
}

function getGenres() {
    global $book;
    
    $stmt = $book->getGenres();
    $genres = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $genres[] = $row['genre'];
    }
    
    sendSuccessResponse(['genres' => $genres]);
}

function getStats() {
    requireAdmin();
    global $book;
    
    $stats = $book->getStats();
    sendSuccessResponse(['stats' => $stats]);
}

function getPopularBooks() {
    global $book;
    
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $stmt = $book->getMostBorrowed($limit);
    $books = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $books[] = $row;
    }
    
    sendSuccessResponse(['books' => $books]);
}
?>

