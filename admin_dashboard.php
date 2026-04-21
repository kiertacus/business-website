<?php
session_start();
require_once 'db_init.php';
require_once 'data_init.php';

// ─── Auth guard ──────────────────────────────────────────────────────────────
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Admin';

// ─── AJAX / API handlers ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');

    switch ($_GET['action']) {
        case 'get_orders':
            $orders = getOrders();
            $cars   = getCars();
            $users  = getUsers();
            $result = [];
            foreach ($orders as $order) {
                $car  = array_values(array_filter($cars,  fn($c) => $c['id'] == $order['car_id']))[0]  ?? null;
                $user = array_values(array_filter($users, fn($u) => $u['id'] == $order['user_id']))[0] ?? null;
                $order['car']  = $car;
                $order['user'] = $user;
                $result[] = $order;
            }
            echo json_encode($result);
            exit;

        case 'get_cars':
            echo json_encode(getCars());
            exit;

        case 'get_stats':
            $cars   = getCars();
            $orders = getOrders();
            $approved = array_filter($orders, fn($o) => $o['status'] === 'approved');
            $pending  = array_filter($orders, fn($o) => $o['status'] === 'pending');
            echo json_encode([
                'total_cars'       => count($cars),
                'available_cars'   => count(array_filter($cars, fn($c) => $c['status'] === 'available')),
                'pending_orders'   => count($pending),
                'approved_orders'  => count($approved),
                'total_revenue'    => array_sum(array_column(array_values($approved), 'price')),
            ]);
            exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    switch ($_POST['action']) {
        case 'update_order_status':
            $orderId = (int)($_POST['order_id'] ?? 0);
            $status  = $_POST['status'] ?? 'pending';
            if (in_array($status, ['approved', 'rejected', 'pending'])) {
                updateOrderStatus($orderId, $status);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid status']);
            }
            exit;

        case 'add_car':
            $featuresRaw = trim($_POST['features'] ?? '');
            $features    = $featuresRaw
                ? array_map('trim', explode(',', $featuresRaw))
                : [];

            $newCar = [
                'name'         => trim($_POST['name']         ?? ''),
                'brand'        => trim($_POST['brand']        ?? ''),
                'year'         => (int)($_POST['year']        ?? date('Y')),
                'price'        => (int)($_POST['price']       ?? 0),
                'mileage'      => (int)($_POST['mileage']     ?? 0),
                'color'        => trim($_POST['color']        ?? ''),
                'transmission' => trim($_POST['transmission'] ?? ''),
                'fuel_type'    => trim($_POST['fuel_type']    ?? ''),
                'engine'       => trim($_POST['engine']       ?? ''),
                'horsepower'   => (int)($_POST['horsepower']  ?? 0),
                'acceleration' => trim($_POST['acceleration'] ?? ''),
                'top_speed'    => trim($_POST['top_speed']    ?? ''),
                'image'        => trim($_POST['image']        ?? ''),
                'description'  => trim($_POST['description']  ?? ''),
                'features'     => $features,
                'status'       => 'available',
            ];

            if (empty($newCar['name']) || empty($newCar['brand']) || $newCar['price'] <= 0) {
                echo json_encode(['success' => false, 'error' => 'Name, brand and price are required.']);
                exit;
            }

            $id = addCar($newCar);
            echo json_encode(['success' => true, 'id' => $id]);
            exit;

        case 'delete_car':
            $carId = (int)($_POST['car_id'] ?? 0);
            $ok    = deleteCar($carId);
            echo json_encode(['success' => $ok]);
            exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CarDealMax</title>
    <style>
        :root {
            --bg:            #f0f0f0;
            --white:         #ffffff;
            --black:         #000000;
            --text:          #1a1a1a;
            --muted:         #666666;
            --border:        #e0e0e0;
            --shadow-sm:     0 2px 8px rgba(0,0,0,0.08);
            --shadow-md:     0 4px 16px rgba(0,0,0,0.12);
            --accent:        #1a1a1a;

            --status-pending-bg:    #fff8e1;
            --status-pending-text:  #b45309;
            --status-approved-bg:   #d1fae5;
            --status-approved-text: #065f46;
            --status-rejected-bg:   #fee2e2;
            --status-rejected-text: #991b1b;
            --status-sold-bg:       #dbeafe;
            --status-sold-text:     #1e40af;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ── Header ── */
        .header {
            background: var(--black);
            color: var(--white);
            padding: 0 2rem;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 200;
        }

        .header-logo {
            font-size: 1.2rem;
            font-weight: 400;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            font-size: 0.88rem;
        }

        .header-right span { opacity: 0.7; }

        .btn-logout {
            background: transparent;
            color: var(--white);
            border: 1px solid rgba(255,255,255,0.4);
            padding: 6px 14px;
            font-size: 0.82rem;
            cursor: pointer;
            transition: background 0.2s;
            font-family: inherit;
        }

        .btn-logout:hover { background: rgba(255,255,255,0.1); }

        /* ── Tabs ── */
        .tabs-bar {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            display: flex;
            padding: 0 2rem;
            box-shadow: var(--shadow-sm);
        }

        .tab-btn {
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            padding: 1rem 1.25rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--muted);
            cursor: pointer;
            transition: color 0.2s, border-color 0.2s;
            font-family: inherit;
            white-space: nowrap;
        }

        .tab-btn:hover { color: var(--text); }

        .tab-btn.active {
            color: var(--black);
            border-bottom-color: var(--black);
        }

        /* ── Layout ── */
        .page { padding: 2rem; max-width: 1400px; margin: 0 auto; }

        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* ── Stats cards ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--white);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 600;
            color: var(--black);
            margin-bottom: 0.3rem;
        }

        .stat-label {
            font-size: 0.82rem;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ── Section header ── */
        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 500;
        }

        /* ── Table ── */
        .table-wrap {
            background: var(--white);
            box-shadow: var(--shadow-sm);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
        }

        thead th {
            background: #f8f8f8;
            padding: 12px 16px;
            text-align: left;
            font-weight: 600;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--muted);
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        tbody td {
            padding: 12px 16px;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
        }

        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #fafafa; }

        /* ── Status badge ── */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            font-size: 0.76rem;
            font-weight: 600;
            border-radius: 999px;
            text-transform: capitalize;
            white-space: nowrap;
        }

        .badge-pending  { background: var(--status-pending-bg);  color: var(--status-pending-text); }
        .badge-approved { background: var(--status-approved-bg); color: var(--status-approved-text); }
        .badge-rejected { background: var(--status-rejected-bg); color: var(--status-rejected-text); }
        .badge-available { background: var(--status-approved-bg); color: var(--status-approved-text); }
        .badge-sold     { background: var(--status-sold-bg);     color: var(--status-sold-text); }

        /* ── Action buttons ── */
        .btn {
            padding: 6px 14px;
            border: none;
            font-size: 0.82rem;
            font-weight: 500;
            cursor: pointer;
            transition: opacity 0.2s;
            font-family: inherit;
        }

        .btn:disabled { opacity: 0.4; cursor: default; }
        .btn:not(:disabled):hover { opacity: 0.8; }

        .btn-approve { background: #065f46; color: #fff; }
        .btn-reject  { background: #991b1b; color: #fff; }
        .btn-delete  { background: #fee2e2; color: #991b1b; }
        .btn-add     { background: var(--black); color: var(--white); padding: 9px 20px; font-size: 0.88rem; }

        .btn-row { display: flex; gap: 0.5rem; flex-wrap: wrap; }

        /* ── Car thumb ── */
        .car-thumb {
            width: 60px;
            height: 42px;
            object-fit: cover;
            background: #f0f0f0;
        }

        /* ── Modal ── */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.55);
            z-index: 500;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal-overlay.active { display: flex; }

        .modal-box {
            background: var(--white);
            width: 100%;
            max-width: 640px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            background: var(--white);
            z-index: 1;
        }

        .modal-title { font-size: 1.1rem; font-weight: 500; }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--muted);
            line-height: 1;
            padding: 0 4px;
        }

        .modal-body { padding: 1.5rem; }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group { display: flex; flex-direction: column; gap: 0.35rem; }
        .form-group.full { grid-column: 1 / -1; }

        .form-group label {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 9px 12px;
            border: 1px solid var(--border);
            font-size: 0.9rem;
            font-family: inherit;
            color: var(--text);
            background: var(--white);
            transition: border-color 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--black);
        }

        .form-group textarea { resize: vertical; min-height: 80px; }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            padding: 1.25rem 1.5rem;
            border-top: 1px solid var(--border);
        }

        .btn-cancel {
            background: var(--bg);
            color: var(--text);
            border: 1px solid var(--border);
            padding: 9px 20px;
            font-size: 0.88rem;
            font-family: inherit;
            cursor: pointer;
        }

        .btn-save {
            background: var(--black);
            color: var(--white);
            border: none;
            padding: 9px 20px;
            font-size: 0.88rem;
            font-family: inherit;
            font-weight: 500;
            cursor: pointer;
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
        .toast.error { background: #991b1b; }

        /* ── Empty state ── */
        .empty-row td {
            text-align: center;
            padding: 3rem;
            color: var(--muted);
        }

        /* ── Loading ── */
        .loading-row td {
            text-align: center;
            padding: 2rem;
            color: var(--muted);
        }

        /* ── Responsive ── */
        @media (max-width: 768px) {
            .page { padding: 1rem; }
            .tabs-bar { padding: 0 1rem; overflow-x: auto; }
            .form-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .header { padding: 0 1rem; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
            .header-right span { display: none; }
        }
    </style>
</head>
<body>

<!-- Header -->
<header class="header">
    <div class="header-logo">🏎️ CarDealMax</div>
    <div class="header-right">
        <span>Welcome, <?= htmlspecialchars($adminName) ?></span>
        <button class="btn-logout" onclick="confirmLogout()">Logout</button>
    </div>
</header>

<!-- Tab Navigation -->
<nav class="tabs-bar">
    <button class="tab-btn active" onclick="switchTab('dashboard', this)">Dashboard</button>
    <button class="tab-btn" onclick="switchTab('transactions', this)">Transactions</button>
    <button class="tab-btn" onclick="switchTab('cars', this)">Car Inventory</button>
</nav>

<div class="page">

    <!-- ── Dashboard Tab ── -->
    <div class="tab-panel active" id="tab-dashboard">
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card"><div class="stat-value">—</div><div class="stat-label">Total Cars</div></div>
            <div class="stat-card"><div class="stat-value">—</div><div class="stat-label">Available</div></div>
            <div class="stat-card"><div class="stat-value">—</div><div class="stat-label">Pending Orders</div></div>
            <div class="stat-card"><div class="stat-value">—</div><div class="stat-label">Approved Sales</div></div>
            <div class="stat-card"><div class="stat-value">—</div><div class="stat-label">Total Revenue</div></div>
        </div>

        <div class="section-head">
            <h2 class="section-title">Recent Transactions</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Client</th>
                        <th>Car</th>
                        <th>Price</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="recentOrdersTbody">
                    <tr class="loading-row"><td colspan="6">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── Transactions Tab ── -->
    <div class="tab-panel" id="tab-transactions">
        <div class="section-head">
            <h2 class="section-title">All Transactions</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Client</th>
                        <th>Car</th>
                        <th>Price</th>
                        <th>Contact</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="ordersTbody">
                    <tr class="loading-row"><td colspan="8">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── Cars Tab ── -->
    <div class="tab-panel" id="tab-cars">
        <div class="section-head">
            <h2 class="section-title">Car Inventory</h2>
            <button class="btn btn-add" onclick="openAddCarModal()">+ Add New Car</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Brand</th>
                        <th>Year</th>
                        <th>Price</th>
                        <th>Transmission</th>
                        <th>Fuel</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="carsTbody">
                    <tr class="loading-row"><td colspan="9">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /page -->

<!-- ── Add Car Modal ── -->
<div class="modal-overlay" id="addCarModal">
    <div class="modal-box">
        <div class="modal-header">
            <span class="modal-title">Add New Car</span>
            <button class="modal-close" onclick="closeAddCarModal()">×</button>
        </div>
        <div class="modal-body">
            <form id="addCarForm" class="form-grid">
                <div class="form-group">
                    <label>Car Name *</label>
                    <input type="text" name="name" placeholder="e.g. 911 Carrera" required>
                </div>
                <div class="form-group">
                    <label>Brand *</label>
                    <input type="text" name="brand" placeholder="e.g. Porsche" required>
                </div>
                <div class="form-group">
                    <label>Year</label>
                    <input type="number" name="year" value="<?= date('Y') ?>" min="1990" max="2030">
                </div>
                <div class="form-group">
                    <label>Price (USD) *</label>
                    <input type="number" name="price" min="0" placeholder="e.g. 120000" required>
                </div>
                <div class="form-group">
                    <label>Color</label>
                    <input type="text" name="color" placeholder="e.g. Midnight Black">
                </div>
                <div class="form-group">
                    <label>Mileage (km)</label>
                    <input type="number" name="mileage" value="0" min="0">
                </div>
                <div class="form-group">
                    <label>Transmission</label>
                    <select name="transmission">
                        <option value="Automatic">Automatic</option>
                        <option value="Manual">Manual</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fuel Type</label>
                    <select name="fuel_type">
                        <option value="Petrol">Petrol</option>
                        <option value="Hybrid">Hybrid</option>
                        <option value="Electric">Electric</option>
                        <option value="Diesel">Diesel</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Engine</label>
                    <input type="text" name="engine" placeholder="e.g. 3.0L Twin-Turbo">
                </div>
                <div class="form-group">
                    <label>Horsepower (hp)</label>
                    <input type="number" name="horsepower" min="0" placeholder="e.g. 379">
                </div>
                <div class="form-group">
                    <label>0–100 km/h</label>
                    <input type="text" name="acceleration" placeholder="e.g. 3.7s">
                </div>
                <div class="form-group">
                    <label>Top Speed</label>
                    <input type="text" name="top_speed" placeholder="e.g. 293 km/h">
                </div>
                <div class="form-group full">
                    <label>Image URL</label>
                    <input type="text" name="image" placeholder="https://... or leave blank for default">
                </div>
                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description" placeholder="Short description of the car..."></textarea>
                </div>
                <div class="form-group full">
                    <label>Features <span style="font-weight:400;text-transform:none;">(comma-separated)</span></label>
                    <input type="text" name="features" placeholder="e.g. Adaptive Suspension, Panoramic Sunroof, ...">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeAddCarModal()">Cancel</button>
            <button class="btn-save" id="saveCarBtn" onclick="submitAddCar()">Add Car</button>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

<script>
    // ── Helpers ──────────────────────────────────────────────────────────────

    function fmtMoney(n) {
        return '$' + Number(n).toLocaleString();
    }

    function fmtDate(str) {
        if (!str) return '—';
        return str.slice(0, 10);
    }

    function badgeHtml(status) {
        const map = { pending: 'pending', approved: 'approved', rejected: 'rejected', available: 'available', sold: 'sold' };
        const cls = map[status] || 'pending';
        return `<span class="badge badge-${cls}">${status}</span>`;
    }

    function showToast(msg, error = false) {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = 'toast show' + (error ? ' error' : '');
        clearTimeout(t._tid);
        t._tid = setTimeout(() => { t.className = 'toast'; }, 3500);
    }

    // ── Tab switching ─────────────────────────────────────────────────────────

    function switchTab(name, btn) {
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('tab-' + name).classList.add('active');
        btn.classList.add('active');

        if (name === 'dashboard')    loadStats(), loadRecentOrders();
        if (name === 'transactions') loadOrders();
        if (name === 'cars')         loadCars();
    }

    // ── Dashboard ─────────────────────────────────────────────────────────────

    async function loadStats() {
        const res   = await fetch('admin_dashboard.php?action=get_stats');
        const data  = await res.json();
        const cards = document.querySelectorAll('#statsGrid .stat-card .stat-value');
        cards[0].textContent = data.total_cars;
        cards[1].textContent = data.available_cars;
        cards[2].textContent = data.pending_orders;
        cards[3].textContent = data.approved_orders;
        cards[4].textContent = fmtMoney(data.total_revenue);
    }

    async function loadRecentOrders() {
        const tbody = document.getElementById('recentOrdersTbody');
        const res   = await fetch('admin_dashboard.php?action=get_orders');
        const orders = await res.json();
        const recent = orders.slice(-10).reverse();

        if (!recent.length) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="6">No transactions yet.</td></tr>';
            return;
        }

        tbody.innerHTML = recent.map(o => `
            <tr>
                <td>${o.id}</td>
                <td>${esc(o.client_name || o.user?.name || '—')}</td>
                <td>${esc(o.car?.name ? o.car.brand + ' ' + o.car.name : '—')}</td>
                <td>${fmtMoney(o.price)}</td>
                <td>${fmtDate(o.created_at)}</td>
                <td>${badgeHtml(o.status)}</td>
            </tr>
        `).join('');
    }

    // ── Transactions ──────────────────────────────────────────────────────────

    async function loadOrders() {
        const tbody = document.getElementById('ordersTbody');
        tbody.innerHTML = '<tr class="loading-row"><td colspan="8">Loading...</td></tr>';
        const res    = await fetch('admin_dashboard.php?action=get_orders');
        const orders = await res.json();
        const sorted = orders.slice().reverse();

        if (!sorted.length) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="8">No transactions found.</td></tr>';
            return;
        }

        tbody.innerHTML = sorted.map(o => {
            const isPending = o.status === 'pending';
            const phone   = o.details?.phone   || '—';
            const address = o.details?.address || '—';
            return `
            <tr>
                <td>${o.id}</td>
                <td>
                    <strong>${esc(o.client_name || o.user?.name || '—')}</strong><br>
                    <small style="color:var(--muted)">${esc(o.user?.email || '')}</small>
                </td>
                <td>${esc(o.car?.name ? o.car.brand + ' ' + o.car.name : '—')}</td>
                <td>${fmtMoney(o.price)}</td>
                <td>
                    <small>📞 ${esc(phone)}</small><br>
                    <small>📍 ${esc(address)}</small>
                </td>
                <td>${fmtDate(o.created_at)}</td>
                <td>${badgeHtml(o.status)}</td>
                <td>
                    <div class="btn-row">
                        <button class="btn btn-approve" ${isPending ? '' : 'disabled'}
                            onclick="updateOrder(${o.id}, 'approved', this)">Approve</button>
                        <button class="btn btn-reject" ${isPending ? '' : 'disabled'}
                            onclick="updateOrder(${o.id}, 'rejected', this)">Reject</button>
                    </div>
                </td>
            </tr>`;
        }).join('');
    }

    async function updateOrder(orderId, status, btn) {
        const row = btn.closest('tr');
        const btns = row.querySelectorAll('.btn');
        btns.forEach(b => b.disabled = true);

        const fd = new FormData();
        fd.append('action', 'update_order_status');
        fd.append('order_id', orderId);
        fd.append('status', status);

        const res  = await fetch('admin_dashboard.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            showToast('Order ' + status + ' successfully.');
            loadOrders();
            loadStats();
        } else {
            showToast('Error updating order.', true);
            btns.forEach(b => b.disabled = false);
        }
    }

    // ── Cars ─────────────────────────────────────────────────────────────────

    async function loadCars() {
        const tbody = document.getElementById('carsTbody');
        tbody.innerHTML = '<tr class="loading-row"><td colspan="9">Loading...</td></tr>';
        const res  = await fetch('admin_dashboard.php?action=get_cars');
        const cars = await res.json();

        if (!cars.length) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="9">No cars in inventory.</td></tr>';
            return;
        }

        tbody.innerHTML = cars.map(car => `
            <tr>
                <td><img class="car-thumb" src="${esc(car.image || '')}" alt="${esc(car.name)}"
                     onerror="this.style.background='#e0e0e0';this.src=''"></td>
                <td><strong>${esc(car.name)}</strong></td>
                <td>${esc(car.brand)}</td>
                <td>${car.year}</td>
                <td>${fmtMoney(car.price)}</td>
                <td>${esc(car.transmission)}</td>
                <td>${esc(car.fuel_type)}</td>
                <td>${badgeHtml(car.status)}</td>
                <td>
                    <button class="btn btn-delete" onclick="deleteCar(${car.id}, this)">Delete</button>
                </td>
            </tr>
        `).join('');
    }

    async function deleteCar(carId, btn) {
        if (!confirm('Delete this car? This cannot be undone.')) return;
        btn.disabled = true;

        const fd = new FormData();
        fd.append('action', 'delete_car');
        fd.append('car_id', carId);

        const res  = await fetch('admin_dashboard.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            showToast('Car deleted successfully.');
            loadCars();
        } else {
            showToast('Error deleting car.', true);
            btn.disabled = false;
        }
    }

    // ── Add Car Modal ─────────────────────────────────────────────────────────

    function openAddCarModal() {
        document.getElementById('addCarForm').reset();
        document.getElementById('addCarModal').classList.add('active');
    }

    function closeAddCarModal() {
        document.getElementById('addCarModal').classList.remove('active');
    }

    async function submitAddCar() {
        const form = document.getElementById('addCarForm');
        if (!form.checkValidity()) { form.reportValidity(); return; }

        const btn = document.getElementById('saveCarBtn');
        btn.disabled = true;
        btn.textContent = 'Saving...';

        const fd = new FormData(form);
        fd.append('action', 'add_car');

        const res  = await fetch('admin_dashboard.php', { method: 'POST', body: fd });
        const data = await res.json();

        btn.disabled = false;
        btn.textContent = 'Add Car';

        if (data.success) {
            showToast('Car added successfully!');
            closeAddCarModal();
            loadCars();
            loadStats();
        } else {
            showToast(data.error || 'Error adding car.', true);
        }
    }

    // ── Utils ─────────────────────────────────────────────────────────────────

    function esc(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function confirmLogout() {
        if (confirm('Are you sure you want to logout?')) location.href = 'logout.php';
    }

    // Close modals on overlay click
    document.getElementById('addCarModal').addEventListener('click', e => {
        if (e.target === document.getElementById('addCarModal')) closeAddCarModal();
    });

    // ── Init ─────────────────────────────────────────────────────────────────
    loadStats();
    loadRecentOrders();
</script>
</body>
</html>
