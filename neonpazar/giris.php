<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);

// --- ŞİFRE SIFIRLAMA TALEBİ İŞLEMİ ---
$resetMesaji = "";
$resetHata = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'reset_request') {
    $email = $_POST['email'];
    
    // Bu e-postaya sahip kullanıcı var mı?
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Talep oluştur (reset_request = 1 yap)
        $update = $db->prepare("UPDATE users SET reset_request = 1 WHERE id = ?");
        $update->execute([$user['id']]);
        $resetMesaji = "Şifreniz sıfırlanmak üzere admine gönderildi. Lütfen değişmesini bekleyiniz. Değişen yeni şifreniz (123) olacaktır.";
    } else {
        $resetHata = "Bu e-posta adresiyle kayıtlı kullanıcı bulunamadı.";
    }
}

// --- NORMAL GİRİŞ İŞLEMİ ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['action'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sorgu = $db->prepare("SELECT * FROM users WHERE username = :u AND password = :p");
    $sorgu->execute(['u' => $username, 'p' => $password]);
    $user = $sorgu->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        if ($user['status'] == 'active') {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            
            if ($user['role'] == 'customer') { header("Location: index.php"); } 
            else { header("Location: admin_panel.php"); }
            exit;
        } else {
            $hata = "Bu hesap yönetici tarafından pasif yapılmıştır.";
        }
    } else {
        $hata = "Kullanıcı adı veya şifre hatalı!";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Giriş Yap - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
    <script>
        function openResetModal() { document.getElementById('reset_modal').classList.remove('hidden'); }
        function closeResetModal() { document.getElementById('reset_modal').classList.add('hidden'); }
    </script>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> flex items-center justify-center h-screen font-sans transition-colors duration-500">

    <div class="<?= $tema['card_bg'] ?> p-10 rounded-3xl shadow-2xl w-full max-w-sm border <?= $tema['border'] ?> relative overflow-hidden">
        
        <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r <?= $tema['gradient'] ?>"></div>

        <div class="text-center mb-8">
            <div class="inline-flex p-3 rounded-2xl mb-4 shadow-lg <?= $tema['primary'] ?> text-white">
                <i data-lucide="lock" class="w-8 h-8"></i>
            </div>
            <h2 class="text-2xl font-black tracking-tight <?= $tema['accent_text'] ?>">Sistem Girişi</h2>
            <p class="text-xs opacity-60 mt-1 font-bold uppercase tracking-widest">Üye Paneli</p>
        </div>
        
        <!-- Hata Mesajları -->
        <?php if(!empty($resetMesaji)): ?>
            <div id="msg-box" class="bg-green-500/20 text-green-500 p-3 rounded-xl mb-6 text-xs font-bold border border-green-500/50 flex items-start gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0 mt-0.5"></i> <span><?= $resetMesaji ?></span>
            </div>
        <?php endif; ?>
        <?php if(!empty($resetHata)): ?>
            <div id="msg-box" class="bg-red-500/20 text-red-400 p-3 rounded-xl mb-6 text-xs font-bold border border-red-500/50 flex items-center gap-2">
                <i data-lucide="alert-triangle" class="w-4 h-4 flex-shrink-0"></i> <span><?= $resetHata ?></span>
            </div>
        <?php endif; ?>
        <?php if(isset($hata)): ?>
            <div id="msg-box" class="bg-red-500/20 text-red-400 p-3 rounded-xl mb-6 text-xs font-bold border border-red-500/50 flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i> <span><?= $hata ?></span>
            </div>
        <?php endif; ?>

        <!-- Giriş Formu -->
        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-[10px] font-bold uppercase opacity-60 mb-1 ml-1">Kullanıcı Adı</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none opacity-50"><i data-lucide="user" class="w-4 h-4"></i></div>
                    <input type="text" name="username" required placeholder="admin" class="w-full pl-10 p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition placeholder-gray-600">
                </div>
            </div>
            
            <div>
                <label class="block text-[10px] font-bold uppercase opacity-60 mb-1 ml-1">Şifre</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none opacity-50"><i data-lucide="key" class="w-4 h-4"></i></div>
                    <input type="password" name="password" required placeholder="••••••" class="w-full pl-10 p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition placeholder-gray-600">
                </div>
                <!-- Şifremi Unuttum Linki -->
                <div class="text-right mt-2">
                    <button type="button" onclick="openResetModal()" class="text-[10px] font-bold opacity-60 hover:opacity-100 hover:text-red-400 transition">Şifremi Unuttum?</button>
                </div>
            </div>

            <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3.5 rounded-xl shadow-lg transition hover:scale-105 active:scale-95 flex justify-center gap-2">
                GÜVENLİ GİRİŞ
            </button>
        </form>

        <div class="mt-6 text-center border-t <?= $tema['border'] ?> pt-4 border-dashed">
            <p class="text-xs opacity-60 mb-2">Hesabın yok mu?</p>
            <a href="kayit.php" class="text-sm font-bold <?= $tema['accent_text'] ?> hover:underline flex items-center justify-center gap-1">
                Hemen Kayıt Ol <i data-lucide="arrow-right" class="w-3 h-3"></i>
            </a>
        </div>
        <div class="mt-4 text-center">
            <a href="index.php" class="text-xs opacity-50 hover:opacity-100 transition flex items-center justify-center gap-1">
                <i data-lucide="arrow-left" class="w-3 h-3"></i> NeonPazara Dön
            </a>
        </div>
    </div>

    <!-- ŞİFRE SIFIRLAMA MODALI -->
    <div id="reset_modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-8 shadow-2xl w-full max-w-sm relative">
            <button onclick="closeResetModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            
            <div class="text-center mb-6">
                <div class="inline-flex p-3 rounded-full bg-yellow-500/20 text-yellow-500 mb-3"><i data-lucide="key-round" class="w-8 h-8"></i></div>
                <h3 class="text-xl font-bold <?= $tema['accent_text'] ?>">Şifre Sıfırlama</h3>
                <p class="text-xs opacity-60 mt-1">Kayıtlı e-posta adresinizi girin.</p>
            </div>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="reset_request">
                <div>
                    <label class="text-xs font-bold opacity-50 uppercase">E-Posta</label>
                    <input type="email" name="email" required placeholder="mail@ornek.com" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                </div>
                <button type="submit" class="w-full bg-yellow-600 hover:bg-yellow-500 text-white font-bold py-3 rounded-xl shadow-lg transition">
                    TALEBİ GÖNDER
                </button>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();
        // Mesajları 5 saniye sonra kaldır
        const msgBox = document.getElementById('msg-box');
        if (msgBox) { setTimeout(() => { msgBox.style.opacity = '0'; setTimeout(() => msgBox.style.display = 'none', 500); }, 5000); }
    </script>
</body>
</html>