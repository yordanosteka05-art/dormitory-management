# Dormitory Management System

A comprehensive web-based dormitory management system for Mizan Tepi University (Tepi Campus) built with PHP, MySQL, and modern web technologies.

## Features

### For Students
- **Room Information**: View allocated room details (block, floor, room number)
- **Issue Reporting**: Submit maintenance issues with priority levels
- **Announcements**: Read important notices from administration
- **Profile Management**: Update personal information

### For Administrators
- **Student Management**: Add, edit, and manage student records
- **Issue Management**: Track, assign, and resolve maintenance issues
- **Announcement System**: Create and manage campus announcements
- **Warden Scheduling**: Assign shifts and manage warden schedules
- **Reports**: Generate comprehensive reports and analytics

### For Wardens/Proctors
- **Schedule Management**: View assigned shifts and responsibilities
- **Task Management**: Handle assigned maintenance issues
- **Issue Resolution**: Update issue status and add resolution notes
- **Notifications**: Receive updates on assigned tasks

## Technology Stack

- **Backend**: PHP 7.4+ with Object-Oriented Programming
- **Database**: MySQL with PDO for secure connections
- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript
- **Security**: Password hashing, prepared statements, session management
- **UI Components**: Font Awesome icons, SweetAlert for notifications

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (optional, for dependency management)

### Step-by-Step Installation

1. **Clone or Download the Project**
   ```bash
   cd /path/to/your/web/directory
   # Extract files or clone repository
   ```

2. **Database Setup**
   - Create a MySQL database
   - Run the installation script: `http://your-domain/install.php`
   - Or manually import `db/schema.sql`

3. **Configuration**
   - Update database credentials in `includes/config/database.php`
   - Configure email settings if needed

4. **File Permissions**
   ```bash
   chmod 755 includes/config/
   chmod 644 includes/config/database.php
   ```

5. **Access the System**
   - Visit: `http://your-domain/`
   - Default admin login: `admin@mizantepi.edu.et` / `Admin@123`

## Database Schema

### Core Tables
- `users` - Base user information
- `students` - Student-specific data
- `admins` - Administrator accounts
- `wardens` - Warden/Proctor accounts
- `room_allocations` - Room assignments
- `issues` - Maintenance issues
- `announcements` - System announcements
- `warden_schedules` - Shift assignments
- `notifications` - User notifications

## Security Features

- **Password Hashing**: BCRYPT algorithm for secure password storage
- **SQL Injection Prevention**: PDO prepared statements
- **Session Management**: Secure session handling with timeout
- **Input Validation**: Client and server-side validation
- **CAPTCHA**: Simple math problems for authentication
- **Role-Based Access Control**: Different permissions for each user type

## User Roles & Permissions

### Student
- View personal room allocation
- Submit maintenance issues
- Read announcements
- Update profile information

### Administrator
- Full system access
- Manage students, wardens, and rooms
- Create and manage announcements
- Assign issues to wardens
- Generate reports

### Warden/Proctor
- View assigned schedules
- Manage assigned issues
- Update issue status
- Receive notifications

## API Endpoints

The system includes several AJAX endpoints for dynamic content:

- `pages/student/update-issue.php` - Update issue status
- `pages/admin/assign-issue.php` - Assign issues to wardens
- `pages/warden/update-issue.php` - Mark issues as resolved

## File Structure

```
dormitory-management/
├── assets/
│   ├── css/
│   │   ├── style.css          # Main styles
│   │   ├── auth.css           # Authentication styles
│   │   └── dashboard.css      # Dashboard styles
│   ├── js/
│   │   └── main.js            # Main JavaScript
│   └── images/                # Image assets
├── includes/
│   ├── classes/
│   │   ├── Auth.php           # Authentication class
│   │   └── Database.php       # Database connection class
│   └── config/
│       ├── database.php       # Database configuration
│       └── database.php.sample # Sample configuration
├── pages/
│   ├── admin/                 # Admin pages
│   ├── student/               # Student pages
│   └── warden/                # Warden pages
├── db/
│   └── schema.sql             # Database schema
├── index.php                  # Landing page
├── login.php                  # Login page
├── register.php               # Student registration
├── logout.php                 # Logout handler
├── install.php                # Installation script
└── README.md                  # This file
```

## Usage Guide

### First-Time Setup
1. Run `install.php` to set up the database
2. Login with default admin credentials
3. Add wardens and students
4. Configure room allocations
5. Create initial announcements

### Daily Operations
1. **Students** register and login to access their dashboard
2. **Students** can report issues through the issue reporting system
3. **Admins** review and assign issues to appropriate wardens
4. **Wardens** receive notifications and resolve assigned issues
5. **Admins** can create announcements for all users

## Development

### Adding New Features
1. Create new PHP files in appropriate directories
2. Update database schema if needed
3. Add corresponding CSS/JS if required
4. Update navigation menus
5. Test across all user roles

### Code Standards
- Use PHP 7.4+ features and OOP principles
- Follow PSR-12 coding standards
- Use prepared statements for all database queries
- Validate all user inputs
- Comment complex logic

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Check database credentials in `includes/config/database.php`
   - Ensure MySQL server is running
   - Verify database exists

2. **Permission Denied**
   - Check file permissions on config files
   - Ensure web server can write to necessary directories

3. **Session Issues**
   - Clear browser cookies
   - Check session save path permissions
   - Verify PHP session configuration

4. **Email Notifications Not Working**
   - Configure SMTP settings in config file
   - Check firewall settings
   - Verify email credentials

## Support

For technical support or feature requests:
- Check the logs in `logs/` directory (if implemented)
- Review PHP error logs
- Contact system administrator

## License

This project is developed for Mizan Tepi University. All rights reserved.

## Version History

- **v1.0.0** - Initial release
  - Basic user management
  - Issue tracking system
  - Announcement system
  - Role-based dashboards
  - Responsive design

---

**Mizan Tepi University**  
*Tepi Campus*  
Dormitory Management System
