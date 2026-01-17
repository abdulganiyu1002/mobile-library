<?php
require_once '../config.php';

class Book {
    private $conn;
    private $table_name = "books";

    public $id;
    public $title;
    public $author;
    public $isbn;
    public $publication_year;
    public $genre;
    public $copies;
    public $available_copies;
    public $description;
    public $cover_image;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create book
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET title=:title, author=:author, isbn=:isbn, publication_year=:publication_year, 
                      genre=:genre, copies=:copies, available_copies=:available_copies, 
                      description=:description, cover_image=:cover_image";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->author = htmlspecialchars(strip_tags($this->author));
        $this->isbn = htmlspecialchars(strip_tags($this->isbn));
        $this->publication_year = htmlspecialchars(strip_tags($this->publication_year));
        $this->genre = htmlspecialchars(strip_tags($this->genre));
        $this->copies = htmlspecialchars(strip_tags($this->copies));
        $this->available_copies = htmlspecialchars(strip_tags($this->available_copies));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->cover_image = htmlspecialchars(strip_tags($this->cover_image));

        // Bind values
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":author", $this->author);
        $stmt->bindParam(":isbn", $this->isbn);
        $stmt->bindParam(":publication_year", $this->publication_year);
        $stmt->bindParam(":genre", $this->genre);
        $stmt->bindParam(":copies", $this->copies);
        $stmt->bindParam(":available_copies", $this->available_copies);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":cover_image", $this->cover_image);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Read all books
    public function read($search = '', $genre = '', $available_only = false, $limit = 0, $offset = 0) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE 1=1";
        
        if (!empty($search)) {
            $query .= " AND (title LIKE :search OR author LIKE :search OR isbn LIKE :search)";
        }
        
        if (!empty($genre)) {
            $query .= " AND genre = :genre";
        }
        
        if ($available_only) {
            $query .= " AND available_copies > 0";
        }
        
        $query .= " ORDER BY title ASC";
        
        if ($limit > 0) {
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->conn->prepare($query);

        if (!empty($search)) {
            $search_param = "%{$search}%";
            $stmt->bindParam(":search", $search_param);
        }
        
        if (!empty($genre)) {
            $stmt->bindParam(":genre", $genre);
        }
        
        if ($limit > 0) {
            $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
            $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt;
    }

    // Read single book
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->title = $row['title'];
            $this->author = $row['author'];
            $this->isbn = $row['isbn'];
            $this->publication_year = $row['publication_year'];
            $this->genre = $row['genre'];
            $this->copies = $row['copies'];
            $this->available_copies = $row['available_copies'];
            $this->description = $row['description'];
            $this->cover_image = $row['cover_image'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }

        return false;
    }

    // Update book
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET title=:title, author=:author, isbn=:isbn, publication_year=:publication_year, 
                      genre=:genre, copies=:copies, available_copies=:available_copies, 
                      description=:description, cover_image=:cover_image 
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->author = htmlspecialchars(strip_tags($this->author));
        $this->isbn = htmlspecialchars(strip_tags($this->isbn));
        $this->publication_year = htmlspecialchars(strip_tags($this->publication_year));
        $this->genre = htmlspecialchars(strip_tags($this->genre));
        $this->copies = htmlspecialchars(strip_tags($this->copies));
        $this->available_copies = htmlspecialchars(strip_tags($this->available_copies));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->cover_image = htmlspecialchars(strip_tags($this->cover_image));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind values
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":author", $this->author);
        $stmt->bindParam(":isbn", $this->isbn);
        $stmt->bindParam(":publication_year", $this->publication_year);
        $stmt->bindParam(":genre", $this->genre);
        $stmt->bindParam(":copies", $this->copies);
        $stmt->bindParam(":available_copies", $this->available_copies);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":cover_image", $this->cover_image);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Delete book
    public function delete() {
        // Check if book has active borrowings
        $check_query = "SELECT COUNT(*) as count FROM borrowings 
                       WHERE book_id = :id AND status = 'borrowed'";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(":id", $this->id);
        $check_stmt->execute();
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            return false; // Cannot delete book with active borrowings
        }

        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Check if ISBN exists
    public function isbnExists() {
        $query = "SELECT id FROM " . $this->table_name . " WHERE isbn = :isbn";
        if (isset($this->id)) {
            $query .= " AND id != :id";
        }
        $query .= " LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $this->isbn = htmlspecialchars(strip_tags($this->isbn));
        $stmt->bindParam(":isbn", $this->isbn);
        
        if (isset($this->id)) {
            $stmt->bindParam(":id", $this->id);
        }
        
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Get all genres
    public function getGenres() {
        $query = "SELECT DISTINCT genre FROM " . $this->table_name . " 
                  WHERE genre IS NOT NULL AND genre != '' 
                  ORDER BY genre ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    // Update available copies when borrowing/returning
    public function updateAvailableCopies($book_id, $change) {
        $query = "UPDATE " . $this->table_name . " 
                  SET available_copies = available_copies + :change 
                  WHERE id = :id AND (available_copies + :change) >= 0 
                  AND (available_copies + :change) <= copies";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":change", $change, PDO::PARAM_INT);
        $stmt->bindParam(":id", $book_id, PDO::PARAM_INT);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    // Get book statistics
    public function getStats() {
        $query = "SELECT 
                    COUNT(*) as total_books,
                    SUM(copies) as total_copies,
                    SUM(available_copies) as available_copies,
                    COUNT(DISTINCT genre) as total_genres
                  FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get total count for pagination
    public function getCount($search = '', $genre = '', $available_only = false) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE 1=1";
        
        if (!empty($search)) {
            $query .= " AND (title LIKE :search OR author LIKE :search OR isbn LIKE :search)";
        }
        
        if (!empty($genre)) {
            $query .= " AND genre = :genre";
        }
        
        if ($available_only) {
            $query .= " AND available_copies > 0";
        }

        $stmt = $this->conn->prepare($query);

        if (!empty($search)) {
            $search_param = "%{$search}%";
            $stmt->bindParam(":search", $search_param);
        }
        
        if (!empty($genre)) {
            $stmt->bindParam(":genre", $genre);
        }

        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Get most borrowed books
    public function getMostBorrowed($limit = 10) {
        $query = "SELECT b.*, COUNT(br.id) as borrow_count 
                  FROM " . $this->table_name . " b 
                  LEFT JOIN borrowings br ON b.id = br.book_id 
                  GROUP BY b.id 
                  ORDER BY borrow_count DESC, b.title ASC 
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }
}
?>

