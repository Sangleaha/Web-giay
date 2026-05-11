<?php
require_once 'config/database.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Lấy thông tin sản phẩm
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = $product_id AND p.status = 'active'";
$result = mysqli_query($conn, $sql);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    header('Location: index.php');
    exit();
}

// Lấy danh sách ảnh gallery
$gallery_images = [];
if (!empty($product['gallery'])) {
    $gallery_images = explode(',', $product['gallery']);
}

// Lấy sản phẩm liên quan
$sql_relate = "SELECT * FROM products 
               WHERE category_id = {$product['category_id']} 
               AND id != $product_id 
               AND status = 'active' 
               LIMIT 4";
$result_relate = mysqli_query($conn, $sql_relate);
$related_products = mysqli_fetch_all($result_relate, MYSQLI_ASSOC);

// Lấy đánh giá sản phẩm (chỉ approved)
$sql_reviews = "SELECT r.*, u.fullname 
                FROM reviews r 
                LEFT JOIN users u ON r.user_id = u.id 
                WHERE r.product_id = $product_id AND r.status = 'approved'
                ORDER BY r.created_at DESC";
$result_reviews = mysqli_query($conn, $sql_reviews);
$reviews = mysqli_fetch_all($result_reviews, MYSQLI_ASSOC);

// Tính rating trung bình
$avg_rating = 0;
$total_reviews = count($reviews);
if($total_reviews > 0) {
    $sum = array_sum(array_column($reviews, 'rating'));
    $avg_rating = round($sum / $total_reviews, 1);
}

// Đếm số lượng theo từng sao
$rating_counts = [5=>0, 4=>0, 3=>0, 2=>0, 1=>0];
foreach($reviews as $review) {
    $rating_counts[$review['rating']]++;
}

