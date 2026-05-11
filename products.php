<?php
require_once 'config/database.php';

// Lấy tham số lọc
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Xây dựng câu truy vấn
$where = "WHERE p.status = 'active'";
if ($category_id > 0) {
    $where .= " AND p.category_id = $category_id";
}
if ($search) {
    $where .= " AND (p.name LIKE '%$search%' OR p.brand LIKE '%$search%')";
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

// Đếm tổng số sản phẩm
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

$page_title = 'Sản phẩm - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .products-page {
        padding: 40px 0;
    }
    
    .filter-sidebar {
        background: white;
        border-radius: 16px;
        padding: 20px;
        position: sticky;
        top: 100px;
    }
    
    .filter-title {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 2px solid #2563eb;
    }
    
    .filter-group {
        margin-bottom: 20px;
    }
    
    .filter-group h4 {
        font-size: 14px;
        margin-bottom: 10px;
        color: #1e293b;
    }
    
    .category-list {
        list-style: none;
    }
    
    .category-list li {
        margin-bottom: 8px;
    }
    
    .category-list a {
        text-decoration: none;
        color: #64748b;
        transition: color 0.3s;
    }
    
    .category-list a:hover,
    .category-list a.active {
        color: #2563eb;
    }
    
    .sort-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .sort-select {
        padding: 8px 15px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: white;
    }
    
    .pagination {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-top: 40px;
    }
    
    .pagination a,
    .pagination span {
        padding: 8px 15px;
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
    
    .products-layout {
        display: grid;
        grid-template-columns: 280px 1fr;
        gap: 30px;
    }
    
    @media (max-width: 768px) {
        .products-layout {
            grid-template-columns: 1fr;
        }
        .filter-sidebar {
            position: static;
        }
    }
</style>

<div class="products-page">
    <div class="container">
        <h1 style="margin-bottom: 30px;"><i class="fas fa-box"></i> Sản phẩm</h1>
        
        <div class="products-layout">
            <!-- Sidebar Filter -->
            <aside class="filter-sidebar">
                <h3 class="filter-title">Danh mục</h3>
                <ul class="category-list">
                    <li><a href="products.php" class="<?php echo $category_id == 0 ? 'active' : ''; ?>">Tất cả</a></li>
                    <?php foreach($categories as $cat): ?>
                    <li>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['category' => $cat['id'], 'page' => 1])); ?>" 
                           class="<?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                            <?php echo $cat['name']; ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </aside>
            
            <!-- Product List -->
            <div>
                <div class="sort-bar">
                    <div>Tìm thấy <strong><?php echo $total_products; ?></strong> sản phẩm</div>
                    <div>
                        <label>Sắp xếp: </label>
                        <select class="sort-select" onchange="window.location.href='?' + new URLSearchParams({...<?php echo json_encode($_GET); ?>, sort: this.value, page: 1}).toString()">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Mới nhất</option>
                            <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Giá thấp đến cao</option>
                            <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Giá cao đến thấp</option>
                            <option value="best_seller" <?php echo $sort == 'best_seller' ? 'selected' : ''; ?>>Bán chạy nhất</option>
                        </select>
                    </div>
                </div>
                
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
                
                <!-- Phân trang -->
                <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php if($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page-1])); ?>"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    
                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    for($i = $start; $i <= $end; $i++): ?>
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
                <div style="text-align: center; padding: 60px; background: white; border-radius: 16px;">
                    <i class="fas fa-box-open" style="font-size: 64px; color: #cbd5e1;"></i>
                    <h3>Không có sản phẩm nào</h3>
                    <p>Vui lòng quay lại sau</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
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
            alert('Đã thêm vào giỏ hàng!');
        } else {
            alert(data.message || 'Có lỗi xảy ra');
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>