<?php
$page_title = 'Giới thiệu - SHOE_STORE';
require_once 'includes/header.php';
?>

<style>
    .about-page {
        padding: 40px 0;
    }
    
    .hero-section {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 60px 0;
        text-align: center;
        border-radius: 20px;
        margin-bottom: 40px;
    }
    
    .hero-section h1 {
        font-size: 48px;
        margin-bottom: 15px;
    }
    
    .hero-section p {
        font-size: 18px;
        opacity: 0.9;
    }
    
    .mission-section {
        background: white;
        border-radius: 20px;
        padding: 40px;
        margin-bottom: 40px;
        text-align: center;
    }
    
    .mission-icon {
        width: 80px;
        height: 80px;
        background: #e0f2fe;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        font-size: 40px;
        color: #2563eb;
    }
    
    .mission-title {
        font-size: 28px;
        margin-bottom: 20px;
        color: #1e293b;
    }
    
    .mission-text {
        color: #64748b;
        line-height: 1.8;
        max-width: 800px;
        margin: 0 auto;
    }
    
    .values-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 30px;
        margin-bottom: 40px;
    }
    
    .value-card {
        background: white;
        border-radius: 16px;
        padding: 30px;
        text-align: center;
        transition: all 0.3s;
    }
    
    .value-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    .value-icon {
        width: 60px;
        height: 60px;
        background: #e0f2fe;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
        font-size: 24px;
        color: #2563eb;
    }
    
    .value-title {
        font-size: 20px;
        margin-bottom: 10px;
        color: #1e293b;
    }
    
    .value-desc {
        color: #64748b;
        line-height: 1.6;
    }
    
    .stats-grid-about {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 40px;
    }
    
    .stat-card-about {
        background: white;
        border-radius: 16px;
        padding: 30px;
        text-align: center;
    }
    
    .stat-number-about {
        font-size: 36px;
        font-weight: bold;
        color: #2563eb;
        margin-bottom: 10px;
    }
    
    .stat-label-about {
        color: #64748b;
    }
    
    @media (max-width: 768px) {
        .values-grid {
            grid-template-columns: 1fr;
        }
        
        .stats-grid-about {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .hero-section h1 {
            font-size: 32px;
        }
    }
</style>

<div class="about-page">
    <div class="container">
        <!-- Hero Section -->
        <div class="hero-section">
            <h1>Về SHOE_STORE</h1>
            <p>Nơi bạn tìm thấy đôi giày hoàn hảo cho mọi bước chân</p>
        </div>
        
        <!-- Mission -->
        <div class="mission-section">
            <div class="mission-icon">
                <i class="fas fa-bullseye"></i>
            </div>
            <h2 class="mission-title">Sứ mệnh của chúng tôi</h2>
            <div class="mission-text">
                <p>SHOE_STORE được thành lập với mong muốn mang đến cho khách hàng những đôi giày chất lượng cao, 
                thiết kế thời trang với giá cả hợp lý. Chúng tôi cam kết chỉ cung cấp sản phẩm chính hãng, 
                nguồn gốc rõ ràng và dịch vụ khách hàng tốt nhất.</p>
            </div>
        </div>
        
        <!-- Values -->
        <h2 style="text-align: center; margin-bottom: 30px;">Giá trị cốt lõi</h2>
        <div class="values-grid">
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-gem"></i>
                </div>
                <h3 class="value-title">Chất lượng</h3>
                <p class="value-desc">Sản phẩm chính hãng, chất lượng cao, kiểm định kỹ càng trước khi đến tay khách hàng</p>
            </div>
            
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <h3 class="value-title">Tận tâm</h3>
                <p class="value-desc">Đội ngũ nhân viên nhiệt tình, hỗ trợ khách hàng 24/7</p>
            </div>
            
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3 class="value-title">Nhanh chóng</h3>
                <p class="value-desc">Giao hàng nhanh chóng, đóng gói cẩn thận, đúng hẹn</p>
            </div>
        </div>
        
        <!-- Stats -->
        <div class="stats-grid-about">
            <div class="stat-card-about">
                <div class="stat-number-about">5000+</div>
                <div class="stat-label-about">Khách hàng hài lòng</div>
            </div>
            <div class="stat-card-about">
                <div class="stat-number-about">100+</div>
                <div class="stat-label-about">Thương hiệu hợp tác</div>
            </div>
            <div class="stat-card-about">
                <div class="stat-number-about">50+</div>
                <div class="stat-label-about">Sản phẩm mới mỗi tháng</div>
            </div>
            <div class="stat-card-about">
                <div class="stat-number-about">24/7</div>
                <div class="stat-label-about">Hỗ trợ khách hàng</div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>