$page_title = $product['name'] . ' - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .product-detail-page {
        padding: 40px 0;
    }
    
    .product-detail-wrapper {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 50px;
        background: white;
        border-radius: 16px;
        padding: 30px;
        margin-bottom: 40px;
    }
    
    .product-gallery {
        position: sticky;
        top: 100px;
    }
    
    .main-image {
        width: 100%;
        border-radius: 16px;
        overflow: hidden;
        background: #f8fafc;
        margin-bottom: 15px;
    }
    
    .main-image img {
        width: 100%;
        height: auto;
        object-fit: cover;
    }
    
    .gallery-thumbs {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .thumb-item {
        width: 80px;
        height: 80px;
        cursor: pointer;
        border: 2px solid transparent;
        border-radius: 8px;
        overflow: hidden;
        transition: all 0.3s;
    }
    
    .thumb-item:hover {
        border-color: #2563eb;
        transform: scale(1.05);
    }
    
    .thumb-item.active {
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37,99,235,0.3);
    }
    
    .thumb-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .product-title {
        font-size: 28px;
        margin-bottom: 15px;
        color: #1e293b;
    }
    
    .product-meta {
        display: flex;
        gap: 20px;
        margin-bottom: 20px;
        color: #64748b;
        font-size: 14px;
    }
    
    .rating-summary {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }
    
    .stars {
        color: #f59e0b;
    }
    
    .price-box {
        margin-bottom: 20px;
    }
    
    .sale-price {
        font-size: 32px;
        font-weight: bold;
        color: #2563eb;
    }
    
    .original-price {
        font-size: 20px;
        text-decoration: line-through;
        color: #94a3b8;
        margin-left: 15px;
    }
    
    .discount-badge {
        background: #ef4444;
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 14px;
        margin-left: 15px;
    }
    
    .product-description {
        margin: 20px 0;
        padding: 20px 0;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .product-description h3 {
        margin-bottom: 10px;
        font-size: 18px;
    }
    
    .option-group {
        margin-bottom: 20px;
    }
    
    .option-group label {
        display: block;
        margin-bottom: 10px;
        font-weight: 600;
    }
    
    .option-group label .required {
        color: #ef4444;
        margin-left: 5px;
    }
    
    .size-options, .color-options {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .size-btn, .color-btn {
        padding: 10px 24px;
        border: 1px solid #cbd5e1;
        background: white;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 14px;
    }
    
    .size-btn:hover, .color-btn:hover {
        border-color: #2563eb;
        color: #2563eb;
    }
    
    .size-btn.active, .color-btn.active {
        background: #2563eb;
        color: white;
        border-color: #2563eb;
    }
    
    .error-message {
        color: #ef4444;
        font-size: 13px;
        margin-top: 5px;
        display: none;
    }
    
    .error-message.show {
        display: block;
    }
    
    .quantity-selector {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .quantity-selector button {
        width: 40px;
        height: 40px;
        border: 1px solid #cbd5e1;
        background: white;
        cursor: pointer;
        font-size: 18px;
        border-radius: 8px;
    }
    
    .quantity-selector input {
        width: 70px;
        height: 40px;
        text-align: center;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
    }
    
    .btn-add-cart-large {
        width: 100%;
        padding: 15px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 18px;
        font-weight: 600;
        cursor: pointer;
        margin: 20px 0;
        transition: all 0.3s;
    }
    
    .btn-add-cart-large:hover {
        background: #1d4ed8;
        transform: translateY(-2px);
    }
    
    .stock-status {
        margin-top: 15px;
    }
    
    .in-stock {
        color: #10b981;
        font-weight: 500;
    }
    
    .out-stock {
        color: #ef4444;
        font-weight: 500;
    }
    
    .reviews-section {
        background: white;
        border-radius: 16px;
        padding: 30px;
        margin-top: 30px;
    }
    
    .review-summary {
        display: flex;
        align-items: center;
        gap: 40px;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 1px solid #e2e8f0;
        flex-wrap: wrap;
    }
    
    .rating-box {
        text-align: center;
    }
    
    .rating-number {
        font-size: 48px;
        font-weight: bold;
        color: #1e293b;
    }
    
    .rating-stars {
        color: #f59e0b;
        margin: 5px 0;
    }
    
    .rating-bars {
        flex: 1;
        min-width: 200px;
    }
    
    .rating-bar-item {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
    }
    
    .rating-bar-label {
        width: 35px;
        font-size: 13px;
    }
    
    .rating-bar-bg {
        flex: 1;
        height: 8px;
        background: #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    
    .rating-bar-fill {
        height: 100%;
        background: #f59e0b;
        border-radius: 10px;
    }
    
    .rating-bar-count {
        width: 35px;
        font-size: 13px;
        color: #64748b;
    }
    
    .review-item {
        padding: 20px 0;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .review-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .reviewer-name {
        font-weight: 600;
        font-size: 16px;
    }
    
    .review-date {
        font-size: 12px;
        color: #64748b;
    }
    
    .review-rating {
        color: #f59e0b;
        margin-bottom: 10px;
    }
    
    .review-comment {
        color: #475569;
        line-height: 1.6;
    }
    
    .star-rating-input i {
        font-size: 28px;
        cursor: pointer;
        color: #cbd5e1;
        margin-right: 8px;
        transition: all 0.2s;
    }
    
    .star-rating-input i:hover,
    .star-rating-input i.active {
        color: #f59e0b;
    }
    
    @media (max-width: 768px) {
        .product-detail-wrapper {
            grid-template-columns: 1fr;
            gap: 30px;
        }
        .review-summary {
            flex-direction: column;
            align-items: flex-start;
        }
        .thumb-item {
            width: 60px;
            height: 60px;
        }
    }
</style>

<div class="product-detail-page">
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb" style="margin-bottom: 20px;">
            <a href="index.php">Trang chủ</a> / 
            <a href="products.php">Sản phẩm</a> / 
            <span><?php echo $product['name']; ?></span>
        </div>
        
        <!-- Product Detail -->
        <div class="product-detail-wrapper">
            <div class="product-gallery">
                <div class="main-image">
                    <img id="mainImage" src="uploads/products/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>">
                </div>
                
                <?php if(count($gallery_images) > 0): ?>
                <div class="gallery-thumbs">
                    <?php foreach($gallery_images as $index => $img): ?>
                    <div class="thumb-item <?php echo $index == 0 ? 'active' : ''; ?>" onclick="changeMainImage('uploads/products/<?php echo $img; ?>', this)">
                        <img src="uploads/products/<?php echo $img; ?>" alt="Thumbnail <?php echo $index+1; ?>">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="product-info-detail">
                <h1 class="product-title"><?php echo $product['name']; ?></h1>
                
                <div class="product-meta">
                    <span>🏷️ <?php echo $product['brand'] ?? 'No Brand'; ?></span>
                    <span>📦 Đã bán: <?php echo number_format($product['sold']); ?></span>
                </div>
                
                <div class="rating-summary">
                    <div class="stars">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <?php if($i <= $avg_rating): ?>
                                <i class="fas fa-star"></i>
                            <?php elseif($i - 0.5 <= $avg_rating): ?>
                                <i class="fas fa-star-half-alt"></i>
                            <?php else: ?>
                                <i class="far fa-star"></i>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <span>(<?php echo $total_reviews; ?> đánh giá)</span>
                </div>
                
                <div class="price-box">
                    <?php if($product['sale_price']): ?>
                        <span class="sale-price"><?php echo number_format($product['sale_price'], 0, ',', '.'); ?>đ</span>
                        <span class="original-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</span>
                        <span class="discount-badge">-<?php echo round((1 - $product['sale_price']/$product['price']) * 100); ?>%</span>
                    <?php else: ?>
                        <span class="sale-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</span>
                    <?php endif; ?>
                </div>
                
                <div class="product-description">
                    <h3>Mô tả sản phẩm</h3>
                    <p><?php echo nl2br($product['description']); ?></p>
                </div>
                
                <?php if($product['stock'] > 0): ?>
                    <!-- Size - Bắt buộc chọn -->
                    <?php if($product['size']): ?>
                    <div class="option-group" id="size-group">
                        <label>📏 Kích cỡ: <span class="required">*</span></label>
                        <div class="size-options">
                            <?php 
                            $sizes = explode(',', $product['size']);
                            foreach($sizes as $size): 
                                $size = trim($size);
                            ?>
                                <button class="size-btn" data-value="<?php echo $size; ?>"><?php echo $size; ?></button>
                            <?php endforeach; ?>
                        </div>
                        <div class="error-message" id="size-error">Vui lòng chọn kích cỡ</div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Màu sắc - Bắt buộc chọn -->
                    <?php if($product['color']): ?>
                    <div class="option-group" id="color-group">
                        <label>🎨 Màu sắc: <span class="required">*</span></label>
                        <div class="color-options">
                            <?php 
                            $colors = explode(',', $product['color']);
                            foreach($colors as $color): 
                                $color = trim($color);
                            ?>
                                <button class="color-btn" data-value="<?php echo $color; ?>"><?php echo $color; ?></button>
                            <?php endforeach; ?>
                        </div>
                        <div class="error-message" id="color-error">Vui lòng chọn màu sắc</div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Số lượng -->
                    <div class="option-group">
                        <label>🔢 Số lượng:</label>
                        <div class="quantity-selector">
                            <button class="qty-minus">-</button>
                            <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                            <button class="qty-plus">+</button>
                        </div>
                    </div>
                    
                    <button class="btn-add-cart-large" onclick="addToCartDetail()">
                        <i class="fas fa-shopping-cart"></i> Thêm vào giỏ hàng
                    </button>
                    
                    <div class="stock-status">
                        <span class="in-stock"><i class="fas fa-check-circle"></i> Còn hàng (<?php echo $product['stock']; ?> sản phẩm)</span>
                    </div>
                <?php else: ?>
                    <button class="btn-add-cart-large" style="background: #94a3b8; cursor: not-allowed;" disabled>
                        <i class="fas fa-times"></i> Hết hàng
                    </button>
                    <div class="stock-status">
                        <span class="out-stock"><i class="fas fa-times-circle"></i> Sản phẩm tạm thời hết hàng</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if(count($related_products) > 0): ?>
        <section class="section">
            <h2 class="section-title">SẢN PHẨM LIÊN QUAN</h2>
            <div class="product-grid">
                <?php foreach($related_products as $rel): ?>
                <div class="product-card">
                    <div class="product-image">
                        <a href="product-detail.php?id=<?php echo $rel['id']; ?>">
                            <img src="uploads/products/<?php echo $rel['image']; ?>" alt="<?php echo $rel['name']; ?>">
                        </a>
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">
                            <a href="product-detail.php?id=<?php echo $rel['id']; ?>"><?php echo $rel['name']; ?></a>
                        </h3>
                        <div class="product-price">
                            <span class="current-price"><?php echo number_format($rel['price'], 0, ',', '.'); ?>đ</span>
                        </div>
                        <button class="btn-add-cart" onclick="window.location.href='product-detail.php?id=<?php echo $rel['id']; ?>'">
                            Xem chi tiết
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        
        <!-- Reviews Section -->
        <div class="reviews-section">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-star" style="color: #f59e0b;"></i> Đánh giá sản phẩm</h3>
            
            <div class="review-summary">
                <div class="rating-box">
                    <div class="rating-number"><?php echo number_format($avg_rating, 1); ?></div>
                    <div class="rating-stars">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <?php if($i <= $avg_rating): ?>
                                <i class="fas fa-star"></i>
                            <?php elseif($i - 0.5 <= $avg_rating): ?>
                                <i class="fas fa-star-half-alt"></i>
                            <?php else: ?>
                                <i class="far fa-star"></i>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <div style="font-size: 13px; color: #64748b;"><?php echo $total_reviews; ?> đánh giá</div>
                </div>
                
                <div class="rating-bars">
                    <?php for($star = 5; $star >= 1; $star--): ?>
                        <?php $count = $rating_counts[$star]; $percent = $total_reviews > 0 ? ($count / $total_reviews) * 100 : 0; ?>
                        <div class="rating-bar-item">
                            <span class="rating-bar-label"><?php echo $star; ?> <i class="fas fa-star" style="color: #f59e0b;"></i></span>
                            <div class="rating-bar-bg">
                                <div class="rating-bar-fill" style="width: <?php echo $percent; ?>%;"></div>
                            </div>
                            <span class="rating-bar-count"><?php echo $count; ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
            
            <div id="reviews_list">
                <?php if($total_reviews > 0): ?>
                    <?php foreach($reviews as $review): ?>
                    <div class="review-item">
                        <div class="review-header">
                            <span class="reviewer-name"><?php echo htmlspecialchars($review['fullname']); ?></span>
                            <span class="review-date"><?php echo date('d/m/Y', strtotime($review['created_at'])); ?></span>
                        </div>
                        <div class="review-rating">
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <?php if($i <= $review['rating']): ?>
                                    <i class="fas fa-star"></i>
                                <?php else: ?>
                                    <i class="far fa-star"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        <div class="review-comment">
                            <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #64748b;">
                        <i class="far fa-comment-dots" style="font-size: 48px; margin-bottom: 15px;"></i>
                        <p>Chưa có đánh giá nào cho sản phẩm này</p>
                        <p style="font-size: 14px;">Hãy là người đầu tiên đánh giá!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if(isset($_SESSION['user_id'])): ?>
            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                <h4 style="margin-bottom: 20px;"><i class="fas fa-edit"></i> Viết đánh giá của bạn</h4>
                
                <div id="review_message" style="margin-bottom: 15px;"></div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">Chất lượng sản phẩm:</label>
                    <div class="star-rating-input">
                        <i class="far fa-star" data-rating="1"></i>
                        <i class="far fa-star" data-rating="2"></i>
                        <i class="far fa-star" data-rating="3"></i>
                        <i class="far fa-star" data-rating="4"></i>
                        <i class="far fa-star" data-rating="5"></i>
                        <span id="rating_text" style="margin-left: 15px; color: #64748b;">Chọn số sao</span>
                    </div>
                    <input type="hidden" id="rating_value" value="0">
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">Nội dung đánh giá:</label>
                    <textarea id="review_comment" rows="4" style="width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px;" placeholder="Chia sẻ cảm nhận thực tế của bạn về sản phẩm..."></textarea>
                </div>
                
                <button type="button" id="submit_review_btn" class="btn-primary" style="padding: 12px 25px;">
                    <i class="fas fa-paper-plane"></i> Gửi đánh giá
                </button>
            </div>
            <?php else: ?>
            <div style="margin-top: 30px; padding: 25px; background: #f8fafc; border-radius: 12px; text-align: center;">
                <i class="fas fa-user-lock" style="font-size: 32px; color: #94a3b8; margin-bottom: 10px;"></i>
                <p>Vui lòng <a href="login.php" style="color: #2563eb;">đăng nhập</a> để đánh giá sản phẩm này</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Đổi ảnh chính khi click vào thumbnail
function changeMainImage(src, element) {
    document.getElementById('mainImage').src = src;
    document.querySelectorAll('.thumb-item').forEach(thumb => {
        thumb.classList.remove('active');
    });
    if (element) {
        element.classList.add('active');
    }
}

// Xử lý chọn size
document.querySelectorAll('.size-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('size-error')?.classList.remove('show');
    });
});

// Xử lý chọn màu
document.querySelectorAll('.color-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('color-error')?.classList.remove('show');
    });
});

