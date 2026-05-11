<?php
require_once 'config/database.php';

// Lấy tham số tìm kiếm
$keyword = isset($_GET['keyword']) ? mysqli_real_escape_string($conn, $_GET['keyword']) : '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Xây dựng câu truy vấn
$where = "WHERE p.status = 'active'";
if ($keyword) {
    $where .= " AND (p.name LIKE '%$keyword%' OR p.brand LIKE '%$keyword%')";
}
if ($category_id > 0) {
    $where .= " AND p.category_id = $category_id";
}
if ($min_price > 0) {
    $where .= " AND p.price >= $min_price";
}
if ($max_price > 0) {
    $where .= " AND p.price <= $max_price";
}

// Sắp xếp
$order = "ORDER BY p.id DESC";
switch($sort) {
    case 'price_asc': $order = "ORDER BY p.price ASC"; break;
    case 'price_desc': $order = "ORDER BY p.price DESC"; break;
    case 'name_asc': $order = "ORDER BY p.name ASC"; break;
    case 'best_seller': $order = "ORDER BY p.sold DESC"; break;
    default: $order = "ORDER BY p.id DESC";
}

// Đếm tổng số
$count_sql = "SELECT COUNT(*) as total FROM products p $where";
$count_result = mysqli_query($conn, $count_sql);
$total_products = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_products / $limit);

// Lấy sản phẩm
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        $where 
        $order 
        LIMIT $offset, $limit";
$result = mysqli_query($conn, $sql);
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Lấy danh mục
$cat_result = mysqli_query($conn, "SELECT * FROM categories WHERE status = 'active'");
$categories = mysqli_fetch_all($cat_result, MYSQLI_ASSOC);

