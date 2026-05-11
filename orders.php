<?php
require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Lấy danh sách đơn hàng
$sql = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);
$orders = mysqli_fetch_all($result, MYSQLI_ASSOC);

$page_title = 'Đơn hàng của tôi - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .orders-page {
        padding: 40px 0;
    }
    
    .orders-layout {
        display: grid;
        grid-template-columns: 280px 1fr;
        gap: 30px;
    }
    
    /* Sidebar */
    .orders-sidebar {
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
    
    /* Orders Content */
    .orders-content {
        background: white;
        border-radius: 16px;
        padding: 30px;
    }
    
    .order-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        margin-bottom: 20px;
        overflow: hidden;
    }
    
    .order-header {
        background: #f8fafc;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .order-id {
        font-weight: 600;
        color: #1e293b;
    }
    
    .order-date {
        color: #64748b;
        font-size: 13px;
    }
    
    .order-status {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
    }
    
    .status-pending {
        background: #fef3c7;
        color: #d97706;
    }
    
    .status-confirmed {
        background: #dbeafe;
        color: #2563eb;
    }
    
    .status-shipping {
        background: #e0e7ff;
        color: #4338ca;
    }
    
    .status-delivered {
        background: #d1fae5;
        color: #059669;
    }
    
    .status-cancelled {
        background: #fee2e2;
        color: #dc2626;
    }
    
    .order-body {
        padding: 20px;
    }
    
    .order-product {
        display: flex;
        gap: 15px;
        padding: 10px 0;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .order-product:last-child {
        border-bottom: none;
    }
    
    .order-product img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 8px;
    }
    
    .order-product-info {
        flex: 1;
    }
    
    .order-product-name {
        font-weight: 600;
        margin-bottom: 5px;
    }
    
    .order-product-meta {
        font-size: 13px;
        color: #64748b;
    }
    
    .order-product-price {
        font-weight: 600;
        color: #2563eb;
    }
    
    .order-footer {
        background: #f8fafc;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top: 1px solid #e2e8f0;
    }
    
    .order-total {
        font-size: 18px;
        font-weight: 700;
        color: #2563eb;
    }
    
    .btn-view-detail {
        background: none;
        border: none;
        color: #2563eb;
        cursor: pointer;
        font-weight: 500;
    }
    
    .order-detail {
        display: none;
        background: #f8fafc;
        padding: 20px;
        border-top: 1px solid #e2e8f0;
    }
    
    .order-detail.show {
        display: block;
    }
    
    .empty-orders {
        text-align: center;
        padding: 60px 20px;
    }
    
    .empty-orders i {
        font-size: 64px;
        color: #cbd5e1;
        margin-bottom: 20px;
    }
    
    @media (max-width: 768px) {
        .orders-layout {
            grid-template-columns: 1fr;
        }
        
        .order-header {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<div class="orders-page">
    <div class="container">
        <h1 style="margin-bottom: 30px;"><i class="fas fa-box"></i> Đơn hàng của tôi</h1>
        
        <div class="orders-layout">
            <!-- Sidebar -->
            <aside class="orders-sidebar">
                <div class="user-avatar">
                    <div class="avatar-circle">
                        <?php 
                        $user_result = mysqli_query($conn, "SELECT fullname FROM users WHERE id = $user_id");
                        if ($user_result && mysqli_num_rows($user_result) > 0) {
                            $user_data = mysqli_fetch_assoc($user_result);
                            echo strtoupper(substr($user_data['fullname'], 0, 1));
                        } else {
                            echo 'U';
                        }
                        ?>
                    </div>
                </div>
                
                <ul class="sidebar-menu-account">
                    <li>
                        <a href="account.php">
                            <i class="fas fa-user"></i> Thông tin tài khoản
                        </a>
                    </li>
                    <li class="active">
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
            
            <!-- Orders List -->
            <div class="orders-content">
                <?php if(count($orders) > 0): ?>
                    <?php foreach($orders as $order): 
                        // Lấy chi tiết sản phẩm trong đơn hàng
                        $detail_sql = "SELECT od.*, p.image 
                                       FROM order_details od 
                                       LEFT JOIN products p ON od.product_id = p.id 
                                       WHERE od.order_id = " . $order['id'];
                        $detail_result = mysqli_query($conn, $detail_sql);
                        $details = mysqli_fetch_all($detail_result, MYSQLI_ASSOC);
                        
                        // Trạng thái
                        $status_class = '';
                        $status_text = '';
                        switch($order['order_status']) {
                            case 'pending': $status_class = 'status-pending'; $status_text = '⏳ Chờ xác nhận'; break;
                            case 'confirmed': $status_class = 'status-confirmed'; $status_text = '✅ Đã xác nhận'; break;
                            case 'shipping': $status_class = 'status-shipping'; $status_text = '🚚 Đang giao'; break;
                            case 'delivered': $status_class = 'status-delivered'; $status_text = '✔️ Đã giao'; break;
                            case 'cancelled': $status_class = 'status-cancelled'; $status_text = '❌ Đã hủy'; break;
                            default: $status_class = 'status-pending'; $status_text = $order['order_status'];
                        }
                    ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <span class="order-id">Mã đơn: #<?php echo $order['id']; ?></span>
                                <span class="order-date"> | <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                            </div>
                            <div>
                                <span class="order-status <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                            </div>
                        </div>
                        
                        <div class="order-body">
                            <?php foreach($details as $detail): ?>
                            <div class="order-product">
                                <img src="uploads/products/<?php echo $detail['image']; ?>" alt="<?php echo $detail['product_name']; ?>" onerror="this.src='assets/images/no-image.png'">
                                <div class="order-product-info">
                                    <div class="order-product-name"><?php echo htmlspecialchars($detail['product_name']); ?></div>
                                    <div class="order-product-meta">
                                        Size: <?php echo $detail['size'] ?: '...'; ?> | Số lượng: <?php echo $detail['quantity']; ?>
                                    </div>
                                </div>
                                <div class="order-product-price">
                                    <?php echo number_format($detail['price'] * $detail['quantity'], 0, ',', '.'); ?>đ
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="order-footer">
                            <div>
                                <button class="btn-view-detail" onclick="toggleDetail(<?php echo $order['id']; ?>)">
                                    <i class="fas fa-eye"></i> Xem chi tiết
                                </button>
                            </div>
                            <div class="order-total">
                                Tổng: <?php echo number_format($order['final_amount'], 0, ',', '.'); ?>đ
                            </div>
                        </div>
                        
                        <div class="order-detail" id="detail-<?php echo $order['id']; ?>">
                            <h4>Thông tin giao hàng</h4>
                            <p><strong>Người nhận:</strong> <?php echo htmlspecialchars($order['fullname']); ?></p>
                            <p><strong>SĐT:</strong> <?php echo $order['phone']; ?></p>
                            <p><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
                            <p><strong>Phương thức:</strong> <?php echo $order['payment_method'] == 'cod' ? 'COD (Thanh toán khi nhận hàng)' : 'Chuyển khoản'; ?></p>
                            <?php if($order['note']): ?>
                                <p><strong>Ghi chú:</strong> <?php echo htmlspecialchars($order['note']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-orders">
                        <i class="fas fa-box-open"></i>
                        <h3>Chưa có đơn hàng nào</h3>
                        <p>Bạn chưa đặt bất kỳ đơn hàng nào tại SHOE_STORE</p>
                        <a href="products.php" class="btn-primary" style="display: inline-block; margin-top: 20px;">
                            <i class="fas fa-store"></i> Mua sắm ngay
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function toggleDetail(orderId) {
    const detail = document.getElementById('detail-' + orderId);
    if (detail) {
        detail.classList.toggle('show');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>