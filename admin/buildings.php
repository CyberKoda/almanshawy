<?php
require_once '../assets/includes/condb.php';

if (!isset($_SESSION['user_id']) || $_SESSION["role"] !== "admin") {
    header("Location: ../index.php");
    exit;
}

// 1. استعلام إحصائيات المباني (إجمالي المباني + المباني النشطة + أنواع المباني)
$b_stmt = $db->query("SELECT 
    COUNT(*) AS total_buildings,
    COALESCE(SUM(is_active = 1), 0) AS active_buildings,
    COUNT(DISTINCT building_type) AS total_types
FROM buildings");
$b_stats = $b_stmt->fetch(PDO::FETCH_ASSOC);

// 2. استعلام إجمالي السكان (العملاء) المرتبطين بالمباني
$c_stmt = $db->query("SELECT COUNT(*) AS total_clients FROM users WHERE role = 'client' AND is_active = 1");
$clients_count = $c_stmt->fetch(PDO::FETCH_ASSOC)['total_clients'];

$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';
?>

<div class="admin-section-container">
    <!-- الهيدر وزر الرجوع -->
    <div class="section-header">
        <h2>🏢 إدارة المباني والمنشآت</h2>
        <a href="dashboard.php" class="btn-back-gold">رجوع للوحة التحكم</a>
    </div>

    <!-- 1. صف الإحصائيات (4 بطاقات) -->
    <div class="stats-grid">
        <div class="stat-card card-navy">
            <span class="stat-number"><?= $b_stats['total_buildings'] ?? 0 ?></span>
            <span class="stat-label">إجمالي المباني المسجلة</span>
        </div>

        <div class="stat-card card-green">
            <span class="stat-number"><?= $b_stats['active_buildings'] ?? 0 ?></span>
            <span class="stat-label">مباني نشطة بالخدمة</span>
        </div>

        <div class="stat-card card-blue">
            <span class="stat-number"><?= $b_stats['total_types'] ?? 0 ?></span>
            <span class="stat-label">أنواع المنشآت</span>
        </div>

        <div class="stat-card card-navy">
            <span class="stat-number"><?= $clients_count ?? 0 ?></span>
            <span class="stat-label">إجمالي السكان النشطين</span>
        </div>
    </div>

    <!-- 2. صف بطاقات الإجراءات (إضافة وتعديل) -->
    <div class="actions-grid">
        <a href="add_building.php" class="action-card-box">
            <div class="action-icon">🏗️</div>
            <h3>إضافة مبنى جديد</h3>
            <p>تسجيل مبنى أو برج أو منشأة جديدة وتحديد نوعها وعنوانها</p>
        </a>

        <a href="manage_buildings.php" class="action-card-box">
            <div class="action-icon">✏️</div>
            <h3>تعديل بيانات مبنى</h3>
            <p>تعديل اسم المبنى أو نوعه أو عنوانه أو إيقاف تفعيله</p>
        </a>
    </div>
</div>

<?php
include '../assets/includes/footer.php';
?>