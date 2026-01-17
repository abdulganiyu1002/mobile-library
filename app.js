// Mobile Library App JavaScript

// Global variables
const API_BASE = 'api/';
let currentUser = null;

// Initialize app
$(document).ready(function() {
    initializeApp();
    setupEventListeners();
    checkAuthStatus();
});

// Initialize application
function initializeApp() {
    // Add fade-in animation to main content
    $('main').addClass('fade-in');
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

// Setup event listeners
function setupEventListeners() {
    // Login form
    $('#loginForm').on('submit', handleLogin);
    
    // Register form
    $('#registerForm').on('submit', handleRegister);
    
    // Search forms
    $('.search-form').on('submit', handleSearch);
    
    // Book actions
    $(document).on('click', '.borrow-btn', handleBorrowBook);
    $(document).on('click', '.return-btn', handleReturnBook);
    $(document).on('click', '.extend-btn', handleExtendDueDate);
    
    // Admin actions
    $(document).on('click', '.delete-btn', handleDelete);
    $(document).on('click', '.edit-btn', handleEdit);
    
    // Form submissions
    $('#bookForm').on('submit', handleBookForm);
    $('#userForm').on('submit', handleUserForm);
    $('#profileForm').on('submit', handleProfileForm);
    
    // Real-time search
    $('.search-input').on('input', debounce(handleRealTimeSearch, 300));
}

// Check authentication status
function checkAuthStatus() {
    $.get(API_BASE + 'auth/check')
        .done(function(response) {
            if (response.success && response.data.authenticated) {
                currentUser = response.data.user;
                updateUIForLoggedInUser();
            }
        })
        .fail(function() {
            console.log('Auth check failed');
        });
}

// Update UI for logged in user
function updateUIForLoggedInUser() {
    if (currentUser) {
        $('.user-name').text(currentUser.name);
        $('.user-email').text(currentUser.email);
        
        if (currentUser.is_admin) {
            $('.admin-only').show();
        } else {
            $('.user-only').show();
        }
    }
}

// Handle login
function handleLogin(e) {
    e.preventDefault();
    
    const formData = {
        email: $('#email').val(),
        password: $('#password').val()
    };
    
    const submitBtn = $('#loginBtn');
    const originalText = submitBtn.html();
    
    submitBtn.html('<span class="spinner-border spinner-border-sm me-2"></span>Logging in...').prop('disabled', true);
    
    $.ajax({
        url: API_BASE + 'auth/login',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(formData)
    })
    .done(function(response) {
        if (response.success) {
            showAlert('success', 'Login successful! Redirecting...');
            setTimeout(function() {
                if (response.data.user.is_admin) {
                    window.location.href = 'index.php?page=admin-dashboard';
                } else {
                    window.location.href = 'index.php?page=user-dashboard';
                }
            }, 1000);
        } else {
            showAlert('danger', response.message);
        }
    })
    .fail(function(xhr) {
        const response = xhr.responseJSON;
        showAlert('danger', response ? response.message : 'Login failed. Please try again.');
    })
    .always(function() {
        submitBtn.html(originalText).prop('disabled', false);
    });
}

// Handle register
function handleRegister(e) {
    e.preventDefault();
    
    const password = $('#password').val();
    const confirmPassword = $('#confirmPassword').val();
    
    if (password !== confirmPassword) {
        showAlert('danger', 'Passwords do not match');
        return;
    }
    
    const formData = {
        name: $('#name').val(),
        email: $('#email').val(),
        phone: $('#phone').val(),
        address: $('#address').val(),
        password: password
    };
    
    const submitBtn = $('#registerBtn');
    const originalText = submitBtn.html();
    
    submitBtn.html('<span class="spinner-border spinner-border-sm me-2"></span>Registering...').prop('disabled', true);
    
    $.ajax({
        url: API_BASE + 'auth/register',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(formData)
    })
    .done(function(response) {
        if (response.success) {
            showAlert('success', 'Registration successful! You can now login.');
            $('#registerForm')[0].reset();
            setTimeout(function() {
                window.location.href = 'index.php?page=login';
            }, 2000);
        } else {
            showAlert('danger', response.message);
        }
    })
    .fail(function(xhr) {
        const response = xhr.responseJSON;
        showAlert('danger', response ? response.message : 'Registration failed. Please try again.');
    })
    .always(function() {
        submitBtn.html(originalText).prop('disabled', false);
    });
}

// Handle search
function handleSearch(e) {
    e.preventDefault();
    const searchTerm = $(this).find('.search-input').val();
    const currentPage = window.location.search;
    
    if (currentPage.includes('browse-books')) {
        loadBooks(1, searchTerm);
    } else if (currentPage.includes('manage-books')) {
        loadBooksAdmin(1, searchTerm);
    } else if (currentPage.includes('manage-users')) {
        loadUsersAdmin(1, searchTerm);
    }
}

// Handle real-time search
function handleRealTimeSearch() {
    const searchTerm = $(this).val();
    const currentPage = window.location.search;
    
    if (searchTerm.length >= 2 || searchTerm.length === 0) {
        if (currentPage.includes('browse-books')) {
            loadBooks(1, searchTerm);
        } else if (currentPage.includes('manage-books')) {
            loadBooksAdmin(1, searchTerm);
        } else if (currentPage.includes('manage-users')) {
            loadUsersAdmin(1, searchTerm);
        }
    }
}

// Handle borrow book
function handleBorrowBook() {
    const bookId = $(this).data('book-id');
    const btn = $(this);
    const originalText = btn.html();
    
    btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Borrowing...').prop('disabled', true);
    
    $.ajax({
        url: API_BASE + 'borrowings/borrow',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ book_id: bookId })
    })
    .done(function(response) {
        if (response.success) {
            showAlert('success', 'Book borrowed successfully!');
            btn.removeClass('btn-primary').addClass('btn-secondary')
               .html('<i class="fas fa-check me-1"></i>Borrowed').prop('disabled', true);
            
            // Update available copies if displayed
            const availableElement = btn.closest('.card').find('.available-copies');
            if (availableElement.length) {
                const currentCount = parseInt(availableElement.text());
                availableElement.text(currentCount - 1);
            }
        } else {
            showAlert('danger', response.message);
            btn.html(originalText).prop('disabled', false);
        }
    })
    .fail(function(xhr) {
        const response = xhr.responseJSON;
        showAlert('danger', response ? response.message : 'Failed to borrow book');
        btn.html(originalText).prop('disabled', false);
    });
}

