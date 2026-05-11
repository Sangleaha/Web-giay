<?php
require_once 'config/database.php';

$page_title = 'SHOE_STORE - Cửa hàng giày chính hãng';

// Lấy sản phẩm nổi bật (featured = 1)
$sql_featured = "SELECT * FROM products WHERE featured = 1 AND status = 'active' LIMIT 8";
$result_featured = mysqli_query($conn, $sql_featured);
$featured_products = mysqli_fetch_all($result_featured, MYSQLI_ASSOC);

// Lấy sản phẩm mới nhất
$sql_new = "SELECT * FROM products WHERE status = 'active' ORDER BY created_at DESC LIMIT 8";
$result_new = mysqli_query($conn, $sql_new);
$new_products = mysqli_fetch_all($result_new, MYSQLI_ASSOC);

// Lấy sản phẩm bán chạy nhất
$sql_best = "SELECT p.*, COALESCE(SUM(od.quantity), 0) as total_sold 
              FROM products p 
              LEFT JOIN order_details od ON p.id = od.product_id 
              WHERE p.status = 'active' 
              GROUP BY p.id 
              ORDER BY total_sold DESC 
              LIMIT 8";
$result_best = mysqli_query($conn, $sql_best);
$best_products = mysqli_fetch_all($result_best, MYSQLI_ASSOC);

// Lấy banner slider
$sql_banner = "SELECT * FROM banners WHERE status = 'active' AND position = 'home_slider' ORDER BY order_number ASC";
$result_banner = mysqli_query($conn, $sql_banner);
$banners = mysqli_fetch_all($result_banner, MYSQLI_ASSOC);

// Lấy danh mục sản phẩm
$sql_categories = "SELECT * FROM categories WHERE status = 'active' LIMIT 6";
$result_categories = mysqli_query($conn, $sql_categories);
$categories = mysqli_fetch_all($result_categories, MYSQLI_ASSOC);

require_once 'includes/header.php';
?>

