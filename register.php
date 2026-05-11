<?php
require_once 'config/database.php';

$error = '';
$success = '';
$step = 'form'; // form, otp

// Khởi tạo session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Xử lý đăng ký bước 2 (xác nhận OTP)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_otp'])) {
    $otp = trim($_POST['otp']);
    
    if (isset($_SESSION['register_otp']) && $_SESSION['register_otp']['otp'] == $otp) {
        $otp_data = $_SESSION['register_otp'];
        
        if (strtotime($otp_data['expires']) > time()) {
            // OTP hợp lệ, tạo tài khoản
            $fullname = mysqli_real_escape_string($conn, $_SESSION['register_data']['fullname']);
            $email = mysqli_real_escape_string($conn, $_SESSION['register_data']['email']);
            $phone = mysqli_real_escape_string($conn, $_SESSION['register_data']['phone']);
            $password = password_hash($_SESSION['register_data']['password'], PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO users (fullname, email, phone, password, is_verified) 
                    VALUES ('$fullname', '$email', '$phone', '$password', 1)";
            
            if (mysqli_query($conn, $sql)) {
                unset($_SESSION['register_otp']);
                unset($_SESSION['register_data']);
                $success = 'Đăng ký thành công! Vui lòng đăng nhập.';
                header("refresh:2;url=login.php");
            } else {
                $error = 'Có lỗi xảy ra: ' . mysqli_error($conn);
            }
        } else {
            $error = 'Mã OTP đã hết hạn! Vui lòng đăng ký lại.';
        }
    } else {
        $error = 'Mã OTP không đúng! Vui lòng kiểm tra lại.';
    }
}

// Xử lý đăng ký bước 1 (gửi OTP)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_otp'])) {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Kiểm tra dữ liệu
    if (empty($fullname) || empty($email) || empty($password)) {
        $error = 'Vui lòng điền đầy đủ thông tin!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ!';
    } elseif ($password != $confirm_password) {
        $error = 'Mật khẩu xác nhận không khớp!';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự!';
    } else {
        // Kiểm tra email đã tồn tại
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = 'Email đã được đăng ký!';
        } else {
            // Tạo OTP
            $otp = sprintf("%06d", rand(100000, 999999));
            $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));
            
            // Lưu dữ liệu vào session
            $_SESSION['register_data'] = [
                'fullname' => $fullname,
                'email' => $email,
                'phone' => $phone,
                'password' => $password
            ];
            $_SESSION['register_otp'] = [
                'email' => $email,
                'otp' => $otp,
                'expires' => $expires
            ];
            
            // Gửi OTP qua email (dùng mail() đơn giản)
            $subject = "Xác thực đăng ký - SHOE_STORE";
            $message = "
            <html>
            <head><meta charset='UTF-8'></head>
            <body style='font-family: Arial, sans-serif;'>
                <div style='max-width: 500px; margin: 0 auto; padding: 20px; background: #f5f5f5;'>
                    <h2 style='color: #2563eb;'>Xác thực đăng ký</h2>
                    <p>Xin chào <strong>$fullname</strong>,</p>
                    <p>Cảm ơn bạn đã đăng ký tài khoản tại <strong>SHOE_STORE</strong>.</p>
                    <p>Mã OTP xác thực của bạn là:</p>
                    <div style='font-size: 32px; font-weight: bold; color: #2563eb; padding: 20px; text-align: center; background: white; border-radius: 8px;'>
                        $otp
                    </div>
                    <p>Mã có hiệu lực trong vòng <strong>5 phút</strong>.</p>
                    <p>Nếu bạn không đăng ký, vui lòng bỏ qua email này.</p>
                    <hr>
                    <p style='font-size: 12px; color: #666;'>SHOE_STORE - Cửa hàng giày chính hãng</p>
                </div>
            </body>
            </html>
            ";
            
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= "From: SHOE_STORE <noreply@shoestore.com>" . "\r\n";
            
            // Demo: hiển thị OTP để test (khi chưa có mail server)
            $demo_otp = true; // Bật chế độ demo
            
            if ($demo_otp) {
                $step = 'otp';
                $error = ''; // Không hiển thị lỗi
            } else if (mail($email, $subject, $message, $headers)) {
                $step = 'otp';
            } else {
                $error = 'Không thể gửi email! Vui lòng thử lại sau.';
            }
        }
    }
}

