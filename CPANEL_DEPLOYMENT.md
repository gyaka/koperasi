# cPanel Deployment Guide

## Steps to Deploy on cPanel:

### 1. Upload Files
- Upload all files to `public_html` folder (or a subfolder)
- Make sure `.htaccess` is uploaded (you may need to enable "Show Hidden Files" in File Manager)

### 2. Create MySQL Database
1. Login to cPanel
2. Go to **MySQL Databases**
3. Create a new database: `koperasi_sekolah` (cPanel will prefix it with your username)
4. Create a new MySQL user with a strong password
5. Add the user to the database with **ALL PRIVILEGES**
6. Note down the full database name, username, and password

### 3. Import Database
1. Go to **phpMyAdmin** in cPanel
2. Select your database
3. Click **Import** tab
4. Choose file: `database/schema.sql`
5. Click **Go** to import

### 4. Configure Database Connection
1. Rename `config/database.cpanel.php` to `config/database.php`
   ```bash
   # Or copy the content from database.cpanel.php to database.php
   ```
2. Edit `config/database.php` with your actual credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'yourusername_koperasi_sekolah'); // Your actual database name
   define('DB_USER', 'yourusername_dbuser'); // Your actual username
   define('DB_PASS', 'your_password_here'); // Your actual password
   ```

### 5. Set File Permissions
In cPanel File Manager, set permissions:
- Folders: `755`
- PHP files: `644`
- config/database.php: `600` (more secure)

### 6. Test Your Site
1. Visit: `https://yourdomain.com` (or subdomain/subfolder path)
2. You should see the login page
3. If you see errors, check the error message

### 7. Disable Debug Mode (After Testing)
Once everything works, edit `config/database.php`:
```php
// Comment out or remove these lines:
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
```

## Common Issues:

### Blank Page / 500 Error
- Check file permissions
- Check error logs in cPanel (Error Log section)
- Enable error display temporarily in .htaccess or database.php

### Database Connection Error
- Verify database name includes your cPanel username prefix
- Verify user is added to database in cPanel
- Check password is correct

### 404 Errors for CSS/JS
- Check that `assets/` folder uploaded correctly
- Verify file paths are relative (not absolute)
- Clear browser cache

### Login Not Working
- Database imported correctly?
- Check users table has default admin account
- Password hashing correct?

## Default Login Credentials
After importing database, check `database/schema.sql` for default users.

## Security Notes
1. Change all default passwords immediately
2. Remove or protect `setup_database.php` file
3. Disable error display in production
4. Use strong passwords for database users
5. Keep PHP and MySQL updated through cPanel

## Support
If issues persist:
1. Check cPanel Error Logs
2. Enable error display in database.php temporarily
3. Verify PHP version meets requirements (PHP 7.4+ recommended)
