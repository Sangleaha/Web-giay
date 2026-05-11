<?php
// Kiểm tra session đã bắt đầu chưa - tránh lỗi session_start() trùng
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Lấy thông tin đơn hàng tạm thời từ session
$temp_order = isset($_SESSION['temp_order']) ? $_SESSION['temp_order'] : null;

if (!$temp_order) {
    header('Location: cart.php');
    exit();
}

// Xử lý xác nhận thanh toán
if (isset($_POST['confirm_payment'])) {
    // Tạo đơn hàng thật
    $fullname = mysqli_real_escape_string($conn, $temp_order['fullname']);
    $email = mysqli_real_escape_string($conn, $temp_order['email']);
    $phone = mysqli_real_escape_string($conn, $temp_order['phone']);
    $address = mysqli_real_escape_string($conn, $temp_order['address']);
    $note = mysqli_real_escape_string($conn, $temp_order['note']);
    $subtotal = $temp_order['subtotal'];
    $shipping_fee = $temp_order['shipping_fee'];
    $discount = $temp_order['discount'];
    $total = $temp_order['total'];
    $payment_method = 'bank';
    
    $order_code = 'ORD' . time() . rand(100, 999);
    
    $sql = "INSERT INTO orders (order_code, user_id, fullname, email, phone, address, note, 
            total_amount, shipping_fee, discount, final_amount, payment_method, order_status) 
            VALUES ('$order_code', $user_id, '$fullname', '$email', '$phone', '$address', '$note', 
            $subtotal, $shipping_fee, $discount, $total, '$payment_method', 'pending')";
    
    if (mysqli_query($conn, $sql)) {
        $order_id = mysqli_insert_id($conn);
        
        // Cập nhật số lần sử dụng voucher
        if (isset($temp_order['voucher_code']) && isset($temp_order['voucher_id']) && $temp_order['voucher_id']) {
            mysqli_query($conn, "UPDATE vouchers SET used_count = used_count + 1 WHERE id = {$temp_order['voucher_id']}");
        }
        
        // Thêm chi tiết đơn hàng
        foreach ($temp_order['cart_items'] as $item) {
            $price = $item['sale_price'] ?: $item['price'];
            $product_name = mysqli_real_escape_string($conn, $item['name']);
            $size = $item['size'];
            $color = $item['color'];
            $quantity = $item['quantity'];
            $item_total = $price * $quantity;
            
            mysqli_query($conn, "INSERT INTO order_details (order_id, product_id, product_name, size, color, quantity, price, total) 
                                 VALUES ($order_id, {$item['product_id']}, '$product_name', '$size', '$color', $quantity, $price, $item_total)");
            
            // Cập nhật tồn kho
            mysqli_query($conn, "UPDATE products SET stock = stock - $quantity, sold = sold + $quantity WHERE id = {$item['product_id']}");
        }
        
        // Xóa giỏ hàng
        mysqli_query($conn, "DELETE FROM carts WHERE user_id = $user_id");
        unset($_SESSION['temp_order']);
        
        header("Location: order-success.php?id=$order_id");
        exit();
    }
}

