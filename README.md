# 🏎️ CarDealMax - Car Dealer Business Website

A complete online car dealership platform built with PHP, HTML, CSS, and JavaScript. Features user authentication, inventory management, and transaction processing for both admins and clients.

## 📋 Features

### For Admins
- **Admin Registration & Login** - Secure authentication system
- **Car Inventory Management** - Add, view, and delete cars from inventory
- **Transaction Dashboard** - Monitor all client purchases with transaction details
- **Real-time Stock Management** - Automatic stock updates after purchases
- **Transaction History** - View all completed and pending transactions

### For Clients
- **User Registration & Login** - Easy account creation and authentication
- **Browse Catalog** - View all available cars with details
- **Car Purchase System** - Buy cars with quantity selection
- **Purchase History** - Track all completed transactions
- **Order Management** - View status of all purchases

### General Features
- **Responsive Design** - Works on desktop, tablet, and mobile devices
- **Smooth Animations** - CSS and JavaScript animations for enhanced UX
- **Secure Database** - MySQL database with proper data relationships
- **User Sessions** - Secure session management for both roles

## 🚀 Installation & Setup

### Prerequisites
- **PHP 7.4+** (with MySQLi support)
- **MySQL/MariaDB Server** (version 5.7+)
- **Web Server** (Apache, Nginx, etc.)
- **Local Development Environment** (XAMPP, WampServer, or LAMP Stack)

### Step-by-Step Setup

#### 1. **Start Your Web Server & MySQL**
   - If using XAMPP: Start Apache and MySQL from the control panel
   - If using WampServer: Start all services
   - For LAMP: Ensure Apache and MySQL are running

#### 2. **Database Setup**
   - The database will be created automatically when you access the site
   - No manual database creation needed - it runs on first access
   - Tables created:
     - `admin` - Admin user accounts
     - `client` - Client user accounts
     - `cars` - Car inventory
     - `transactions` - Purchase records

#### 3. **File Placement**
   ```
   Copy all files to your web root:
   - Windows XAMPP: C:\xampp\htdocs\business\
   - Linux/Mac LAMP: /var/www/html/business/
   ```

#### 4. **Database Connection**
   Edit `config.php` and update these settings:
   ```php
   define('DB_SERVER', 'localhost');    // Your database server
   define('DB_USER', 'root');           // MySQL username
   define('DB_PASSWORD', '');           // MySQL password
   define('DB_NAME', 'car_dealer');     // Database name
   ```

#### 5. **Access the Application**
   - Open browser and go to: `http://localhost/business/`
   - Or: `http://127.0.0.1/business/`

## 📁 File Structure

```
business/
├── config.php              # Database configuration & setup
├── index.php               # Home page with navigation
├── 
├── ADMIN SECTION:
├── admin_login.php         # Admin login page
├── admin_register.php      # Admin registration page
├── admin_dashboard.php     # Admin control panel
├── 
├── CLIENT SECTION:
├── client_login.php        # Client login page
├── client_register.php     # Client registration page
├── client_dashboard.php    # Client shopping & purchase page
├── 
├── COMMON:
├── logout.php              # Logout for both admin and client
├── style.css               # All styling and animations
├── script.js               # JavaScript functionality
└── README.md               # This file
```

## 🔐 Default User Accounts

### Creating Your First Accounts

#### Admin Account
1. Go to: `http://localhost/business/admin_register.php`
2. Create a new admin account
3. Login with those credentials

#### Client Account
1. Go to: `http://localhost/business/client_register.php`
2. Create a client account
3. Login to start shopping

## 💼 How to Use

### As an Admin

1. **Login**: Go to admin login page
2. **Add Cars**: In dashboard, fill the "Add New Car" form
   - Enter: Name, Brand, Model, Year, Price, Description, Stock
3. **Manage Inventory**: View all cars in the Cars Inventory section
4. **Monitor Sales**: Check Recent Transactions to see client purchases
5. **Delete Cars**: Click Delete button next to any car to remove from inventory

### As a Client

1. **Register/Login**: Create account or login
2. **Browse Cars**: View all available cars on dashboard
3. **Buy a Car**:
   - Select quantity (1 or more)
   - Click "Buy Now"
   - Purchase is immediately confirmed
4. **View Orders**: Check "My Purchases" section for transaction history

## 🎨 Animations & Features

### CSS Animations
- **Fade In** - Elements fade smoothly on page load
- **Bounce In** - Cards bounce when appearing
- **Slide In** - Content slides in from sides
- **Float** - Subtle floating motion
- **Hover Effects** - Interactive hover states on cards and buttons

### JavaScript Enhancements
- **Intersection Observer** - Animate elements as they scroll into view
- **Ripple Effects** - Click ripple animation on buttons
- **Form Validation** - Email validation before submission
- **Dynamic Alerts** - Auto-dismissing alert messages
- **Parallax Scrolling** - Hero section parallax effect

## 🔧 Database Schema

### Users Table - Admin
```sql
admin (id, email, password, name, created_at)
```

### Users Table - Client
```sql
client (id, email, password, name, phone, address, created_at)
```

### Cars Inventory
```sql
cars (id, name, brand, model, year, price, description, image_url, stock, created_at, updated_at)
```

### Transactions
```sql
transactions (id, client_id, car_id, quantity, total_price, status, transaction_date)
```

## 🔒 Security Features

- **Password Hashing**: All passwords hashed with `password_hash()` (bcrypt)
- **Prepared Statements**: Protection against SQL injection
- **Session Management**: Secure user sessions
- **Role-Based Access**: Separate admin and client portals
- **Input Validation**: Email and form validation

## 🐛 Troubleshooting

### "Connection failed" Error
- Check MySQL server is running
- Verify database credentials in `config.php`
- Ensure MySQL user has proper permissions

### "Database not found" Error
- The database auto-creates on first access
- Refresh the page if issue persists
- Check MySQL user permissions

### Login Issues
- Ensure cookies are enabled in browser
- Clear browser cache and cookies
- Verify email exists in database

### Stock Not Updating
- Check MySQL update permissions
- Verify car has stock available
- Try purchasing again

## 📱 Browser Compatibility

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+
- Mobile browsers (iOS Safari, Chrome Mobile)

## 🚀 Performance Tips

1. **Database Optimization**
   - Add indexes to frequently queried columns
   - Regular database maintenance

2. **Image Optimization**
   - Compress car images if adding custom ones
   - Use appropriate image formats

3. **Caching**
   - Implement browser caching for static assets
   - Use CDN for faster delivery

## 📞 Support

For issues or questions:
1. Check error logs in browser console (F12)
2. Verify all files are in correct location
3. Check PHP/MySQL error logs
4. Ensure proper file permissions

## 📝 Future Enhancements

- [ ] Payment gateway integration (Stripe, PayPal)
- [ ] Email notifications for transactions
- [ ] Advanced search and filters
- [ ] Car images upload
- [ ] User reviews and ratings
- [ ] Financing options calculator
- [ ] Appointment booking system
- [ ] Mobile app version

## 📄 License

This project is open-source and available for educational and commercial use.

## 👨‍💻 Author

Created as a comprehensive car dealership management system with modern web technologies.

---

**Happy selling! 🏎️**
