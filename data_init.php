<?php
// Data initialization for car dealership (users + orders)

// ─── Users ───────────────────────────────────────────────────────────────────

function initializeUsers() {
    $usersFile = __DIR__ . '/users.json';
    if (!file_exists($usersFile)) {
        $users = [
            [
                'id'         => 1,
                'name'       => 'Admin',
                'email'      => 'admin@dealership.com',
                'password'   => password_hash('admin123', PASSWORD_DEFAULT),
                'role'       => 'admin',
                'created_at' => date('Y-m-d H:i:s')
            ],
            [
                'id'         => 2,
                'name'       => 'John Doe',
                'email'      => 'client@example.com',
                'password'   => password_hash('client123', PASSWORD_DEFAULT),
                'role'       => 'client',
                'created_at' => date('Y-m-d H:i:s')
            ]
        ];
        file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}

function getUsers() {
    $usersFile = __DIR__ . '/users.json';
    if (!file_exists($usersFile)) {
        initializeUsers();
    }
    return json_decode(file_get_contents($usersFile), true) ?? [];
}

function saveUsers($users) {
    file_put_contents(__DIR__ . '/users.json', json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function getUserByEmail($email) {
    foreach (getUsers() as $user) {
        if (strtolower($user['email']) === strtolower($email)) return $user;
    }
    return null;
}

function getUserById($id) {
    foreach (getUsers() as $user) {
        if ($user['id'] == $id) return $user;
    }
    return null;
}

/**
 * Register a new user.
 * Returns the new user array, or false if the email already exists.
 */
function addUser($name, $email, $password, $role = 'client') {
    if (getUserByEmail($email)) return false;
    $users = getUsers();
    $ids   = array_column($users, 'id');
    $newUser = [
        'id'         => $ids ? max($ids) + 1 : 1,
        'name'       => $name,
        'email'      => $email,
        'password'   => password_hash($password, PASSWORD_DEFAULT),
        'role'       => $role,
        'created_at' => date('Y-m-d H:i:s')
    ];
    $users[] = $newUser;
    saveUsers($users);
    return $newUser;
}

// ─── Orders ──────────────────────────────────────────────────────────────────

function initializeOrders() {
    $ordersFile = __DIR__ . '/orders.json';
    if (!file_exists($ordersFile)) {
        file_put_contents($ordersFile, json_encode([], JSON_PRETTY_PRINT));
    }
}

function getOrders() {
    $ordersFile = __DIR__ . '/orders.json';
    if (!file_exists($ordersFile)) initializeOrders();
    return json_decode(file_get_contents($ordersFile), true) ?? [];
}

function getOrdersByUser($userId) {
    return array_values(array_filter(getOrders(), fn($o) => $o['user_id'] == $userId));
}

/**
 * Create a new purchase order.
 */
function addOrder($userId, $carId, $price, $clientName = '', $details = []) {
    $orders = getOrders();
    $ids    = array_column($orders, 'id');
    $newOrder = [
        'id'          => $ids ? max($ids) + 1 : 1,
        'user_id'     => $userId,
        'client_name' => $clientName,
        'car_id'      => $carId,
        'price'       => $price,
        'details'     => $details,
        'status'      => 'pending',
        'created_at'  => date('Y-m-d H:i:s'),
        'updated_at'  => date('Y-m-d H:i:s')
    ];
    $orders[] = $newOrder;
    file_put_contents(__DIR__ . '/orders.json', json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    return $newOrder;
}

/**
 * Update order status. When approved, marks the car as sold.
 * When rejected, resets the car back to available.
 */
function updateOrderStatus($orderId, $status) {
    require_once __DIR__ . '/db_init.php';
    $orders = getOrders();
    foreach ($orders as &$order) {
        if ($order['id'] == $orderId) {
            $order['status']     = $status;
            $order['updated_at'] = date('Y-m-d H:i:s');

            // Sync car status
            if ($status === 'approved') {
                updateCar($order['car_id'], array_merge(getCarById($order['car_id']) ?? [], ['status' => 'sold']));
            } elseif ($status === 'rejected') {
                $car = getCarById($order['car_id']);
                if ($car && $car['status'] === 'sold') {
                    updateCar($order['car_id'], array_merge($car, ['status' => 'available']));
                }
            }
            break;
        }
    }
    unset($order);
    file_put_contents(__DIR__ . '/orders.json', json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

// Bootstrap
initializeUsers();
initializeOrders();
?>
