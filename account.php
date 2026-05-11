<?php
require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Lấy thông tin user
$sql = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);

// Danh sách tỉnh thành (dữ liệu mẫu)
$provinces = [
    'Hà Nội', 'TP. Hồ Chí Minh', 'Đà Nẵng', 'Hải Phòng', 'Cần Thơ',
    'An Giang', 'Bà Rịa - Vũng Tàu', 'Bắc Giang', 'Bắc Kạn', 'Bạc Liêu',
    'Bắc Ninh', 'Bến Tre', 'Bình Định', 'Bình Dương', 'Bình Phước',
    'Bình Thuận', 'Cà Mau', 'Cao Bằng', 'Đắk Lắk', 'Đắk Nông',
    'Điện Biên', 'Đồng Nai', 'Đồng Tháp', 'Gia Lai', 'Hà Giang',
    'Hà Nam', 'Hà Tĩnh', 'Hải Dương', 'Hậu Giang', 'Hòa Bình',
    'Hưng Yên', 'Khánh Hòa', 'Kiên Giang', 'Kon Tum', 'Lai Châu',
    'Lâm Đồng', 'Lạng Sơn', 'Lào Cai', 'Long An', 'Nam Định',
    'Nghệ An', 'Ninh Bình', 'Ninh Thuận', 'Phú Thọ', 'Phú Yên',
    'Quảng Bình', 'Quảng Nam', 'Quảng Ngãi', 'Quảng Ninh', 'Quảng Trị',
    'Sóc Trăng', 'Sơn La', 'Tây Ninh', 'Thái Bình', 'Thái Nguyên',
    'Thanh Hóa', 'Thừa Thiên Huế', 'Tiền Giang', 'Trà Vinh', 'Tuyên Quang',
    'Vĩnh Long', 'Vĩnh Phúc', 'Yên Bái'
];

// Cập nhật thông tin
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['change_password'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $ward = mysqli_real_escape_string($conn, $_POST['ward']);
    $district = mysqli_real_escape_string($conn, $_POST['district']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    
    $update_sql = "UPDATE users SET 
                    fullname = '$fullname', 
                    phone = '$phone', 
                    address = '$address',
                    ward = '$ward',
                    district = '$district',
                    city = '$city'
                    WHERE id = $user_id";
    
    if (mysqli_query($conn, $update_sql)) {
        $success = 'Cập nhật thông tin thành công!';
        // Refresh lại thông tin
        $result = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_name'] = $user['fullname'];
    } else {
        $error = 'Có lỗi xảy ra, vui lòng thử lại!';
    }
}

// Đổi mật khẩu
if (isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($old_password, $user['password'])) {
        if ($new_password == $confirm_password) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE users SET password = '$hashed_password' WHERE id = $user_id");
            $success = 'Đổi mật khẩu thành công!';
        } else {
            $error = 'Mật khẩu mới không khớp!';
        }
    } else {
        $error = 'Mật khẩu cũ không đúng!';
    }
}

