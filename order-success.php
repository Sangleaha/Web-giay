<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$sql = "SELECT * FROM orders WHERE id = $order_id AND user_id = {$_SESSION['user_id']}";
$result = mysqli_query($conn, $sql);
$order = mysqli_fetch_assoc($result);

if (!$order) {
    header('Location: index.php');
    exit();
}

$page_title = 'Đặt hàng thành công - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .success-page {
        padding: 60px 0;
        text-align: center;
    }
    
    .success-icon {
        font-size: 80px;
        color: #10b981;
        margin-bottom: 20px;
    }
    
    .success-box {
        background: white;
        border-radius: 16px;
        padding: 40px;
        max-width: 600px;
        margin: 0 auto;
    }
    
    .order-info {
        background: #f8fafc;
        padding: 20px;
        border-radius: 12px;
        margin: 20px 0;
        text-align: left;
    }
    
    .btn-continue {
        display: inline-block;
        padding: 12px 30px;
        background: #2563eb;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        margin: 10px;
    }
</style>

<div class="success-page">
    <div class="container">
        <div class="success-box">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>ĐẶT HÀNG THÀNH CÔNG!</h2>
            <p>Cảm ơn bạn đã đặt hàng tại SHOE_STORE</p>
            
            <div class="order-info">
                <p><strong>Mã đơn hàng:</strong> #<?php echo $order['id']; ?></p>
                <p><strong>Ngày đặt:</strong> <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
                <p><strong>Tổng tiền:</strong> <?php echo number_format($order['final_amount'], 0, ',', '.'); ?>đ</p>
                <p><strong>Phương thức:</strong> <?php echo $order['payment_method'] == 'cod' ? 'COD (Thanh toán khi nhận hàng)' : 'Chuyển khoản'; ?></p>
            </div>
            
            <p>Chúng tôi sẽ liên hệ với bạn trong thời gian sớm nhất để xác nhận đơn hàng.</p>
            
            <div>
                <a href="index.php" class="btn-continue"><i class="fas fa-home"></i> Về trang chủ</a>
                <a href="account.php" class="btn-continue"><i class="fas fa-box"></i> Xem đơn hàng</a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>