// Xử lý số lượng
const qtyInput = document.getElementById('quantity');
document.querySelector('.qty-minus')?.addEventListener('click', () => {
    let val = parseInt(qtyInput.value);
    if (val > 1) qtyInput.value = val - 1;
});
document.querySelector('.qty-plus')?.addEventListener('click', () => {
    let val = parseInt(qtyInput.value);
    if (val < <?php echo $product['stock']; ?>) qtyInput.value = val + 1;
});

// Thêm vào giỏ hàng - CÓ KIỂM TRA SIZE VÀ MÀU
function addToCartDetail() {
    <?php if(!isset($_SESSION['user_id'])): ?>
        if(confirm('Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng!')) {
            window.location.href = 'login.php';
        }
        return;
    <?php endif; ?>
    
    let hasError = false;
    const sizeBtn = document.querySelector('.size-btn.active');
    const colorBtn = document.querySelector('.color-btn.active');
    const quantity = document.getElementById('quantity').value;
    
    // Kiểm tra size (nếu sản phẩm có size)
    <?php if($product['size']): ?>
    if (!sizeBtn) {
        document.getElementById('size-error')?.classList.add('show');
        hasError = true;
    } else {
        document.getElementById('size-error')?.classList.remove('show');
    }
    <?php endif; ?>
    
    // Kiểm tra màu (nếu sản phẩm có màu)
    <?php if($product['color']): ?>
    if (!colorBtn) {
        document.getElementById('color-error')?.classList.add('show');
        hasError = true;
    } else {
        document.getElementById('color-error')?.classList.remove('show');
    }
    <?php endif; ?>
    
    if (hasError) {
        alert('❌ Vui lòng chọn đầy đủ thông tin (kích cỡ và màu sắc) trước khi thêm vào giỏ hàng!');
        return;
    }
    
    const size = sizeBtn ? sizeBtn.dataset.value : '';
    const color = colorBtn ? colorBtn.dataset.value : '';
    
    fetch('ajax/add_to_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            product_id: <?php echo $product['id']; ?>,
            size: size,
            color: color,
            quantity: parseInt(quantity)
        })
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            const cartCount = document.querySelector('.cart-count');
            if(cartCount) cartCount.textContent = data.cart_count;
            alert('✅ Đã thêm vào giỏ hàng thành công!');
        } else {
            alert('❌ ' + (data.message || 'Có lỗi xảy ra'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Có lỗi xảy ra, vui lòng thử lại!');
    });
}

