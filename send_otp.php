<?php
require_once 'config/database.php';

header('Content-Type: application/json');

// Cấu hình gửi mail (sử dụng PHPMailer hoặc mail() đơn giản)
// Tạm thời dùng mail() - cần cấu hình SMTP trên hosting

function sendOtpEmail($email, $otp, $name = '') {
    $subject = "Xác thực tài khoản - SHOE_STORE";
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 500px; margin: 0 auto; padding: 20px; background: #f5f5f5; }
            .otp-code { font-size: 32px; font-weight: bold; color: #2563eb; padding: 20px; text-align: center; }
            .footer { text-align: center; font-size: 12px; color: #666; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <h2>Xác thực tài khoản SHOE_STORE</h2>
            <p>Xin chào " . ($name ?: $email) . ",</p>
            <p>Mã OTP xác thực của bạn là:</p>
            <div class='otp-code'>$otp</div>
            <p>Mã có hiệu lực trong vòng 5 phút.</p>
            <p>Nếu bạn không yêu cầu, vui lòng bỏ qua email này.</p>
            <div class='footer'>© SHOE_STORE - Cửa hàng giày chính hãng</div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: SHOE_STORE <noreply@shoestore.com>" . "\r\n";
    
    return mail($email, $subject, $message, $headers);
}

// Gửi OTP khi đăng ký
if (isset($_POST['action']) && $_POST['action'] == 'register') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Kiểm tra email đã tồn tại chưa
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check) > 0) {
        echo json_encode(['success' => false, 'message' => 'Email đã được đăng ký!']);
        exit();
    }
    
    // Tạo OTP 6 số
    $otp = rand(100000, 999999);
    $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));
    
    // Lưu OTP vào session hoặc database tạm
    $_SESSION['register_otp'] = [
        'email' => $email,
        'otp' => $otp,
        'expires' => $expires
    ];
    
    // Gửi email
    if (sendOtpEmail($email, $otp)) {
        echo json_encode(['success' => true, 'message' => 'Mã OTP đã được gửi đến email của bạn!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Không thể gửi email! Vui lòng thử lại.']);
    }
    exit();
}

// Gửi OTP khi quên mật khẩu
if (isset($_POST['action']) && $_POST['action'] == 'forgot') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Kiểm tra email tồn tại
    $check = mysqli_query($conn, "SELECT id, fullname FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check) == 0) {
        echo json_encode(['success' => false, 'message' => 'Email không tồn tại trong hệ thống!']);
        exit();
    }
    
    $user = mysqli_fetch_assoc($check);
    
    // Tạo OTP 6 số
    $otp = rand(100000, 999999);
    $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));
    
    // Lưu vào database
    $token = bin2hex(random_bytes(32));
    mysqli_query($conn, "INSERT INTO password_resets (email, token, otp_code, expires) 
                         VALUES ('$email', '$token', '$otp', '$expires')");
    
    // Gửi email
    if (sendOtpEmail($email, $otp, $user['fullname'])) {
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_token'] = $token;
        echo json_encode(['success' => true, 'message' => 'Mã OTP đã được gửi đến email của bạn!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Không thể gửi email! Vui lòng thử lại.']);
    }
    exit();
}
?>