$page_title = 'Đăng ký - SHOE_STORE';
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
    
    .auth-box h2 {
        text-align: center;
        margin-bottom: 30px;
        color: #1e293b;
        font-size: 28px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #1e293b;
        font-size: 14px;
    }
    
    .form-group input {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 16px;
        transition: all 0.3s;
    }
    
    .form-group input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37,99,235,0.1);
    }
    
    .btn-submit {
        width: 100%;
        padding: 14px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .btn-submit:hover {
        background: #1d4ed8;
        transform: translateY(-2px);
    }
    
    .btn-submit:disabled {
        background: #94a3b8;
        cursor: not-allowed;
    }
    
    .alert {
        padding: 12px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
    }
    
    .alert-error {
        background: #fee2e2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }
    
    .alert-success {
        background: #dcfce7;
        color: #16a34a;
        border: 1px solid #bbf7d0;
    }
    
    .alert-info {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }
    
    .otp-input {
        text-align: center;
        letter-spacing: 8px;
        font-size: 24px;
        font-weight: bold;
    }
    
    .resend-link {
        text-align: center;
        margin-top: 20px;
    }
    
    .resend-link a {
        color: #2563eb;
        text-decoration: none;
    }
    
    .resend-link a:hover {
        text-decoration: underline;
    }
    
    .auth-link {
        text-align: center;
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid #e2e8f0;
    }
    
    .auth-link a {
        color: #2563eb;
        text-decoration: none;
    }
    
    .otp-demo {
        background: #fef3c7;
        border: 1px solid #fde68a;
        color: #92400e;
        margin-bottom: 20px;
    }
    
    @media (max-width: 480px) {
        .auth-box {
            padding: 25px;
        }
        .auth-box h2 {
            font-size: 24px;
        }
    }
</style>

<div class="auth-container">
    <div class="auth-box">
        <?php if ($step == 'form'): ?>
            <h2>📝 ĐĂNG KÝ TÀI KHOẢN</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label>Họ và tên *</label>
                    <input type="text" name="fullname" required placeholder="Nhập họ tên của bạn">
                </div>
                
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required placeholder="example@email.com">
                </div>
                
                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input type="tel" name="phone" placeholder="Nhập số điện thoại">
                </div>
                
                <div class="form-group">
                    <label>Mật khẩu *</label>
                    <input type="password" name="password" required placeholder="Ít nhất 6 ký tự">
                </div>
                
                <div class="form-group">
                    <label>Xác nhận mật khẩu *</label>
                    <input type="password" name="confirm_password" required placeholder="Nhập lại mật khẩu">
                </div>
                
                <button type="submit" name="send_otp" class="btn-submit">
                    <i class="fas fa-envelope"></i> Gửi mã OTP
                </button>
            </form>
            
            <div class="auth-link">
                Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a>
            </div>
            
        <?php else: ?>
            <h2>🔐 XÁC THỰC EMAIL</h2>
            
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Mã OTP đã được gửi đến email: 
                <strong><?php echo $_SESSION['register_data']['email'] ?? ''; ?></strong>
            </div>
            
            <!-- Demo OTP - Chỉ hiển thị khi test (xóa khi lên hosting) -->
            <div class="alert otp-demo">
                <i class="fas fa-laptop-code"></i> <strong>DEMO OTP:</strong> 
                <?php echo $_SESSION['register_otp']['otp'] ?? '------'; ?>
                <br><small>(Chỉ hiển thị trong môi trường test, xóa khi lên hosting)</small>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Nhập mã OTP</label>
                    <input type="text" name="otp" class="otp-input" placeholder="------" required maxlength="6">
                </div>
                <button type="submit" name="verify_otp" class="btn-submit">
                    <i class="fas fa-check-circle"></i> Xác thực và hoàn tất
                </button>
            </form>
            
            <div class="resend-link">
                <a href="register.php">← Quay lại hoặc gửi lại mã</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Tự động focus vào input OTP
document.querySelector('.otp-input')?.focus();

// Chỉ cho phép nhập số vào OTP
document.querySelector('.otp-input')?.addEventListener('input', function(e) {
    this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
});
</script>

<?php require_once 'includes/footer.php'; ?>