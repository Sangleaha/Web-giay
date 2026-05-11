<?php
require_once 'config/database.php';

$error = '';
$success = '';
$step = isset($_GET['step']) ? $_GET['step'] : 'form';

// Xử lý đặt lại mật khẩu
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($password != $confirm_password) {
        $error = 'Mật khẩu xác nhận không khớp!';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự!';
    } else {
        $email = $_SESSION['reset_email'];
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password = '$hashed' WHERE email = '$email'");
        mysqli_query($conn, "DELETE FROM password_resets WHERE email = '$email'");
        unset($_SESSION['reset_email']);
        unset($_SESSION['reset_token']);
        $success = 'Đổi mật khẩu thành công! Vui lòng đăng nhập.';
        header("refresh:2;url=login.php");
    }
}

// Xác nhận OTP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_otp'])) {
    $otp = $_POST['otp'];
    $email = $_SESSION['reset_email'] ?? '';
    
    $check = mysqli_query($conn, "SELECT * FROM password_resets WHERE email = '$email' AND otp_code = '$otp' AND expires > NOW()");
    if (mysqli_num_rows($check) > 0) {
        $step = 'reset';
    } else {
        $error = 'Mã OTP không đúng hoặc đã hết hạn!';
    }
}

// Gửi OTP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_otp'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
    
    if (mysqli_num_rows($check) == 0) {
        $error = 'Email không tồn tại trong hệ thống!';
    } else {
        $_SESSION['reset_email'] = $email;
        $step = 'otp';
    }
}

$page_title = 'Quên mật khẩu - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .auth-container {
        min-height: 80vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
    }
    .auth-box {
        background: white;
        border-radius: 16px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        padding: 40px;
        max-width: 500px;
        width: 100%;
    }
    .form-group {
        margin-bottom: 20px;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
    }
    .form-group input {
        width: 100%;
        padding: 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
    }
    .btn-submit {
        width: 100%;
        padding: 12px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
    }
    .alert {
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    .alert-error {
        background: #fee2e2;
        color: #dc2626;
    }
    .alert-success {
        background: #dcfce7;
        color: #16a34a;
    }
</style>

<div class="auth-container">
    <div class="auth-box">
        <?php if($step == 'form'): ?>
            <h2>🔑 Quên mật khẩu</h2>
            <p>Nhập email đăng ký của bạn</p>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Email đăng ký</label>
                    <input type="email" name="email" required>
                </div>
                <button type="submit" name="send_otp" class="btn-submit">Gửi mã OTP</button>
            </form>
            <div style="text-align: center; margin-top: 20px;">
                <a href="login.php">← Quay lại đăng nhập</a>
            </div>
            
        <?php elseif($step == 'otp'): ?>
            <h2>🔐 Xác thực OTP</h2>
            <p>Mã OTP đã được gửi đến email của bạn</p>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Nhập mã OTP</label>
                    <input type="text" name="otp" required maxlength="6" placeholder="------" style="letter-spacing: 5px; font-size: 20px;">
                </div>
                <button type="submit" name="verify_otp" class="btn-submit">Xác nhận</button>
            </form>
            
        <?php else: ?>
            <h2>🔒 Đặt lại mật khẩu</h2>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Mật khẩu mới</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Xác nhận mật khẩu</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="reset_password" class="btn-submit">Đặt lại mật khẩu</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>