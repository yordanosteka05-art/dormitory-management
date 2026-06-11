-- Dormitory Management System Database Schema
-- Mizan Tepi University (Tepi Campus)

CREATE DATABASE IF NOT EXISTS dormitory_management;
USE dormitory_management;

-- Users table (base table for all user types)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_type ENUM('student', 'admin', 'warden') NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    gender ENUM('Male', 'Female') NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    profile_photo VARCHAR(500),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Students table (additional student-specific information)
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    batch ENUM('Remedial', '1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year') NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);


-- Admins table (additional admin-specific information)
CREATE TABLE admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    admin_id VARCHAR(20) UNIQUE NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Wardens table (additional warden-specific information)
CREATE TABLE wardens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    warden_id VARCHAR(20) UNIQUE NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Room Allocations table
CREATE TABLE room_allocations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    block_name VARCHAR(10) NOT NULL,
    floor_number INT NOT NULL,
    room_number VARCHAR(10) NOT NULL,
    allocated_date DATE NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_room (block_name, floor_number, room_number)
);


-- Issues table
CREATE TABLE issues (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    issue_type ENUM('Electrical', 'Water', 'Key', 'Window', 'Door', 'Other') NOT NULL,
    description TEXT NOT NULL,
    status ENUM('Submitted', 'In Progress', 'Resolved', 'Declined') DEFAULT 'Submitted',
    priority ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
    assigned_warden_id INT,
    submitted_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    resolution_notes TEXT,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_warden_id) REFERENCES wardens(id) ON DELETE SET NULL
);

-- Announcements table
CREATE TABLE announcements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    image_path VARCHAR(500),
    block_name VARCHAR(50),
    floor_number VARCHAR(10),
    room_number VARCHAR(10),
    created_by INT NOT NULL,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    target_audience ENUM('All', 'Students', 'Wardens', 'Block', 'Floor', 'Room') DEFAULT 'All',
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('Info', 'Warning', 'Success', 'Error') DEFAULT 'Info',
    is_read BOOLEAN DEFAULT FALSE,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Warden Schedules table
CREATE TABLE warden_schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    warden_id INT NOT NULL,
    shift_date DATE NOT NULL,
    shift_type ENUM('Morning', 'Afternoon', 'Night', 'Full Day') NOT NULL,
    block_assigned VARCHAR(10),
    notes TEXT,
    created_by INT NOT NULL,
    FOREIGN KEY (warden_id) REFERENCES wardens(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE CASCADE,
    UNIQUE KEY unique_schedule (warden_id, shift_date)
);

-- System Rules & Regulations table
CREATE TABLE rules_regulations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    category ENUM('General', 'Disciplinary', 'Safety', 'Maintenance') DEFAULT 'General',
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT NOT NULL,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE CASCADE
);

-- System Settings table
CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'boolean', 'integer', 'file') DEFAULT 'string',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Session management table
CREATE TABLE user_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_type ON users(user_type);
CREATE INDEX idx_students_user_id ON students(user_id);
CREATE INDEX idx_admins_user_id ON admins(user_id);
CREATE INDEX idx_wardens_user_id ON wardens(user_id);
CREATE INDEX idx_issues_student_id ON issues(student_id);
CREATE INDEX idx_issues_status ON issues(status);
CREATE INDEX idx_issues_assigned_warden ON issues(assigned_warden_id);
CREATE INDEX idx_announcements_created_by ON announcements(created_by);
CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_warden_schedules_date ON warden_schedules(shift_date);
CREATE INDEX idx_user_sessions_token ON user_sessions(session_token);

-- Insert default admin user (password: Admin@123)
INSERT INTO users (user_type, first_name, last_name, email, phone, address, gender, password_hash)
VALUES ('admin', 'System', 'Administrator', 'admin@mizantepi.edu.et', '+251911000000', 'Tepi Campus Administration Building', 'Male', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO admins (user_id, admin_id)
VALUES (LAST_INSERT_ID(), 'ADM001');

-- Insert sample rules
INSERT INTO rules_regulations (title, content, category, created_by)
VALUES ('General Dormitory Rules', '1. Maintain cleanliness in your room and common areas\n2. Respect quiet hours (10 PM - 6 AM)\n3. No visitors after 8 PM\n4. Keep room keys secure\n5. Report maintenance issues promptly', 'General', 1),
('Safety Regulations', '1. No smoking in dormitory buildings\n2. Emergency exits must remain clear\n3. Report suspicious activities immediately\n4. Fire safety equipment should not be tampered with', 'Safety', 1),
('Disciplinary Actions', 'Violations of dormitory rules may result in:\n- Verbal warning\n- Written warning\n- Temporary suspension\n- Permanent expulsion', 'Disciplinary', 1);