<style>
    /* Reset & Base */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    /* Banner Slider */
    .banner-slider {
        position: relative;
        margin-bottom: 50px;
    }
    
    .banner-item {
        height: 500px;
        background-size: cover;
        background-position: center;
        position: relative;
    }
    
    .banner-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.4);
    }
    
    .banner-content {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
        color: white;
        z-index: 1;
        width: 100%;
        padding: 0 20px;
    }
    
    .banner-content h2 {
        font-size: 48px;
        margin-bottom: 15px;
        animation: fadeInUp 0.8s ease;
    }
    
    .banner-content p {
        font-size: 20px;
        margin-bottom: 25px;
        animation: fadeInUp 1s ease;
    }
    
    .banner-content .btn {
        background: #2563eb;
        color: white;
        padding: 12px 30px;
        border-radius: 30px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-block;
        animation: fadeInUp 1.2s ease;
    }
    
    .banner-content .btn:hover {
        background: #1d4ed8;
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* Category Section */
    .categories-section {
        margin-bottom: 60px;
    }
    
    .category-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 20px;
    }
    
    .category-card {
        background: white;
        border-radius: 16px;
        padding: 25px 15px;
        text-align: center;
        text-decoration: none;
        transition: all 0.3s;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        border: 1px solid #eef2ff;
    }
    
    .category-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        border-color: #2563eb;
    }
    
    .category-icon {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, #e0f2fe, #bae6fd);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px;
        font-size: 28px;
        color: #2563eb;
        transition: all 0.3s;
    }
    
    .category-card:hover .category-icon {
        background: #2563eb;
        color: white;
        transform: scale(1.05);
    }
    
    .category-name {
        font-weight: 600;
        color: #1e293b;
        font-size: 14px;
        transition: color 0.3s;
    }
    
    .category-card:hover .category-name {
        color: #2563eb;
    }
    
    /* Section Title */
    .section-title {
        text-align: center;
        font-size: 32px;
        margin-bottom: 40px;
        color: #1e293b;
        position: relative;
        padding-bottom: 15px;
    }
    
    .section-title::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 80px;
        height: 3px;
        background: #2563eb;
        border-radius: 2px;
    }
    
    /* Product Grid */
    .product-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
        margin-bottom: 40px;
    }
    
    .product-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s;
    }
    
    .product-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
    }
    
    .product-image {
        position: relative;
        height: 250px;
        overflow: hidden;
    }
    
    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s;
    }
    
    .product-card:hover .product-image img {
        transform: scale(1.05);
    }
    
    .product-badge {
        position: absolute;
        top: 15px;
        left: 15px;
        background: #ef4444;
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        z-index: 1;
    }
    
    .product-info {
        padding: 15px;
    }
    
    .product-title {
        font-size: 16px;
        margin-bottom: 10px;
        min-height: 45px;
    }
    
    .product-title a {
        color: #1e293b;
        text-decoration: none;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .product-title a:hover {
        color: #2563eb;
    }
    
    .product-price {
        margin-bottom: 15px;
    }
    
    .current-price {
        font-size: 18px;
        font-weight: bold;
        color: #2563eb;
    }
    
    .old-price {
        font-size: 14px;
        text-decoration: line-through;
        color: #94a3b8;
        margin-left: 8px;
    }
    
    /* Nút xem chi tiết */
    .btn-view-detail {
        width: 100%;
        padding: 10px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s;
        font-weight: 500;
        text-decoration: none;
        display: inline-block;
        text-align: center;
    }
    
    .btn-view-detail:hover {
        background: #1d4ed8;
        transform: translateY(-2px);
    }
    
    /* View All Button */
    .view-all {
        text-align: center;
        margin-top: 20px;
    }
    
    .btn-view-all {
        display: inline-block;
        padding: 12px 35px;
        background: transparent;
        color: #2563eb;
        border: 2px solid #2563eb;
        border-radius: 30px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .btn-view-all:hover {
        background: #2563eb;
        color: white;
        transform: translateY(-2px);
    }
    
    /* Features Section */
    .features-section {
        background: white;
        padding: 50px 0;
        margin: 50px 0;
        border-radius: 16px;
    }
    
    .features-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 30px;
        text-align: center;
    }
    
    .feature-item i {
        font-size: 40px;
        color: #2563eb;
        margin-bottom: 15px;
        transition: all 0.3s;
    }
    
    .feature-item:hover i {
        transform: scale(1.1);
    }
    
    .feature-item h4 {
        font-size: 18px;
        margin-bottom: 8px;
        color: #1e293b;
    }
    
    .feature-item p {
        font-size: 13px;
        color: #64748b;
    }
    
    /* Responsive */
    @media (max-width: 1200px) {
        .category-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    
    @media (max-width: 1024px) {
        .product-grid {
            grid-template-columns: repeat(3, 1fr);
        }
        .features-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (max-width: 768px) {
        .banner-item {
            height: 350px;
        }
        .banner-content h2 {
            font-size: 28px;
        }
        .banner-content p {
            font-size: 16px;
        }
        .product-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .category-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .features-grid {
            grid-template-columns: 1fr;
            gap: 25px;
        }
        .section-title {
            font-size: 24px;
        }
    }
    
    @media (max-width: 480px) {
        .product-grid {
            grid-template-columns: 1fr;
        }
        .category-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .category-card {
            padding: 15px 10px;
        }
        .category-icon {
            width: 55px;
            height: 55px;
            font-size: 22px;
        }
        .category-name {
            font-size: 12px;
        }
    }
</style>

<!-- Banner Slider -->
<div class="banner-slider">
    <?php if(count($banners) > 0): ?>
        <?php foreach($banners as $banner): ?>
        <div class="banner-item" style="background-image: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('uploads/banners/<?php echo $banner['image']; ?>');">
            <div class="banner-content">
                <h2><?php echo htmlspecialchars($banner['title']); ?></h2>
                <p><?php echo htmlspecialchars($banner['subtitle']); ?></p>
                <a href="<?php echo $banner['link']; ?>" class="btn">Mua ngay</a>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="banner-item" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="banner-content">
                <h2>SHOE_STORE</h2>
                <p>Giày chính hãng - Giá tốt nhất</p>
                <a href="products.php" class="btn">Mua sắm ngay</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="container">
    <!-- Danh mục sản phẩm -->
    <?php if(count($categories) > 0): ?>
    <section class="categories-section">
        <h2 class="section-title">DANH MỤC NỔI BẬT</h2>
        <div class="category-grid">
            <?php foreach($categories as $cat): ?>
            <a href="products.php?category=<?php echo $cat['id']; ?>" class="category-card">
                <div class="category-icon">
                    <i class="fas fa-shoe-prints"></i>
                </div>
                <div class="category-name"><?php echo htmlspecialchars($cat['name']); ?></div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- Sản phẩm nổi bật -->
    <section class="section">
        <h2 class="section-title">SẢN PHẨM NỔI BẬT</h2>
        <div class="product-grid">
            <?php if(count($featured_products) > 0): ?>
                <?php foreach($featured_products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                            <img src="uploads/products/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>">
                        </a>
                        <?php if($product['sale_price']): ?>
                            <span class="product-badge">-<?php echo round((1 - $product['sale_price']/$product['price']) * 100); ?>%</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">
                            <a href="product-detail.php?id=<?php echo $product['id']; ?>"><?php echo $product['name']; ?></a>
                        </h3>
                        <div class="product-price">
                            <?php if($product['sale_price']): ?>
                                <span class="current-price"><?php echo number_format($product['sale_price'], 0, ',', '.'); ?>đ</span>
                                <span class="old-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</span>
                            <?php else: ?>
                                <span class="current-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</span>
                            <?php endif; ?>
                        </div>
                        <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn-view-detail">
                            <i class="fas fa-eye"></i> Xem chi tiết
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; grid-column: 1/-1; padding: 40px; color: #64748b;">
                    <i class="fas fa-box-open" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>Chưa có sản phẩm nổi bật</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
    
    <!-- Sản phẩm bán chạy -->
    <section class="section">
        <h2 class="section-title">SẢN PHẨM BÁN CHẠY</h2>
        <div class="product-grid">
            <?php if(count($best_products) > 0): ?>
                <?php foreach($best_products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                            <img src="uploads/products/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>">
                        </a>
                        <?php if($product['sale_price']): ?>
                            <span class="product-badge">-<?php echo round((1 - $product['sale_price']/$product['price']) * 100); ?>%</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">
                            <a href="product-detail.php?id=<?php echo $product['id']; ?>"><?php echo $product['name']; ?></a>
                        </h3>
                        <div class="product-price">
                            <?php if($product['sale_price']): ?>
                                <span class="current-price"><?php echo number_format($product['sale_price'], 0, ',', '.'); ?>đ</span>
                                <span class="old-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</span>
                            <?php else: ?>
                                <span class="current-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</span>
                            <?php endif; ?>
                        </div>
                        <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn-view-detail">
                            <i class="fas fa-eye"></i> Xem chi tiết
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; grid-column: 1/-1; padding: 40px; color: #64748b;">
                    <i class="fas fa-chart-line" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>Chưa có dữ liệu</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
    
    <!-- Sản phẩm mới -->
    <section class="section">
        <h2 class="section-title">SẢN PHẨM MỚI</h2>
        <div class="product-grid">
            <?php if(count($new_products) > 0): ?>
                <?php foreach($new_products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                            <img src="uploads/products/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>">
                        </a>
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">
                            <a href="product-detail.php?id=<?php echo $product['id']; ?>"><?php echo $product['name']; ?></a>
                        </h3>
                        <div class="product-price">
                            <span class="current-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</span>
                        </div>
                        <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn-view-detail">
                            <i class="fas fa-eye"></i> Xem chi tiết
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; grid-column: 1/-1; padding: 40px; color: #64748b;">
                    <i class="fas fa-newspaper" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>Chưa có sản phẩm mới</p>
                </div>
            <?php endif; ?>
        </div>
        <div class="view-all">
            <a href="products.php" class="btn-view-all">Xem tất cả sản phẩm →</a>
        </div>
    </section>
    
    <!-- Features -->
    <div class="features-section">
        <div class="features-grid">
            <div class="feature-item">
                <i class="fas fa-truck"></i>
                <h4>Giao hàng nhanh</h4>
                <p>Giao hàng toàn quốc từ 2-4 ngày</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-undo-alt"></i>
                <h4>Đổi trả dễ dàng</h4>
                <p>Đổi trả trong vòng 30 ngày</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-shield-alt"></i>
                <h4>Hàng chính hãng</h4>
                <p>Cam kết 100% sản phẩm chính hãng</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-headset"></i>
                <h4>Hỗ trợ 24/7</h4>
                <p>Đội ngũ hỗ trợ nhiệt tình</p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>