$page_title = 'Tìm kiếm - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .search-page {
        padding: 40px 0;
    }
    
    /* Hero Search Section */
    .search-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 20px;
        padding: 50px 30px;
        margin-bottom: 40px;
        text-align: center;
        color: white;
    }
    
    .search-hero h1 {
        font-size: 36px;
        margin-bottom: 15px;
    }
    
    .search-hero p {
        font-size: 16px;
        margin-bottom: 30px;
        opacity: 0.9;
    }
    
    .search-box-large {
        display: flex;
        gap: 15px;
        max-width: 700px;
        margin: 0 auto;
    }
    
    .search-box-large input {
        flex: 1;
        padding: 18px 20px;
        border: none;
        border-radius: 50px;
        font-size: 16px;
        outline: none;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    
    .search-box-large button {
        padding: 18px 35px;
        background: #1e293b;
        color: white;
        border: none;
        border-radius: 50px;
        cursor: pointer;
        font-size: 16px;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .search-box-large button:hover {
        background: #0f172a;
        transform: scale(1.02);
    }
    
    /* Filter Section */
    .filter-section {
        background: white;
        border-radius: 16px;
        padding: 20px;
        margin-bottom: 30px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .filter-left {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        align-items: center;
    }
    
    .filter-group {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .filter-group label {
        font-weight: 600;
        color: #1e293b;
    }
    
    .filter-group select,
    .filter-group input {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: white;
    }
    
    .btn-clear {
        background: #ef4444;
        color: white;
        padding: 8px 16px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 14px;
    }
    
    .btn-clear:hover {
        background: #dc2626;
    }
    
    .search-results {
        background: white;
        border-radius: 12px;
        padding: 15px 20px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .result-count {
        font-size: 14px;
        color: #64748b;
    }
    
    .result-count strong {
        color: #2563eb;
        font-size: 18px;
    }
    
    .sort-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
    }
    
    /* Product Grid */
    .product-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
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
    }
    
    .product-info {
        padding: 15px;
    }
    
    .product-title {
        font-size: 16px;
        margin-bottom: 10px;
        height: 45px;
        overflow: hidden;
    }
    
    .product-title a {
        color: #1e293b;
        text-decoration: none;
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
    
    .btn-add-cart {
        width: 100%;
        padding: 10px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s;
        font-weight: 500;
    }
    
    .btn-add-cart:hover {
        background: #1d4ed8;
    }
    
    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-top: 40px;
    }
    
    .pagination a,
    .pagination span {
        padding: 10px 16px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        text-decoration: none;
        color: #475569;
        transition: all 0.3s;
    }
    
    .pagination a:hover {
        background: #2563eb;
        color: white;
        border-color: #2563eb;
    }
    
    .pagination .active {
        background: #2563eb;
        color: white;
        border-color: #2563eb;
    }
    
    /* No results */
    .no-results {
        text-align: center;
        padding: 80px 20px;
        background: white;
        border-radius: 16px;
    }
    
    .no-results i {
        font-size: 80px;
        color: #cbd5e1;
        margin-bottom: 20px;
    }
    
    .no-results h3 {
        font-size: 24px;
        margin-bottom: 10px;
    }
    
    /* Responsive */
    @media (max-width: 1024px) {
        .product-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    
    @media (max-width: 768px) {
        .product-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .search-hero h1 {
            font-size: 28px;
        }
        
        .search-box-large {
            flex-direction: column;
        }
        
        .filter-section {
            flex-direction: column;
            align-items: stretch;
        }
        
        .filter-left {
            flex-direction: column;
            align-items: stretch;
        }
        
        .filter-group {
            justify-content: space-between;
        }
    }
    
    @media (max-width: 480px) {
        .product-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="search-page">
    <div class="container">
        <!-- Hero Search Box -->
        <div class="search-hero">
            <h1><i class="fas fa-search"></i> Tìm kiếm sản phẩm</h1>
            <p>Hàng ngàn sản phẩm chất lượng đang chờ bạn</p>
            
            <form method="GET" action="search.php">
                <div class="search-box-large">
                    <input type="text" name="keyword" placeholder="Nhập tên sản phẩm, thương hiệu..." value="<?php echo htmlspecialchars($keyword); ?>" autocomplete="off">
                    <button type="submit"><i class="fas fa-search"></i> Tìm kiếm</button>
                </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-left">
                <div class="filter-group">
                    <label>📂 Danh mục:</label>
                    <select name="category" onchange="this.form.submit()">
                        <option value="0">Tất cả</option>
                        <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo $cat['name']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>💰 Giá từ:</label>
                    <input type="number" name="min_price" placeholder="0" value="<?php echo $min_price ?: ''; ?>" onchange="this.form.submit()">
                </div>
                
                <div class="filter-group">
                    <label>Đến:</label>
                    <input type="number" name="max_price" placeholder="10.000.000" value="<?php echo $max_price ?: ''; ?>" onchange="this.form.submit()">
                </div>
                
                <div class="filter-group">
                    <label>📊 Sắp xếp:</label>
                    <select name="sort" onchange="this.form.submit()">
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Mới nhất</option>
                        <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Giá thấp đến cao</option>
                        <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Giá cao đến thấp</option>
                        <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>Tên A-Z</option>
                        <option value="best_seller" <?php echo $sort == 'best_seller' ? 'selected' : ''; ?>>Bán chạy nhất</option>
                    </select>
                </div>
            </div>
            
            <?php if($keyword || $category_id || $min_price || $max_price): ?>
            <a href="search.php" class="btn-clear"><i class="fas fa-times"></i> Xóa bộ lọc</a>
            <?php endif; ?>
        </div>
        </form>
        
        <!-- Results Info -->
        <div class="search-results">
            <div class="result-count">
                🔍 Tìm thấy <strong><?php echo $total_products; ?></strong> sản phẩm
                <?php if($keyword): ?>
                    cho từ khóa "<strong><?php echo htmlspecialchars($keyword); ?></strong>"
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Products Grid -->
        <?php if(count($products) > 0): ?>
        <div class="product-grid">
            <?php foreach($products as $product): ?>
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
                    <button class="btn-add-cart" onclick="addToCart(<?php echo $product['id']; ?>)">
                        <i class="fas fa-shopping-cart"></i> Thêm vào giỏ
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php if($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page-1])); ?>"><i class="fas fa-chevron-left"></i></a>
            <?php endif; ?>
            
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            for($i = $start_page; $i <= $end_page; $i++): ?>
                <?php if($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if($page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page+1])); ?>"><i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <div class="no-results">
            <i class="fas fa-search"></i>
            <h3>Không tìm thấy sản phẩm nào</h3>
            <p>Vui lòng thử lại với từ khóa khác hoặc xem tất cả sản phẩm</p>
            <a href="products.php" class="btn-primary" style="display: inline-block; margin-top: 20px;">
                <i class="fas fa-store"></i> Xem tất cả sản phẩm
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function addToCart(productId) {
    <?php if(!isset($_SESSION['user_id'])): ?>
        if(confirm('Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng!')) {
            window.location.href = 'login.php';
        }
        return;
    <?php endif; ?>
    
    fetch('ajax/add_to_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: productId, quantity: 1 })
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            const cartCount = document.querySelector('.cart-count');
            if(cartCount) cartCount.textContent = data.cart_count;
            alert('✅ Đã thêm vào giỏ hàng!');
        } else {
            alert(data.message || '❌ Có lỗi xảy ra');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Có lỗi xảy ra!');
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>