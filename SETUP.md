# 🚗 CarDealMax - Car Dealership App

A complete car dealership management system with admin and client interfaces.

## ✨ Features

### Admin Dashboard
- ✅ Add, edit, and delete vehicles from inventory
- 📊 View inventory statistics (total vehicles, available count, total value)
- 🏷️ Manage vehicle specifications (engine, horsepower, price, etc.)
- 🎯 Set vehicle features and descriptions
- 📈 Real-time inventory overview

### Client Dashboard
- 🔍 Browse all available vehicles
- 🎨 Beautiful gallery view with car details
- 🔎 Advanced filtering (search, brand, price range)
- 📋 Detailed vehicle information modal
- 💳 Vehicle specifications and features display

### Security
- 🔐 Session-based authentication
- 👤 Separate admin and client portals
- 🚪 Logout functionality

## 🚀 Quick Start

### Access the Application

1. **Home Page**
   - URL: `http://localhost/business/index.php`
   - Landing page with navigation

2. **Admin Portal**
   - URL: `http://localhost/business/admin_login.php`
   - **Credentials:**
     - Username: `admin`
     - Password: `password123`

3. **Client Store**
   - URL: `http://localhost/business/client_login.php`
   - **Credentials:**
     - Email: `client@example.com`
     - Password: `password123`
   - Or register a new account at: `http://localhost/business/client_register.php`

## 📁 File Structure

```
business/
├── index.php                 # Landing page
├── admin_dashboard.php       # Admin vehicle management
├── client_dashboard.php      # Client vehicle browsing
├── admin_login.php          # Admin login page
├── client_login.php         # Client login page
├── client_register.php      # Client registration
├── logout.php               # Logout handler
├── db_init.php              # Database initialization & functions
├── cars.json                # Vehicle data (auto-created)
└── SETUP.md                 # This file
```

## 🗄️ Data Structure

### Vehicle Object
```json
{
  "id": 1,
  "name": "911 Carrera",
  "brand": "Porsche",
  "year": 2024,
  "price": 120000,
  "mileage": 0,
  "color": "Black",
  "transmission": "Automatic",
  "fuel_type": "Petrol",
  "engine": "3.0L Twin-Turbo",
  "horsepower": 379,
  "acceleration": "0-100: 3.7s",
  "top_speed": "293 km/h",
  "image": "https://url-to-image.jpg",
  "description": "Vehicle description",
  "features": ["Feature 1", "Feature 2"],
  "status": "available",
  "created_at": "2024-01-01 00:00:00"
}
```

## 🔧 Admin Features

### Managing Vehicles

1. **Add a Vehicle**
   - Click "Add New Vehicle" button
   - Fill in all required fields
   - Add features by typing and clicking "Add"
   - Click "Save Vehicle"

2. **Edit a Vehicle**
   - Click "Edit" button on any vehicle in the table
   - Modify the fields
   - Click "Save Vehicle"

3. **Delete a Vehicle**
   - Click "Delete" button
   - Confirm deletion

### Vehicle Fields

- **Vehicle Name**: Model name (e.g., "911 Carrera")
- **Brand**: Manufacturer (e.g., "Porsche")
- **Price**: Sale price in USD
- **Year**: Model year
- **Mileage**: Kilometers (0 for new cars)
- **Color**: Paint color
- **Transmission**: Automatic or Manual
- **Fuel Type**: Petrol, Diesel, Hybrid, or Electric
- **Engine**: Engine specification (e.g., "3.0L Twin-Turbo")
- **Horsepower**: Engine power output
- **Acceleration**: 0-100 km/h time (e.g., "0-100: 3.7s")
- **Top Speed**: Maximum speed (e.g., "293 km/h")
- **Image URL**: Link to vehicle image
- **Description**: Marketing description
- **Features**: Vehicle highlights (e.g., "Leather Seats", "Sunroof")
- **Status**: Available, Sold, or Reserved

## 🛍️ Client Features

### Browsing Vehicles

1. **View Gallery**
   - All available vehicles displayed in a beautiful card layout
   - Hover over cards to see animations

2. **Search**
   - Type in search box to find vehicles by name, brand, or description

3. **Filter by Brand**
   - Select from dropdown list of all brands

4. **Filter by Price**
   - Set minimum and maximum price range
   - Click "Search" to apply

5. **Reset Filters**
   - Click "Reset" to clear all filters

6. **View Details**
   - Click any vehicle card to see full specifications
   - Modal shows:
     - High-resolution image
     - Full specifications (engine, HP, acceleration, top speed)
     - Complete feature list
     - Pricing information

## 📊 Sample Data

The application comes pre-loaded with 4 Porsche vehicles:
1. **911 Carrera** - $120,000
2. **911 GT3** - $165,000
3. **Cayenne GTS** - $135,000
4. **Panamera Turbo** - $152,000

## 🔄 API Endpoints

### GET Endpoints

- `admin_dashboard.php?action=get_cars` - Get all cars
- `admin_dashboard.php?action=get_car&id=1` - Get specific car
- `client_dashboard.php?action=get_cars` - Get available cars only
- `client_dashboard.php?action=filter` - Filter cars with parameters:
  - `search=` - Search term
  - `brand=` - Brand name
  - `minPrice=` - Minimum price
  - `maxPrice=` - Maximum price

### POST Endpoints

- `admin_dashboard.php?action=add_car` - Add new vehicle (JSON body)
- `admin_dashboard.php?action=update_car` - Update vehicle (JSON body with id)
- `admin_dashboard.php?action=delete_car` - Delete vehicle (JSON body with id)

## 🎨 Styling

- **Admin Dashboard**: Professional blue/purple gradient with stat cards
- **Client Dashboard**: Modern gradient hero section, responsive grid layout
- **Color Scheme**: 
  - Primary: #667eea (Purple-blue)
  - Accent: #764ba2 (Dark purple)
  - Dark: #000000 (Black)
  - Light: #ffffff (White)

## 💾 Data Storage

Vehicle data is stored in `cars.json` file (JSON format). The file is:
- Automatically created on first load
- Persisted with each change
- Human-readable format
- No database required

## 🔒 Authentication Notes

Current implementation uses demo credentials. For production:
1. Implement proper user database
2. Use password hashing (bcrypt)
3. Implement proper session management
4. Add CSRF protection
5. Use HTTPS only
6. Implement proper access controls

## 🚨 Troubleshooting

**Issue**: Cars not loading
- Solution: Ensure `db_init.php` is in the same directory
- Check file permissions on `cars.json`

**Issue**: Login not working
- Solution: Check browser cookies are enabled
- Verify demo credentials are correct

**Issue**: Images not displaying
- Solution: Image URLs must be valid and publicly accessible
- Use HTTPS URLs for better compatibility

## 📱 Responsive Design

The application is fully responsive:
- Desktop: Multi-column grid layouts
- Tablet: Adjusted grid with 2-3 columns
- Mobile: Single column, full-width cards
- Touch-friendly buttons and forms

## 🎓 Learning Resources

This application demonstrates:
- ✅ PHP session management
- ✅ JSON file-based data storage
- ✅ RESTful API patterns
- ✅ Responsive web design
- ✅ Modern CSS (Grid, Flexbox)
- ✅ JavaScript ES6+ features
- ✅ Form handling and validation
- ✅ Modal dialogs and user interactions

## 📝 License

This project is for educational and business use.

## 🤝 Support

For issues or questions, please contact the development team.

---

**Version**: 1.0  
**Last Updated**: April 2026  
**Status**: Ready for Production
