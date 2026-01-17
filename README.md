# Mobile Library App - PHP Version

A comprehensive library management system built with PHP and MySQL, designed to run on XAMPP.

## Features

### Admin Dashboard
- **Book Management**: Add, edit, delete, and search books
- **User Management**: View, edit, and manage user accounts
- **Borrowing Management**: Track all borrowings, returns, and overdue books
- **Statistics Dashboard**: View comprehensive library statistics
- **Reports**: Generate borrowing reports and analytics

### User Dashboard
- **Book Browsing**: Search and filter books by title, author, genre
- **Book Borrowing**: Borrow available books with one click
- **Borrowing History**: Track current and past borrowings
- **Due Date Management**: Extend due dates and track overdue books
- **Profile Management**: Update personal information

## Installation Instructions

### Prerequisites
- XAMPP (Apache + MySQL + PHP)
- Web browser
- Text editor (optional)

### Step 1: Download and Extract
1. Download the `mobile-library-php.zip` file
2. Extract the contents to your XAMPP `htdocs` directory
3. The folder structure should be: `htdocs/mobile-library-php/`

### Step 2: Start XAMPP Services
1. Open XAMPP Control Panel
2. Start **Apache** service
3. Start **MySQL** service

### Step 3: Create Database
1. Open your web browser and go to `http://localhost/phpmyadmin`
2. Click "New" to create a new database
3. Name the database: `mobile_library`
4. Click "Create"
5. Select the `mobile_library` database
6. Click "Import" tab
7. Choose the file `database.sql` from the mobile-library-php folder
8. Click "Go" to import the database structure and sample data

### Step 4: Configure Database Connection (Optional)
If you need to change database settings:
1. Open `config.php` in a text editor
2. Modify the database configuration:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'mobile_library');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

### Step 5: Access the Application
1. Open your web browser
2. Go to: `http://localhost/mobile-library-php`
3. The application should load successfully

## Default Login Credentials

### Admin Account
- **Email**: admin@library.com
- **Password**: admin123

### User Accounts
- **Email**: john@example.com, **Password**: password123
- **Email**: jane@example.com, **Password**: password123
- **Email**: alice@example.com, **Password**: password123

## File Structure

```
mobile-library-php/
├── api/                    # API endpoints
│   ├── auth.php           # Authentication API
│   ├── books.php          # Books management API
│   ├── users.php          # Users management API
│   └── borrowings.php     # Borrowings management API
├── css/
│   └── style.css          # Main stylesheet
├── js/
│   └── app.js             # Main JavaScript file
├── logs/                  # Application logs
├── models/                # Database models
│   ├── User.php           # User model
│   ├── Book.php           # Book model
│   └── Borrowing.php      # Borrowing model
├── pages/                 # Page templates
│   ├── admin/             # Admin pages
│   ├── user/              # User pages
│   ├── home.php           # Home page
│   ├── login.php          # Login page
│   ├── register.php       # Registration page
│   └── browse-books.php   # Book browsing page
├── uploads/               # File uploads directory
├── config.php             # Configuration file
├── database.sql           # Database structure and sample data
├── index.php              # Main application file
└── README.md              # This file
```

## Usage Guide

### For Administrators
1. Login with admin credentials
2. Access admin dashboard to view statistics
3. Manage books: Add new books, edit existing ones, delete books
4. Manage users: View user details, edit user information
5. Monitor borrowings: Track active borrowings, overdue books
6. Generate reports and view analytics

### For Users
1. Register a new account or login with existing credentials
2. Browse available books using search and filters
3. Borrow books by clicking the "Borrow" button
4. View current borrowings in "My Borrowings"
5. Return books or extend due dates as needed
6. Update profile information in the profile section

## Features Overview

### Book Management
- Add books with title, author, ISBN, genre, publication year
- Upload book cover images
- Track total copies and available copies
- Search and filter books by multiple criteria

### User Management
- User registration and authentication
- Profile management
- Borrowing history tracking
- Admin user management interface

### Borrowing System
- One-click book borrowing
- Automatic due date calculation (14 days default)
- Due date extension functionality
- Overdue book tracking and notifications
- Return processing

### Security Features
- Password hashing and verification
- Session management
- SQL injection prevention
- XSS protection
- Access control and authorization

## Troubleshooting

### Common Issues

**Database Connection Error**
- Ensure MySQL service is running in XAMPP
- Check database credentials in `config.php`
- Verify database name is `mobile_library`

**Page Not Found (404)**
- Check that files are in the correct directory
- Ensure Apache service is running
- Verify the URL is correct

**Permission Errors**
- Ensure the `uploads` and `logs` directories are writable
- Check file permissions on the server

**Login Issues**
- Use the default credentials provided above
- Clear browser cache and cookies
- Check if the database was imported correctly

### Support
For technical support or questions about the Mobile Library App, please refer to the documentation or contact the development team.

## Version Information
- **Version**: 1.0.0
- **PHP Version**: 7.4 or higher
- **MySQL Version**: 5.7 or higher
- **Bootstrap Version**: 5.1.3
- **jQuery Version**: 3.6.0

## License
This project is developed for educational purposes as part of a final year research project.