// Xử lý đánh giá sao
document.querySelectorAll('.star-rating-input i').forEach(star => {
    star.addEventListener('mouseenter', function() {
        let rating = this.dataset.rating;
        document.querySelectorAll('.star-rating-input i').forEach(s => {
            if(s.dataset.rating <= rating) {
                s.style.color = '#fbbf24';
            } else {
                s.style.color = '#cbd5e1';
            }
        });
    });
    
    star.addEventListener('mouseleave', function() {
        let currentRating = document.getElementById('rating_value').value;
        document.querySelectorAll('.star-rating-input i').forEach(s => {
            if(currentRating > 0 && s.dataset.rating <= currentRating) {
                s.style.color = '#f59e0b';
            } else {
                s.style.color = '#cbd5e1';
            }
        });
    });
    
    star.addEventListener('click', function() {
        let rating = this.dataset.rating;
        document.getElementById('rating_value').value = rating;
        
        document.querySelectorAll('.star-rating-input i').forEach(s => {
            if(s.dataset.rating <= rating) {
                s.classList.remove('far');
                s.classList.add('fas');
                s.classList.add('active');
                s.style.color = '#f59e0b';
            } else {
                s.classList.remove('fas');
                s.classList.add('far');
                s.classList.remove('active');
                s.style.color = '#cbd5e1';
            }
        });
        
        const rating_texts = ['', '⭐ Rất tệ', '⭐ Không hài lòng', '⭐ Bình thường', '⭐ Hài lòng', '⭐ Rất tốt'];
        document.getElementById('rating_text').innerHTML = rating_texts[rating];
    });
});

