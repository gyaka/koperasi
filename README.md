# Koperasi Sekolah (School Cooperative Management System)

A comprehensive web-based management system for school cooperatives with user authentication, product management, sales recording, and financial reporting.

## 🚀 Features

### 1. User Authentication System
- **Multi-role support**: Administrator, Teacher, Student
- **Secure login/logout** with session management
- **Role-based access control**

### 2. Product Management
- **Add/Edit/Delete products** with full CRUD operations
- **Barcode generation** for each product
- **Stock management** with low stock alerts
- **Category organization**
- **Product search and filtering**

### 3. Sales Management
- **Advanced barcode scanning** with QuaggaJS integration
- **Camera-based scanning** for mobile devices
- **Barcode autocomplete** with product suggestions
- **Shopping cart functionality** with real-time calculations
- **Multiple payment methods** (Cash, Card, Transfer)
- **Automatic change calculation**
- **Transaction recording** with unique transaction numbers
- **Real-time stock updates** during sales

### 4. Financial Management
- **Comprehensive sales reports** with date range filtering
- **Interactive charts** (line charts for daily trends, pie charts for payment methods)
- **Real-time analytics** with revenue tracking and transaction statistics
- **Top-selling products analysis** with quantity and revenue metrics
- **Low stock alerts** with automatic notifications
- **CSV export functionality** for detailed reports
- **Payment method breakdown** with percentage analysis

### 5. Additional Features
- **Stock movement tracking**
- **Activity logging** for audit trails
- **Responsive design** for mobile and desktop
- **Modern UI/UX** with intuitive navigation

## 📋 Requirements

- **Web Server**: Apache/Nginx with PHP support
- **PHP**: Version 7.4 or higher
- **Database**: MySQL 5.7 or higher
- **Browser**: Modern web browser with JavaScript enabled
- **Currency**: System uses Malaysian Ringgit (MYR) for all transactions

## 🌐 Live System

This system is currently deployed and running on a live web server. Access the application at your domain URL.

## 🛠️ Deployment Guide

### cPanel Deployment (Recommended)

#### Step 1: Upload Files
1. Login to your cPanel account
2. Go to **File Manager** → `public_html` (or subdirectory)
3. Upload all project files
4. Enable "Show Hidden Files" to ensure `.htaccess` is uploaded

#### Step 2: Create MySQL Database
1. In cPanel, go to **MySQL Databases**
2. Create a new database (e.g., `koperasi_sekolah`)
3. Create a new MySQL user with a strong password
4. Add user to database with **ALL PRIVILEGES**
5. Note: cPanel will prefix your database and username

#### Step 3: Import Database
1. Go to **phpMyAdmin** in cPanel
2. Select your database
3. Click **Import** tab
4. Choose `koperasi.sql` file
5. Click **Go** to import

#### Step 4: Configure Database Connection
1. Edit `config/database.php` via File Manager or FTP
2. Update with your cPanel credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'cpanelusername_koperasi'); // Your actual database name
   define('DB_USER', 'cpanelusername_dbuser');   // Your actual username
   define('DB_PASS', 'your_password_here');      // Your database password
   ```

#### Step 5: Set File Permissions
In File Manager, set permissions:
- Folders: `755`
- PHP files: `644`
- `config/database.php`: `600` (recommended for security)

#### Step 6: Access Your Live Site
1. Visit your domain (e.g., `https://yourdomain.com`)
2. You should see the login page
3. Login with default admin credentials:
   - **Username**: `admin`
   - **Password**: `password`

#### Step 7: Security (Important!)
1. ⚠️ **Change all default passwords immediately**
2. Delete `setup_database.php` file from your server
3. Disable error display in production:
   - Remove or comment out debug lines in `config/database.php`
   - Set `display_errors = Off` in `.htaccess` or php.ini
4. Set proper file permissions (755 for folders, 644 for files)

### Local Development (Optional)

If you want to set up a local development environment:

1. Install XAMPP/WAMP/MAMP
2. Clone or download the project to your web directory
3. Import `koperasi.sql` to your local MySQL database
4. Update `config/database.php` with local credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'koperasi_sekolah');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
5. Access via `http://localhost/koperasi/`

### Troubleshooting

**Issue**: Blank page or 500 error
- Check file permissions
- View error logs in cPanel (Error Log section)
- Temporarily enable error display in `.htaccess`

**Issue**: Database connection error
- Verify database name includes cPanel username prefix
- Check user has been added to database with privileges
- Confirm password is correct

**Issue**: CSS/JS not loading
- Clear browser cache
- Verify `assets/` folder uploaded correctly
- Check file paths are relative (not absolute)

## 📁 Project Structure

