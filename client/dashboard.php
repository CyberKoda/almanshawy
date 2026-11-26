<?php
require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "client") {
    header("Location: ../index.php");
    exit;
}



$link_css = "client.css";
$hide_nav = true;
include '../assets/includes/header.php';



?>


<div class="dashboard-container">
    <div class="welcome-banner">
        <h2>أهلاً بك، <?= "أ/" . htmlspecialchars($_SESSION['user_name']) ?></h2>
        <p>اختر الخدمة التي تريدها من القائمة أدناه</p>
    </div>

    <div class="cards-grid">
        <a href="new_ticket.php" class="dash-card">
            <div class="card-icon">🛠️</div>
            <h3>بلاغ صيانة جديد</h3>
            <p>إرسال طلب صيانة أو الإبلاغ عن عطل جديد</p>
        </a>

        <a href="rate_ticket.php" class="dash-card">
            <div class="card-icon">⭐</div>
            <h3>سجل وتقييم البلاغات</h3>
            <p>متابعة حالة بلاغاتك السابقة وتقييم الفني</p>
        </a>

        <a href="../edit_profile.php" class="dash-card">
            <div class="card-icon">🔒</div>
            <h3>إعدادات الحساب</h3>
            <p>تعديل كلمة المرور الخاصة بحسابك</p>
        </a>
    </div>
</div>






<?php
include '../assets/includes/footer.php';