$page_title = 'Thanh toán QR - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .qr-payment-page {
        padding: 40px 0;
    }
    
    .qr-container {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    .qr-code-section {
        text-align: center;
        padding: 20px;
        background: #f8fafc;
        border-radius: 16px;
    }
    
    .qr-code-section h3 {
        margin-bottom: 20px;
        color: #1e293b;
    }
    
    .qr-code {
        background: white;
        padding: 20px;
        border-radius: 16px;
        display: inline-block;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .qr-code img {
        width: 250px;
        height: 250px;
        object-fit: contain;
    }
    
    .bank-info {
        text-align: left;
        background: white;
        padding: 20px;
        border-radius: 12px;
        margin-top: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    
    .bank-info p {
        margin: 8px 0;
    }
    
    .bank-info strong {
        color: #1e293b;
    }
    
    .order-info-section {
        padding: 20px;
    }
    
    .order-info-section h3 {
        margin-bottom: 20px;
        color: #1e293b;
        border-bottom: 2px solid #2563eb;
        display: inline-block;
        padding-bottom: 5px;
    }
    
    .order-summary-card {
        background: #f8fafc;
        border-radius: 12px;
        padding: 20px;
        margin: 20px 0;
    }
    
    .order-item {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .total-row {
        font-size: 18px;
        font-weight: bold;
        color: #2563eb;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 2px solid #2563eb;
    }
    
    .btn-confirm {
        width: 100%;
        padding: 15px;
        background: #10b981;
        color: white;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        margin-top: 20px;
    }
    
    .btn-confirm:hover {
        background: #059669;
        transform: translateY(-2px);
    }
    
    .note {
        background: #fef3c7;
        padding: 12px;
        border-radius: 8px;
        margin-top: 15px;
        font-size: 13px;
        color: #92400e;
    }
    
    .copy-btn {
        background: #e2e8f0;
        border: none;
        padding: 4px 10px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 12px;
        margin-left: 10px;
    }
    
    .copy-btn:hover {
        background: #cbd5e1;
    }
    
    @media (max-width: 768px) {
        .qr-container {
            grid-template-columns: 1fr;
        }
        .qr-code img {
            width: 200px;
            height: 200px;
        }
    }
</style>

<div class="qr-payment-page">
    <div class="container">
        <h1 style="margin-bottom: 30px;"><i class="fas fa-qrcode"></i> Thanh toán qua mã QR</h1>
        
        <div class="qr-container">
            <!-- Phần mã QR -->
            <div class="qr-code-section">
                <h3><i class="fas fa-qrcode"></i> Quét mã QR để thanh toán</h3>
                
                <div class="qr-code">
                    <?php 
                    // Đường dẫn đến ảnh QR có sẵn
                    $qr_image = 'uploads/qr/qr_code.jpg'; 
                    
                    // Kiểm tra nếu ảnh tồn tại thì hiển thị
                    if (file_exists($qr_image)): 
                    ?>
                        <img src="<?php echo $qr_image; ?>" alt="QR Code Thanh Toán">
                    <?php else: ?>
                        <div style="width: 250px; height: 250px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; flex-direction: column; border-radius: 12px;">
                            <i class="fas fa-qrcode" style="font-size: 64px; color: #94a3b8;"></i>
                            <p style="margin-top: 10px; font-size: 12px; color: #64748b;">Chưa có ảnh QR</p>
                        </div>
                        <div class="note" style="margin-top: 10px;">
                            <i class="fas fa-exclamation-triangle"></i> Vui lòng thêm ảnh QR vào thư mục <strong>uploads/qr/qr_code.jpg</strong>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="bank-info">
                    <h4>Thông tin chuyển khoản</h4>
                    <p><strong>🏦 Ngân hàng:</strong> Vietcombank</p>
                    <p><strong>🔢 Số tài khoản:</strong> 1234567890</p>
                    <p><strong>👤 Chủ tài khoản:</strong> SHOE_STORE</p>
                    <p><strong>📝 Nội dung chuyển khoản:</strong> 
                        <span id="orderCode" style="color: #2563eb; font-weight: bold;">ORDER_<?php echo time(); ?></span>
                        <button class="copy-btn" onclick="copyOrderCode()"><i class="fas fa-copy"></i> Sao chép</button>
                    </p>
                    <p><strong>💰 Số tiền:</strong> <span style="color: #2563eb; font-weight: bold;"><?php echo number_format($temp_order['total'], 0, ',', '.'); ?>đ</span></p>
                </div>
                
                <div class="note">
                    <i class="fas fa-info-circle"></i> Sau khi chuyển khoản, vui lòng nhấn "Xác nhận thanh toán" bên cạnh
                </div>
            </div>
            
            <!-- Phần thông tin đơn hàng -->
            <div class="order-info-section">
                <h3>Thông tin đơn hàng</h3>
                
                <div class="order-summary-card">
                    <h4 style="margin-bottom: 15px;">Sản phẩm đã chọn</h4>
                    <?php foreach($temp_order['cart_items'] as $item): 
                        $price = $item['sale_price'] ?: $item['price'];
                    ?>
                    <div class="order-item">
                        <div>
                            <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                            <?php if($item['size']): ?>
                                <br><small style="color: #64748b;">Size: <?php echo $item['size']; ?></small>
                            <?php endif; ?>
                            <?php if($item['color']): ?>
                                <small style="color: #64748b;"> | Màu: <?php echo $item['color']; ?></small>
                            <?php endif; ?>
                            <div>x <?php echo $item['quantity']; ?></div>
                        </div>
                        <div style="color: #2563eb; font-weight: 600;"><?php echo number_format($price * $item['quantity'], 0, ',', '.'); ?>đ</div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-summary-card">
                    <div class="order-item">
                        <span>Tạm tính</span>
                        <span><?php echo number_format($temp_order['subtotal'], 0, ',', '.'); ?>đ</span>
                    </div>
                    <div class="order-item">
                        <span>Phí vận chuyển</span>
                        <span><?php echo $temp_order['shipping_fee'] > 0 ? number_format($temp_order['shipping_fee'], 0, ',', '.') . 'đ' : 'Miễn phí'; ?></span>
                    </div>
                    <?php if($temp_order['discount'] > 0): ?>
                    <div class="order-item">
                        <span>Giảm giá</span>
                        <span style="color: #10b981;">-<?php echo number_format($temp_order['discount'], 0, ',', '.'); ?>đ</span>
                    </div>
                    <?php endif; ?>
                    <div class="order-item total-row">
                        <span>Tổng cộng</span>
                        <span><?php echo number_format($temp_order['total'], 0, ',', '.'); ?>đ</span>
                    </div>
                </div>
                
                <div class="order-summary-card">
                    <h4>Thông tin nhận hàng</h4>
                    <p><strong>Họ tên:</strong> <?php echo htmlspecialchars($temp_order['fullname']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($temp_order['email']); ?></p>
                    <p><strong>SĐT:</strong> <?php echo htmlspecialchars($temp_order['phone']); ?></p>
                    <p><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($temp_order['address']); ?></p>
                    <?php if(!empty($temp_order['note'])): ?>
                        <p><strong>Ghi chú:</strong> <?php echo htmlspecialchars($temp_order['note']); ?></p>
                    <?php endif; ?>
                </div>
                
                <form method="POST">
                    <button type="submit" name="confirm_payment" class="btn-confirm">
                        <i class="fas fa-check-circle"></i> Xác nhận đã thanh toán
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function copyOrderCode() {
    const orderCode = document.getElementById('orderCode').innerText;
    navigator.clipboard.writeText(orderCode).then(() => {
        alert('✅ Đã sao chép nội dung chuyển khoản: ' + orderCode);
    }).catch(() => {
        alert('⚠️ Sao chép thủ công: ' + orderCode);
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>