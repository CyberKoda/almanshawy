<?php

require_once 'assets/includes/condb.php';

if ($_SERVER['REQUEST_METHOD'] === "POST") :
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $sql =  $db->prepare("SELECT * FROM users WHERE user_number = ? AND is_active = 1");
    $sql->execute([$phone]);
    $user =  $sql->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($password, $user['user_password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['user_name'] = $user['user_name'];
        $_SESSION['specialty'] = $user['specialty'];

        switch ($_SESSION['role']):
            case 'client':
                header("Location: client/dashboard.php");
                exit;
                break;
            case 'admin':
                header("Location: admin/dashboard.php");
                exit;
                break;
            case 'technician':
                header("Location: technician/dashboard.php");
                exit;
                break;
            case 'supervisor':
                header("Location: supervisor/dashboard.php");
                exit;
                break;
        endswitch;
    } else {
        $mass = "كلمه المرور او رقم الهاتف خطأ";
    }

endif;




$hide_nav = true;
include 'assets/includes/header.php';

?>
<div class="login-container">
    <form action="" method="POST" class="login-form">
        <h2>تسجيل الدخول</h2>
        <?php if (isset($mass)) {
        ?>
            <p style="color: red;" class="form-msg"><?= $mass; ?></p>

        <?php

        } ?>

        <div class="input-group">
            <label for="phone">رقم الهاتف</label>
            <input type="tel" id="phone" name="phone" placeholder="أدخل رقم الهاتف" required>
        </div>

        <div class="input-group">
            <label for="password">كلمة المرور</label>
            <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور" required>
        </div>

        <button type="submit" name="login_btn" class="btn-submit">تسجيل الدخول</button>
    </form>

</div>







<?php



include 'assets/includes/footer.php';
