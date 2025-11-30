<?php
include 'baglanti.php';

if (!isset($_SESSION['user_id'])) {
    die("Yetkisiz erişim. Lütfen giriş yapın.");
}

$islem = $_POST['islem'] ?? '';
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];

try {
    
    // --- 1. ÜRÜN EKLEME (Stok Eklendi) ---
    if ($islem == 'urun_ekle') {
        $name = $_POST['name'];
        $price = $_POST['price'];
        $stock = $_POST['stock']; // Yeni Stok
        $desc = $_POST['description'];
        $image = $_POST['image'];
        $category = $_POST['category']; 

        $stmt = $db->prepare("INSERT INTO products (owner_id, name, price, stock, category, description, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $name, $price, $stock, $category, $desc, $image]);
        
        header("Location: admin_panel.php?mesaj=urun_eklendi");
    }

    // --- 2. ÜRÜN SİLME ---
    elseif ($islem == 'urun_sil') {
        $id = $_POST['id'];

        if ($userRole == 'admin') {
            $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
        } else {
            $stmt = $db->prepare("DELETE FROM products WHERE id = ? AND owner_id = ?");
            $stmt->execute([$id, $userId]);
        }
        
        header("Location: admin_panel.php?mesaj=urun_silindi");
    }

    // --- 3. ÜRÜN GÜNCELLEME (DÜZELTİLDİ: Stok Verisi Eklendi) ---
    elseif ($islem == 'urun_guncelle') {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $price = $_POST['price'];
        $stock = $_POST['stock']; // YENİ: Stok verisini al
        $category = $_POST['category'];
        $desc = $_POST['description'];
        $image = $_POST['image'];
        
        if ($userRole == 'admin') {
            // Admin her şeyi güncelleyebilir (Stok dahil)
            $stmt = $db->prepare("UPDATE products SET name = ?, price = ?, stock = ?, category = ?, description = ?, image = ? WHERE id = ?");
            $stmt->execute([$name, $price, $stock, $category, $desc, $image, $id]);
        } else {
            // Satıcı sadece kendi ürününü güncelleyebilir (Stok dahil)
            $stmt = $db->prepare("UPDATE products SET name = ?, price = ?, stock = ?, category = ?, description = ?, image = ? WHERE id = ? AND owner_id = ?");
            $stmt->execute([$name, $price, $stock, $category, $desc, $image, $id, $userId]);
        }
        header("Location: admin_panel.php?mesaj=urun_guncellendi");
    }

    // ... (Diğer personel ve ayar işlemleri kodları aynı, yer kaplamasın diye yazmıyorum) ...
    // Lütfen önceki admin_islem.php dosyasındaki diğer blokları (kullanici_ekle, bakiye_yukle vs.) burada koru.
    // Sadece urun_guncelle kısmını yukarıdaki gibi değiştirmen yeterli.
    
    // Kodu bütünlük açısından tekrar vereyim ki eksik kalmasın:

    elseif ($islem == 'kullanici_ekle' && $userRole == 'admin') {
        $username = $_POST['username']; $password = $_POST['password']; $fullName = $_POST['full_name']; $phone = $_POST['phone']; $email = $_POST['email']; $role = $_POST['role'];
        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, phone, email, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, $password, $fullName, $phone, $email, $role]);
        header("Location: admin_panel.php?mesaj=kullanici_eklendi");
    }
    elseif ($islem == 'kullanici_guncelle' && $userRole == 'admin') {
        $id = $_POST['id']; $username = $_POST['username']; $fullName = $_POST['full_name']; $phone = $_POST['phone']; $email = $_POST['email']; $password = $_POST['password']; $role = $_POST['role'];
        if ($id == 1) { $sql = "UPDATE users SET full_name = ?, phone = ?, email = ?, reset_request = 0 WHERE id = 1"; $stmt = $db->prepare($sql); $stmt->execute([$fullName, $phone, $email]); } 
        else { if (!empty($password)) { $sql = "UPDATE users SET username = ?, full_name = ?, phone = ?, email = ?, password = ?, role = ?, reset_request = 0 WHERE id = ?"; $stmt = $db->prepare($sql); $stmt->execute([$username, $fullName, $phone, $email, $password, $role, $id]); } else { $sql = "UPDATE users SET username = ?, full_name = ?, phone = ?, email = ?, role = ?, reset_request = 0 WHERE id = ?"; $stmt = $db->prepare($sql); $stmt->execute([$username, $fullName, $phone, $email, $role, $id]); } }
        header("Location: admin_panel.php?mesaj=kullanici_guncellendi");
    }
    elseif ($islem == 'kullanici_durum' && $userRole == 'admin') {
        $id = $_POST['id']; if ($id == 1) { header("Location: admin_panel.php?error=super_admin_dokunulmaz"); exit; }
        $status = $_POST['status']; $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?"); $stmt->execute([$status, $id]);
        header("Location: admin_panel.php?mesaj=durum_guncellendi");
    }
    elseif ($islem == 'kullanici_rol_degistir' && $userRole == 'admin') {
        $id = $_POST['id']; $newRole = $_POST['new_role']; if ($id == 1) { header("Location: admin_panel.php?error=super_admin_degistirilemez"); exit; }
        $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?"); $stmt->execute([$newRole, $id]);
        header("Location: admin_panel.php?mesaj=rol_guncellendi");
    }
    elseif ($islem == 'ayar_guncelle' && $userRole == 'admin') {
        $bannerText = $_POST['banner_text']; $themeId = $_POST['theme_id'];
        $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'banner_text'"); $stmt->execute([$bannerText]);
        $check = $db->query("SELECT COUNT(*) FROM settings WHERE setting_key = 'theme_id'")->fetchColumn();
        if($check > 0) { $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'theme_id'"); $stmt->execute([$themeId]); } 
        else { $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('theme_id', ?)"); $stmt->execute([$themeId]); }
        header("Location: admin_panel.php?mesaj=ayarlar_guncellendi");
    }
    elseif ($islem == 'kendi_profilini_guncelle') {
        $id = $_SESSION['user_id']; $username = $_POST['username']; $fullName = $_POST['full_name']; $phone = $_POST['phone']; $email = $_POST['email']; 
        $currentPassword = $_POST['current_password']; $newPassword = $_POST['new_password']; $confirmPassword = $_POST['confirm_password'];
        if (!empty($newPassword)) {
            $stmt = $db->prepare("SELECT password FROM users WHERE id = ?"); $stmt->execute([$id]); $realPassword = $stmt->fetchColumn();
            if ($currentPassword !== $realPassword) { header("Location: profil.php?error=eski_sifre_yanlis"); exit; }
            if ($newPassword !== $confirmPassword) { header("Location: profil.php?error=sifreler_uyusmuyor"); exit; }
            $sql = "UPDATE users SET username = ?, full_name = ?, phone = ?, email = ?, password = ? WHERE id = ?";
            $stmt = $db->prepare($sql); $stmt->execute([$username, $fullName, $phone, $email, $newPassword, $id]);
        } else {
            $sql = "UPDATE users SET username = ?, full_name = ?, phone = ?, email = ? WHERE id = ?";
            $stmt = $db->prepare($sql); $stmt->execute([$username, $fullName, $phone, $email, $id]);
        }
        $_SESSION['username'] = $username; $_SESSION['full_name'] = $fullName;
        header("Location: profil.php?mesaj=guncellendi");
    }
    elseif ($islem == 'sifre_sifirla_onayla' && $userRole == 'admin') {
        $id = $_POST['id']; $sql = "UPDATE users SET password = '123', reset_request = 0 WHERE id = ?";
        $stmt = $db->prepare($sql); $stmt->execute([$id]);
        header("Location: admin_panel.php?mesaj=sifre_sifirlandi");
    }
    elseif ($islem == 'iletisim_sil' && $userRole == 'admin') {
        $id = $_POST['id']; $stmt = $db->prepare("DELETE FROM contact_messages WHERE id = ?"); $stmt->execute([$id]);
        header("Location: admin_panel.php?mesaj=iletisim_silindi");
    }
    elseif ($islem == 'bakiye_yukle') {
        $id = $_SESSION['user_id']; $inputEmail = trim($_POST['email']); $amount = floatval($_POST['amount']);
        $stmt = $db->prepare("SELECT email FROM users WHERE id = ?"); $stmt->execute([$id]); $realEmail = $stmt->fetchColumn();
        if ($inputEmail !== $realEmail) { header("Location: profil.php?error=yanlis_email"); exit; }
        if ($amount <= 0) { header("Location: profil.php?error=gecersiz_tutar"); exit; }
        $update = $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?"); $update->execute([$amount, $id]);
        header("Location: profil.php?mesaj=bakiye_yuklendi");
    }
    elseif ($islem == 'sepeti_onayla') {
        $sql = "SELECT p.id as product_id, p.price, p.stock, p.name, p.image FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
        $stmt = $db->prepare($sql); $stmt->execute([$userId]); $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($cartItems) == 0) { header("Location: index.php?cat=cart&error=sepet_bos"); exit; }
        $totalAmount = 0;
        foreach ($cartItems as $item) { if ($item['stock'] <= 0) { header("Location: index.php?cat=cart&error=stok_yetersiz"); exit; } $totalAmount += $item['price']; }
        $stmt = $db->prepare("SELECT balance FROM users WHERE id = ?"); $stmt->execute([$userId]); $currentBalance = $stmt->fetchColumn();
        if ($currentBalance < $totalAmount) { header("Location: index.php?cat=cart&error=bakiye_yetersiz"); exit; }
        $db->beginTransaction();
        try {
            $newBalance = $currentBalance - $totalAmount;
            $updateBalance = $db->prepare("UPDATE users SET balance = ? WHERE id = ?"); $updateBalance->execute([$newBalance, $userId]);
            foreach ($cartItems as $item) {
                $updateStock = $db->prepare("UPDATE products SET stock = stock - 1 WHERE id = ?"); $updateStock->execute([$item['product_id']]);
                $addOrder = $db->prepare("INSERT INTO orders (user_id, product_name, product_price, product_image) VALUES (?, ?, ?, ?)"); $addOrder->execute([$userId, $item['name'], $item['price'], $item['image']]);
            }
            $clearCart = $db->prepare("DELETE FROM cart WHERE user_id = ?"); $clearCart->execute([$userId]);
            $db->commit();
            header("Location: index.php?cat=all&success=satin_alindi");
        } catch (Exception $e) { $db->rollBack(); header("Location: index.php?cat=cart&error=islem_hatasi"); }
    }

    else { header("Location: admin_panel.php?error=gecersiz_islem"); }

} catch (PDOException $e) {
    die("Veritabanı Hatası: " . $e->getMessage());
}
?>