// Gửi đánh giá
document.getElementById('submit_review_btn')?.addEventListener('click', function() {
    const rating = document.getElementById('rating_value').value;
    const comment = document.getElementById('review_comment').value;
    const messageDiv = document.getElementById('review_message');
    
    if(rating == 0) {
        messageDiv.innerHTML = '<div class="alert alert-danger">⭐ Vui lòng chọn số sao đánh giá!</div>';
        return;
    }
    
    if(comment.trim() == '') {
        messageDiv.innerHTML = '<div class="alert alert-danger">📝 Vui lòng nhập nội dung đánh giá!</div>';
        return;
    }
    
    if(comment.trim().length < 10) {
        messageDiv.innerHTML = '<div class="alert alert-danger">📝 Nội dung đánh giá phải có ít nhất 10 ký tự!</div>';
        return;
    }
    
    messageDiv.innerHTML = '<div class="alert alert-info">⏳ Đang gửi đánh giá...</div>';
    
    fetch('ajax/add_review.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            product_id: <?php echo $product_id; ?>,
            rating: parseInt(rating),
            comment: comment
        })
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            messageDiv.innerHTML = '<div class="alert alert-success">✅ ' + data.message + '</div>';
            document.getElementById('rating_value').value = 0;
            document.getElementById('review_comment').value = '';
            document.querySelectorAll('.star-rating-input i').forEach(s => {
                s.classList.remove('fas', 'active');
                s.classList.add('far');
                s.style.color = '#cbd5e1';
            });
            document.getElementById('rating_text').innerHTML = 'Chọn số sao';
            setTimeout(() => location.reload(), 2000);
        } else {
            messageDiv.innerHTML = '<div class="alert alert-danger">❌ ' + data.message + '</div>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        messageDiv.innerHTML = '<div class="alert alert-danger">❌ Có lỗi xảy ra, vui lòng thử lại!</div>';
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>