// Handle return book
function handleReturnBook() {
    const borrowingId = $(this).data('borrowing-id');
    const btn = $(this);
    const originalText = btn.html();
    
    btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Returning...').prop('disabled', true);
    
    $.ajax({
        url: API_BASE + 'borrowings/return',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ borrowing_id: borrowingId })
    })
    .done(function(response) {
        if (response.success) {
            showAlert('success', 'Book returned successfully!');
            btn.closest('tr').fadeOut(500, function() {
                $(this).remove();
            });
        } else {
            showAlert('danger', response.message);
            btn.html(originalText).prop('disabled', false);
        }
    })
    .fail(function(xhr) {
        const response = xhr.responseJSON;
        showAlert('danger', response ? response.message : 'Failed to return book');
        btn.html(originalText).prop('disabled', false);
    });
}

// Handle extend due date
function handleExtendDueDate() {
    const borrowingId = $(this).data('borrowing-id');
    const currentDueDate = $(this).data('due-date');
    
    // Calculate new due date (7 days from current due date)
    const newDueDate = new Date(currentDueDate);
    newDueDate.setDate(newDueDate.getDate() + 7);
    const formattedDate = newDueDate.toISOString().split('T')[0];
    
    const btn = $(this);
    const originalText = btn.html();
    
    btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Extending...').prop('disabled', true);
    
    $.ajax({
        url: API_BASE + 'borrowings/extend',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ 
            borrowing_id: borrowingId,
            new_due_date: formattedDate
        })
    })
    .done(function(response) {
        if (response.success) {
            showAlert('success', 'Due date extended successfully!');
            // Update the due date in the UI
            btn.closest('tr').find('.due-date').text(formattedDate);
            btn.data('due-date', formattedDate);
        } else {
            showAlert('danger', response.message);
        }
    })
    .fail(function(xhr) {
        const response = xhr.responseJSON;
        showAlert('danger', response ? response.message : 'Failed to extend due date');
    })
    .always(function() {
        btn.html(originalText).prop('disabled', false);
    });
}

// Handle delete actions
function handleDelete() {
    const type = $(this).data('type');
    const id = $(this).data('id');
    const name = $(this).data('name');
    
    if (confirm(`Are you sure you want to delete this ${type}: ${name}?`)) {
        const btn = $(this);
        const originalText = btn.html();
        
        btn.html('<span class="spinner-border spinner-border-sm"></span>').prop('disabled', true);
        
        let url = '';
        if (type === 'book') {
            url = API_BASE + 'books/' + id;
        } else if (type === 'user') {
            url = API_BASE + 'users/' + id;
        }
        
        $.ajax({
            url: url,
            method: 'DELETE'
        })
        .done(function(response) {
            if (response.success) {
                showAlert('success', `${type.charAt(0).toUpperCase() + type.slice(1)} deleted successfully!`);
                btn.closest('tr').fadeOut(500, function() {
                    $(this).remove();
                });
            } else {
                showAlert('danger', response.message);
                btn.html(originalText).prop('disabled', false);
            }
        })
        .fail(function(xhr) {
            const response = xhr.responseJSON;
            showAlert('danger', response ? response.message : `Failed to delete ${type}`);
            btn.html(originalText).prop('disabled', false);
        });
    }
}

