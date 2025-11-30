<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password']; // Gerçekte hashlenmeli
    $fullName = $_POST['full_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];

    // Kullanıcı adı daha önce alınmış mı?
    $check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $check->execute([$username]);
    
    if ($check->fetchColumn() > 0) {
        $hata = "Bu kullanıcı adı zaten kullanılıyor!";
    } else {
        // Yeni Müşteri Kaydı (Rol: customer)
        $sql = "INSERT INTO users (username, password, full_name, phone, email, role, status) VALUES (?, ?, ?, ?, ?, 'customer', 'active')";
        $stmt = $db->prepare($sql);
        $result = $stmt->execute([$username, $password, $fullName, $phone, $email]);

        if ($result) {
            // Başarılı ise giriş sayfasına yönlendir (mesaj parametresi ile)
            header("Location: giris.php?kayit=basarili");
            exit;
        } else {
            $hata = "Kayıt sırasında bir hata oluştu.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kayıt Ol - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> flex items-center justify-center min-h-screen font-sans transition-colors duration-500 py-10">

    <div class="<?= $tema['card_bg'] ?> p-8 md:p-10 rounded-3xl shadow-2xl w-full max-w-md border <?= $tema['border'] ?> relative overflow-hidden">
        
        <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r <?= $tema['gradient'] ?>"></div>

        <div class="text-center mb-6">
            <div class="inline-flex p-3 rounded-2xl mb-4 shadow-lg <?= $tema['primary'] ?> text-white">
                <i data-lucide="user-plus" class="w-8 h-8"></i>
            </div>
            <h2 class="text-2xl font-black tracking-tight <?= $tema['accent_text'] ?>">Aramıza Katıl</h2>
            <p class="text-xs opacity-60 mt-1 font-bold uppercase tracking-widest">Yeni Hesap Oluştur</p>
        </div>
        
        <?php if(isset($hata)): ?>
            <div class="bg-red-500/20 text-red-400 p-3 rounded-xl mb-6 text-xs font-bold border border-red-500/50 flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i> <span><?= $hata ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-[10px] font-bold uppercase opacity-60 mb-1 ml-1">Ad Soyad</label>
                <input type="text" name="full_name" required placeholder="Adınız Soyadınız"
                    class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold uppercase opacity-60 mb-1 ml-1">Kullanıcı Adı</label>
                    <input type="text" name="username" required placeholder="kullanici123"
                        class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase opacity-60 mb-1 ml-1">Şifre</label>
                    <input type="password" name="password" required placeholder="••••••"
                        class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold uppercase opacity-60 mb-1 ml-1">Telefon</label>
                    <input type="text" name="phone" placeholder="05XX..."
                        class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase opacity-60 mb-1 ml-1">E-posta</label>
                    <input type="email" name="email" placeholder="mail@ornek.com"
                        class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                </div>
            </div>

            <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3.5 rounded-xl shadow-lg transition hover:scale-105 active:scale-95 flex justify-center gap-2 mt-2">
                KAYIT OL
            </button>
        </form>

        <div class="mt-6 text-center border-t <?= $tema['border'] ?> pt-4 border-dashed">
            <p class="text-xs opacity-60 mb-2">Zaten hesabın var mı?</p>
            <a href="giris.php" class="text-sm font-bold <?= $tema['accent_text'] ?> hover:underline">
                Giriş Yap
            </a>
        </div>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>