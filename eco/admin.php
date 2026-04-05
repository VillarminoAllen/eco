<?php
// 1. SECURE THE GATE - Start secure session to check login state
require_once 'auth_session.php';
eco_start_session('admin');

// Kick out users who aren't logged in as Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin-login.php");
    exit();
}

include 'db.php';

$conn->query("
    CREATE TABLE IF NOT EXISTS archived_waste_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        original_item_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        category VARCHAR(255) NOT NULL,
        price_per_kg DECIMAL(10,2) NOT NULL,
        archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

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

$image_column_check = $conn->query("SHOW COLUMNS FROM waste_items LIKE 'image'");
$has_image_column = $image_column_check && $image_column_check->num_rows > 0;

$allowed_pages = [
    'overview',
    'users',
    'listing-exchange',
    'archive',
    'transactions',
    'market-rates',
    'junk-shops',
    'collection-centers'
];

$page = isset($_GET['page']) ? $_GET['page'] : 'overview';
if (!in_array($page, $allowed_pages, true)) {
    $page = 'overview';
}

$page_titles = [
    'overview' => 'Overview',
    'users' => 'Users',
    'listing-exchange' => 'Listing & Exchange',
    'archive' => 'Archive',
    'transactions' => 'Transactions',
    'market-rates' => 'Market Rates & Pricing',
    'junk-shops' => 'Junk Shops',
    'collection-centers' => 'Collection Centers'
];

$page_title = $page_titles[$page];

// 2. CREATE ITEM
if (isset($_POST['add_item'])) {
    $item_name = $_POST['item_name'];
    $category = $_POST['category'];
    $price = $_POST['price_per_kg'];

    $sql = "INSERT INTO waste_items (item_name, category, price_per_kg) VALUES ('$item_name', '$category', '$price')";
    
    $conn->query($sql);
    $_SESSION['admin_flash_success'] = 'Product added successfully.';
    header("Location: admin.php?page=listing-exchange");
    exit();
}

// 3. DELETE ITEM
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    if ($id > 0) {
        $conn->query("DELETE FROM waste_items WHERE id=$id LIMIT 1");
    }

    header("Location: admin.php?page=listing-exchange");
    exit();
}

