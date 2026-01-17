-- Mobile Library App Database Schema
-- Create database
CREATE DATABASE IF NOT EXISTS mobile_library;
USE mobile_library;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    password_hash VARCHAR(255) NOT NULL,
    is_admin TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Books table
CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    isbn VARCHAR(20) UNIQUE NOT NULL,
    publication_year INT,
    genre VARCHAR(100),
    copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    description TEXT,
    cover_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Borrowings table
CREATE TABLE borrowings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM('borrowed', 'returned', 'overdue') DEFAULT 'borrowed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
);

-- Create indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_books_isbn ON books(isbn);
CREATE INDEX idx_books_title ON books(title);
CREATE INDEX idx_books_author ON books(author);
CREATE INDEX idx_borrowings_user_id ON borrowings(user_id);
CREATE INDEX idx_borrowings_book_id ON borrowings(book_id);
CREATE INDEX idx_borrowings_status ON borrowings(status);
CREATE INDEX idx_borrowings_due_date ON borrowings(due_date);

-- Insert sample data
-- Insert admin user (password: admin123)
INSERT INTO users (name, email, phone, address, password_hash, is_admin) VALUES
('Admin User', 'admin@library.com', '+1234567890', '123 Library Street, Book City', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);

-- Insert regular users (password: password123)
INSERT INTO users (name, email, phone, address, password_hash, is_admin) VALUES
('John Doe', 'john@example.com', '+1234567891', '456 Reader Avenue, Book Town', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0),
('Jane Smith', 'jane@example.com', '+1234567892', '789 Scholar Lane, Literature City', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0),
('Alice Johnson', 'alice@example.com', '+1234567893', '321 Book Boulevard, Reading Town', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0);

-- Insert sample books
INSERT INTO books (title, author, isbn, publication_year, genre, copies, available_copies, description) VALUES
('To Kill a Mockingbird', 'Harper Lee', '9780061120084', 1960, 'Fiction', 3, 2, 'A classic novel about racial injustice and childhood innocence in the American South.'),
('1984', 'George Orwell', '9780451524935', 1949, 'Science Fiction', 2, 1, 'A dystopian social science fiction novel about totalitarian control and surveillance.'),
('Pride and Prejudice', 'Jane Austen', '9780141439518', 1813, 'Romance', 2, 2, 'A romantic novel about manners, upbringing, morality, and marriage in Georgian England.'),
('The Great Gatsby', 'F. Scott Fitzgerald', '9780743273565', 1925, 'Fiction', 2, 1, 'A classic American novel set in the Jazz Age, exploring themes of wealth, love, and the American Dream.'),
('Harry Potter and the Philosopher\'s Stone', 'J.K. Rowling', '9780747532699', 1997, 'Fantasy', 4, 3, 'The first book in the Harry Potter series, following a young wizard\'s journey at Hogwarts.'),
('The Catcher in the Rye', 'J.D. Salinger', '9780316769174', 1951, 'Fiction', 2, 2, 'A controversial novel about teenage rebellion and alienation.'),
('Lord of the Rings: The Fellowship of the Ring', 'J.R.R. Tolkien', '9780547928210', 1954, 'Fantasy', 3, 2, 'The first volume of the epic fantasy trilogy about the quest to destroy the One Ring.'),
('The Hobbit', 'J.R.R. Tolkien', '9780547928227', 1937, 'Fantasy', 2, 1, 'A fantasy novel about Bilbo Baggins\' unexpected journey to help reclaim a treasure.'),
('Dune', 'Frank Herbert', '9780441172719', 1965, 'Science Fiction', 2, 2, 'A science fiction epic set on the desert planet Arrakis.'),
('The Handmaid\'s Tale', 'Margaret Atwood', '9780385490818', 1985, 'Science Fiction', 2, 1, 'A dystopian novel about a totalitarian society where women are subjugated.');

-- Insert sample borrowings
INSERT INTO borrowings (user_id, book_id, borrow_date, due_date, return_date, status) VALUES
(2, 1, '2024-07-15', '2024-07-29', NULL, 'borrowed'),
(2, 2, '2024-07-20', '2024-08-03', NULL, 'borrowed'),
(3, 4, '2024-07-10', '2024-07-24', '2024-07-22', 'returned'),
(3, 5, '2024-07-25', '2024-08-08', NULL, 'borrowed'),
(4, 8, '2024-07-18', '2024-08-01', NULL, 'borrowed'),
(4, 10, '2024-07-12', '2024-07-26', NULL, 'overdue');

-- Create a view for borrowing details with user and book information
CREATE VIEW borrowing_details AS
SELECT 
    b.id,
    b.user_id,
    b.book_id,
    b.borrow_date,
    b.due_date,
    b.return_date,
    b.status,
    b.created_at,
    u.name as user_name,
    u.email as user_email,
    bk.title as book_title,
    bk.author as book_author,
    bk.isbn as book_isbn
FROM borrowings b
JOIN users u ON b.user_id = u.id
JOIN books bk ON b.book_id = bk.id;

-- Create a view for overdue books
CREATE VIEW overdue_books AS
SELECT 
    bd.*,
    DATEDIFF(CURDATE(), bd.due_date) as days_overdue
FROM borrowing_details bd
WHERE bd.status = 'borrowed' 
AND bd.due_date < CURDATE();

-- Update overdue status automatically (this would typically be run as a scheduled job)
UPDATE borrowings 
SET status = 'overdue' 
WHERE status = 'borrowed' 
AND due_date < CURDATE();

