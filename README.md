# Nail Glam Hub - PHP Version

A mobile-web responsive nail salon portal built with PHP, MySQL, and modern web technologies.

## Features

### User Authentication
- User registration (Customer/Salon Owner/Admin)
- Secure login with password hashing
- Session management
- Remember me functionality
- CSRF protection

### Dashboard System
- Role-based dashboards (Customer/Salon Owner/Admin)
- Appointment management
- Service management
- Review system
- Statistics and reporting

### Database Structure
- Users management
- Salons and services
- Appointments and bookings
- Reviews and ratings
- Working hours management

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- XAMPP/WAMP/MAMP (for local development)

### Setup Instructions

1. **Clone or download the project to your web server directory**
   ```
   Copy files to: C:\xampp\htdocs\cap_1\
   ```

2. **Create the database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `nail_glam_hub`
   - Import the `database.sql` file or run the SQL commands manually

3. **Configure database connection**
   - Open `config.php`
   - Update database credentials if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'nail_glam_hub');
   ```

4. **Start the web server**
   - Start Apache and MySQL in XAMPP
   - Navigate to: http://localhost/cap_1/

## Default Login Credentials

### Admin
- Email: admin@nailglamhub.com
- Password: password

### Salon Owner
- Email: salon@nailglamhub.com
- Password: password

### Customer
- Email: customer@nailglamhub.com
- Password: password

## File Structure

```
cap_1/
├── config.php              # Database configuration and helper functions
├── database.sql             # Database schema and sample data
├── index.php               # Landing page
├── register.php            # User registration
├── signin.php              # User login
├── logout.php              # User logout
├── dashboard.php           # User dashboard (role-based)
├── styles.css              # Styling
├── script.js               # JavaScript functionality
└── README.md               # This file
```

## Security Features

- **Password Hashing**: Uses PHP's `password_hash()` and `password_verify()`
- **SQL Injection Prevention**: Prepared statements with parameterized queries
- **XSS Protection**: Input sanitization and output escaping
- **CSRF Protection**: Token-based CSRF protection
- **Session Security**: Secure session management

## Database Tables

### Users
- User authentication and role management
- Supports Customer, Salon Owner, and Admin roles

### Salons
- Salon information linked to salon owners
- Address, contact details, and descriptions

### Services
- Services offered by each salon
- Pricing and duration information

### Appointments
- Booking system with status tracking
- Links customers, salons, and services

### Reviews
- Customer reviews and ratings
- Linked to appointments and salons

### Working Hours
- Salon operating hours
- Day-specific schedules

## Usage

1. **Registration**: New users can register as customers or salon owners
2. **Login**: Existing users can sign in with their credentials
3. **Dashboard**: Role-based dashboard with relevant information and actions
4. **Quick Access**: Demo accounts available for quick testing

## Development Notes

- The application uses responsive design for mobile and desktop
- Session-based authentication system
- Error handling and user feedback
- Modern PHP practices with security in mind

## Future Enhancements

- Email verification for registration
- Password reset functionality
- File upload for salon logos
- Real-time notifications
- Payment integration
- Mobile app API

## Support

For issues or questions, please check the error logs and ensure:
- Database connection is working
- PHP error reporting is enabled during development
- File permissions are correct
- XAMPP services are running