```
koperasi/
├── admin/                 # Administrator modules
│   ├── dashboard.php     # Admin dashboard
│   ├── products.php      # Product management
│   ├── sales.php         # Sales interface with barcode scanning
│   ├── reports.php       # Comprehensive financial reports
│   └── users.php         # User management
├── api/                  # API endpoints
│   └── products.php      # Products API
├── assets/               # Static assets
│   ├── css/
│   │   └── style.css     # Main stylesheet
│   └── js/
│       ├── script.js     # JavaScript functions
│       └── barcode-scanner.js # Advanced barcode scanning
├── config/               # Configuration files
│   └── database.php      # Database configuration
├── includes/             # Shared functions
│   └── functions.php     # Common functions
├── teacher/              # Teacher modules
│   ├── dashboard.php     # Teacher dashboard
│   ├── products.php      # Product browsing
│   └── purchases.php     # Purchase history
├── student/              # Student modules
│   ├── dashboard.php     # Student dashboard
│   ├── products.php      # Product browsing
│   └── purchases.php     # Purchase history
├── database/             # Database files
│   └── schema.sql        # Database schema
├── index.php             # Login page
├── register.php          # User registration
├── logout.php            # Logout script
├── setup_database.php    # Database setup script
└── README.md             # This file
```

## 🔐 Default Users

After setup, the following default user is created:

| Role | Username | Password | Access Level |
|------|----------|----------|--------------|
| Administrator | admin | password | Full system access |

## 📊 Database Schema

### Core Tables
- **users**: User accounts and authentication
- **products**: Product catalog and inventory
- **sales_records**: Sales transactions
- **sales_items**: Individual items in sales
- **stock_movements**: Inventory tracking
- **activity_logs**: System audit trail

## 🎯 Usage Guide

### For Administrators
1. **Dashboard**: View system overview and statistics
2. **Products**: Manage product catalog and inventory
3. **Sales**: Process sales transactions with barcode scanning
4. **Reports**: Generate financial and sales reports

### For Teachers/Students
- Limited access based on role permissions
- View products and make purchases
- Access basic reports

## 🔧 Configuration

### Database Configuration
Edit `config/database.php` to modify database settings:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'koperasi_sekolah');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Customization
- Modify `assets/css/style.css` for custom styling
- Update product categories in the admin panel
- Add new user roles in the database schema

## 🚨 Security Features

- **Password hashing** using PHP's built-in password_hash()
- **SQL injection prevention** with prepared statements
- **Session management** with secure logout
- **Input sanitization** for all user inputs
- **Role-based access control**
- **HTTPS requirement** for camera-based barcode scanning
- **Activity logging** for audit trails

## 🔍 Enhanced Features

### Advanced Barcode Scanning
- **QuaggaJS integration** for real-time barcode detection
- **Camera-based scanning** with live video feed
- **Multiple barcode format support** (Code 128, EAN, UPC, Code 39, etc.)
- **Autocomplete suggestions** for manual barcode entry
- **Mobile-optimized** scanning interface

### Comprehensive Reporting
- **Interactive charts** using Chart.js
- **Date range filtering** for custom report periods
- **Payment method analytics** with percentage breakdowns
- **Top-selling products** with quantity and revenue metrics
- **Low stock alerts** with automatic notifications
- **CSV export** for external analysis
- **Real-time statistics** with live updates

## 📈 Reporting Features

- **Daily sales reports** with revenue tracking
- **Monthly financial summaries**
- **Payment method analysis**
- **Top-selling products**
- **Low stock alerts**
- **Export functionality**

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check MySQL server is running
   - Verify database credentials in `config/database.php`
   - Ensure database exists

2. **Permission Errors**
   - Check file permissions on web server
   - Ensure PHP has write access to config directory

3. **Barcode Scanner Not Working**
   - Ensure JavaScript is enabled
   - Check browser console for errors
   - Verify product barcodes exist in database
   - For camera scanning: ensure HTTPS connection (required for camera access)
   - Try manual barcode entry if camera scanning fails
   - Check browser permissions for camera access

### Support
For technical support or feature requests, please check the code comments or create an issue in the project repository.

## 📝 License

This project is open source and available under the MIT License.

## 👨‍💻 Developer

**GitHub**: [@gyaka](https://github.com/gyaka)

## 🚀 System Status

✅ **Currently deployed and running on live web server**

Access the system at your domain URL to start using the school cooperative management features.

## 📸 Screenshots

### Login Page
Modern and secure login interface with multi-role support.

### Admin Dashboard
Comprehensive overview with statistics and quick actions.

### Sales Interface
Advanced barcode scanning with real-time product detection.

### Reports & Analytics
Interactive charts and detailed financial reports.

## **Successfully deployed to live web server**
- ✅ Fixed session variable validation for production environment
- ✅ Updated database collation for cPanel compatibility (utf8mb4_unicode_ci)
- ✅ Optimized for live hosting with proper error handling
- ✅ Added `.htaccess` for production URL routing
- ✅ Configured database for live server environment
- ✅ Enhanced security measures for production deployment
- ✅ Added `.htaccess` for better URL routing
- ✅ Created database configuration template for cPanel

## 📞 Contact & Support

For questions, issues, or contributions:
- Open an issue on GitHub
- Submit a pull request
- Check documentation in code comments

## 🤝 Contributing

Contributions are welcome! Please feel free to submit pull requests or open issues for bugs and feature requests.

### How to Contribute
1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

---

**Note**: This system is designed for educational purposes and school cooperative management. Always backup your data before making significant changes.

**Made with ❤️ for School Cooperatives** 