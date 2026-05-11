<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

$action = isset($_POST['action']) ? $_POST['action'] : '';

// ========== LẤY TIN NHẮN MỚI TỪ ADMIN ==========
if ($action == 'get_new_messages') {
    $last_id = isset($_POST['last_id']) ? (int)$_POST['last_id'] : 0;
    
    // Lấy tin nhắn mới từ admin (is_admin_reply = 1)
    $sql = "SELECT * FROM chat_messages WHERE id > $last_id AND is_admin_reply = 1 ORDER BY created_at ASC";
    $result = mysqli_query($conn, $sql);
    $messages = mysqli_fetch_all($result, MYSQLI_ASSOC);
    
    $new_last_id = $last_id;
    if (!empty($messages)) {
        $new_last_id = $messages[count($messages) - 1]['id'];
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $messages,
        'last_id' => $new_last_id
    ]);
    exit();
}

// ========== XỬ LÝ TIN NHẮN TỪ KHÁCH HÀNG ==========
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$response = '';

if ($message) {
    $message_lower = strtolower($message);
    
    // ========== LOGIC TRẢ LỜI BOT ==========
    // Chào hỏi
    if (strpos($message_lower, 'chào') !== false || 
        strpos($message_lower, 'hello') !== false || 
        strpos($message_lower, 'hi') !== false ||
        strpos($message_lower, 'xin chào') !== false) {
        $response = '👋 Xin chào! Tôi là trợ lý ảo của SHOE_STORE. Tôi có thể giúp gì cho bạn?';
    }
    // Hỏi về giá
    elseif (strpos($message_lower, 'giá') !== false || 
            strpos($message_lower, 'bao nhiêu') !== false ||
            strpos($message_lower, 'bán') !== false) {
        $response = '💰 Giá giày tại SHOE_STORE từ 200.000đ đến 5.000.000đ. Bạn có thể xem chi tiết tại trang sản phẩm nhé!';
    }
    // Hỏi về giảm giá, khuyến mãi
    elseif (strpos($message_lower, 'giảm giá') !== false || 
            strpos($message_lower, 'khuyến mãi') !== false || 
            strpos($message_lower, 'sale') !== false ||
            strpos($message_lower, 'ưu đãi') !== false) {
        $response = '🎉 Hiện tại chúng tôi đang có chương trình giảm giá lên đến 30% cho giày thể thao. Nhanh tay đặt hàng bạn nhé!';
    }
    // Hỏi về vận chuyển
    elseif (strpos($message_lower, 'vận chuyển') !== false || 
            strpos($message_lower, 'giao hàng') !== false || 
            strpos($message_lower, 'ship') !== false ||
            strpos($message_lower, 'phí ship') !== false) {
        $response = '🚚 Chúng tôi giao hàng toàn quốc từ 2-4 ngày. Phí vận chuyển 30.000đ hoặc MIỄN PHÍ cho đơn hàng từ 500.000đ.';
    }
    // Hỏi về đổi trả
    elseif (strpos($message_lower, 'đổi trả') !== false || 
            strpos($message_lower, 'bảo hành') !== false ||
            strpos($message_lower, 'lỗi') !== false) {
        $response = '🔄 Chính sách đổi trả trong vòng 30 ngày nếu sản phẩm có lỗi từ nhà sản xuất. Sản phẩm còn nguyên tem mác, chưa qua sử dụng.';
    }
    // Hỏi về thanh toán
    elseif (strpos($message_lower, 'thanh toán') !== false || 
            strpos($message_lower, 'trả tiền') !== false ||
            strpos($message_lower, 'cod') !== false) {
        $response = '💳 Chúng tôi hỗ trợ thanh toán COD (tiền mặt khi nhận hàng), chuyển khoản ngân hàng và ví MoMo. Bạn chọn phương thức nào cũng được nhé!';
    }
    // Hỏi về size
    elseif (strpos($message_lower, 'size') !== false || 
            strpos($message_lower, 'kích cỡ') !== false) {
        $response = '👟 Giày của chúng tôi có đa dạng size từ 36 đến 44. Bạn có thể xem chi tiết từng sản phẩm để biết size cụ thể nhé!';
    }
    // Hỏi về màu sắc
    elseif (strpos($message_lower, 'màu') !== false || 
            strpos($message_lower, 'color') !== false) {
        $response = '🎨 Sản phẩm có nhiều màu sắc: Đen, Trắng, Đỏ, Xanh, Vàng, Hồng... Xem chi tiết từng sản phẩm để biết màu có sẵn bạn nhé!';
    }
    // Hỏi về giày thể thao
    elseif (strpos($message_lower, 'giày thể thao') !== false || 
            strpos($message_lower, 'thể thao') !== false) {
        $response = '🏃‍♂️ Giày thể thao của chúng tôi có nhiều mẫu mã đẹp, chất lượng cao. Bạn có thể xem tại danh mục "Giày thể thao" nhé!';
    }
    // Hỏi về sneaker
    elseif (strpos($message_lower, 'sneaker') !== false) {
        $response = '👟 Sneaker là dòng giày thời trang được yêu thích nhất. Hãy xem ngay bộ sưu tập sneaker mới nhất tại website nhé!';
    }
    // Hỏi về địa chỉ cửa hàng
    elseif (strpos($message_lower, 'địa chỉ') !== false || 
            strpos($message_lower, 'ở đâu') !== false ||
            strpos($message_lower, 'cửa hàng') !== false) {
        $response = '📍 Cửa hàng của chúng tôi tại: 123 Đường Lê Lợi, Quận 1, TP.HCM. Bạn có thể đến trực tiếp hoặc đặt hàng online nhé!';
    }
    // Hỏi về hotline
    elseif (strpos($message_lower, 'hotline') !== false || 
            strpos($message_lower, 'liên hệ') !== false ||
            strpos($message_lower, 'sđt') !== false) {
        $response = '📞 Hotline hỗ trợ: 1900 1234 (8h00 - 21h00 hàng ngày). Email: support@shoestore.com';
    }
    // Cảm ơn
    elseif (strpos($message_lower, 'cảm ơn') !== false || 
            strpos($message_lower, 'thanks') !== false) {
        $response = '😊 Cảm ơn bạn! Chúc bạn một ngày tốt lành! Hẹn gặp lại bạn nhé!';
    }
    // Hỏi về thời gian làm việc
    elseif (strpos($message_lower, 'giờ làm việc') !== false || 
            strpos($message_lower, 'mấy giờ') !== false) {
        $response = '⏰ Giờ làm việc của chúng tôi: Thứ 2 - Thứ 7: 8h00 - 21h00, Chủ Nhật: 9h00 - 18h00.';
    }
    // Trường hợp không hiểu
    else {
        $response = '🤔 Cảm ơn bạn đã quan tâm! Để được hỗ trợ tốt nhất, vui lòng liên hệ hotline 1900 1234 hoặc để lại tin nhắn tại trang "Liên hệ" nhé!';
    }
    
    // ========== LƯU TIN NHẮN VÀO DATABASE ==========
    $user_id = $_SESSION['user_id'] ?? null;
    $user_name = $_SESSION['user_name'] ?? 'Khách';
    $message_escaped = mysqli_real_escape_string($conn, $message);
    $response_escaped = mysqli_real_escape_string($conn, $response);
    
    $sql = "INSERT INTO chat_messages (user_id, user_name, message, response, is_from_user) 
            VALUES ($user_id, '$user_name', '$message_escaped', '$response_escaped', 1)";
    mysqli_query($conn, $sql);
    
    echo json_encode([
        'success' => true, 
        'response' => $response,
        'message' => 'Tin nhắn đã được gửi!'
    ]);
    exit();
}

// Không có tin nhắn
echo json_encode(['success' => false, 'response' => 'Vui lòng nhập tin nhắn!']);
?>