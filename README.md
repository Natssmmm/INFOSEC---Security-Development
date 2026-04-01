# Infosec Project - Password Hashing and User Management

This project implements secure password hashing using bcrypt for both Python and PHP, with user authentication, registration, and login tracking.

## Features

- **Password Hashing**: Uses bcrypt for secure password hashing and salting
- **User Registration**: Secure user registration with hashed passwords
- **User Login**: Secure login with password verification
- **Login/Registration Records**: Tracks all login and registration activities
- **Multi-language Support**: Python, PHP, JavaScript, and SQL integration
- **Connection Pooling**: Efficient database connection management

## Project Structure

```
Infosec/
├── password_hasher.py          # Python password hashing module using bcrypt
├── login_register_records.py   # Login and registration record management
├── db_connection.py            # Python MySQL connection module
├── requirements.txt            # Python dependencies
├── hash-password.php           # PHP password hashing utility
├── api/
│   ├── create-user.php         # User creation API with password hashing
│   ├── get-users.php           # Get all users API
│   └── login.php               # User login API with password verification
├── config/
│   └── connection.php          # PHP database connection
├── js/
│   ├── script.js               # Main JavaScript for login/signup
│   └── users.js                # User management JavaScript
├── sql/
│   └── G1.sql                  # Database schema with tables
└── users-management-page.php   # User management interface
```

## Setup Instructions

### 1. Database Setup

1. Create a MySQL database named `G1`
2. Run the SQL script to create tables:
   ```bash
   mysql -u root -p G1 < sql/G1.sql
   ```

### 2. Python Setup

1. Install Python dependencies:
   ```bash
   pip install -r requirements.txt
   ```

2. Test database connection:
   ```bash
   python db_connection.py test
   ```

### 3. PHP Setup

1. Ensure XAMPP or similar PHP environment is running
2. Configure database connection in `config/connection.php` if needed

## Usage

### Python Password Hasher

Hash a password:
```bash
python password_hasher.py hash "mypassword"
```

Verify a password:
```bash
python password_hasher.py verify "mypassword" "$2b$12$..."
```

Register a user:
```bash
python password_hasher.py register "John" "M" "Doe" "johndoe" "password123" "john@example.com" "0999-999-9999"
```

Login:
```bash
python password_hasher.py login "john@example.com" "password123"
```

### Login/Register Records

Get registration records:
```bash
python login_register_records.py get_registrations 100
```

Get login records:
```bash
python login_register_records.py get_logins 100
```

Get user login history:
```bash
python login_register_records.py get_user_history 1 50
```

### PHP API Endpoints

#### Create User
```
POST /api/create-user.php
Content-Type: application/x-www-form-urlencoded

first_name=John&middle_name=M&last_name=Doe&username=johndoe&password=password123&email_address=john@example.com&mobile_no=0999-999-9999
```

#### Login
```
POST /api/login.php
Content-Type: application/x-www-form-urlencoded

email=john@example.com&password=password123
```

#### Get Users
```
GET /api/get-users.php
```

### Web Interface

Access the user management page:
```
http://localhost/Infosec/users-management-page.php
```

Access the main login/signup page:
```
http://localhost/Infosec/index.php
```

## Security Features

1. **Password Hashing**: All passwords are hashed using bcrypt with automatic salting
2. **Password Verification**: Passwords are verified using secure comparison
3. **Login Attempt Tracking**: Failed login attempts are recorded
4. **Rate Limiting**: Accounts are locked after 5 failed login attempts within 1 hour
5. **SQL Injection Prevention**: All queries use prepared statements
6. **XSS Prevention**: Output is properly escaped

## Database Schema

### users table
- `code`: Primary key (auto-increment)
- `first_name`: User's first name
- `middle_name`: User's middle name
- `last_name`: User's last name
- `username`: Unique username
- `password`: Hashed password
- `email_address`: User's email
- `mobile_no`: User's mobile number
- `status`: Account status (A=Active, I=Inactive)
- `create_date`: Account creation timestamp

### login_records table
- `id`: Primary key (auto-increment)
- `user_id`: Foreign key to users table
- `username`: Username at time of login
- `email`: Email used for login
- `success`: Login success status (0=Failed, 1=Success)
- `ip_address`: User's IP address
- `login_date`: Login timestamp
- `failure_reason`: Reason for failed login

### registration_records table
- `id`: Primary key (auto-increment)
- `user_id`: Foreign key to users table
- `username`: Username at time of registration
- `email`: Email used for registration
- `ip_address`: User's IP address
- `registration_date`: Registration timestamp

## Error Fixes Applied

1. **hash-password.php**: Fixed typo `$hassped_pass` → `$hashed_pass`
2. **sql/G1.sql**: Fixed date format from `'3-12-2026'` to `'2026-12-03'`
3. **api/create-user.php**: Added password hashing before storing
4. **api/login.php**: Added password verification using `password_verify()`
5. **sql/G1.sql**: Added `login_records` and `registration_records` tables

## Dependencies

### Python
- bcrypt==4.1.2
- mysql-connector-python==8.3.0

### PHP
- PDO MySQL extension
- password_hash() and password_verify() functions (built-in PHP 5.5+)

### JavaScript
- jQuery 3.7.1

## Troubleshooting

### Python Connection Issues
- Ensure MySQL server is running
- Check database credentials in `db_connection.py` or set environment variables:
  - `DB_HOST`: Database host (default: localhost)
  - `DB_NAME`: Database name (default: G1)
  - `DB_USER`: Database user (default: root)
  - `DB_PASSWORD`: Database password
  - `DB_PORT`: Database port (default: 3306)

### PHP Connection Issues
- Ensure XAMPP/Apache and MySQL are running
- Check database credentials in `config/connection.php`

### JavaScript Issues
- Ensure jQuery is loaded
- Check browser console for errors
- Verify API endpoints are accessible

## License

This project is for educational purposes.
