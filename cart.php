<?php
require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Xóa sản phẩm khỏi giỏ hàng
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $cart_id = $_GET['remove'];
    mysqli_query($conn, "DELETE FROM carts WHERE id = $cart_id AND user_id = $user_id");
    header('Location: cart.php');
    exit();
}

// Cập nhật số lượng
if (isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $cart_id => $qty) {
        $qty = max(1, (int)$qty);
        mysqli_query($conn, "UPDATE carts SET quantity = $qty WHERE id = $cart_id AND user_id = $user_id");
    }
    header('Location: cart.php');
    exit();
}

// Lấy danh sách giỏ hàng (bao gồm size và color)
$sql = "SELECT c.*, p.name, p.price, p.sale_price, p.image, p.stock 
        FROM carts c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = $user_id
        ORDER BY c.id DESC";
$result = mysqli_query($conn, $sql);
$cart_items = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Tính tổng tiền
$subtotal = 0;
foreach ($cart_items as $item) {
    $price = $item['sale_price'] ?: $item['price'];
    $subtotal += $price * $item['quantity'];
}

$shipping = ($subtotal > 0 && $subtotal < 500000) ? 30000 : 0;
$total = $subtotal + $shipping;

$page_title = 'Giỏ hàng - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .cart-page {
        padding: 40px 0;
    }
    
    .cart-container {
        background: white;
        border-radius: 16px;
        padding: 30px;
        margin-bottom: 30px;
    }
    
    .cart-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .cart-table th,
    .cart-table td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }
    
    .cart-table th {
        background: #f8fafc;
        font-weight: 600;
        color: #1e293b;
    }
    
    .cart-product {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .cart-product img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 8px;
    }
    
    .cart-product-info h4 {
        margin-bottom: 5px;
    }
    
    .cart-product-info h4 a {
        color: #1e293b;
        text-decoration: none;
    }
    
    .cart-product-info h4 a:hover {
        color: #2563eb;
    }
    
    .product-specs {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 5px;
    }
    
    .product-specs span {
        font-size: 12px;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    
    .cart-price {
        font-weight: 600;
        color: #2563eb;
    }
    
    .cart-quantity input {
        width: 70px;
        padding: 8px;
        text-align: center;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
    }
    
    .cart-total {
        font-weight: 700;
        font-size: 18px;
        color: #2563eb;
    }
    
    .btn-remove {
        background: none;
        border: none;
        color: #ef4444;
        cursor: pointer;
        font-size: 18px;
        transition: all 0.3s;
    }
    
    .btn-remove:hover {
        color: #dc2626;
        transform: scale(1.1);
    }
    
    .cart-summary {
        background: white;
        border-radius: 16px;
        padding: 30px;
        position: sticky;
        top: 100px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    
    .summary-row {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .summary-row.total {
        border-bottom: none;
        font-size: 20px;
        font-weight: 700;
        color: #2563eb;
        margin-top: 10px;
        padding-top: 15px;
    }
    
    .btn-checkout {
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
    
    .btn-checkout:hover {
        background: #1d4ed8;
        transform: translateY(-2px);
    }
    
    .btn-continue {
        display: inline-block;
        margin-top: 20px;
        color: #2563eb;
        text-decoration: none;
    }
    
    .btn-continue:hover {
        text-decoration: underline;
    }
    
    .empty-cart {
        text-align: center;
        padding: 60px 20px;
    }
    
    .empty-cart i {
        font-size: 80px;
        color: #cbd5e1;
        margin-bottom: 20px;
    }
    
    @media (max-width: 768px) {
        .cart-table th,
        .cart-table td {
            padding: 10px;
            display: block;
            text-align: right;
        }
        .cart-table th {
            display: none;
        }
        .cart-table td {
            position: relative;
            padding-left: 50%;
        }
        .cart-table td:before {
            content: attr(data-label);
            position: absolute;
            left: 10px;
            font-weight: bold;
        }
        .cart-product {
            justify-content: flex-end;
        }
        .product-specs {
            justify-content: flex-end;
        }
    }
</style>

<div class="cart-page">
    <div class="container">
        <h1 style="margin-bottom: 30px;"><i class="fas fa-shopping-cart"></i> Giỏ hàng của bạn</h1>
        
        <?php if(count($cart_items) > 0): ?>
        <div style="display: grid; grid-template-columns: 1fr 380px; gap: 30px;">
            <!-- Danh sách sản phẩm -->
            <div class="cart-container">
                <form method="POST">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Đơn giá</th>
                                <th>Số lượng</th>
                                <th>Thành tiền</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($cart_items as $item): 
                                $price = $item['sale_price'] ?: $item['price'];
                                $item_total = $price * $item['quantity'];
                            ?>
                            <tr>
                                <td data-label="Sản phẩm">
                                    <div class="cart-product">
                                        <img src="uploads/products/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>">
                                        <div class="cart-product-info">
                                            <h4><a href="product-detail.php?id=<?php echo $item['product_id']; ?>"><?php echo $item['name']; ?></a></h4>
                                            <div class="product-specs">
                                                <?php if($item['size']): ?>
                                                    <span><i class="fas fa-ruler"></i> Size: <?php echo $item['size']; ?></span>
                                                <?php endif; ?>
                                                <?php if($item['color']): ?>
                                                    <span><i class="fas fa-palette"></i> Màu: <?php echo $item['color']; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Đơn giá" class="cart-price">
                                    <?php echo number_format($price, 0, ',', '.'); ?>đ
                                </td>
                                <td data-label="Số lượng">
                                    <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                                           value="<?php echo $item['quantity']; ?>" 
                                           min="1" max="<?php echo $item['stock']; ?>"
                                           onchange="this.form.submit()">
                                 </td>
                                <td data-label="Thành tiền" class="cart-total">
                                    <?php echo number_format($item_total, 0, ',', '.'); ?>đ
                                 </td>
                                <td>
                                    <a href="?remove=<?php echo $item['id']; ?>" class="btn-remove" onclick="return confirm('Xóa sản phẩm này?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                 </td>
                             </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <input type="hidden" name="update_cart" value="1">
                </form>
                
                <a href="products.php" class="btn-continue">
                    <i class="fas fa-arrow-left"></i> Tiếp tục mua sắm
                </a>
            </div>
            
            <!-- Tổng đơn hàng -->
            <div class="cart-summary">
                <h3 style="margin-bottom: 20px;">Tổng đơn hàng</h3>
                
                <div class="summary-row">
                    <span>Tạm tính:</span>
                    <span><?php echo number_format($subtotal, 0, ',', '.'); ?>đ</span>
                </div>
                
                <div class="summary-row">
                    <span>Phí vận chuyển:</span>
                    <span><?php echo $shipping > 0 ? number_format($shipping, 0, ',', '.') . 'đ' : 'Miễn phí'; ?></span>
                </div>
                
                <?php if($shipping > 0): ?>
                <div class="summary-row" style="font-size: 13px; color: #64748b;">
                    <span>💡 Mua thêm <?php echo number_format(500000 - $subtotal, 0, ',', '.'); ?>đ để được freeship</span>
                </div>
                <?php endif; ?>
                
                <div class="summary-row total">
                    <span>Tổng cộng:</span>
                    <span><?php echo number_format($total, 0, ',', '.'); ?>đ</span>
                </div>
                
                <a href="checkout.php" class="btn-checkout">
                    <i class="fas fa-credit-card"></i> Tiến hành thanh toán
                </a>
            </div>
        </div>
        <?php else: ?>
        <div class="cart-container empty-cart">
            <i class="fas fa-shopping-cart"></i>
            <h3>Giỏ hàng của bạn đang trống</h3>
            <p>Hãy thêm sản phẩm vào giỏ hàng để tiếp tục mua sắm</p>
            <a href="products.php" class="btn-primary" style="display: inline-block; margin-top: 20px;">
                <i class="fas fa-store"></i> Mua sắm ngay
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>