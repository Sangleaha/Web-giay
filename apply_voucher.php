<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập!']);
    exit();
}

$code = isset($_POST['code']) ? mysqli_real_escape_string($conn, $_POST['code']) : '';

if (!$code) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập mã giảm giá!']);
    exit();
}

// Kiểm tra voucher
$sql = "SELECT * FROM vouchers WHERE code = '$code' AND status = 'active' 
        AND (start_date <= CURDATE() OR start_date IS NULL) 
        AND (end_date >= CURDATE() OR end_date IS NULL)";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    echo json_encode(['success' => false, 'message' => 'Mã giảm giá không tồn tại hoặc đã hết hạn!']);
    exit();
}

$voucher = mysqli_fetch_assoc($result);

// Kiểm tra số lượng
if ($voucher['quantity'] <= $voucher['used_count']) {
    echo json_encode(['success' => false, 'message' => 'Mã giảm giá đã hết số lượng!']);
    exit();
}

// Tính toán giảm giá (cần subtotal từ client gửi lên)
$subtotal = isset($_POST['subtotal']) ? (float)$_POST['subtotal'] : 0;

if ($subtotal < $voucher['min_order_amount']) {
    echo json_encode(['success' => false, 'message' => 'Đơn hàng tối thiểu ' . number_format($voucher['min_order_amount'], 0, ',', '.') . 'đ để sử dụng mã này!']);
    exit();
}

$discount = 0;
if ($voucher['discount_type'] == 'percent') {
    $discount = $subtotal * $voucher['discount_value'] / 100;
    if ($voucher['max_discount'] && $discount > $voucher['max_discount']) {
        $discount = $voucher['max_discount'];
    }
} else {
    $discount = $voucher['discount_value'];
}

$_SESSION['voucher'] = [
    'code' => $voucher['code'],
    'discount' => $discount,
    'voucher_id' => $voucher['id']
];

echo json_encode([
    'success' => true,
    'discount' => $discount,
    'message' => 'Áp dụng mã thành công! Giảm ' . number_format($discount, 0, ',', '.') . 'đ'
]);
?>