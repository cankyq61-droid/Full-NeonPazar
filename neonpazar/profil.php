<?php
include 'baglanti.php';

if (!isset($_SESSION['user_id'])) { header("Location: giris.php"); exit; }

$tema = getActiveTheme($db, $THEMES);
$userId = $_SESSION['user_id'];

// Kullanıcı bilgilerini çek
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// SİPARİŞ GEÇMİŞİNİ ÇEK (YENİ)
$ordersQuery = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$ordersQuery->execute([$userId]);
$orders = $ordersQuery->fetchAll(PDO::FETCH_ASSOC);

$successMsg = "";
$errorMsg = "";

if(isset($_GET['mesaj'])) {
    if ($_GET['mesaj'] == 'guncellendi') $successMsg = "Profil bilgileriniz güncellendi!";
    if ($_GET['mesaj'] == 'bakiye_yuklendi') $successMsg = "Bakiye başarıyla yüklendi!";
}

if(isset($_GET['error'])) {
    if ($_GET['error'] == 'eski_sifre_yanlis') $errorMsg = "Mevcut şifre yanlış.";
    if ($_GET['error'] == 'sifreler_uyusmuyor') $errorMsg = "Yeni şifreler uyuşmuyor.";
    if ($_GET['error'] == 'yanlis_email') $errorMsg = "Güvenlik Hatası: Girdiğiniz e-posta adresi hesabınızla eşleşmiyor.";
    if ($_GET['error'] == 'gecersiz_tutar') $errorMsg = "Lütfen geçerli bir tutar giriniz.";
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Profilim - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .icon-scroll::-webkit-scrollbar { height: 6px; }
        .icon-scroll::-webkit-scrollbar-track { background: rgba(255,255,255,0.05); }
        .icon-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 4px; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col transition-colors duration-500">

    <nav class="h-16 flex-shrink-0 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> flex items-center justify-between px-4 z-20">
        <a href="index.php" class="flex items-center gap-2 opacity-70 hover:opacity-100 transition">
            <i data-lucide="arrow-left"></i> <span class="hidden md:inline">NeonPazara Dön</span>
        </a>
        <div class="font-bold text-lg flex items-center gap-2">
            <i data-lucide="user"></i> Profilim
        </div>
        <a href="cikis.php" class="text-red-400 hover:text-white transition text-xs font-bold flex items-center gap-1">
            ÇIKIŞ <i data-lucide="log-out" class="w-4 h-4"></i>
        </a>
    </nav>

    <div class="flex-grow container mx-auto px-4 py-8">
        
        <?php if($successMsg): ?>
            <div id="msg-box" class="bg-green-500/20 text-green-500 p-4 rounded-xl mb-6 text-sm font-bold border border-green-500/50 flex items-center gap-2 max-w-6xl mx-auto">
                <i data-lucide="check-circle" class="w-5 h-5"></i> <?= $successMsg ?>
            </div>
        <?php endif; ?>
        <?php if($errorMsg): ?>
            <div id="msg-box" class="bg-red-500/20 text-red-400 p-4 rounded-xl mb-6 text-sm font-bold border border-red-500/50 flex items-center gap-2 max-w-6xl mx-auto">
                <i data-lucide="alert-triangle" class="w-5 h-5"></i> <?= $errorMsg ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 max-w-6xl mx-auto">
            
            <!-- SOL KOLON: KİŞİSEL BİLGİLER & SİPARİŞLER -->
            <div class="lg:col-span-2 space-y-8">
                
                <!-- Profil Düzenleme Kartı -->
                <div class="<?= $tema['card_bg'] ?> p-8 rounded-3xl shadow-2xl border <?= $tema['border'] ?> relative overflow-hidden">
                    <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r <?= $tema['gradient'] ?>"></div>
                    
                    <div class="flex items-center gap-6 mb-8">
                        <div class="w-20 h-20 rounded-full <?= $tema['primary'] ?> flex items-center justify-center text-3xl font-black text-white shadow-lg">
                            <?= strtoupper(substr($user['username'], 0, 1)) ?>
                        </div>
                        <div>
                            <h2 class="text-2xl font-black tracking-tight <?= $tema['accent_text'] ?>"><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></h2>
                            <p class="text-xs opacity-60 mt-1 font-bold uppercase tracking-widest">Rol: <?= $user['role'] ?></p>
                        </div>
                    </div>

                    <form action="admin_islem.php" method="POST" class="space-y-6">
                        <input type="hidden" name="islem" value="kendi_profilini_guncelle">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">Ad Soyad</label><input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
                            <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">Kullanıcı Adı</label><input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">Telefon</label><input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
                            <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">E-posta</label><input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
                        </div>
                        <div class="pt-4 border-t border-white/10">
                            <h3 class="text-sm font-bold <?= $tema['accent_text'] ?> mb-4 flex items-center gap-2"><i data-lucide="lock"></i> Şifre Değiştir (Opsiyonel)</h3>
                            <div class="space-y-4 bg-black/10 p-4 rounded-xl border border-white/5">
                                <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">Mevcut Şifreniz</label><input type="password" name="current_password" placeholder="Şifre değiştirecekseniz girin" class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">Yeni Şifre</label><input type="password" name="new_password" placeholder="Yeni şifreniz" class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
                                    <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">Tekrar</label><input type="password" name="confirm_password" placeholder="Onaylayın" class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-4 rounded-xl shadow-lg transition hover:scale-105 active:scale-95 mt-4">BİLGİLERİMİ GÜNCELLE</button>
                    </form>
                </div>

                <!-- YENİ EKLENEN: SİPARİŞ GEÇMİŞİ -->
                <div class="<?= $tema['card_bg'] ?> p-8 rounded-3xl shadow-2xl border <?= $tema['border'] ?> relative overflow-hidden">
                    <h3 class="text-xl font-bold mb-6 flex items-center gap-2 <?= $tema['accent_text'] ?>">
                        <i data-lucide="package-check"></i> Sipariş Geçmişim
                    </h3>
                    
                    <?php if(count($orders) > 0): ?>
                        <div class="space-y-4 max-h-96 overflow-y-auto icon-scroll pr-2">
                            <?php foreach($orders as $order): ?>
                                <div class="flex items-center justify-between p-4 rounded-xl bg-black/10 border border-white/5 hover:bg-black/20 transition group">
                                    <div class="flex items-center gap-4">
                                        <div class="text-3xl bg-white/10 p-2 rounded-lg shadow-sm group-hover:scale-110 transition"><?= $order['product_image'] ?></div>
                                        <div>
                                            <div class="font-bold text-sm"><?= htmlspecialchars($order['product_name']) ?></div>
                                            <div class="text-xs opacity-50 flex items-center gap-1">
                                                <i data-lucide="calendar" class="w-3 h-3"></i> <?= date('d.m.Y H:i', strtotime($order['order_date'])) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-mono font-bold <?= $tema['accent_text'] ?>"><?= number_format($order['product_price'], 2, ',', '.') ?> ₺</div>
                                        <div class="text-[10px] text-green-500 font-bold uppercase bg-green-500/10 px-2 py-0.5 rounded mt-1 inline-block">Satın Alındı</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-10 opacity-50 border-2 border-dashed border-white/10 rounded-xl">
                            <i data-lucide="shopping-bag" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                            <p class="text-sm font-bold">Henüz siparişiniz bulunmuyor.</p>
                            <a href="index.php" class="text-xs underline mt-2 block hover:text-white transition">Alışverişe Başla</a>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- SAĞ KOLON: CÜZDAN -->
            <div class="space-y-8">
                <div class="<?= $tema['card_bg'] ?> p-6 rounded-3xl shadow-xl border <?= $tema['border'] ?> relative overflow-hidden">
                    <div class="absolute -right-6 -top-6 w-32 h-32 rounded-full <?= $tema['primary'] ?> opacity-20 blur-3xl"></div>
                    <h3 class="text-xl font-bold mb-6 flex items-center gap-2 <?= $tema['accent_text'] ?>"><i data-lucide="wallet"></i> Cüzdanım</h3>
                    <div class="text-center py-6 bg-black/20 rounded-2xl border <?= $tema['border'] ?> mb-6">
                        <div class="text-xs font-bold opacity-60 uppercase mb-1">MEVCUT BAKİYE</div>
                        <div class="text-4xl font-mono font-black text-green-400"><?= number_format($user['balance'], 2, ',', '.') ?> ₺</div>
                    </div>
                    <h4 class="text-sm font-bold opacity-70 mb-3 flex items-center gap-2"><i data-lucide="plus-circle"></i> Bakiye Yükle</h4>
                    <form action="admin_islem.php" method="POST" class="space-y-4" onsubmit="return confirm('Bakiye yükleme işlemini onaylıyor musunuz?');">
                        <input type="hidden" name="islem" value="bakiye_yukle">
                        <div><label class="block text-[10px] font-bold uppercase opacity-50 mb-1">Tutar (TL)</label><input type="number" name="amount" step="0.01" min="1" required placeholder="0.00" class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-green-500 outline-none transition font-mono text-lg"></div>
                        <div><label class="block text-[10px] font-bold uppercase opacity-50 mb-1">Doğrulama E-Postası</label><input type="email" name="email" required placeholder="Kendi e-postanızı girin" class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-green-500 outline-none transition"><p class="text-[9px] opacity-40 mt-1">* Güvenlik gereği e-posta adresinizi doğrulamanız gerekmektedir.</p></div>
                        <button type="submit" class="w-full bg-green-600 hover:bg-green-500 text-white font-bold py-3 rounded-xl shadow-lg transition hover:scale-105 active:scale-95">YÜKLEMEYİ ONAYLA</button>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <script>
        lucide.createIcons();
        const msgBox = document.getElementById('msg-box');
        if (msgBox) { setTimeout(() => { msgBox.style.opacity = '0'; setTimeout(() => msgBox.style.display = 'none', 500); }, 5000); }
    </script>
</body>
</html>