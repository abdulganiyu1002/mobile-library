<?php
require_once '../config.php';

class Borrowing {
    private $conn;
    private $table_name = "borrowings";

    public $id;
    public $user_id;
    public $book_id;
    public $borrow_date;
    public $due_date;
    public $return_date;
    public $status;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create borrowing
    public function create() {
        // Check if book is available
        $check_query = "SELECT available_copies FROM books WHERE id = :book_id";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(":book_id", $this->book_id);
        $check_stmt->execute();
        $book = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$book || $book['available_copies'] <= 0) {
            return false; // Book not available
        }

        // Check if user already has this book borrowed
        $user_check_query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                            WHERE user_id = :user_id AND book_id = :book_id AND status = 'borrowed'";
        $user_check_stmt = $this->conn->prepare($user_check_query);
        $user_check_stmt->bindParam(":user_id", $this->user_id);
        $user_check_stmt->bindParam(":book_id", $this->book_id);
        $user_check_stmt->execute();
        $user_result = $user_check_stmt->fetch(PDO::FETCH_ASSOC);

        if ($user_result['count'] > 0) {
            return false; // User already has this book borrowed
        }

        $query = "INSERT INTO " . $this->table_name . " 
                  SET user_id=:user_id, book_id=:book_id, borrow_date=:borrow_date, 
                      due_date=:due_date, status=:status";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->book_id = htmlspecialchars(strip_tags($this->book_id));
        $this->borrow_date = htmlspecialchars(strip_tags($this->borrow_date));
        $this->due_date = htmlspecialchars(strip_tags($this->due_date));
        $this->status = htmlspecialchars(strip_tags($this->status));

