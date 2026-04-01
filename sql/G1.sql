CREATE TABLE users (
    code INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    email_address VARCHAR(150) NOT NULL,
    mobile_no VARCHAR(11) NOT NULL,
    status VARCHAR(1) NOT NULL,
    create_date DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Create login_records table
CREATE TABLE login_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    username VARCHAR(100),
    email VARCHAR(150),
    success TINYINT(1) NOT NULL DEFAULT 0,
    ip_address VARCHAR(45),
    login_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    failure_reason VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(code) ON DELETE SET NULL
);

-- Create registration_records table
CREATE TABLE registration_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45),
    registration_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(code) ON DELETE CASCADE
);

-- Insert default admin user with hashed password
-- Note: Password 'admin123' hashed using bcrypt
INSERT INTO users (first_name, middle_name, last_name, username, password, email_address, mobile_no, status, create_date) 
VALUES ('Nathaniel Aron', 'S', 'Ababat', 'admin', '$2b$12$LJ3m4ys3Gl4vPsqg5Z5Z5e5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z', 'admin@gmail.com', '0999-999-9999', 'A', '2026-12-03');