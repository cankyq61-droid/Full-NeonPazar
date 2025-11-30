<?php
include 'baglanti.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Giriş yapmalısınız']);
    exit;
}

$myId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

try {
    // --- 1. MESAJ GÖNDER ---
    if ($action == 'send') {
        $receiverId = $_POST['receiver_id'];
        $productId = !empty($_POST['product_id']) ? $_POST['product_id'] : null; // Ürün ID'si varsa al
        $message = trim($_POST['message']);

        if (!empty($message)) {
            $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, product_id, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$myId, $receiverId, $productId, $message]);
            echo json_encode(['status' => 'success']);
        }
    }

    // --- 2. MESAJLARI GETİR (GÜNCELLENDİ: ÜRÜN BİLGİSİYLE) ---
    elseif ($action == 'fetch') {
        $otherUserId = $_POST['other_user_id'];

        // Mesajları ve eğer varsa bağlı olduğu ürünün bilgilerini çekiyoruz
        $sql = "SELECT m.*, 
                       p.name as product_name, 
                       p.image as product_image, 
                       p.price as product_price 
                FROM messages m 
                LEFT JOIN products p ON m.product_id = p.id
                WHERE (m.sender_id = ? AND m.receiver_id = ?) 
                   OR (m.sender_id = ? AND m.receiver_id = ?) 
                ORDER BY m.created_at ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$myId, $otherUserId, $otherUserId, $myId]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($messages as &$msg) {
            $msg['time'] = date('H:i', strtotime($msg['created_at']));
            $msg['is_me'] = ($msg['sender_id'] == $myId);
            // Fiyatı formatla
            if ($msg['product_price']) {
                $msg['product_price'] = number_format($msg['product_price'], 0, ',', '.') . ' ₺';
            }
        }

        echo json_encode(['status' => 'success', 'messages' => $messages]);
    }

    // --- 3. KONUŞMA LİSTESİ ---
    elseif ($action == 'get_contacts') {
        // Bana mesaj atan veya benim mesaj attığım kişileri bul
        $sql = "SELECT DISTINCT u.id, u.username, u.full_name, u.role 
                FROM users u
                JOIN messages m ON (u.id = m.sender_id OR u.id = m.receiver_id)
                WHERE (m.sender_id = ? OR m.receiver_id = ?) AND u.id != ?";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$myId, $myId, $myId]);
        $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'contacts' => $contacts]);
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>