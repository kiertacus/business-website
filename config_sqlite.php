<?php
// SQLite Database Configuration (Works without MySQL!)
// This version uses SQLite which doesn't require a running service

$db_file = __DIR__ . '/cardealer.db';
$is_new_db = !file_exists($db_file);

try {
    // Create SQLite database
    $conn = new PDO('sqlite:' . $db_file);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create tables if this is a new database
    if ($is_new_db) {
        // Admin table
        $conn->exec("CREATE TABLE IF NOT EXISTS admin (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            name TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Client table
        $conn->exec("CREATE TABLE IF NOT EXISTS client (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            name TEXT NOT NULL,
            phone TEXT,
            address TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Cars table
        $conn->exec("CREATE TABLE IF NOT EXISTS cars (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            brand TEXT NOT NULL,
            model TEXT NOT NULL,
            year INTEGER NOT NULL,
            price REAL NOT NULL,
            description TEXT,
            image_url TEXT,
            stock INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Transactions table
        $conn->exec("CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_id INTEGER NOT NULL,
            car_id INTEGER NOT NULL,
            quantity INTEGER DEFAULT 1,
            total_price REAL NOT NULL,
            status TEXT DEFAULT 'pending',
            payment_status TEXT DEFAULT 'unpaid',
            payment_date DATETIME,
            admin_notes TEXT,
            transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES client(id),
            FOREIGN KEY (car_id) REFERENCES cars(id)
        )");
        
        // Insert sample cars
        $sample_cars = [
            ['Tesla Model S', 'Tesla', 'Model S', 2024, 89999, 'High-performance electric sedan with autopilot', 'https://images.unsplash.com/photo-1560958089-b8a63ddcb763?w=500&h=300&fit=crop', 5],
            ['BMW M440i', 'BMW', 'M440i xDrive', 2024, 74995, 'Luxury sports coupe with cutting-edge technology', 'https://images.unsplash.com/photo-1552820728-8ac41f1ce891?w=500&h=300&fit=crop', 3],
            ['Porsche 911', 'Porsche', '911 Carrera', 2023, 99500, 'Iconic sports car with exceptional performance', 'https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=500&h=300&fit=crop', 2],
            ['Lamborghini Huracán', 'Lamborghini', 'Huracán EVO', 2023, 208000, 'Supercar with V10 engine and carbon fiber body', 'https://images.unsplash.com/photo-1579274455760-954f19f82736?w=500&h=300&fit=crop', 1],
        ];
        
        foreach ($sample_cars as $car) {
            $conn->prepare("INSERT INTO cars (name, brand, model, year, price, description, image_url, stock) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute($car);
        }
        
        // Insert sample admin
        $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->prepare("INSERT INTO admin (email, name, password) VALUES (?, ?, ?)")
            ->execute(['admin@cardealer.com', 'Admin User', $admin_pass]);
    }
} catch(Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>
