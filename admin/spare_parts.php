<?php
require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "admin") {
    header("Location: ../index.php");
    exit;
}



$sql = $db->query("SELECT 
COUNT(DISTINCT specialty) AS totale_specialty , SUM(unit_price) AS totale_price,
 SUM(stock_quantity) AS totale_quantity , SUM(stock_quantity <= 5) AS totale_low 
  FROM spare_parts
   WHERE is_active = 1 ");
$spare_parts = $sql->fetch(PDO::FETCH_ASSOC);

// totale_specialty
// totale_price
// totale_quantity
// totale_low



$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';

?>



<div class="admin-section-container">
    <!-- الهيدر وزر الرجوع -->
    <div class="section-header">
        <h2>🧰 إدارة قطع الغيار والمخزون</h2>
        <a href="dashboard.php" class="btn-back-gold">رجوع للوحة التحكم</a>
    </div>

    <!-- 1. صف الإحصائيات (4 بطاقات) -->
    <div class="stats-grid">
        <div class="stat-card card-navy">
            <span class="stat-number"><?= $spare_parts['totale_specialty'] ?></span>
            <span class="stat-label">إجمالي أنواع القطع</span>
        </div>

        <div class="stat-card card-blue">
            <span class="stat-number"><?= $spare_parts['totale_quantity'] ?></span>
            <span class="stat-label">إجمالي الكميات بالمخزن</span>
        </div>

        <div class="stat-card card-green">
            <span class="stat-number"><?= $spare_parts['totale_price'] ?> <small>ج.م</small></span>
            <span class="stat-label">إجمالي قيمة المخزون</span>
        </div>

        <div class="stat-card card-warning">
            <span class="stat-number"><?= $spare_parts['totale_low'] ?></span>
            <span class="stat-label">قطع أوشكت على النفاد</span>
        </div>
    </div>

    <!-- 2. صف بطاقات الإجراءات (إضافة وتعديل) -->
    <div class="actions-grid">
        <a href="add_part.php" class="action-card-box">
            <div class="action-icon">➕</div>
            <h3>إضافة قطعة غيار جديدة</h3>
            <p>تسجيل صنف جديد في المخزن وتحديد وحدة القياس والسعر والكمية</p>
        </a>

        <a href="manage_parts.php" class="action-card-box">
            <div class="action-icon">✏️</div>
            <h3>تعديل وتوريد قطع الغيار</h3>
            <p>البحث عن قطعة لتحديث سعرها أو تزويد الكمية المتاحة بالمخزن</p>
        </a>
    </div>
</div>


<?php

include '../assets/includes/footer.php';
