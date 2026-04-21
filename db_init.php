<?php
// Database initialization for car dealership
// This creates the cars table with sample data

$dbFile = __DIR__ . '/cars.json';

// Default car data structure
$defaultCars = [
    [
        'id' => 1,
        'name' => '911 Carrera',
        'brand' => 'Porsche',
        'year' => 2024,
        'price' => 120000,
        'mileage' => 0,
        'color' => 'Black',
        'transmission' => 'Automatic',
        'fuel_type' => 'Petrol',
        'engine' => '3.0L Twin-Turbo',
        'horsepower' => 379,
        'acceleration' => '0-100: 3.7s',
        'top_speed' => '293 km/h',
        'image' => 'images/911-carrera.svg',
        'description' => 'The iconic 911 Carrera delivers thrilling performance with everyday practicality.',
        'features' => ['Adaptive Suspension', 'Ceramic Brakes', 'Panoramic Sunroof', 'Premium Audio'],
        'status' => 'available',
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'id' => 2,
        'name' => '911 GT3',
        'brand' => 'Porsche',
        'year' => 2024,
        'price' => 165000,
        'mileage' => 0,
        'color' => 'Silver',
        'transmission' => 'Manual',
        'fuel_type' => 'Petrol',
        'engine' => '4.0L Naturally Aspirated',
        'horsepower' => 502,
        'acceleration' => '0-100: 3.2s',
        'top_speed' => '318 km/h',
        'image' => 'images/911-gt3.svg',
        'description' => 'Track-focused performance beast with pure driving engagement.',
        'features' => ['Fixed Rear Wing', 'Sport Exhaust', 'Race Brakes', 'Lightweight Design'],
        'status' => 'available',
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'id' => 3,
        'name' => 'Cayenne GTS',
        'brand' => 'Porsche',
        'year' => 2024,
        'price' => 135000,
        'mileage' => 0,
        'color' => 'Metallic Blue',
        'transmission' => 'Automatic',
        'fuel_type' => 'Petrol',
        'engine' => '4.0L Twin-Turbo',
        'horsepower' => 473,
        'acceleration' => '0-100: 4.0s',
        'top_speed' => '266 km/h',
        'image' => 'images/cayenne-gts.svg',
        'description' => 'Ultimate luxury SUV combining performance and elegance.',
        'features' => ['Panoramic Roof', 'Air Suspension', 'Power Tailgate', 'HUD Display'],
        'status' => 'available',
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'id' => 4,
        'name' => 'Panamera Turbo',
        'brand' => 'Porsche',
        'year' => 2024,
        'price' => 152000,
        'mileage' => 0,
        'color' => 'Pearl White',
        'transmission' => 'Automatic',
        'fuel_type' => 'Petrol',
        'engine' => '4.0L Twin-Turbo',
        'horsepower' => 550,
        'acceleration' => '0-100: 3.2s',
        'top_speed' => '305 km/h',
        'image' => 'images/panamera-turbo.svg',
        'description' => 'Executive sedan with supercar performance and luxury.',
        'features' => ['Adaptive Climate Control', 'Massage Seats', 'Premium Leather', '4-Wheel Steering'],
        'status' => 'available',
        'created_at' => date('Y-m-d H:i:s')
    ]
];

// Initialize database file if it doesn't exist
if (!file_exists($dbFile)) {
    file_put_contents($dbFile, json_encode($defaultCars, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function getCars() {
    $dbFile = __DIR__ . '/cars.json';
    if (!file_exists($dbFile)) {
        return [];
    }
    $json = file_get_contents($dbFile);
    return json_decode($json, true) ?: [];
}

function getCarById($id) {
    $cars = getCars();
    foreach ($cars as $car) {
        if ($car['id'] == $id) {
            return $car;
        }
    }
    return null;
}

function saveCars($cars) {
    $dbFile = __DIR__ . '/cars.json';
    file_put_contents($dbFile, json_encode($cars, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function addCar($carData) {
    $cars = getCars();
    $newId = max(array_column($cars, 'id')) + 1;
    $carData['id'] = $newId;
    $carData['created_at'] = date('Y-m-d H:i:s');
    $cars[] = $carData;
    saveCars($cars);
    return $newId;
}

function updateCar($id, $carData) {
    $cars = getCars();
    foreach ($cars as $key => $car) {
        if ($car['id'] == $id) {
            $carData['id'] = $id;
            $carData['created_at'] = $car['created_at'];
            $cars[$key] = $carData;
            saveCars($cars);
            return true;
        }
    }
    return false;
}

function deleteCar($id) {
    $cars = getCars();
    foreach ($cars as $key => $car) {
        if ($car['id'] == $id) {
            unset($cars[$key]);
            saveCars(array_values($cars));
            return true;
        }
    }
    return false;
}

// Initialize on first run
getCars();
?>
