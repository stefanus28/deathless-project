<?php
require_once 'auth.php';
require_login();
$current_user = get_current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warehouse Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>WMS</h2>
            </div>
            <ul class="sidebar-menu">
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="inventory.php">Inventory</a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="suppliers.php">Suppliers</a></li>
                <li><a href="reports.php">Reports</a></li>
                <?php if (is_admin()): ?>
                <li><a href="users.php">Users</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="main-content">
            <header class="main-header">
                <div class="header-content">
                    <h1><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></h1>
                    <div class="user-menu">
                        <span class="user-name"><?php echo htmlspecialchars($current_user['full_name']); ?></span>
                        <a href="profile.php" class="btn btn-link">Profile</a>
                        <a href="logout.php" class="btn btn-link">Logout</a>
                    </div>
                </div>
            </header>
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?> 