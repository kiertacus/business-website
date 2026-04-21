<?php
session_start();
require_once 'db_init.php';
require_once 'data_init.php';

// ─── Auth guard ───────────────────────────────────────────────────────────────
if (!isset($_SESSION['client_id'])) {
    header('Location: client_login.php');
    exit;
}

$clientId    = (int)$_SESSION['client_id'];
$clientName  = $_SESSION['client_name']  ?? 'Client';
$clientEmail = $_SESSION['client_email'] ?? '';

// ─── AJAX handlers ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');

    switch ($_GET['action']) {
        case 'get_cars':
            $cars = getCars();
            echo json_encode(array_values(array_filter($cars, fn($c) => $c['status'] === 'available')));
            exit;

        case 'get_car':
            echo json_encode(getCarById((int)($_GET['id'] ?? 0)));
            exit;

        case 'filter':
            $cars      = array_values(array_filter(getCars(), fn($c) => $c['status'] === 'available'));
            $series    = $_GET['series']       ?? '';
            $minPrice  = (int)($_GET['minPrice']  ?? 0);
            $maxPrice  = (int)($_GET['maxPrice']  ?? 999999999);
            $trans     = $_GET['transmission'] ?? '';
            $fuel      = $_GET['fuelType']     ?? '';

            $out = array_values(array_filter($cars, function($car) use ($series, $minPrice, $maxPrice, $trans, $fuel) {
                $ok  = (empty($series) || $series === 'All' || stripos($car['name'], $series) !== false);
                $ok  = $ok && ($car['price'] >= $minPrice && $car['price'] <= $maxPrice);
                $ok  = $ok && (empty($trans) || $car['transmission'] === $trans);
                $ok  = $ok && (empty($fuel)  || $car['fuel_type'] === $fuel);
                return $ok;
            }));
            echo json_encode($out);
            exit;

        case 'my_orders':
            $orders = getOrdersByUser($clientId);
            $cars   = getCars();
            $result = [];
            foreach ($orders as $order) {
                $car = array_values(array_filter($cars, fn($c) => $c['id'] == $order['car_id']))[0] ?? null;
                $order['car'] = $car;
                $result[] = $order;
            }
            echo json_encode(array_reverse($result));
            exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'buy_car') {
        $carId   = (int)($_POST['car_id'] ?? 0);
        $phone   = trim($_POST['phone']   ?? '');
        $address = trim($_POST['address'] ?? '');
        $notes   = trim($_POST['notes']   ?? '');

        $car = getCarById($carId);
        if (!$car) { echo json_encode(['success' => false, 'error' => 'Car not found.']); exit; }
        if ($car['status'] !== 'available') { echo json_encode(['success' => false, 'error' => 'This car is no longer available.']); exit; }
        if (empty($phone) || empty($address)) { echo json_encode(['success' => false, 'error' => 'Phone and address are required.']); exit; }

        // Check if client already has a pending order for this car
        $existing = getOrdersByUser($clientId);
        foreach ($existing as $o) {
            if ($o['car_id'] == $carId && $o['status'] === 'pending') {
                echo json_encode(['success' => false, 'error' => 'You already have a pending order for this car.']);
                exit;
            }
        }

        $order = addOrder($clientId, $carId, $car['price'], $clientName, [
            'phone'   => $phone,
            'address' => $address,
            'notes'   => $notes,
        ]);

        echo json_encode(['success' => true, 'order_id' => $order['id']]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CarDealMax — Browse Cars</title>
    <style>
        :root {
            --bg:            #efefef;
            --white:         #ffffff;
            --black:         #000000;
            --text:          #1a1a1a;
            --muted:         #666666;
            --border:        #e0e0e0;
            --shadow-sm:     0 2px 8px rgba(0,0,0,0.08);
            --shadow-md:     0 8px 24px rgba(0,0,0,0.14);

            --status-pending-bg:    #fff8e1;
            --status-pending-text:  #b45309;
            --status-approved-bg:   #d1fae5;
            --status-approved-text: #065f46;
            --status-rejected-bg:   #fee2e2;
            --status-rejected-text: #991b1b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        /* ── Header ── */
        .header {
            background: var(--white);
            padding: 0 2rem;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 200;
        }

        .logo { font-size: 1.1rem; font-weight: 400; letter-spacing: 2px; text-transform: uppercase; color: var(--black); }

        .nav-right { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }

        .nav-btn {
            padding: 7px 16px;
            border: 1px solid var(--black);
            background: var(--white);
            color: var(--black);
            font-size: 0.83rem;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.2s, color 0.2s;
        }

        .nav-btn:hover, .nav-btn.active {
            background: var(--black);
            color: var(--white);
        }

        .nav-welcome { font-size: 0.85rem; color: var(--muted); }

        /* ── Tabs ── */
        .tabs-bar {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            display: flex;
            padding: 0 2rem;
        }

        .tab-btn {
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            padding: 0.9rem 1.1rem;
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--muted);
            cursor: pointer;
            transition: color 0.2s, border-color 0.2s;
            font-family: inherit;
        }

        .tab-btn:hover { color: var(--text); }
        .tab-btn.active { color: var(--black); border-bottom-color: var(--black); }

        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* ── Browse layout ── */
        .browse-wrap {
            display: flex;
            max-width: 1600px;
            margin: 0 auto;
        }

        /* ── Sidebar ── */
        .sidebar {
            width: 260px;
            flex-shrink: 0;
            background: var(--white);
            padding: 1.75rem 1.5rem;
            box-shadow: var(--shadow-sm);
            max-height: calc(100vh - 104px);
            overflow-y: auto;
            position: sticky;
            top: 104px;
        }

        .filter-section { margin-bottom: 1.75rem; }

        .filter-title {
            font-size: 0.88rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.75rem;
            color: var(--text);
        }

        .filter-group { display: flex; flex-direction: column; gap: 0.6rem; }

        .filter-label {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.88rem;
            cursor: pointer;
        }

        .filter-label input { cursor: pointer; }

        .filter-count { color: var(--muted); font-size: 0.8rem; }

        .collapsible-btn {
            background: none;
            border: none;
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.88rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text);
            cursor: pointer;
            margin-bottom: 0.75rem;
            font-family: inherit;
        }

        .reset-btn {
            width: 100%;
            padding: 9px;
            background: var(--white);
            border: 1px solid var(--text);
            color: var(--text);
            font-size: 0.88rem;
            cursor: pointer;
            font-family: inherit;
            transition: background 0.2s;
        }

        .reset-btn:hover { background: #f5f5f5; }

        /* ── Main content ── */
        .main-content { flex: 1; padding: 2rem; min-width: 0; }

        /* ── Hero ── */
        .hero {
            background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
            color: var(--white);
            padding: 3rem 2rem;
            text-align: center;
            margin-bottom: 2rem;
        }

        .hero h1 { font-size: clamp(1.6rem, 4vw, 2.5rem); font-weight: 300; letter-spacing: 1px; margin-bottom: 1rem; }
        .hero p { color: rgba(255,255,255,0.7); margin-bottom: 1.5rem; }

        .btn-hero {
            background: var(--white);
            color: var(--black);
            border: none;
            padding: 11px 28px;
            font-size: 0.92rem;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            transition: background 0.2s;
        }

        .btn-hero:hover { background: #f0f0f0; }

        /* ── Models section ── */
        .models-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .models-title { font-size: 1.3rem; font-weight: 400; letter-spacing: 0.5px; }

        .models-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        /* ── Car card ── */
        .car-card {
            background: var(--white);
            box-shadow: var(--shadow-sm);
            transition: transform 0.25s, box-shadow 0.25s;
            overflow: hidden;
        }

        .car-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }

        .car-img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            background: #f0f0f0;
            display: block;
        }

        .car-info { padding: 1.25rem; }

        .car-name { font-size: 1.1rem; font-weight: 600; margin-bottom: 0.25rem; }

        .car-desc { color: var(--muted); font-size: 0.84rem; line-height: 1.5; margin-bottom: 0.9rem; }

        .car-specs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.6rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #f0f0f0;
        }

        .spec { font-size: 0.82rem; }
        .spec-label { color: var(--muted); text-transform: uppercase; font-size: 0.7rem; letter-spacing: 0.4px; margin-bottom: 2px; }
        .spec-value { font-weight: 600; }

        .car-footer { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; }

        .car-price { font-size: 1.3rem; font-weight: 600; }

        .card-btns { display: flex; gap: 0.5rem; }

        .btn-view {
            background: var(--white);
            color: var(--black);
            border: 1px solid var(--black);
            padding: 8px 14px;
            font-size: 0.82rem;
            cursor: pointer;
            font-family: inherit;
            transition: background 0.2s, color 0.2s;
        }

        .btn-view:hover { background: var(--black); color: var(--white); }

        .btn-buy {
            background: var(--black);
            color: var(--white);
            border: none;
            padding: 8px 16px;
            font-size: 0.82rem;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            transition: background 0.2s;
        }

        .btn-buy:hover { background: #333; }

        /* ── Empty/loading ── */
        .state-msg {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--muted);
            grid-column: 1/-1;
        }

        .state-msg h3 { font-size: 1.1rem; color: var(--text); margin-bottom: 0.5rem; }

        /* ── My Orders tab ── */
        .orders-wrap { padding: 2rem; max-width: 1200px; margin: 0 auto; }

        .table-wrap { background: var(--white); box-shadow: var(--shadow-sm); overflow-x: auto; }

        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }

        thead th {
            background: #f8f8f8;
            padding: 11px 16px;
            text-align: left;
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--muted);
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        tbody td { padding: 12px 16px; border-bottom: 1px solid #f5f5f5; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #fafafa; }

        .badge {
            display: inline-block;
            padding: 3px 10px;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 999px;
            text-transform: capitalize;
        }

        .badge-pending  { background: var(--status-pending-bg);  color: var(--status-pending-text); }
        .badge-approved { background: var(--status-approved-bg); color: var(--status-approved-text); }
        .badge-rejected { background: var(--status-rejected-bg); color: var(--status-rejected-text); }

        .empty-row td { text-align: center; padding: 3rem; color: var(--muted); }

        .orders-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; }
        .orders-title { font-size: 1.2rem; font-weight: 500; }

        /* ── Detail Modal ── */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.6);
            z-index: 500;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal-overlay.active { display: flex; }

        .modal-box {
            background: var(--white);
            width: 100%;
            max-width: 740px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }

        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--black);
            color: var(--white);
            border: none;
            width: 36px;
            height: 36px;
            font-size: 1.3rem;
            cursor: pointer;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover { background: #333; }

        .detail-img { width: 100%; height: 340px; object-fit: cover; display: block; background: #f0f0f0; }

        .detail-body { padding: 1.75rem; }

        .detail-brand { color: var(--muted); font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.3rem; }
        .detail-name { font-size: 2rem; font-weight: 500; margin-bottom: 1.5rem; }

        .detail-specs {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border);
            margin-bottom: 1.5rem;
        }

        .detail-spec { text-align: center; }
        .detail-spec-val { font-size: 1.2rem; font-weight: 600; }
        .detail-spec-lbl { font-size: 0.74rem; color: var(--muted); text-transform: uppercase; margin-top: 3px; }

        .detail-desc { font-size: 0.92rem; color: #555; line-height: 1.7; margin-bottom: 1.5rem; }

        .detail-features-title { font-size: 0.9rem; font-weight: 600; margin-bottom: 0.75rem; }
        .features-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.6rem;
            margin-bottom: 1.5rem;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 0.75rem;
            background: #f7f7f7;
            font-size: 0.84rem;
        }

        .feature-item::before { content: '✓'; font-weight: 700; }

        .detail-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border);
            gap: 1rem;
            flex-wrap: wrap;
        }

        .detail-price { font-size: 1.8rem; font-weight: 600; }

        .btn-buy-lg {
            background: var(--black);
            color: var(--white);
            border: none;
            padding: 12px 32px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            transition: background 0.2s;
        }

        .btn-buy-lg:hover { background: #333; }

        /* ── Buy Modal ── */
        .buy-modal-box {
            background: var(--white);
            width: 100%;
            max-width: 480px;
            position: relative;
        }

        .buy-modal-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .buy-modal-title { font-size: 1.05rem; font-weight: 600; }

        .buy-modal-body { padding: 1.5rem; }

        .buy-car-summary {
            background: #f7f7f7;
            padding: 1rem;
            margin-bottom: 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .buy-car-name { font-size: 1rem; font-weight: 600; }
        .buy-car-price { font-size: 1.1rem; font-weight: 700; color: var(--black); }

        .form-group { margin-bottom: 1.1rem; }
        .form-group label { display: block; font-size: 0.84rem; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 0.35rem; }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid var(--border);
            font-size: 0.9rem;
            font-family: inherit;
            color: var(--text);
            transition: border-color 0.2s;
        }

        .form-group input:focus,
        .form-group textarea:focus { outline: none; border-color: var(--black); }

        .form-group textarea { resize: vertical; min-height: 70px; }

        .buy-modal-footer {
            padding: 1.25rem 1.5rem;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 0.75rem;
            justify-content: flex-end;
        }

        .btn-cancel {
            background: var(--bg);
            color: var(--text);
            border: 1px solid var(--border);
            padding: 9px 20px;
            font-size: 0.88rem;
            cursor: pointer;
            font-family: inherit;
        }

        .btn-confirm {
            background: var(--black);
            color: var(--white);
            border: none;
            padding: 9px 20px;
            font-size: 0.88rem;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            transition: background 0.2s;
        }

        .btn-confirm:hover { background: #333; }

        .alert-error {
            background: #fff0f0;
            color: #991b1b;
            border-left: 4px solid #991b1b;
            padding: 0.75rem 1rem;
            font-size: 0.86rem;
            margin-bottom: 1rem;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #065f46;
            padding: 0.75rem 1rem;
            font-size: 0.86rem;
            margin-bottom: 1rem;
        }

        /* ── Toast ── */
        .toast {
            position: fixed;
            bottom: 1.5rem;
            right: 1.5rem;
            background: var(--black);
            color: var(--white);
            padding: 12px 20px;
            font-size: 0.88rem;
            z-index: 9999;
            opacity: 0;
            transform: translateY(10px);
            transition: opacity 0.3s, transform 0.3s;
            pointer-events: none;
        }

        .toast.show { opacity: 1; transform: translateY(0); }
        .toast.success { background: #065f46; }

        /* ── Responsive ── */
        @media (max-width: 1024px) {
            .sidebar { width: 220px; }
        }

        @media (max-width: 768px) {
            .browse-wrap { flex-direction: column; }
            .sidebar { width: 100%; max-height: none; position: static; }
            .header { padding: 0 1rem; }
            .nav-welcome { display: none; }
            .models-grid { grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); }
            .detail-specs { grid-template-columns: repeat(2, 1fr); }
            .features-list { grid-template-columns: 1fr; }
            .orders-wrap { padding: 1rem; }
        }

        @media (max-width: 480px) {
            .hero { padding: 2rem 1rem; }
            .models-grid { grid-template-columns: 1fr; }
            .main-content { padding: 1rem; }
            .card-btns { flex-direction: column; width: 100%; }
            .btn-view, .btn-buy { width: 100%; }
            .detail-footer { flex-direction: column; align-items: stretch; }
            .btn-buy-lg { width: 100%; }
        }
    </style>
</head>
<body>

<!-- Header -->
<header class="header">
    <div class="logo">🏎️ CarDealMax</div>
    <div class="nav-right">
        <span class="nav-welcome">Welcome, <?= htmlspecialchars($clientName) ?></span>
        <button class="nav-btn" onclick="confirmLogout()">Logout</button>
    </div>
</header>

<!-- Tab Bar -->
<nav class="tabs-bar">
    <button class="tab-btn active" onclick="switchTab('browse', this)">Browse Cars</button>
    <button class="tab-btn" id="ordersTabBtn" onclick="switchTab('orders', this)">My Orders</button>
</nav>

<!-- ── Browse Cars Tab ── -->
<div class="tab-panel active" id="tab-browse">
    <div class="browse-wrap">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="filter-section">
                <h3 class="filter-title">Model Series</h3>
                <div class="filter-group">
                    <label class="filter-label"><input type="radio" name="series" value="All" checked onchange="applyFilters()"> All</label>
                    <label class="filter-label"><input type="radio" name="series" value="911" onchange="applyFilters()"> 911</label>
                    <label class="filter-label"><input type="radio" name="series" value="Cayenne" onchange="applyFilters()"> Cayenne</label>
                    <label class="filter-label"><input type="radio" name="series" value="Panamera" onchange="applyFilters()"> Panamera</label>
                    <label class="filter-label"><input type="radio" name="series" value="Taycan" onchange="applyFilters()"> Taycan</label>
                    <label class="filter-label"><input type="radio" name="series" value="Macan" onchange="applyFilters()"> Macan</label>
                </div>
            </div>

            <div class="filter-section">
                <button class="collapsible-btn" onclick="toggleFilter(this)">Transmission <span>+</span></button>
                <div class="filter-group" style="display:none">
                    <label class="filter-label"><input type="checkbox" name="transmission" value="Manual" onchange="applyFilters()"> Manual</label>
                    <label class="filter-label"><input type="checkbox" name="transmission" value="Automatic" onchange="applyFilters()"> Automatic</label>
                </div>
            </div>

            <div class="filter-section">
                <button class="collapsible-btn" onclick="toggleFilter(this)">Fuel Type <span>+</span></button>
                <div class="filter-group" style="display:none">
                    <label class="filter-label"><input type="checkbox" name="fuelType" value="Petrol" onchange="applyFilters()"> Petrol</label>
                    <label class="filter-label"><input type="checkbox" name="fuelType" value="Hybrid" onchange="applyFilters()"> Hybrid</label>
                    <label class="filter-label"><input type="checkbox" name="fuelType" value="Electric" onchange="applyFilters()"> Electric</label>
                    <label class="filter-label"><input type="checkbox" name="fuelType" value="Diesel" onchange="applyFilters()"> Diesel</label>
                </div>
            </div>

            <button class="reset-btn" onclick="resetFilters()">Reset Filters</button>
        </aside>

        <!-- Main -->
        <main class="main-content">
            <section class="hero" id="heroSection">
                <h1>Ready for your pulse to rev up?</h1>
                <p>Browse our exclusive collection of premium vehicles.</p>
                <button class="btn-hero" onclick="document.getElementById('carsSection').scrollIntoView({behavior:'smooth'})">Discover the Models</button>
            </section>

            <section id="carsSection">
                <div class="models-header">
                    <h2 class="models-title">Available Models</h2>
                </div>
                <div id="carsGrid" class="models-grid">
                    <div class="state-msg"><h3>Loading...</h3></div>
                </div>
            </section>
        </main>
    </div>
</div>

<!-- ── My Orders Tab ── -->
<div class="tab-panel" id="tab-orders">
    <div class="orders-wrap">
        <div class="orders-head">
            <h2 class="orders-title">My Purchase Orders</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Car</th>
                        <th>Price</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="myOrdersTbody">
                    <tr class="empty-row"><td colspan="7">Loading orders...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── Car Detail Modal ── -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeDetailModal()">×</button>
        <img class="detail-img" id="detailImg" src="" alt="">
        <div class="detail-body">
            <div class="detail-brand" id="detailBrand"></div>
            <h2 class="detail-name" id="detailName"></h2>
            <div class="detail-specs">
                <div class="detail-spec">
                    <div class="detail-spec-val" id="detailYear">—</div>
                    <div class="detail-spec-lbl">Year</div>
                </div>
                <div class="detail-spec">
                    <div class="detail-spec-val" id="detailEngine">—</div>
                    <div class="detail-spec-lbl">Engine</div>
                </div>
                <div class="detail-spec">
                    <div class="detail-spec-val" id="detailHp">—</div>
                    <div class="detail-spec-lbl">Horsepower</div>
                </div>
                <div class="detail-spec">
                    <div class="detail-spec-val" id="detailAccel">—</div>
                    <div class="detail-spec-lbl">0–100 km/h</div>
                </div>
                <div class="detail-spec">
                    <div class="detail-spec-val" id="detailTopSpeed">—</div>
                    <div class="detail-spec-lbl">Top Speed</div>
                </div>
                <div class="detail-spec">
                    <div class="detail-spec-val" id="detailColor">—</div>
                    <div class="detail-spec-lbl">Color</div>
                </div>
            </div>
            <p class="detail-desc" id="detailDesc"></p>
            <div id="featuresSection">
                <div class="detail-features-title">Key Features</div>
                <div class="features-list" id="detailFeatures"></div>
            </div>
            <div class="detail-footer">
                <div class="detail-price" id="detailPrice">$0</div>
                <button class="btn-buy-lg" id="detailBuyBtn" onclick="openBuyModal()">Buy Now</button>
            </div>
        </div>
    </div>
</div>

<!-- ── Buy Modal ── -->
<div class="modal-overlay" id="buyModal">
    <div class="buy-modal-box">
        <div class="buy-modal-header">
            <span class="buy-modal-title">Purchase Request</span>
            <button class="modal-close" style="position:static;background:none;color:var(--muted);font-size:1.4rem;border:none;cursor:pointer;" onclick="closeBuyModal()">×</button>
        </div>
        <div class="buy-modal-body">
            <div class="buy-car-summary">
                <div class="buy-car-name" id="buyCarName">—</div>
                <div class="buy-car-price" id="buyCarPrice">$0</div>
            </div>

            <div id="buyAlert" style="display:none"></div>

            <form id="buyForm">
                <input type="hidden" id="buyCarId" name="car_id">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" id="buyFullName" value="<?= htmlspecialchars($clientName) ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" id="buyPhone" placeholder="+1 (555) 000-0000" required>
                </div>
                <div class="form-group">
                    <label>Delivery / Contact Address *</label>
                    <input type="text" name="address" id="buyAddress" placeholder="Street, City, Country" required>
                </div>
                <div class="form-group">
                    <label>Additional Notes</label>
                    <textarea name="notes" id="buyNotes" placeholder="Preferred color, financing info, etc."></textarea>
                </div>
            </form>
        </div>
        <div class="buy-modal-footer">
            <button class="btn-cancel" onclick="closeBuyModal()">Cancel</button>
            <button class="btn-confirm" id="confirmBuyBtn" onclick="submitPurchase()">Confirm Purchase Request</button>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

<script>
    let allCars       = [];
    let currentCarId  = null;

    // ── Tab switching ─────────────────────────────────────────────────────────

    function switchTab(name, btn) {
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('tab-' + name).classList.add('active');
        btn.classList.add('active');
        if (name === 'orders') loadMyOrders();
    }

    // ── Cars loading ──────────────────────────────────────────────────────────

    async function loadCars() {
        const res = await fetch('client_dashboard.php?action=get_cars');
        allCars   = await res.json();
        renderCars(allCars);
    }

    function renderCars(cars) {
        const grid = document.getElementById('carsGrid');
        if (!cars.length) {
            grid.innerHTML = '<div class="state-msg"><h3>No models found</h3><p>Try adjusting your filters.</p></div>';
            return;
        }
        grid.innerHTML = cars.map(car => `
            <div class="car-card">
                <img class="car-img" src="${esc(car.image)}" alt="${esc(car.name)}"
                     onerror="this.src='';this.style.background='#e0e0e0'">
                <div class="car-info">
                    <div class="car-name">${esc(car.name)}</div>
                    <div class="car-desc">${esc(car.description)}</div>
                    <div class="car-specs">
                        <div class="spec">
                            <div class="spec-label">Engine</div>
                            <div class="spec-value">${esc(car.engine || '—')}</div>
                        </div>
                        <div class="spec">
                            <div class="spec-label">Horsepower</div>
                            <div class="spec-value">${car.horsepower ? car.horsepower + ' hp' : '—'}</div>
                        </div>
                        <div class="spec">
                            <div class="spec-label">0–100</div>
                            <div class="spec-value">${esc(car.acceleration || '—')}</div>
                        </div>
                        <div class="spec">
                            <div class="spec-label">Transmission</div>
                            <div class="spec-value">${esc(car.transmission)}</div>
                        </div>
                    </div>
                    <div class="car-footer">
                        <div class="car-price">$${Number(car.price).toLocaleString()}</div>
                        <div class="card-btns">
                            <button class="btn-view" onclick="viewDetail(${car.id})">Details</button>
                            <button class="btn-buy"  onclick="quickBuy(${car.id})">Buy Now</button>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    }

    // ── Filters ───────────────────────────────────────────────────────────────

    function applyFilters() {
        const series = document.querySelector('input[name="series"]:checked')?.value || 'All';
        const trans  = [...document.querySelectorAll('input[name="transmission"]:checked')].map(e => e.value);
        const fuels  = [...document.querySelectorAll('input[name="fuelType"]:checked')].map(e => e.value);

        const filtered = allCars.filter(car => {
            const s = series === 'All' || car.name.includes(series);
            const t = !trans.length || trans.includes(car.transmission);
            const f = !fuels.length || fuels.includes(car.fuel_type);
            return s && t && f;
        });
        renderCars(filtered);
    }

    function toggleFilter(btn) {
        const content = btn.nextElementSibling;
        const icon    = btn.querySelector('span');
        const open    = content.style.display !== 'none';
        content.style.display = open ? 'none' : 'flex';
        icon.textContent = open ? '+' : '−';
        content.style.flexDirection = 'column';
        content.style.gap = '0.6rem';
    }

    function resetFilters() {
        document.querySelector('input[name="series"]').checked = true;
        document.querySelectorAll('input[name="transmission"], input[name="fuelType"]').forEach(e => e.checked = false);
        renderCars(allCars);
    }

    // ── Car Detail Modal ──────────────────────────────────────────────────────

    async function viewDetail(carId) {
        const res = await fetch('client_dashboard.php?action=get_car&id=' + carId);
        const car = await res.json();
        currentCarId = car.id;

        document.getElementById('detailImg').src       = car.image || '';
        document.getElementById('detailBrand').textContent   = car.brand;
        document.getElementById('detailName').textContent    = car.name;
        document.getElementById('detailYear').textContent    = car.year;
        document.getElementById('detailEngine').textContent  = car.engine || '—';
        document.getElementById('detailHp').textContent      = car.horsepower ? car.horsepower + ' hp' : '—';
        document.getElementById('detailAccel').textContent   = car.acceleration || '—';
        document.getElementById('detailTopSpeed').textContent = car.top_speed || '—';
        document.getElementById('detailColor').textContent   = car.color || '—';
        document.getElementById('detailPrice').textContent   = '$' + Number(car.price).toLocaleString();
        document.getElementById('detailDesc').textContent    = car.description;

        const feats = document.getElementById('detailFeatures');
        const fs    = document.getElementById('featuresSection');
        if (car.features?.length) {
            feats.innerHTML = car.features.map(f => `<div class="feature-item">${esc(f)}</div>`).join('');
            fs.style.display = 'block';
        } else {
            fs.style.display = 'none';
        }

        document.getElementById('detailModal').classList.add('active');
    }

    function closeDetailModal() {
        document.getElementById('detailModal').classList.remove('active');
    }

    function openBuyModal() {
        const car = allCars.find(c => c.id == currentCarId);
        if (car) {
            document.getElementById('buyCarId').value           = car.id;
            document.getElementById('buyCarName').textContent   = car.brand + ' ' + car.name;
            document.getElementById('buyCarPrice').textContent  = '$' + Number(car.price).toLocaleString();
        }
        hideBuyAlert();
        document.getElementById('buyModal').classList.add('active');
    }

    function quickBuy(carId) {
        currentCarId = carId;
        const car = allCars.find(c => c.id == carId);
        if (car) {
            document.getElementById('buyCarId').value           = car.id;
            document.getElementById('buyCarName').textContent   = car.brand + ' ' + car.name;
            document.getElementById('buyCarPrice').textContent  = '$' + Number(car.price).toLocaleString();
        }
        hideBuyAlert();
        document.getElementById('buyModal').classList.add('active');
    }

    function closeBuyModal() {
        document.getElementById('buyModal').classList.remove('active');
    }

    function hideBuyAlert() {
        const al = document.getElementById('buyAlert');
        al.style.display = 'none';
        al.innerHTML = '';
    }

    async function submitPurchase() {
        const phone   = document.getElementById('buyPhone').value.trim();
        const address = document.getElementById('buyAddress').value.trim();
        if (!phone || !address) {
            showBuyAlert('Phone number and address are required.', false);
            return;
        }

        const btn = document.getElementById('confirmBuyBtn');
        btn.disabled = true;
        btn.textContent = 'Submitting...';

        const fd = new FormData();
        fd.append('action',  'buy_car');
        fd.append('car_id',  document.getElementById('buyCarId').value);
        fd.append('phone',   phone);
        fd.append('address', address);
        fd.append('notes',   document.getElementById('buyNotes').value.trim());

        const res  = await fetch('client_dashboard.php', { method: 'POST', body: fd });
        const data = await res.json();

        btn.disabled = false;
        btn.textContent = 'Confirm Purchase Request';

        if (data.success) {
            showBuyAlert('✓ Purchase request submitted! The dealer will review and confirm your order shortly.', true);
            document.getElementById('buyForm').reset();
            document.getElementById('buyFullName').value = '<?= htmlspecialchars($clientName) ?>';
            showToast('Order submitted successfully!', true);
        } else {
            showBuyAlert(data.error || 'Failed to submit order. Please try again.', false);
        }
    }

    function showBuyAlert(msg, success) {
        const al = document.getElementById('buyAlert');
        al.className = success ? 'alert-success' : 'alert-error';
        al.textContent = msg;
        al.style.display = 'block';
    }

    // ── My Orders ─────────────────────────────────────────────────────────────

    async function loadMyOrders() {
        const tbody = document.getElementById('myOrdersTbody');
        tbody.innerHTML = '<tr class="empty-row"><td colspan="7">Loading...</td></tr>';
        const res    = await fetch('client_dashboard.php?action=my_orders');
        const orders = await res.json();

        if (!orders.length) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="7">You have no purchase orders yet. <a href="#" onclick="switchTab(\'browse\', document.querySelector(\'.tab-btn\'))">Browse cars →</a></td></tr>';
            return;
        }

        tbody.innerHTML = orders.map(o => `
            <tr>
                <td>#${o.id}</td>
                <td>${esc(o.car ? o.car.brand + ' ' + o.car.name : '—')}</td>
                <td>$${Number(o.price).toLocaleString()}</td>
                <td>${esc(o.details?.phone || '—')}</td>
                <td>${esc(o.details?.address || '—')}</td>
                <td>${(o.created_at || '').slice(0,10)}</td>
                <td><span class="badge badge-${o.status}">${o.status}</span></td>
            </tr>
        `).join('');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    function esc(str) {
        if (!str) return '';
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function showToast(msg, success = false) {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = 'toast show' + (success ? ' success' : '');
        clearTimeout(t._tid);
        t._tid = setTimeout(() => { t.className = 'toast'; }, 3500);
    }

    function confirmLogout() {
        if (confirm('Are you sure you want to logout?')) location.href = 'logout.php';
    }

    // Close modals on overlay click
    document.getElementById('detailModal').addEventListener('click', e => {
        if (e.target === document.getElementById('detailModal')) closeDetailModal();
    });
    document.getElementById('buyModal').addEventListener('click', e => {
        if (e.target === document.getElementById('buyModal')) closeBuyModal();
    });

    // ── Init ──────────────────────────────────────────────────────────────────
    loadCars();
</script>
</body>
</html>
