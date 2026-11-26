<?php
require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "admin") {
    header("Location: ../index.php");
    exit;
}

$sql = $db->query("SELECT status,COUNT(*) AS totale FROM tickets GROUP BY status");
$tickets = $sql->fetchAll(PDO::FETCH_KEY_PAIR);
$total_buildings = $db->query("SELECT COUNT(*) FROM buildings")->fetchColumn();



$tickets_pending = $tickets['pending'];
$tickets_in_progress = $tickets['in_progress'];
$tickets_completed = $tickets['completed'];
$tickets_rejected = $tickets['rejected'];
$tickets_working = $tickets['working'];
$tickets_rejected = $tickets['rejected'];



$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';



?>

<div class="dashboard-container">
    <div class="welcome-banner">
        <h2>أهلاً بك، <?= "أ / " . htmlspecialchars($_SESSION['user_name'] ?? 'المدير العام') ?></h2>
        <p>لوحة الإدارة المركزية للنظام والمباني والمستخدمين</p>
    </div>

    <!-- شريط الإحصائيات العامة للنظام -->
    <div class="stats-grid">
        <div class="stat-card stat-pending">
            <span class="stat-number"><?= $tickets_pending ?></span>
            <span class="stat-label">بلاغات قيد الانتظار</span>
        </div>

        <div class="stat-card stat-progress">
            <span class="stat-number"><?= ($tickets_in_progress + $tickets_working) ?></span>
            <span class="stat-label">بلاغات جاري تنفيذها</span>
        </div>

        <div class="stat-card stat-completed">
            <span class="stat-number"><?= $tickets_completed ?></span>
            <span class="stat-label">بلاغات مكتملة</span>
        </div>

        <div class="stat-card stat-completed">
            <span class="stat-number"><?= $tickets_rejected ?></span>
            <span class="stat-label">بلاغات مرفوضة</span>
        </div>

        <div class="stat-card">
            <span class="stat-number"><?= $total_buildings ?></span>
            <span class="stat-label">إجمالي المباني</span>
        </div>
    </div>

    <!-- بطاقات إدارة النظام (مطابقة لأسماء ملفاتك) -->
    <div class="cards-grid">
        <a href="buildings.php" class="dash-card">
            <div class="card-icon">🏢</div>
            <h3>إدارة المباني</h3>
            <p>إضافة مبانٍ جديدة وتعديل بيانات المباني الحالية</p>
        </a>

        <a href="users.php" class="dash-card">
            <div class="card-icon">👥</div>
            <h3>إدارة المستخدمين</h3>
            <p>إضافة وتعديل حسابات العملاء والفنيين والمشرفين وربط مبانيهم</p>
        </a>

        <a href="spare_parts.php" class="dash-card">
            <div class="card-icon">🧰</div>
            <h3>إدارة قطع الغيار</h3>
            <p>إضافة قطع الغيار وتحديث أسعارها والكميات المتاحة</p>
        </a>

        <a href="reports.php" class="dash-card">
            <div class="card-icon">📊</div>
            <h3>التقارير والإحصائيات</h3>
            <p>متابعة تكاليف الصيانة وتقييمات الفنيين وحالة البلاغات</p>
        </a>

        <a href="../assign_ticket.php" class="dash-card">
            <div class="card-icon">📋</div>
            <h3>إدارة وتوجيه البلاغات</h3>
            <p>مراجعة البلاغات الواردة وتعيين الفنيين أو رفض البلاغات</p>
        </a>

        <a href="../edit_profile.php" class="dash-card">
            <div class="card-icon">⚙️</div>
            <h3>إعدادات الحساب</h3>
            <p>تعديل البيانات الشخصية وكلمة المرور</p>
        </a>
    </div>
</div>


<?php

include '../assets/includes/footer.php';
