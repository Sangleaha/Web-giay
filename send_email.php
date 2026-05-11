<?php
/**
 * Hàm gửi email xác nhận đơn hàng
 * @param int $order_id - Mã đơn hàng
 * @param string $email - Email người nhận
 * @param string $fullname - Tên khách hàng
 * @param array $order_details - Chi tiết đơn hàng (mảng sản phẩm)
 * @return bool - true nếu gửi thành công, false nếu thất bại
 */
function sendOrderConfirmation($order_id, $email, $fullname, $order_details) {
    $subject = "Xác nhận đơn hàng #$order_id - SHOE_STORE";
    
    // Nội dung HTML của email
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; background: #fff; }
            .header { background: #2563eb; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .order-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
            .order-table th, .order-table td { padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: left; }
            .order-table th { background: #f8fafc; }
            .total { font-size: 18px; font-weight: bold; color: #2563eb; text-align: right; margin-top: 15px; }
            .footer { text-align: center; padding: 15px; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
            .btn { display: inline-block; padding: 10px 20px; background: #2563eb; color: white; text-decoration: none; border-radius: 8px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h2>👟 SHOE_STORE</h2>
                <p>Xác nhận đơn hàng</p>
            </div>
            
            <div class="content">
                <p>Xin chào <strong>' . htmlspecialchars($fullname) . '</strong>,</p>
                <p>Cảm ơn bạn đã đặt hàng tại <strong>SHOE_STORE</strong>. Đơn hàng của bạn đã được tiếp nhận và đang được xử lý.</p>
                
                <h3>📦 Thông tin đơn hàng #' . $order_id . '</h3>
                
                <table class="order-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th>Size</th>
                            <th>Màu</th>
                            <th>Số lượng</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>';
    
    foreach($order_details as $item) {
        $html .= '
                        <tr>
                            <td>' . htmlspecialchars($item['product_name']) . '</td>
                            <td>' . ($item['size'] ?: '---') . '</td>
                            <td>' . ($item['color'] ?: '---') . '</td>
                            <td>' . $item['quantity'] . '</td>
                            <td>' . number_format($item['total'], 0, ',', '.') . 'đ</td>
                        </tr>';
    }
    
    $html .= '
                    </tbody>
                </table>
                
                <div class="total">
                    <p>Tổng cộng: <strong>' . number_format($order_details[0]['order_total'] ?? 0, 0, ',', '.') . 'đ</strong></p>
                </div>
                
                <p>Chúng tôi sẽ liên hệ với bạn trong thời gian sớm nhất để xác nhận đơn hàng.</p>
                <p>👉 <a href="http://localhost/shoe_store/orders.php" class="btn">Xem chi tiết đơn hàng</a></p>
            </div>
            
            <div class="footer">
                <p>© ' . date('Y') . ' SHOE_STORE - Cửa hàng giày chính hãng</p>
                <p>Email: support@shoestore.com | Hotline: 1900 1234</p>
            </div>
        </div>
    </body>
    </html>';
    
    // Headers cho email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: SHOE_STORE <noreply@shoestore.com>" . "\r\n";
    $headers .= "Reply-To: support@shoestore.com" . "\r\n";
    
    // Gửi email
    return mail($email, $subject, $html, $headers);
}

/**
 * Hàm gửi email thông báo cập nhật trạng thái đơn hàng
 */
function sendOrderStatusUpdate($order_id, $email, $fullname, $status, $status_text) {
    $subject = "Cập nhật đơn hàng #$order_id - SHOE_STORE";
    
    $status_colors = [
        'pending' => '#f59e0b',
        'confirmed' => '#3b82f6',
        'shipping' => '#8b5cf6',
        'delivered' => '#10b981',
        'cancelled' => '#ef4444'
    ];
    $color = $status_colors[$status] ?? '#2563eb';
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8"></head>
    <body style="font-family: Arial, sans-serif;">
        <div style="max-width: 500px; margin: 0 auto; padding: 20px; background: #f8fafc; border-radius: 16px;">
            <div style="text-align: center; padding: 20px; background: #2563eb; border-radius: 12px; color: white;">
                <h2>👟 SHOE_STORE</h2>
            </div>
            <div style="padding: 20px; background: white; border-radius: 12px; margin-top: 15px;">
                <p>Xin chào <strong>' . htmlspecialchars($fullname) . '</strong>,</p>
                <p>Đơn hàng <strong>#' . $order_id . '</strong> của bạn đã được cập nhật:</p>
                <div style="text-align: center; padding: 15px; margin: 20px 0; background: ' . $color . '20; border-radius: 12px;">
                    <div style="font-size: 24px; margin-bottom: 5px;">📦</div>
                    <div style="font-weight: bold; color: ' . $color . ';">' . $status_text . '</div>
                </div>
                <p>Để xem chi tiết đơn hàng, vui lòng truy cập website SHOE_STORE.</p>
                <p>Cảm ơn bạn đã tin tưởng!</p>
            </div>
            <div style="text-align: center; padding: 15px; font-size: 12px; color: #64748b;">
                © SHOE_STORE - Giày chính hãng
            </div>
        </div>
    </body>
    </html>';
    
    $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: SHOE_STORE <noreply@shoestore.com>";
    
    return mail($email, $subject, $html, $headers);
}

/**
 * Hàm gửi mã OTP
 */
function sendOtpEmail($email, $otp, $fullname = '') {
    $subject = "Mã OTP xác thực - SHOE_STORE";
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8"></head>
    <body style="font-family: Arial, sans-serif;">
        <div style="max-width: 500px; margin: 0 auto; padding: 20px;">
            <div style="text-align: center; background: #2563eb; padding: 20px; border-radius: 12px;">
                <h2 style="color: white;">SHOE_STORE</h2>
            </div>
            <div style="padding: 20px; background: white; border-radius: 12px; margin-top: 15px;">
                <p>Xin chào <strong>' . htmlspecialchars($fullname ?: $email) . '</strong>,</p>
                <p>Mã OTP xác thực của bạn là:</p>
                <div style="font-size: 32px; font-weight: bold; color: #2563eb; text-align: center; padding: 20px; background: #f1f5f9; border-radius: 12px; letter-spacing: 5px;">
                    ' . $otp . '
                </div>
                <p>Mã có hiệu lực trong vòng <strong>5 phút</strong>.</p>
                <p>Nếu bạn không yêu cầu, vui lòng bỏ qua email này.</p>
            </div>
        </div>
    </body>
    </html>';
    
    $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: SHOE_STORE <noreply@shoestore.com>";
    
    return mail($email, $subject, $html, $headers);
}
?>