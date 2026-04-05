<?php
require_once 'auth_session.php';
eco_start_session('user');
include 'db.php';

$conn->query("
    CREATE TABLE IF NOT EXISTS junk_shops (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        address VARCHAR(255) NOT NULL,
        phone VARCHAR(80) NOT NULL,
        hours VARCHAR(120) NOT NULL,
        status VARCHAR(80) NOT NULL DEFAULT 'Open',
        lat DECIMAL(10,7) NOT NULL,
        lng DECIMAL(10,7) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$conn->query("
    CREATE TABLE IF NOT EXISTS waste_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_name VARCHAR(255) NOT NULL,
        junk_shop_id INT DEFAULT NULL,
        junk_shop_name VARCHAR(255) NOT NULL,
        item_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        category VARCHAR(255) NOT NULL,
        price_per_kg DECIMAL(10,2) NOT NULL,
        quantity_kg DECIMAL(10,2) NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        status VARCHAR(80) NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: user-login.php");
    exit();
}

$allowed_pages = ['dashboard', 'waste-pricing', 'geolocation'];
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
if (!in_array($page, $allowed_pages, true)) {
    $page = 'dashboard';
}

$user_flash_success = isset($_SESSION['user_flash_success']) ? $_SESSION['user_flash_success'] : '';
unset($_SESSION['user_flash_success']);

// Fetch items to display to the user
$result = $conn->query("SELECT * FROM waste_items ORDER BY category ASC");

$items = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
}

$display_name = isset($_SESSION['fullname']) ? $_SESSION['fullname'] : 'Eco User';

$fallback_items = [
    ['item_name' => 'Plastic', 'category' => 'Plastic', 'price_per_kg' => 12.00],
    ['item_name' => 'Cardboard', 'category' => 'Paper', 'price_per_kg' => 4.50],
    ['item_name' => 'Metal', 'category' => 'Metal', 'price_per_kg' => 22.00],
    ['item_name' => 'Glass', 'category' => 'Glass', 'price_per_kg' => 3.00],
    ['item_name' => 'Copper', 'category' => 'Metal', 'price_per_kg' => 180.00],
    ['item_name' => 'Paper', 'category' => 'Paper', 'price_per_kg' => 2.50]
];

if (count($items) === 0) {
    $items = $fallback_items;
}

$price_palette = [
    ['accent_class' => 'mint', 'icon' => 'PL', 'trend' => 'rising', 'previous_factor' => 0.88],
    ['accent_class' => 'blue', 'icon' => 'CB', 'trend' => 'rising', 'previous_factor' => 0.93],
    ['accent_class' => 'gold', 'icon' => 'MT', 'trend' => 'rising', 'previous_factor' => 0.91],
    ['accent_class' => 'violet', 'icon' => 'GL', 'trend' => 'falling', 'previous_factor' => 1.04],
    ['accent_class' => 'orange', 'icon' => 'CP', 'trend' => 'rising', 'previous_factor' => 0.97],
    ['accent_class' => 'teal', 'icon' => 'PP', 'trend' => 'stable', 'previous_factor' => 1.00]
];

$pricing_cards = [];
foreach (array_slice($items, 0, 6) as $index => $item) {
    $current = (float) $item['price_per_kg'];
    $style = $price_palette[$index % count($price_palette)];
    $previous = round($current * $style['previous_factor'], 2);
    $delta = round($current - $previous, 2);

    if ($style['trend'] === 'stable') {
        $previous = $current;
        $delta = 0.00;
    }

    $pricing_cards[] = [
        'name' => $item['item_name'],
        'category' => $item['category'],
        'price' => $current,
        'previous' => $previous,
        'delta' => $delta,
        'trend' => $style['trend'],
        'accent_class' => $style['accent_class'],
        'icon' => $style['icon'],
        'updated_at' => 'Mar 16, 2026'
    ];
}

$price_values = array_map(static function ($item) {
    return (float) $item['price_per_kg'];
}, $items);

$pricing_summary = [
    'materials' => count($items),
    'highest' => count($price_values) ? max($price_values) : 0,
    'lowest' => count($price_values) ? min($price_values) : 0,
    'updated_label' => 'Today'
];

$nearby_shops = [];
$junk_shop_result = $conn->query("SELECT id, name, address, status, lat, lng FROM junk_shops ORDER BY id DESC");
if ($junk_shop_result) {
    while ($row = $junk_shop_result->fetch_assoc()) {
        $status_label = trim((string) $row['status']);
        $status_class = stripos($status_label, 'open') !== false ? 'open' : 'closing';

        $nearby_shops[] = [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'address' => $row['address'],
            'distance' => '',
            'status' => $status_label,
            'status_class' => $status_class,
            'lat' => (float) $row['lat'],
            'lng' => (float) $row['lng']
        ];
    }
}

if (count($nearby_shops) === 0) {
    $nearby_shops = [
        [
            'id' => 0,
            'name' => 'Green Recycle Hub',
            'address' => 'Buhangin, Davao City',
            'distance' => '0.8 km away',
            'status' => 'Open',
            'status_class' => 'open',
            'lat' => 7.0736,
            'lng' => 125.6113
        ],
        [
            'id' => 0,
            'name' => 'Metro Scrap Center',
            'address' => 'Matina, Davao City',
            'distance' => '1.5 km away',
            'status' => 'Closes 6PM',
            'status_class' => 'closing',
            'lat' => 7.0828,
            'lng' => 125.6226
        ],
        [
            'id' => 0,
            'name' => 'Davao Eco-Waste',
            'address' => 'Obrero, Davao City',
            'distance' => '2.3 km away',
            'status' => 'Open',
            'status_class' => 'open',
            'lat' => 7.0578,
            'lng' => 125.6021
        ]
    ];
}

if (isset($_POST['create_transaction'])) {
    $shop_id = isset($_POST['shop_id']) ? (int) $_POST['shop_id'] : 0;
    $waste_name = isset($_POST['waste_name']) ? trim($_POST['waste_name']) : '';
    $quantity_kg = 1;
    $selected_shop = null;
    $selected_item = null;

    foreach ($nearby_shops as $shop) {
        if ((int) ($shop['id'] ?? 0) === $shop_id) {
            $selected_shop = $shop;
            break;
        }
    }

    foreach ($items as $item) {
        if (strcasecmp((string) $item['item_name'], $waste_name) === 0) {
            $selected_item = $item;
            break;
        }
    }

    if ($selected_shop && $waste_name !== '' && $quantity_kg > 0) {
        $user_id = (int) $_SESSION['id'];
        $user_name = $conn->real_escape_string((string) $_SESSION['fullname']);
        $junk_shop_name = $conn->real_escape_string($selected_shop['name']);
        $item_id = $selected_item ? (int) $selected_item['id'] : 0;
        $item_name = $conn->real_escape_string($waste_name);
        $category = $conn->real_escape_string($selected_item ? $selected_item['category'] : 'Custom');
        $price_per_kg = $selected_item ? (float) $selected_item['price_per_kg'] : 0;
        $total_amount = round($price_per_kg * $quantity_kg, 2);

        $conn->query("
            INSERT INTO waste_transactions (
                user_id, user_name, junk_shop_id, junk_shop_name,
                item_id, item_name, category, price_per_kg,
                quantity_kg, total_amount, status
            ) VALUES (
                $user_id,
                '$user_name',
                $shop_id,
                '$junk_shop_name',
                $item_id,
                '$item_name',
                '$category',
                $price_per_kg,
                $quantity_kg,
                $total_amount,
                'Pending'
            )
        ");

        $_SESSION['user_flash_success'] = 'Transaction created for ' . $selected_shop['name'] . '.';
    }

    header("Location: user.php?page=geolocation");
    exit();
}

$selected_shop_id = isset($nearby_shops[0]['id']) ? (int) $nearby_shops[0]['id'] : 0;
$selected_shop_name = isset($nearby_shops[0]['name']) ? $nearby_shops[0]['name'] : 'Choose a junkshop';

$dashboard_summary = [
    ['label' => 'Tracked Materials', 'value' => count($items), 'note' => 'Live recyclable categories'],
    ['label' => 'Nearby Shops', 'value' => count($nearby_shops), 'note' => 'Ready for drop-off'],
    ['label' => 'Best Rate', 'value' => '₱' . number_format((float) $pricing_summary['highest'], 2), 'note' => 'Top current buying price']
];

$page_meta = [
    'dashboard' => [
        'title' => 'Dashboard',
        'subtitle' => 'Quick overview of pricing, activity, and nearby junkshops.'
    ],
    'waste-pricing' => [
        'title' => 'Waste Pricing',
        'subtitle' => 'Current buying prices per kg for recyclable materials in Davao City.'
    ],
    'geolocation' => [
        'title' => 'Geolocation',
        'subtitle' => 'Browse nearby junkshops and choose the closest drop-off point.'
    ]
];

$page_title = $page_meta[$page]['title'];
$page_subtitle = $page_meta[$page]['subtitle'];

// Load the presentation layer
include 'user.html';
?>