// 3A. ARCHIVE ITEM
if (isset($_GET['archive'])) {
    $id = (int) $_GET['archive'];

    if ($id > 0) {
        $item_result = $conn->query("SELECT id, item_name, category, price_per_kg FROM waste_items WHERE id=$id LIMIT 1");

        if ($item_result && $item_result->num_rows > 0) {
            $item = $item_result->fetch_assoc();
            $original_item_id = (int) $item['id'];
            $item_name = $conn->real_escape_string($item['item_name']);
            $category = $conn->real_escape_string($item['category']);
            $price = (float) $item['price_per_kg'];

            $conn->query("
                INSERT INTO archived_waste_items (original_item_id, item_name, category, price_per_kg)
                VALUES ($original_item_id, '$item_name', '$category', $price)
            ");

            if ($conn->affected_rows > 0) {
                $conn->query("DELETE FROM waste_items WHERE id=$id LIMIT 1");
            }
        }
    }

    header("Location: admin.php?page=archive");
    exit();
}

// 3B. REDEPLOY ARCHIVED ITEM
if (isset($_GET['redeploy'])) {
    $archive_id = (int) $_GET['redeploy'];

    if ($archive_id > 0) {
        $archive_item_result = $conn->query("SELECT id, item_name, category, price_per_kg FROM archived_waste_items WHERE id=$archive_id LIMIT 1");

        if ($archive_item_result && $archive_item_result->num_rows > 0) {
            $archive_item = $archive_item_result->fetch_assoc();
            $item_name = $conn->real_escape_string($archive_item['item_name']);
            $category = $conn->real_escape_string($archive_item['category']);
            $price = (float) $archive_item['price_per_kg'];

            $conn->query("
                INSERT INTO waste_items (item_name, category, price_per_kg)
                VALUES ('$item_name', '$category', $price)
            ");

            if ($conn->affected_rows > 0) {
                $conn->query("DELETE FROM archived_waste_items WHERE id=$archive_id LIMIT 1");
                $_SESSION['admin_flash_success'] = 'Product redeployed successfully.';
            }
        }
    }

    header("Location: admin.php?page=listing-exchange");
    exit();
}

// 4. UPDATE ITEM
if (isset($_POST['update_item'])) {
    $id = (int) $_POST['id'];
    $item_name = $_POST['item_name'];
    $category = $_POST['category'];
    $price = $_POST['price_per_kg'];

    $sql = "UPDATE waste_items SET item_name='$item_name', category='$category', price_per_kg='$price' WHERE id=$id";

    $conn->query($sql);
    header("Location: admin.php?page=listing-exchange");
    exit();
}

if (isset($_POST['add_junk_shop'])) {
    $name = $conn->real_escape_string(trim($_POST['shop_name']));
    $address = $conn->real_escape_string(trim($_POST['shop_address']));
    $phone = $conn->real_escape_string(trim($_POST['shop_phone']));
    $hours = $conn->real_escape_string(trim($_POST['shop_hours']));
    $status = $conn->real_escape_string(trim($_POST['shop_status']));
    $lat = (float) $_POST['shop_lat'];
    $lng = (float) $_POST['shop_lng'];

    if ($name !== '' && $address !== '' && $phone !== '' && $hours !== '' && $status !== '') {
        $conn->query("
            INSERT INTO junk_shops (name, address, phone, hours, status, lat, lng)
            VALUES ('$name', '$address', '$phone', '$hours', '$status', $lat, $lng)
        ");
        $_SESSION['admin_flash_success'] = 'Junk shop added successfully.';
    }

    header("Location: admin.php?page=junk-shops");
    exit();
}

if (isset($_GET['delete_shop'])) {
    $shop_id = (int) $_GET['delete_shop'];

    if ($shop_id > 0) {
        $conn->query("DELETE FROM junk_shops WHERE id=$shop_id LIMIT 1");
        $_SESSION['admin_flash_success'] = 'Junk shop removed successfully.';
    }

    header("Location: admin.php?page=junk-shops");
    exit();
}

if (isset($_GET['approve_transaction'])) {
    $transaction_id = (int) $_GET['approve_transaction'];

    if ($transaction_id > 0) {
        $conn->query("UPDATE waste_transactions SET status='Accepted' WHERE id=$transaction_id LIMIT 1");
        $_SESSION['admin_flash_success'] = 'Transaction accepted successfully.';
    }

    header("Location: admin.php?page=transactions");
    exit();
}

if (isset($_GET['reject_transaction'])) {
    $transaction_id = (int) $_GET['reject_transaction'];

    if ($transaction_id > 0) {
        $conn->query("UPDATE waste_transactions SET status='Rejected' WHERE id=$transaction_id LIMIT 1");
        $_SESSION['admin_flash_success'] = 'Transaction rejected successfully.';
    }

    header("Location: admin.php?page=transactions");
    exit();
}

// 5. FETCH DATA FOR EDITING (Check if we are in EDIT state)
$edit_state = false;
$id = 0; $item_name = ''; $category = ''; $price = '';

if (isset($_GET['edit'])) {
    $edit_state = true;
    $id = (int) $_GET['edit'];
    $res = $conn->query("SELECT * FROM waste_items WHERE id=$id");
    if ($res && $res->num_rows > 0) {
        $n = $res->fetch_array();
        $item_name = $n['item_name'];
        $category = $n['category'];
        $price = $n['price_per_kg'];
    } else {
        $edit_state = false;
    }
}

// 6. FETCH LIVE STATS FOR THE NEW DASHBOARD CARDS
// Fetch total users registered in the 'users' table
$user_res = $conn->query("SELECT COUNT(*) AS total FROM users");
$user_count = $user_res->fetch_assoc()['total'];

// Fetch total active listings registered in the 'waste_items' table
$listing_res = $conn->query("SELECT COUNT(*) AS total FROM waste_items");
$listing_count = $listing_res->fetch_assoc()['total'];

// Pending requests now come from saved user transactions
$pending_res = $conn->query("SELECT COUNT(*) AS total FROM waste_transactions WHERE status='Pending'");
$pending_requests = $pending_res ? (int) $pending_res->fetch_assoc()['total'] : 0;
$transaction_total_res = $conn->query("SELECT COUNT(*) AS total FROM waste_transactions");
$transaction_total = $transaction_total_res ? (int) $transaction_total_res->fetch_assoc()['total'] : 0;
$approved_total_res = $conn->query("SELECT COUNT(*) AS total FROM waste_transactions WHERE status='Accepted'");
$approved_total = $approved_total_res ? (int) $approved_total_res->fetch_assoc()['total'] : 0;
$approval_rate = $transaction_total > 0 ? (int) round(($approved_total / $transaction_total) * 100) : 0;

// 7. FETCH ITEMS FOR THE TABLES & LISTS
// For the pricing card loop
$price_list = $conn->query("SELECT * FROM waste_items ORDER BY category ASC");
$items = [];
while ($row = $price_list->fetch_assoc()) {
    $items[] = $row;
}

// For the full inventory table (your original table)
$result = $conn->query("SELECT * FROM waste_items ORDER BY id DESC");
$admin_items = [];
while ($row = $result->fetch_assoc()) {
    $admin_items[] = $row;
}

$archive_result = $conn->query("SELECT * FROM archived_waste_items ORDER BY archived_at DESC, id DESC");
$archived_items = [];
if ($archive_result) {
    while ($row = $archive_result->fetch_assoc()) {
        $archived_items[] = $row;
    }
}

$users_result = $conn->query("SELECT id, fullname, email, role FROM users ORDER BY id ASC");
$users = [];
while ($row = $users_result->fetch_assoc()) {
    $users[] = $row;
}

$junk_shops = [];
$junk_shop_result = $conn->query("SELECT * FROM junk_shops ORDER BY id DESC");
if ($junk_shop_result) {
    while ($row = $junk_shop_result->fetch_assoc()) {
        $junk_shops[] = $row;
    }
}

$recent_transactions = [];
$transaction_result = $conn->query("SELECT * FROM waste_transactions ORDER BY created_at DESC, id DESC LIMIT 8");
if ($transaction_result) {
    while ($row = $transaction_result->fetch_assoc()) {
        $recent_transactions[] = $row;
    }
}

$collection_centers = [
    [
        'name' => 'City Material Recovery Facility',
        'area' => 'Talomo',
        'status' => 'Open',
        'schedule' => 'Mon-Sat',
        'lat' => 7.0494,
        'lng' => 125.5231
    ],
    [
        'name' => 'Barangay 76-A Drop-off Point',
        'area' => 'Bucana',
        'status' => 'Open',
        'schedule' => 'Tue-Sun',
        'lat' => 7.0648,
        'lng' => 125.6032
    ],
    [
        'name' => 'Bajada Community Eco-Center',
        'area' => 'Bajada',
        'status' => 'Limited',
        'schedule' => 'Wed-Sun',
        'lat' => 7.0861,
        'lng' => 125.6112
    ]
];

foreach ($junk_shops as $shop) {
    $collection_centers[] = [
        'name' => $shop['name'],
        'area' => $shop['address'],
        'status' => $shop['status'],
        'schedule' => $shop['hours'],
        'lat' => (float) $shop['lat'],
        'lng' => (float) $shop['lng']
    ];
}

$admin_name = isset($_SESSION['fullname']) ? $_SESSION['fullname'] : 'Admin';
$avatar_letter = strtoupper(substr($admin_name, 0, 1));
$archive_count = count($archived_items);
$admin_flash_success = isset($_SESSION['admin_flash_success']) ? $_SESSION['admin_flash_success'] : '';
unset($_SESSION['admin_flash_success']);

// 8. LOAD THE PRESENTATION LAYER
include 'admin.html';
?>