        // Bind values
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":book_id", $this->book_id);
        $stmt->bindParam(":borrow_date", $this->borrow_date);
        $stmt->bindParam(":due_date", $this->due_date);
        $stmt->bindParam(":status", $this->status);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            
            // Update book available copies
            $update_query = "UPDATE books SET available_copies = available_copies - 1 WHERE id = :book_id";
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->bindParam(":book_id", $this->book_id);
            $update_stmt->execute();
            
            return true;
        }

        return false;
    }

    // Read all borrowings with details
    public function read($user_id = null, $status = '', $search = '', $limit = 0, $offset = 0) {
        $query = "SELECT b.*, u.name as user_name, u.email as user_email, 
                         bk.title as book_title, bk.author as book_author, bk.isbn as book_isbn,
                         DATEDIFF(CURDATE(), b.due_date) as days_overdue
                  FROM " . $this->table_name . " b
                  JOIN users u ON b.user_id = u.id
                  JOIN books bk ON b.book_id = bk.id
                  WHERE 1=1";
        
        if ($user_id) {
            $query .= " AND b.user_id = :user_id";
        }
        
        if (!empty($status)) {
            $query .= " AND b.status = :status";
        }
        
        if (!empty($search)) {
            $query .= " AND (u.name LIKE :search OR bk.title LIKE :search OR bk.author LIKE :search)";
        }
        
        $query .= " ORDER BY b.created_at DESC";
        
        if ($limit > 0) {
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->conn->prepare($query);

        if ($user_id) {
            $stmt->bindParam(":user_id", $user_id);
        }
        
        if (!empty($status)) {
            $stmt->bindParam(":status", $status);
        }
        
        if (!empty($search)) {
            $search_param = "%{$search}%";
            $stmt->bindParam(":search", $search_param);
        }
        
        if ($limit > 0) {
            $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
            $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt;
    }

    // Read single borrowing
    public function readOne() {
        $query = "SELECT b.*, u.name as user_name, u.email as user_email, 
                         bk.title as book_title, bk.author as book_author, bk.isbn as book_isbn
                  FROM " . $this->table_name . " b
                  JOIN users u ON b.user_id = u.id
                  JOIN books bk ON b.book_id = bk.id
                  WHERE b.id = :id 
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->user_id = $row['user_id'];
            $this->book_id = $row['book_id'];
            $this->borrow_date = $row['borrow_date'];
            $this->due_date = $row['due_date'];
            $this->return_date = $row['return_date'];
            $this->status = $row['status'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return $row;
        }

        return false;
    }

    // Return book
    public function returnBook() {
        $query = "UPDATE " . $this->table_name . " 
                  SET return_date=:return_date, status='returned' 
                  WHERE id=:id AND status='borrowed'";

        $stmt = $this->conn->prepare($query);

        $this->return_date = date('Y-m-d');
        $this->id = htmlspecialchars(strip_tags($this->id));

        $stmt->bindParam(":return_date", $this->return_date);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute() && $stmt->rowCount() > 0) {
            // Get book_id for this borrowing
            $book_query = "SELECT book_id FROM " . $this->table_name . " WHERE id = :id";
            $book_stmt = $this->conn->prepare($book_query);
            $book_stmt->bindParam(":id", $this->id);
            $book_stmt->execute();
            $book_result = $book_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($book_result) {
                // Update book available copies
                $update_query = "UPDATE books SET available_copies = available_copies + 1 WHERE id = :book_id";
                $update_stmt = $this->conn->prepare($update_query);
                $update_stmt->bindParam(":book_id", $book_result['book_id']);
                $update_stmt->execute();
            }
            
            return true;
        }

        return false;
    }

    // Extend due date
    public function extendDueDate($new_due_date) {
        $query = "UPDATE " . $this->table_name . " 
                  SET due_date=:due_date 
                  WHERE id=:id AND status='borrowed'";

        $stmt = $this->conn->prepare($query);

        $this->id = htmlspecialchars(strip_tags($this->id));
        $new_due_date = htmlspecialchars(strip_tags($new_due_date));

        $stmt->bindParam(":due_date", $new_due_date);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    // Get overdue borrowings
    public function getOverdue($limit = 0, $offset = 0) {
        $query = "SELECT b.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
                         bk.title as book_title, bk.author as book_author, bk.isbn as book_isbn,
                         DATEDIFF(CURDATE(), b.due_date) as days_overdue
                  FROM " . $this->table_name . " b
                  JOIN users u ON b.user_id = u.id
                  JOIN books bk ON b.book_id = bk.id
                  WHERE b.status = 'borrowed' AND b.due_date < CURDATE()
                  ORDER BY b.due_date ASC";
        
        if ($limit > 0) {
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->conn->prepare($query);
        
        if ($limit > 0) {
            $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
            $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt;
    }

    // Update overdue status
    public function updateOverdueStatus() {
        $query = "UPDATE " . $this->table_name . " 
                  SET status = 'overdue' 
                  WHERE status = 'borrowed' AND due_date < CURDATE()";

        $stmt = $this->conn->prepare($query);
        return $stmt->execute();
    }

    // Get borrowing statistics
    public function getStats() {
        $query = "SELECT 
                    COUNT(*) as total_borrowings,
                    SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as active_borrowings,
                    SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as completed_borrowings,
                    SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_borrowings,
                    SUM(CASE WHEN status = 'borrowed' AND due_date < CURDATE() THEN 1 ELSE 0 END) as actual_overdue
                  FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get user's current borrowings
    public function getUserCurrentBorrowings($user_id) {
        $query = "SELECT b.*, bk.title as book_title, bk.author as book_author, bk.isbn as book_isbn,
                         DATEDIFF(b.due_date, CURDATE()) as days_until_due
                  FROM " . $this->table_name . " b
                  JOIN books bk ON b.book_id = bk.id
                  WHERE b.user_id = :user_id AND b.status = 'borrowed'
                  ORDER BY b.due_date ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        return $stmt;
    }

    // Get user's borrowing history
    public function getUserHistory($user_id, $limit = 0, $offset = 0) {
        $query = "SELECT b.*, bk.title as book_title, bk.author as book_author, bk.isbn as book_isbn
                  FROM " . $this->table_name . " b
                  JOIN books bk ON b.book_id = bk.id
                  WHERE b.user_id = :user_id
                  ORDER BY b.created_at DESC";
        
        if ($limit > 0) {
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        
        if ($limit > 0) {
            $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
            $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt;
    }

    // Get total count for pagination
    public function getCount($user_id = null, $status = '', $search = '') {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " b
                  JOIN users u ON b.user_id = u.id
                  JOIN books bk ON b.book_id = bk.id
                  WHERE 1=1";
        
        if ($user_id) {
            $query .= " AND b.user_id = :user_id";
        }
        
        if (!empty($status)) {
            $query .= " AND b.status = :status";
        }
        
        if (!empty($search)) {
            $query .= " AND (u.name LIKE :search OR bk.title LIKE :search OR bk.author LIKE :search)";
        }

        $stmt = $this->conn->prepare($query);

        if ($user_id) {
            $stmt->bindParam(":user_id", $user_id);
        }
        
        if (!empty($status)) {
            $stmt->bindParam(":status", $status);
        }
        
        if (!empty($search)) {
            $search_param = "%{$search}%";
            $stmt->bindParam(":search", $search_param);
        }

        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Check if user can borrow more books (limit check)
    public function canUserBorrow($user_id, $max_books = 5) {
        $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                  WHERE user_id = :user_id AND status = 'borrowed'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result['count'] < $max_books;
    }
}
?>

