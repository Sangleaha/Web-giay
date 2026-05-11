<?php
require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Lấy thông tin user
$result = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($result);

// Lấy giỏ hàng
$sql = "SELECT c.*, p.name, p.price, p.sale_price, p.image 
        FROM carts c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = $user_id";
$result = mysqli_query($conn, $sql);
$cart_items = mysqli_fetch_all($result, MYSQLI_ASSOC);

if (count($cart_items) == 0) {
    header('Location: cart.php');
    exit();
}

// Tính tổng tiền
$subtotal = 0;
foreach ($cart_items as $item) {
    $price = $item['sale_price'] ?: $item['price'];
    $subtotal += $price * $item['quantity'];
}
$shipping_fee = ($subtotal < 500000) ? 30000 : 0;
$total = $subtotal + $shipping_fee;

// Xử lý voucher (nếu có)
$discount = 0;
$voucher_code = '';
if (isset($_SESSION['voucher'])) {
    $discount = $_SESSION['voucher']['discount'];
    $voucher_code = $_SESSION['voucher']['code'];
    $total = $total - $discount;
    if ($total < 0) $total = 0;
}

// Xóa voucher
if (isset($_GET['remove_voucher'])) {
    unset($_SESSION['voucher']);
    header('Location: checkout.php');
    exit();
}

// Xử lý đặt hàng
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $note = mysqli_real_escape_string($conn, $_POST['note']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    
    // Lưu thông tin đơn hàng tạm vào session cho thanh toán QR
    $_SESSION['temp_order'] = [
        'cart_items' => $cart_items,
        'subtotal' => $subtotal,
        'shipping_fee' => $shipping_fee,
        'discount' => $discount,
        'total' => $total,
        'fullname' => $fullname,
        'email' => $email,
        'phone' => $phone,
        'address' => $address,
        'note' => $note,
        'voucher_code' => $voucher_code,
        'voucher_id' => $_SESSION['voucher']['voucher_id'] ?? null
    ];
    
    if ($payment_method == 'bank') {
        // Chuyển sang trang thanh toán QR
        header('Location: qr_payment.php');
        exit();
    } else {
        // Thanh toán COD: tạo đơn hàng ngay
        $order_code = 'ORD' . time() . rand(100, 999);
        
        $sql = "INSERT INTO orders (order_code, user_id, fullname, email, phone, address, note, 
                total_amount, shipping_fee, discount, final_amount, payment_method, order_status) 
                VALUES ('$order_code', $user_id, '$fullname', '$email', '$phone', '$address', '$note', 
                $subtotal, $shipping_fee, $discount, $total, '$payment_method', 'pending')";
        
        if (mysqli_query($conn, $sql)) {
            $order_id = mysqli_insert_id($conn);
            
            // Cập nhật số lần sử dụng voucher
            if ($voucher_code && isset($_SESSION['voucher']['voucher_id'])) {
                mysqli_query($conn, "UPDATE vouchers SET used_count = used_count + 1 WHERE id = {$_SESSION['voucher']['voucher_id']}");
                unset($_SESSION['voucher']);
            }
            
            // Thêm chi tiết đơn hàng
            foreach ($cart_items as $item) {
                $price = $item['sale_price'] ?: $item['price'];
                $product_name = mysqli_real_escape_string($conn, $item['name']);
                $size = $item['size'];
                $color = $item['color'];
                $quantity = $item['quantity'];
                $item_total = $price * $quantity;
                
                mysqli_query($conn, "INSERT INTO order_details (order_id, product_id, product_name, size, color, quantity, price, total) 
                                     VALUES ($order_id, {$item['product_id']}, '$product_name', '$size', '$color', $quantity, $price, $item_total)");
                
                // Cập nhật số lượng bán và tồn kho
                mysqli_query($conn, "UPDATE products SET stock = stock - $quantity, sold = sold + $quantity WHERE id = {$item['product_id']}");
            }
            
            // Xóa giỏ hàng
            mysqli_query($conn, "DELETE FROM carts WHERE user_id = $user_id");
            unset($_SESSION['temp_order']);
            
            header("Location: order-success.php?id=$order_id");
            exit();
        } else {
            $error = 'Có lỗi xảy ra: ' . mysqli_error($conn);
        }
    }
}