$page_title = 'Tài khoản của tôi - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .account-page {
        padding: 40px 0;
    }
    
    .account-layout {
        display: grid;
        grid-template-columns: 280px 1fr;
        gap: 30px;
    }
    
    .account-sidebar {
        background: white;
        border-radius: 16px;
        padding: 20px;
        height: fit-content;
        position: sticky;
        top: 100px;
    }
    
    .user-avatar {
        text-align: center;
        margin-bottom: 20px;
    }
    
    .avatar-circle {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
        font-size: 32px;
        color: white;
        font-weight: bold;
    }
    
    .user-welcome {
        text-align: center;
        margin-bottom: 20px;
    }
    
    .user-welcome h3 {
        margin-bottom: 5px;
    }
    
    .user-welcome p {
        color: #64748b;
        font-size: 13px;
    }
    
    .sidebar-menu-account {
        list-style: none;
        border-top: 1px solid #e2e8f0;
        padding-top: 20px;
    }
    
    .sidebar-menu-account li {
        margin-bottom: 10px;
    }
    
    .sidebar-menu-account a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px;
        color: #475569;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s;
    }
    
    .sidebar-menu-account a:hover,
    .sidebar-menu-account li.active a {
        background: #e0f2fe;
        color: #2563eb;
    }
    
    .account-content {
        background: white;
        border-radius: 16px;
        padding: 30px;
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
        background: white;
    }
    
    .form-group select {
        cursor: pointer;
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .form-row-3 {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 20px;
    }
    
    .btn-save {
        background: #2563eb;
        color: white;
        padding: 12px 25px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .btn-save:hover {
        background: #1d4ed8;
        transform: translateY(-2px);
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
    
    .section-title {
        font-size: 20px;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #2563eb;
        display: inline-block;
    }
    
    .address-group {
        background: #f8fafc;
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 20px;
    }
    
    .address-group h4 {
        margin-bottom: 15px;
        color: #1e293b;
        font-size: 16px;
    }
    
    @media (max-width: 768px) {
        .account-layout {
            grid-template-columns: 1fr;
        }
        
        .form-row,
        .form-row-3 {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="account-page">
    <div class="container">
        <h1 style="margin-bottom: 30px;"><i class="fas fa-user-circle"></i> Tài khoản của tôi</h1>
        
        <div class="account-layout">
            <!-- Sidebar -->
            <aside class="account-sidebar">
                <div class="user-avatar">
                    <div class="avatar-circle">
                        <?php echo strtoupper(substr($user['fullname'], 0, 1)); ?>
                    </div>
                    <div class="user-welcome">
                        <h3><?php echo htmlspecialchars($user['fullname']); ?></h3>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                </div>
                
                <ul class="sidebar-menu-account">
                    <li class="active">
                        <a href="account.php">
                            <i class="fas fa-user"></i> Thông tin tài khoản
                        </a>
                    </li>
                    <li>
                        <a href="orders.php">
                            <i class="fas fa-box"></i> Đơn hàng của tôi
                        </a>
                    </li>
                    <li>
                        <a href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Đăng xuất
                        </a>
                    </li>
                </ul>
            </aside>
            
            <!-- Main Content -->
            <div class="account-content">
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Thông tin cá nhân -->
                <h3 class="section-title">Thông tin cá nhân</h3>
                <form method="POST" style="margin-top: 20px;">
                    <div class="form-group">
                        <label>Họ và tên</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="background: #f1f5f9;">
                        <small style="color: #64748b;">Email không thể thay đổi</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Số điện thoại</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" placeholder="Nhập số điện thoại">
                    </div>
                    
                    <!-- Địa chỉ chi tiết -->
                    <div class="address-group">
                        <h4><i class="fas fa-map-marker-alt"></i> Địa chỉ giao hàng</h4>
                        
                        <div class="form-group">
                            <label>Địa chỉ cụ thể (Số nhà, tên đường)</label>
                            <input type="text" name="address" value="<?php echo htmlspecialchars($user['address']); ?>" placeholder="VD: 123 Đường Lê Lợi">
                        </div>
                        
                        <div class="form-row-3">
                            <div class="form-group">
                                <label>🏙️ Tỉnh / Thành phố</label>
                                <select name="city" id="city" onchange="updateDistricts()">
                                    <option value="">-- Chọn Tỉnh/Thành phố --</option>
                                    <?php foreach($provinces as $province): ?>
                                        <option value="<?php echo $province; ?>" <?php echo ($user['city'] == $province) ? 'selected' : ''; ?>>
                                            <?php echo $province; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>🏘️ Quận / Huyện</label>
                                <input type="text" name="district" id="district" value="<?php echo htmlspecialchars($user['district']); ?>" placeholder="VD: Quận 1, Quận 2...">
                            </div>
                            <div class="form-group">
                                <label>🏡 Xã / Phường</label>
                                <input type="text" name="ward" id="ward" value="<?php echo htmlspecialchars($user['ward']); ?>" placeholder="VD: Phường Bến Nghé...">
                            </div>
                        </div>
                        
                        <div class="form-group" style="margin-top: 10px;">
                            <label>Địa chỉ đầy đủ:</label>
                            <div style="background: #f1f5f9; padding: 12px; border-radius: 8px; font-size: 14px; color: #1e293b;">
                                <i class="fas fa-location-dot" style="color: #2563eb; margin-right: 8px;"></i>
                                <?php 
                                $full_address = '';
                                if($user['address']) $full_address .= $user['address'];
                                if($user['ward']) $full_address .= ($full_address ? ', ' : '') . $user['ward'];
                                if($user['district']) $full_address .= ($full_address ? ', ' : '') . $user['district'];
                                if($user['city']) $full_address .= ($full_address ? ', ' : '') . $user['city'];
                                echo $full_address ?: 'Chưa cập nhật địa chỉ';
                                ?>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> Cập nhật thông tin</button>
                </form>
                
                <!-- Đổi mật khẩu -->
                <h3 class="section-title" style="margin-top: 40px;">🔒 Đổi mật khẩu</h3>
                <form method="POST" style="margin-top: 20px;">
                    <div class="form-group">
                        <label>Mật khẩu cũ</label>
                        <input type="password" name="old_password" required placeholder="Nhập mật khẩu hiện tại">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Mật khẩu mới</label>
                            <input type="password" name="new_password" required placeholder="Ít nhất 6 ký tự">
                        </div>
                        <div class="form-group">
                            <label>Xác nhận mật khẩu mới</label>
                            <input type="password" name="confirm_password" required placeholder="Nhập lại mật khẩu mới">
                        </div>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn-save"><i class="fas fa-key"></i> Đổi mật khẩu</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Cập nhật quận/huyện dựa trên tỉnh/thành phố (demo)
function updateDistricts() {
    const city = document.getElementById('city').value;
    const districtInput = document.getElementById('district');
    
    // Đây là dữ liệu mẫu, bạn có thể thay bằng API thực tế
    const districtsMap = {
        'Hà Nội': ['Quận Ba Đình', 'Quận Hoàn Kiếm', 'Quận Hai Bà Trưng', 'Quận Đống Đa', 'Quận Cầu Giấy', 'Quận Thanh Xuân', 'Quận Nam Từ Liêm', 'Quận Bắc Từ Liêm', 'Huyện Từ Liêm', 'Huyện Thanh Trì'],
        'TP. Hồ Chí Minh': ['Quận 1', 'Quận 2', 'Quận 3', 'Quận 4', 'Quận 5', 'Quận 6', 'Quận 7', 'Quận 8', 'Quận 9', 'Quận 10', 'Quận 11', 'Quận 12', 'Quận Bình Thạnh', 'Quận Gò Vấp', 'Quận Phú Nhuận', 'Quận Tân Bình', 'Quận Tân Phú', 'Quận Bình Tân', 'Thành phố Thủ Đức'],
        'Đà Nẵng': ['Quận Hải Châu', 'Quận Thanh Khê', 'Quận Sơn Trà', 'Quận Ngũ Hành Sơn', 'Quận Liên Chiểu', 'Quận Cẩm Lệ', 'Huyện Hòa Vang'],
        'Cần Thơ': ['Quận Ninh Kiều', 'Quận Bình Thủy', 'Quận Cái Răng', 'Quận Ô Môn', 'Quận Thốt Nốt', 'Huyện Phong Điền', 'Huyện Cờ Đỏ', 'Huyện Thới Lai', 'Huyện Vĩnh Thạnh']
    };
    
    if (districtsMap[city]) {
        // Nếu có dữ liệu quận/huyện, tạo dropdown
        let html = '<select name="district" id="district" style="width:100%; padding:12px; border:1px solid #cbd5e1; border-radius:8px;">';
        html += '<option value="">-- Chọn Quận/Huyện --</option>';
        districtsMap[city].forEach(function(district) {
            html += '<option value="' + district + '">' + district + '</option>';
        });
        html += '</select>';
        districtInput.outerHTML = html;
    } else {
        // Nếu không, để input text
        districtInput.type = 'text';
        districtInput.placeholder = 'Nhập Quận/Huyện';
        districtInput.value = '';
    }
}

// Khởi tạo khi trang load
document.addEventListener('DOMContentLoaded', function() {
    const city = document.getElementById('city').value;
    if (city && city !== '') {
        updateDistricts();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>