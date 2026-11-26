<?php
require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "admin") {
    header("Location: ../index.php");
    exit;
}

$counts = $db->query("SELECT role,COUNT(*) as total FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);



$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';



?>

<div class="dashboard-container">
    <div class="records-header">
        <h2>إدارة المستخدمين</h2>
        <a href="dashboard.php" class="btn-back">رجوع للوحة التحكم</a>
    </div>

    <!-- 1. شريط الإحصائيات (4 كروت للأدوار) -->
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-number"><?= $counts['client'] ?? 0 ?></span>
            <span class="stat-label">إجمالي العملاء</span>
        </div>

        <div class="stat-card stat-progress">
            <span class="stat-number"><?= $counts['technician'] ?? 0 ?></span>
            <span class="stat-label">إجمالي الفنيين</span>
        </div>

        <div class="stat-card stat-pending">
            <span class="stat-number"><?= $counts['supervisor'] ?? 0 ?></span>
            <span class="stat-label">إجمالي المشرفين</span>
        </div>

        <div class="stat-card stat-completed">
            <span class="stat-number"><?= $counts['admin'] ?? 0 ?></span>
            <span class="stat-label">إجمالي المديرين</span>
        </div>
    </div>

    <!-- 2. كرتا الإجراءات (إضافة وتعديل) -->
    <div class="cards-grid">
        <a href="add_user.php" class="dash-card">
            <div class="card-icon">➕</div>
            <h3>إضافة مستخدم جديد</h3>
            <p>إنشاء حساب جديد لعميل أو فني أو مشرف وربطه بالمباني</p>
        </a>

        <a href="select_user.php" class="dash-card">
            <div class="card-icon">🔍</div>
            <h3>تعديل بيانات مستخدم</h3>
            <p>البحث عن مستخدم برقم هاتفه وتعديل بياناته أو صلاحياته</p>
        </a>
    </div>
</div>


<?php

include '../assets/includes/footer.php';
