# Warehouse Management System

A comprehensive admin warehouse management system built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

- User Authentication (Login/Registration)
- Dashboard with Key Metrics
- Inventory Management
- Order Processing
- Reporting System
- Responsive Design

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web Server (Apache/Nginx)
- Modern Web Browser

## Installation

1. Clone this repository to your web server directory
2. Create a MySQL database named `warehouse_db`
3. Import the database schema from `database/schema.sql`
4. Configure database connection in `config/database.php`
5. Set up your web server to point to the project directory
6. Access the system through your web browser

## Directory Structure

```
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── config/
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── functions.php
│   └── header.php
├── database/
│   └── schema.sql
├── index.php
└── README.md
```

## Security

- All user inputs are sanitized
- SQL injection prevention using prepared statements
- XSS protection
- CSRF protection
- Secure password hashing
- Session management

## License

This project is licensed under the MIT License. 