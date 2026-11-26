<?php require_once __DIR__ . '/path.php'; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المنشاوي لإدارة وتشغيل المنشآت</title>
    <link rel="stylesheet" href="<?= PATH ?>/assets/css/style.css">
    <?php
    if (isset($link_css)) {
    ?>
        <link rel="stylesheet" href="<?= PATH ?>/assets/css/<?= $link_css ?>">

    <?php
    }
    ?>
</head>

<body>

    <header class="main-header">
        <div class="logo">
            <img src="<?= PATH ?>/assets/img/logo.jpg" alt="المنشاوي">
        </div>

        <?php if (!isset($hide_nav)): ?>
            <nav class="nav-links">
                <a href="<?= PATH ?>/dashboard.php">الرئيسية</a>
                <a href="<?= PATH ?>/reports.php">البلاغات</a>
                <a href="<?= PATH ?>/daily_report.php">التقرير اليومي</a>
                <a href="<?= PATH ?>/annual_report.php">التقرير السنوي</a>
            </nav>


        <?php endif; ?>
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="user-actions">
                <a href="<?= PATH ?>/logout.php" class="btn-logout">تسجيل الخروج</a>
            </div>
        <?php endif; ?>

    </header>

    <main class="main-content">