// Tạo địa chỉ đầy đủ
$full_address = '';
if($user['address']) $full_address .= $user['address'];
if($user['ward']) $full_address .= ($full_address ? ', ' : '') . $user['ward'];
if($user['district']) $full_address .= ($full_address ? ', ' : '') . $user['district'];
if($user['city']) $full_address .= ($full_address ? ', ' : '') . $user['city'];

$page_title = 'Thanh toán - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .checkout-page {
        padding: 40px 0;
    }
    
    .checkout-layout {
        display: grid;
        grid-template-columns: 1fr 380px;
        gap: 30px;
    }
    
    .checkout-form {
        background: white;
        border-radius: 16px;
        padding: 30px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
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
    
    .payment-methods {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    
    .payment-method {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .payment-method:hover {
        border-color: #2563eb;
        background: #eff6ff;
    }
    
    .btn-place-order {
        width: 100%;
        padding: 15px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        margin-top: 20px;
        transition: all 0.3s;
    }
    
    .btn-place-order:hover {
        background: #1d4ed8;
        transform: translateY(-2px);
    }
    
    .order-summary {
        background: white;
        border-radius: 16px;
        padding: 30px;
        height: fit-content;
        position: sticky;
        top: 100px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    
    .order-item {
        display: flex;
        gap: 15px;
        padding: 12px 0;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .order-item img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 8px;
    }
    
    .order-item-info {
        flex: 1;
    }
    
    .order-item-name {
        font-weight: 600;
        margin-bottom: 5px;
    }
    
    .voucher-section {
        background: #f8fafc;
        border-radius: 12px;
        padding: 15px;
        margin: 20px 0;
    }
    
    .voucher-section h4 {
        margin-bottom: 10px;
        font-size: 16px;
    }
    
    .voucher-input-group {
        display: flex;
        gap: 10px;
    }
    
    .voucher-input-group input {
        flex: 1;
        padding: 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14px;
    }
    
    .voucher-input-group button {
        padding: 12px 20px;
    }
    
    .voucher-applied {
        margin-top: 10px;
        padding: 10px;
        background: #dcfce7;
        border-radius: 8px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .qr-bank-note {
        background: #e0f2fe;
        padding: 10px 15px;
        border-radius: 8px;
        margin-top: 10px;
        font-size: 13px;
        color: #0369a1;
    }
    
    .alert {
        padding: 12px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    
    .alert-danger {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    
    .alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }
    
    .alert-info {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }
    
    @media (max-width: 768px) {
        .checkout-layout {
            grid-template-columns: 1fr;
        }
        .form-row {
            grid-template-columns: 1fr;
        }
        .voucher-input-group {
            flex-direction: column;
        }
    }
</style>

<div class="checkout-page">
    <div class="container">
        <h1 style="margin-bottom: 30px;"><i class="fas fa-credit-card"></i> Thanh toán</h1>
        
        <?php if($error): ?>
            <div class="alert alert-danger">❌ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="checkout-layout">
            <div class="checkout-form">
                <form method="POST" id="checkoutForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Họ và tên *</label>
                            <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Số điện thoại *</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Địa chỉ giao hàng *</label>
                        <textarea name="address" rows="3" required><?php echo htmlspecialchars($full_address ?: $user['address']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Ghi chú</label>
                        <textarea name="note" rows="2" placeholder="Ghi chú về đơn hàng..."></textarea>
                    </div>
                    
                    <!-- Voucher Section -->
                    <div class="voucher-section">
                        <h4><i class="fas fa-ticket-alt"></i> Mã giảm giá</h4>
                        <div class="voucher-input-group">
                            <input type="text" id="voucher_code" placeholder="Nhập mã giảm giá" value="">
                            <button type="button" id="apply_voucher_btn" class="btn-primary">Áp dụng</button>
                        </div>
                        <div id="voucher_message"></div>
                        
                        <?php if($voucher_code && $discount > 0): ?>
                        <div class="voucher-applied">
                            <span>✅ Đã áp dụng: <strong><?php echo $voucher_code; ?></strong> - Giảm <?php echo number_format($discount, 0, ',', '.'); ?>đ</span>
                            <a href="?remove_voucher=1" style="color: #ef4444; text-decoration: none;">✕ Xóa</a>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label>Phương thức thanh toán *</label>
                        <div class="payment-methods">
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="cod" checked>
                                <div>
                                    <strong>💵 COD (Thanh toán khi nhận hàng)</strong>
                                    <div style="font-size: 13px;">Thanh toán tiền mặt khi nhận hàng</div>
                                </div>
                            </label>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="bank">
                                <div>
                                    <strong>🏦 Chuyển khoản ngân hàng (QR Code)</strong>
                                    <div style="font-size: 13px;">Thanh toán qua mã QR, xác nhận tự động</div>
                                </div>
                            </label>
                        </div>
                        <div class="qr-bank-note" id="bankNote" style="display: none;">
                            <i class="fas fa-info-circle"></i> Sau khi chọn "Chuyển khoản ngân hàng", bạn sẽ được chuyển sang trang thanh toán QR để quét mã.
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-place-order">
                        <i class="fas fa-check-circle"></i> ĐẶT HÀNG NGAY
                    </button>
                </form>
            </div>
            
            <div class="order-summary">
                <h3 style="margin-bottom: 20px;">Đơn hàng của bạn</h3>
                <div style="max-height: 400px; overflow-y: auto;">
                    <?php foreach($cart_items as $item): 
                        $price = $item['sale_price'] ?: $item['price'];
                    ?>
                    <div class="order-item">
                        <img src="uploads/products/<?php echo $item['image']; ?>" alt="">
                        <div class="order-item-info">
                            <div class="order-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div><?php echo number_format($price, 0, ',', '.'); ?>đ x <?php echo $item['quantity']; ?></div>
                            <?php if($item['size']): ?>
                                <div style="font-size: 12px; color: #64748b;">Size: <?php echo $item['size']; ?></div>
                            <?php endif; ?>
                            <?php if($item['color']): ?>
                                <div style="font-size: 12px; color: #64748b;">Màu: <?php echo $item['color']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div><?php echo number_format($price * $item['quantity'], 0, ',', '.'); ?>đ</div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e2e8f0;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Tạm tính:</span>
                        <span><?php echo number_format($subtotal, 0, ',', '.'); ?>đ</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Phí vận chuyển:</span>
                        <span><?php echo $shipping_fee > 0 ? number_format($shipping_fee, 0, ',', '.') . 'đ' : 'Miễn phí'; ?></span>
                    </div>
                    <?php if($discount > 0): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px; color: #10b981;">
                        <span>Giảm giá:</span>
                        <span>-<?php echo number_format($discount, 0, ',', '.'); ?>đ</span>
                    </div>
                    <?php endif; ?>
                    <div style="display: flex; justify-content: space-between; font-size: 20px; font-weight: 700; color: #2563eb; margin-top: 15px; padding-top: 15px; border-top: 1px solid #e2e8f0;">
                        <span>Tổng cộng:</span>
                        <span><?php echo number_format($total, 0, ',', '.'); ?>đ</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Hiển thị thông báo khi chọn chuyển khoản
document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const bankNote = document.getElementById('bankNote');
        if (this.value === 'bank') {
            bankNote.style.display = 'block';
        } else {
            bankNote.style.display = 'none';
        }
    });
});

// Áp dụng voucher
document.getElementById('apply_voucher_btn')?.addEventListener('click', function() {
    const code = document.getElementById('voucher_code').value;
    const subtotal = <?php echo $subtotal; ?>;
    const messageDiv = document.getElementById('voucher_message');
    
    if (!code) {
        messageDiv.innerHTML = '<div class="alert alert-danger" style="margin-top: 10px;">⚠️ Vui lòng nhập mã giảm giá!</div>';
        return;
    }
    
    messageDiv.innerHTML = '<div class="alert alert-info" style="margin-top: 10px;">⏳ Đang kiểm tra...</div>';
    
    fetch('ajax/apply_voucher.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'code=' + encodeURIComponent(code) + '&subtotal=' + subtotal
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        } else {
            messageDiv.innerHTML = '<div class="alert alert-danger" style="margin-top: 10px;">❌ ' + data.message + '</div>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        messageDiv.innerHTML = '<div class="alert alert-danger" style="margin-top: 10px;">❌ Có lỗi xảy ra, vui lòng thử lại!</div>';
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>