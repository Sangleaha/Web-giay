<?php
require_once 'config/database.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    $sql = "INSERT INTO contacts (fullname, email, phone, subject, message) 
            VALUES ('$fullname', '$email', '$phone', '$subject', '$message')";
    
    if (mysqli_query($conn, $sql)) {
        $success = 'Cảm ơn bạn đã liên hệ! Chúng tôi sẽ phản hồi trong thời gian sớm nhất.';
    } else {
        $error = 'Có lỗi xảy ra, vui lòng thử lại!';
    }
}

$page_title = 'Liên hệ - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .contact-page {
        padding: 40px 0;
    }
    
    .contact-layout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
    }
    
    .contact-info {
        background: white;
        border-radius: 16px;
        padding: 30px;
    }
    
    .contact-info h3 {
        font-size: 24px;
        margin-bottom: 20px;
        color: #1e293b;
    }
    
    .info-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px 0;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .info-icon {
        width: 50px;
        height: 50px;
        background: #e0f2fe;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: #2563eb;
    }
    
    .contact-form {
        background: white;
        border-radius: 16px;
        padding: 30px;
    }
    
    .contact-form h3 {
        font-size: 24px;
        margin-bottom: 20px;
        color: #1e293b;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #1e293b;
    }
    
    .form-group input,
    .form-group textarea,
    .form-group select {
        width: 100%;
        padding: 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14px;
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .btn-submit {
        background: #2563eb;
        color: white;
        padding: 12px 25px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        width: 100%;
    }
    
    .alert {
        padding: 12px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    
    .alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }
    
    .alert-danger {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    
    /* Map Styles */
    .map-container {
        margin-top: 40px;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }
    
    .map-container iframe {
        width: 100%;
        height: 400px;
        border: none;
        display: block;
    }
    
    .map-title {
        text-align: center;
        margin-bottom: 20px;
        font-size: 20px;
        font-weight: 600;
        color: #1e293b;
    }
    
    .map-title i {
        color: #ef4444;
        margin-right: 8px;
    }
    
    @media (max-width: 768px) {
        .contact-layout {
            grid-template-columns: 1fr;
        }
        .form-row {
            grid-template-columns: 1fr;
        }
        .map-container iframe {
            height: 300px;
        }
    }
</style>

<div class="contact-page">
    <div class="container">
        <h1 style="margin-bottom: 30px;"><i class="fas fa-envelope"></i> Liên hệ với chúng tôi</h1>
        
        <div class="contact-layout">
            <!-- Thông tin liên hệ -->
            <div class="contact-info">
                <h3><i class="fas fa-info-circle"></i> Thông tin liên hệ</h3>
                
                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                    <div>
                        <strong>Địa chỉ</strong><br>
                        QL54, Đông Binh, Đông Thành, Vĩnh Long, Việt Nam
                        <br><small>(Xem bản đồ bên dưới)</small>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-phone"></i></div>
                    <div>
                        <strong>Điện thoại</strong><br>
                        Hotline: 1900 1234<br>
                        CSKH: 079 572 0703
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-envelope"></i></div>
                    <div>
                        <strong>Email</strong><br>
                        sangleaha@gmail.com<br>
                        support@shoestore.com
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-clock"></i></div>
                    <div>
                        <strong>Giờ làm việc</strong><br>
                        Thứ 2 - Thứ 7: 8:00 - 21:00<br>
                        Chủ nhật: 9:00 - 18:00
                    </div>
                </div>
            </div>
            
            <!-- Form liên hệ -->
            <div class="contact-form">
                <h3><i class="fas fa-paper-plane"></i> Gửi tin nhắn cho chúng tôi</h3>
                
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Họ và tên *</label>
                            <input type="text" name="fullname" required>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Số điện thoại</label>
                            <input type="tel" name="phone">
                        </div>
                        <div class="form-group">
                            <label>Chủ đề</label>
                            <select name="subject">
                                <option value="Hỏi về sản phẩm">📦 Hỏi về sản phẩm</option>
                                <option value="Hỗ trợ đơn hàng">🚚 Hỗ trợ đơn hàng</option>
                                <option value="Khiếu nại">⚠️ Khiếu nại</option>
                                <option value="Hợp tác">🤝 Hợp tác</option>
                                <option value="Khác">📝 Khác</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Nội dung *</label>
                        <textarea name="message" rows="5" required placeholder="Vui lòng nhập nội dung chi tiết..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Gửi tin nhắn</button>
                </form>
            </div>
        </div>
        
        <!-- Google Maps - Tọa độ 10°01'53.4"N 105°50'18.1"E -->
        <div class="map-title">
            <i class="fas fa-map-marker-alt"></i> Vị trí của chúng tôi trên bản đồ
        </div>
        <div class="map-container">
            <iframe 
                src="https://www.google.com/maps?q=10.0315,105.83836&z=15&output=embed"
                allowfullscreen=""
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade">
            </iframe>
        </div>
        
        <!-- Thông tin chi tiết về tọa độ -->
        <div style="margin-top: 15px; text-align: center; font-size: 13px; color: #64748b;">
            <i class="fas fa-globe"></i> Tọa độ: 10°01'53.4"N 105°50'18.1"E | 
            <a href="https://www.google.com/maps?q=10.0315,105.83836" target="_blank" style="color: #2563eb;">
                Xem bản đồ lớn <i class="fas fa-external-link-alt"></i>
            </a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>