// Show alert message
function showAlert(type, message) {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            <i class="fas fa-${getAlertIcon(type)} me-2"></i>${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    // Remove existing alerts
    $('.alert').remove();
    
    // Add new alert at the top of main content
    $('main').prepend(alertHtml);
    
    // Auto-dismiss after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 5000);
}

// Get alert icon based on type
function getAlertIcon(type) {
    switch(type) {
        case 'success': return 'check-circle';
        case 'danger': return 'exclamation-triangle';
        case 'warning': return 'exclamation-circle';
        case 'info': return 'info-circle';
        default: return 'info-circle';
    }
}

// Debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

// Calculate days difference
function daysDifference(date1, date2) {
    const oneDay = 24 * 60 * 60 * 1000;
    const firstDate = new Date(date1);
    const secondDate = new Date(date2);
    
    return Math.round((secondDate - firstDate) / oneDay);
}

// Get status badge HTML
function getStatusBadge(status) {
    const badges = {
        'borrowed': '<span class="badge status-borrowed">Borrowed</span>',
        'returned': '<span class="badge status-returned">Returned</span>',
        'overdue': '<span class="badge status-overdue">Overdue</span>',
        'available': '<span class="badge status-available">Available</span>'
    };
    
    return badges[status] || '<span class="badge bg-secondary">Unknown</span>';
}

// Load books for browse page
function loadBooks(page = 1, search = '', genre = '', available = false) {
    const params = new URLSearchParams({
        page: page,
        limit: 12
    });
    
    if (search) params.append('search', search);
    if (genre) params.append('genre', genre);
    if (available) params.append('available', 'true');
    
    $.get(API_BASE + 'books?' + params.toString())
        .done(function(response) {
            if (response.success) {
                renderBooks(response.data.books);
                renderPagination(response.data.pagination, 'loadBooks');
            }
        })
        .fail(function() {
            showAlert('danger', 'Failed to load books');
        });
}

// Render books
function renderBooks(books) {
    const container = $('#booksContainer');
    container.empty();
    
    if (books.length === 0) {
        container.html('<div class="col-12"><div class="alert alert-info">No books found.</div></div>');
        return;
    }
    
    books.forEach(book => {
        const bookHtml = `
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card book-card h-100">
                    <div class="card-img-top">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="card-body">
                        <h5 class="card-title">${book.title}</h5>
                        <p class="card-text">
                            <strong>Author:</strong> ${book.author}<br>
                            <strong>Genre:</strong> ${book.genre}<br>
                            <strong>Available:</strong> <span class="available-copies">${book.available_copies}</span>/${book.copies}
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="index.php?page=book-details&id=${book.id}" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-eye me-1"></i>Details
                            </a>
                            ${book.available_copies > 0 ? 
                                `<button class="btn btn-primary btn-sm borrow-btn" data-book-id="${book.id}">
                                    <i class="fas fa-book-reader me-1"></i>Borrow
                                </button>` :
                                `<button class="btn btn-secondary btn-sm" disabled>
                                    <i class="fas fa-times me-1"></i>Unavailable
                                </button>`
                            }
                        </div>
                    </div>
                </div>
            </div>
        `;
        container.append(bookHtml);
    });
}

// Render pagination
function renderPagination(pagination, loadFunction) {
    const container = $('#paginationContainer');
    container.empty();
    
    if (pagination.total_pages <= 1) return;
    
    let paginationHtml = '<nav><ul class="pagination justify-content-center">';
    
    // Previous button
    if (pagination.current_page > 1) {
        paginationHtml += `<li class="page-item">
            <a class="page-link" href="#" onclick="${loadFunction}(${pagination.current_page - 1})">Previous</a>
        </li>`;
    }
    
    // Page numbers
    for (let i = 1; i <= pagination.total_pages; i++) {
        if (i === pagination.current_page) {
            paginationHtml += `<li class="page-item active">
                <span class="page-link">${i}</span>
            </li>`;
        } else {
            paginationHtml += `<li class="page-item">
                <a class="page-link" href="#" onclick="${loadFunction}(${i})">${i}</a>
            </li>`;
        }
    }
    
    // Next button
    if (pagination.current_page < pagination.total_pages) {
        paginationHtml += `<li class="page-item">
            <a class="page-link" href="#" onclick="${loadFunction}(${pagination.current_page + 1})">Next</a>
        </li>`;
    }
    
    paginationHtml += '</ul></nav>';
    container.html(paginationHtml);
}

// Initialize page-specific functionality
function initializePage() {
    const currentPage = new URLSearchParams(window.location.search).get('page');
    
    switch(currentPage) {
        case 'browse-books':
            loadBooks();
            break;
        case 'manage-books':
            loadBooksAdmin();
            break;
        case 'manage-users':
            loadUsersAdmin();
            break;
        case 'my-borrowings':
            loadUserBorrowings();
            break;
    }
}

// Call initialize page when document is ready
$(document).ready(function() {
    initializePage();
});

