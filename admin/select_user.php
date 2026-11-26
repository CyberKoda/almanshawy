<?php
require_once '../assets/includes/condb.php';
if (!isset($_SESSION['user_id']) || $_SESSION["role"] !=  "admin") {
    header("Location: ../index.php");
    exit;
}


if (isset($_GET['phone']) && !empty(trim($_GET['phone']))) {
    $phone = trim($_GET['phone']);

    $q = $db->prepare("SELECT * FROM users WHERE user_number = ?");
    $q->execute([$phone]);
    $users =   $q->fetchAll(PDO::FETCH_ASSOC);

    if (empty($users)) {
        $msg = "⚠️ لا يوجد مستخدم مسجل برقم الهاتف: " . htmlspecialchars($phone);
    }
} else {
    $q = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
    $q->execute();
    $users =  $q->fetchAll(PDO::FETCH_ASSOC);
}



$link_css = "admin.css";
$hide_nav = true;
include '../assets/includes/header.php';



?>



<div class="search-users-container">
    <!-- الهيدر وزر الرجوع -->
    <div class="search-page-header">
        <h2>🔍 البحث عن مستخدم للتعديل</h2>
        <a href="users.php" class="btn-back-gold">رجوع ←</a>
    </div>

    <!-- صندوق البحث في المنتصف -->
    <div class="search-box-wrapper">
        <form action="" method="GET" class="search-form">
            <input type="tel" value="<?= htmlspecialchars($_GET['phone'] ?? '') ?>" name="phone" class="search-input" placeholder="ابحث برقم هاتف المستخدم (مثال: 010xxxxxxxx)..." autocomplete="off" required pattern=".*\S+.*">
            <button type="submit" class="btn-search">بحث</button>
        </form>
    </div>

    <!-- قائمة المستخدمين -->
    <div class="users-list">
        <?php
        if (!isset($msg)):
            foreach ($users as $user):
                $role_ar = match ($user['role'] ?? '') {
                    'client'     => 'ساكن',
                    'supervisor' => 'مشرف',
                    'technician' => 'فني صيانة',
                    'admin'      => 'مدير عام',
                    default      => 'غير محدد',
                };

        ?>
                <div class="user-row-card">
                    <div class="user-info-side">
                        <img src="../uploads/users_img/<?= $user['user_img'] ?>" alt="صورة المستخدم" class="user-avatar">
                        <div class="user-details">
                            <h4 class="user-name"><?= $user['user_name'] ?></h4>
                            <span class="user-phone">📱 <?= $user['user_number'] ?></span>
                        </div>
                    </div>

                    <div class="user-action-side">
                        <span class="role-badge"><?= $role_ar ?? "" ?></span>
                        <a href="../edit_profile.php?id=<?= $user['user_id'] ?>&mode=manage" class="btn-edit-user">✏️ تعديل</a>
                    </div>
                </div>

            <?php

            endforeach;

        else:
            ?>
            <p style="text-align: center; color: #991b1b; background-color: #fee2e2; padding: 12px; border-radius: 8px; font-weight: 600;">
                <?= $msg ?>
            </p>
        <?php



        endif;
        ?>

    </div>
</div>



<?php

include '../assets/includes/footer.php';
