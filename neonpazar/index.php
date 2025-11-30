<?php
include 'baglanti.php';

// --- HATA DÜZELTMESİ: Eğer baglanti.php'den ikonlar gelmezse burada tanımla ---
if (!isset($ICON_LIBRARY)) {
    $ICON_LIBRARY = [
        'Teknoloji' => ['💻', '📱', '🎧', '📷', '⌚', '⌨️', '🖱️', '🔌', '🔋', '💾', '🖨️', '🎮'],
        'Giyim & Moda' => ['👕', '👗', '👟', '👠', '🧢', '🕶️', '👜', '🎒', '💍', '💄', '👔', '🧦'],
        'Ev & Yaşam' => ['🛋️', '🛏️', '🪑', '🚪', '🪴', '🛁', '💡', '🧹', '🧸', '📚', '🖼️', '⏰'],
        'Araç & Gereç' => ['🚗', '🏍️', '🚲', '🛴', '✈️', '🛥️', '⛽', '🔧', '🔨', '🧰', '🚧', '🛞'],
        'Yiyecek & Mutfak' => ['🍎', '🍔', '🍕', '☕', '🍷', '🍽️', '🍳', '🔪', '🧊', '🥤', '🍫', '🍿'],
        'Diğer' => ['📦', '🎁', '⚽', '🎸', '🎨', '🐶', '🐱', '💊', '🔭', '💎', '🔑', '✈️']
    ];
}

// Temayı ve Ayarları Çek
$tema = getActiveTheme($db, $THEMES);
$settingsQuery = $db->query("SELECT * FROM settings");
$settings = [];
while($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) { $settings[$row['setting_key']] = $row['setting_value']; }

$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;

// --- KULLANICININ FAVORİLERİNİ ÇEK ---
$userFavorites = [];
$userCart = [];
if ($currentUser) {
    $favQuery = $db->prepare("SELECT product_id FROM favorites WHERE user_id = ?");
    $favQuery->execute([$currentUser['user_id']]);
    $userFavorites = $favQuery->fetchAll(PDO::FETCH_COLUMN); 
    
    $cartQuery = $db->prepare("SELECT product_id FROM cart WHERE user_id = ?");
    $cartQuery->execute([$currentUser['user_id']]);
    $userCart = $cartQuery->fetchAll(PDO::FETCH_COLUMN);
}

// --- FİLTRELEME VE ÜRÜN ÇEKME MANTIĞI ---
$activeCat = $_GET['cat'] ?? 'all';
$sellerId = $_GET['seller_id'] ?? null;
$products = [];
$cartTotal = 0;
$pageTitle = "Vitrin";

// SQL Sorgusunu Hazırla
$sql = "SELECT p.*, u.full_name as seller_name, u.username as seller_username, u.phone as seller_phone, u.email as seller_email 
        FROM products p 
        JOIN users u ON p.owner_id = u.id 
        WHERE 1=1";
$params = [];

// 1. Satıcı Filtresi
if ($sellerId) {
    $sql .= " AND p.owner_id = :sid";
    $params['sid'] = $sellerId;
    $sellerStmt = $db->prepare("SELECT full_name, username FROM users WHERE id = ?");
    $sellerStmt->execute([$sellerId]);
    $sellerInfo = $sellerStmt->fetch(PDO::FETCH_ASSOC);
    $sellerName = $sellerInfo['full_name'] ?: $sellerInfo['username'];
    $pageTitle = $sellerName . "'ın Mağazası";
}
// 2. Favoriler
elseif ($activeCat == 'favorites' && $currentUser) {
    $sql .= " AND p.id IN (SELECT product_id FROM favorites WHERE user_id = :uid)";
    $params['uid'] = $currentUser['user_id'];
    $pageTitle = "Favorilerim";
}
// 3. Sepetim
elseif ($activeCat == 'cart' && $currentUser) {
    $sql = "SELECT p.*, u.full_name as seller_name, u.username as seller_username, u.phone as seller_phone, u.email as seller_email 
            FROM products p 
            JOIN users u ON p.owner_id = u.id 
            JOIN cart c ON p.id = c.product_id 
            WHERE c.user_id = :uid ORDER BY c.created_at DESC";
    $params = ['uid' => $currentUser['user_id']];
    $pageTitle = "Sepetim";
}
// 4. Kategori
elseif ($activeCat != 'all' && $activeCat != 'favorites' && $activeCat != 'cart') {
    $sql .= " AND p.category = :cat";
    $params['cat'] = $activeCat;
    $pageTitle = $activeCat;
}

if ($activeCat != 'cart') {
    $sql .= " ORDER BY p.id DESC";
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Sepet Toplamı
if ($activeCat == 'cart') {
    foreach ($products as $p) { $cartTotal += $p['price']; }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        @keyframes heart-pop { 0% { transform: scale(1); } 50% { transform: scale(1.3); } 100% { transform: scale(1); } }
        .animate-heart { animation: heart-pop 0.3s ease-in-out; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen transition-colors duration-500 flex flex-col">

    <!-- BANNER -->
    <div class="bg-gradient-to-r <?= $tema['gradient'] ?> text-white text-center py-2 text-[10px] md:text-xs font-bold px-4 shadow-lg">
        <span class="flex justify-center items-center gap-2 tracking-widest truncate">
            <i data-lucide="zap" class="w-3 h-3 md:w-4 md:h-4 text-yellow-300 flex-shrink-0"></i> 
            <?= htmlspecialchars($settings['banner_text'] ?? 'HOŞGELDİNİZ') ?>
        </span>
    </div>

    <!-- NAVBAR -->
    <nav class="sticky top-0 z-40 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> backdrop-blur-md">
        <div class="container mx-auto px-4 h-16 md:h-20 flex items-center justify-between">
            
            <a href="index.php" class="flex items-center gap-2 md:gap-3 group min-w-max">
                <div class="<?= $tema['primary'] ?> p-1.5 md:p-2 rounded-xl text-white shadow-lg group-hover:rotate-12 transition"><i data-lucide="shopping-bag" class="w-5 h-5 md:w-6 md:h-6"></i></div>
                <span class="text-lg md:text-2xl font-black tracking-widest uppercase <?= $tema['accent_text'] ?>">Neon<span class="<?= $tema['text'] ?>">Pazar</span></span>
            </a>

            <div class="hidden lg:flex items-center justify-center gap-4 bg-black/10 px-4 py-2 rounded-full border border-white/5 backdrop-blur-sm">
                <a href="https://www.instagram.com/neopazar.shop/" class="opacity-60 hover:opacity-100 hover:text-pink-500 transition transform hover:scale-110"><i data-lucide="instagram" class="w-5 h-5"></i></a>
                <a href="https://x.com/Nepazar" class="opacity-60 hover:opacity-100 hover:text-blue-400 transition transform hover:scale-110"><i data-lucide="twitter" class="w-5 h-5"></i></a>
                <a href="https://github.com/cankyq61-droid" class="opacity-60 hover:opacity-100 hover:text-white transition transform hover:scale-110"><i data-lucide="github" class="w-5 h-5"></i></a>
                <div class="w-px h-4 bg-white/20 mx-1"></div>
                <a href="iletisim.php" class="opacity-60 hover:opacity-100 hover:text-yellow-400 transition transform hover:scale-110 flex items-center gap-2"><i data-lucide="mail" class="w-5 h-5"></i><span class="text-xs font-bold tracking-wider">İLETİŞİM</span></a>
                
                <div class="w-px h-4 bg-white/20 mx-1"></div>
                
                <!-- MASAÜSTÜ ARAMA -->
                <div class="relative group">
                    <input type="text" id="desktopSearch" placeholder="Ürün ara..." class="pl-8 pr-4 py-1 rounded-full bg-white/5 border border-white/10 text-xs focus:outline-none focus:ring-2 focus:ring-white/20 transition w-32 focus:w-48 placeholder-white/50">
                    <i data-lucide="search" class="w-3 h-3 absolute left-2.5 top-2 text-white/50"></i>
                </div>
            </div>

            <div class="flex items-center gap-2 md:gap-4">
                <?php if($currentUser): ?>
                    <a href="profil.php" class="flex items-center gap-2 md:gap-3 px-2 md:px-4 py-1.5 md:py-2 rounded-full border <?= $tema['border'] ?> <?= $tema['card_bg'] ?> hover:brightness-110 transition cursor-pointer" title="Profilimi Düzenle">
                        <div class="w-6 h-6 md:w-8 md:h-8 rounded-full <?= $tema['primary'] ?> flex items-center justify-center font-bold text-xs text-white"><?= strtoupper(substr($currentUser['username'], 0, 1)) ?></div>
                        <div class="hidden md:flex flex-col"><span class="text-[10px] font-bold <?= $tema['accent_text'] ?> uppercase"><?= $currentUser['role'] ?></span><span class="text-sm font-bold"><?= $currentUser['username'] ?></span></div>
                    </a>
                    <a href="chat.php" class="flex items-center justify-center w-9 h-9 md:w-auto md:h-auto gap-2 <?= $tema['card_bg'] ?> hover:brightness-110 md:px-4 md:py-2 rounded-lg font-bold border <?= $tema['border'] ?> transition" title="Mesajlar"><i data-lucide="message-circle" class="w-4 h-4"></i></a>
                    <?php if($currentUser['role'] != 'customer'): ?>
                        <a href="admin_panel.php" class="flex items-center justify-center w-9 h-9 md:w-auto md:h-auto gap-2 <?= $tema['card_bg'] ?> hover:brightness-110 md:px-4 md:py-2 rounded-lg font-bold border <?= $tema['border'] ?> transition"><i data-lucide="settings" class="w-4 h-4"></i> <span class="hidden md:inline">Yönetim</span></a>
                    <?php endif; ?>
                    <a href="cikis.php" class="flex items-center justify-center w-9 h-9 rounded-lg bg-red-500/20 text-red-400 hover:bg-red-500 hover:text-white transition" title="Çıkış"><i data-lucide="log-out" class="w-4 h-4"></i></a>
                <?php else: ?>
                    <a href="giris.php" class="flex items-center gap-2 <?= $tema['primary'] ?> px-4 py-2 md:px-6 md:py-2.5 rounded-full font-bold text-xs md:text-sm text-white shadow-lg transition"><i data-lucide="lock" class="w-3 h-3 md:w-4 md:h-4"></i> Giriş</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- İÇERİK -->
    <div class="container mx-auto px-4 py-4 md:py-8 flex-grow">
        
        <!-- MOBİL ARAMA (LG ekranlarda gizli) -->
        <div class="lg:hidden mb-6">
            <div class="relative">
                <input type="text" id="mobileSearch" placeholder="Ürün ara..." class="w-full pl-10 pr-4 py-3 rounded-xl bg-black/5 border <?= $tema['border'] ?> focus:outline-none focus:ring-2 focus:ring-current transition">
                <i data-lucide="search" class="w-5 h-5 absolute left-3 top-3.5 opacity-50"></i>
            </div>
        </div>

        <!-- KATEGORİ MENÜSÜ -->
        <div class="flex overflow-x-auto pb-4 gap-2 no-scrollbar mb-4 md:mb-6 -mx-4 px-4 md:mx-0 md:px-0">
            <a href="saticilar.php" class="flex-shrink-0 px-4 md:px-6 py-2 rounded-full font-bold text-xs md:text-sm transition whitespace-nowrap border <?= $tema['border'] ?> <?= $tema['card_bg'] ?> hover:bg-white/10 flex items-center gap-2">
                <i data-lucide="store" class="w-3 h-3 md:w-4 md:h-4"></i> Satıcılar
            </a>
            <a href="index.php?cat=all" class="flex-shrink-0 px-4 md:px-6 py-2 rounded-full font-bold text-xs md:text-sm transition whitespace-nowrap border <?= $tema['border'] ?> <?= $activeCat == 'all' ? $tema['primary'] . ' text-white shadow-lg' : $tema['card_bg'] . ' hover:bg-white/10' ?>">Tümü</a>
            <?php if($currentUser): ?>
                <a href="index.php?cat=favorites" class="flex items-center gap-2 flex-shrink-0 px-4 md:px-6 py-2 rounded-full font-bold text-xs md:text-sm transition whitespace-nowrap border <?= $tema['border'] ?> <?= $activeCat == 'favorites' ? 'bg-red-500 text-white shadow-lg border-red-500' : $tema['card_bg'] . ' hover:bg-white/10 text-red-400' ?>"><i data-lucide="heart" class="w-3 h-3 <?= $activeCat == 'favorites' ? 'fill-current' : '' ?>"></i> Favorilerim</a>
                <a href="index.php?cat=cart" class="flex items-center gap-2 flex-shrink-0 px-4 md:px-6 py-2 rounded-full font-bold text-xs md:text-sm transition whitespace-nowrap border <?= $tema['border'] ?> <?= $activeCat == 'cart' ? 'bg-green-600 text-white shadow-lg border-green-600' : $tema['card_bg'] . ' hover:bg-white/10 text-green-500' ?>"><i data-lucide="shopping-cart" class="w-3 h-3"></i> Sepetim</a>
            <?php endif; ?>
            <?php if(isset($ICON_LIBRARY) && is_array($ICON_LIBRARY)) { foreach(array_keys($ICON_LIBRARY) as $cat): ?><a href="index.php?cat=<?= urlencode($cat) ?>" class="flex-shrink-0 px-4 md:px-6 py-2 rounded-full font-bold text-xs md:text-sm transition whitespace-nowrap border <?= $tema['border'] ?> <?= $activeCat == $cat ? $tema['primary'] . ' text-white shadow-lg' : $tema['card_bg'] . ' hover:bg-white/10' ?>"><?= $cat ?></a><?php endforeach; } ?>
        </div>

        <!-- SEPET ÖZEL ALANI -->
        <?php if($activeCat == 'cart' && $cartTotal > 0): ?>
            <?php
                $stmt = $db->prepare("SELECT balance FROM users WHERE id = ?");
                $stmt->execute([$currentUser['user_id']]);
                $currentBalance = $stmt->fetchColumn();
            ?>
            <div class="mb-8 p-6 rounded-3xl bg-green-600 text-white shadow-xl flex flex-col md:flex-row items-center justify-between animate-in fade-in slide-in-from-top-4">
                <div class="flex items-center gap-4">
                    <div class="p-3 bg-white/20 rounded-2xl"><i data-lucide="wallet" class="w-8 h-8"></i></div>
                    <div><h3 class="text-2xl font-black">Toplam Tutar</h3><p class="text-sm opacity-80">Bakiyeniz: <?= number_format($currentBalance, 2, ',', '.') ?> ₺</p></div>
                </div>
                <div class="flex flex-col md:flex-row items-center gap-4 mt-4 md:mt-0">
                    <div class="text-4xl font-black font-mono"><?= number_format($cartTotal, 0, ',', '.') ?> ₺</div>
                    <form action="admin_islem.php" method="POST" onsubmit="return confirm('Sepetteki ürünleri satın almak istiyor musunuz?');">
                        <input type="hidden" name="islem" value="sepeti_onayla">
                        <button type="submit" class="bg-white text-green-600 px-8 py-3 rounded-xl font-bold shadow-lg hover:scale-105 transition flex items-center gap-2">SATIN AL <i data-lucide="check-circle" class="w-5 h-5"></i></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="flex items-center justify-between mb-4 md:mb-6">
           <h2 class="text-2xl md:text-3xl font-black tracking-tighter <?= $tema['accent_text'] ?>">
               <?= htmlspecialchars($pageTitle) ?>
           </h2>
           <div class="text-xs md:text-sm opacity-60 font-mono"><span id="visible-count">0</span> / <?= count($products) ?> ÖĞE</div>
        </div>

        <!-- BİLDİRİMLER -->
        <?php if(isset($_GET['success']) && $_GET['success'] == 'satin_alindi'): ?>
            <div class="mb-6 bg-green-500/20 border border-green-500/50 text-green-600 p-4 rounded-xl flex items-center gap-3 font-bold animate-bounce"><i data-lucide="check-circle"></i> Siparişiniz başarıyla alındı!</div>
        <?php endif; ?>
        <?php if(isset($_GET['error'])): ?>
            <div class="mb-6 bg-red-500/20 border border-red-500/50 text-red-600 p-4 rounded-xl flex items-center gap-3 font-bold"><i data-lucide="alert-triangle"></i> <?php if($_GET['error'] == 'bakiye_yetersiz') echo "Yetersiz bakiye!"; elseif($_GET['error'] == 'stok_yetersiz') echo "Stok tükenmiş."; else echo "Hata oluştu."; ?></div>
        <?php endif; ?>

        <!-- ÜRÜN LİSTESİ -->
        <?php if(count($products) > 0): ?>
            <div id="product-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
                <?php foreach($products as $index => $product): 
                    $productData = htmlspecialchars(json_encode($product), ENT_QUOTES, 'UTF-8');
                    $isFav = in_array($product['id'], $userFavorites);
                    $inCart = in_array($product['id'], $userCart);
                    $isOutOfStock = $product['stock'] <= 0;
                    
                    $currentUserId = $currentUser['user_id'] ?? 0;
                    $isOwnProduct = ($currentUserId == $product['owner_id']);
                    $showChat = !$isOwnProduct; 
                    
                    $chatHref = $currentUser ? "chat.php?user_id={$product['owner_id']}&product_id={$product['id']}" : "giris.php";
                ?>
                    <div class="product-item group relative <?= $tema['card_bg'] ?> rounded-3xl overflow-hidden shadow-xl border <?= $tema['border'] ?> hover:-translate-y-2 transition duration-300 flex flex-row sm:flex-col h-32 sm:h-auto <?= $isOutOfStock ? 'opacity-75' : '' ?>" style="display:none;">
                        
                        <div class="absolute top-2 left-2 md:top-3 md:left-3 z-10 flex flex-col gap-1 items-start">
                            <span class="bg-black/50 backdrop-blur text-[9px] md:text-[10px] font-bold px-2 py-0.5 md:px-3 md:py-1 rounded-full text-white border border-white/10"><?= htmlspecialchars($product['category'] ?? 'Genel') ?></span>
                            <?php if($isOutOfStock): ?><span class="bg-red-600 text-white text-[10px] font-bold px-2 py-1 rounded-full shadow-lg animate-pulse">TÜKENDİ</span><?php else: ?><span class="bg-blue-500/50 backdrop-blur text-white text-[9px] font-bold px-2 py-1 rounded-full border border-white/10">Stok: <?= $product['stock'] ?></span><?php endif; ?>
                        </div>

                        <!-- AKSİYON BUTONLARI -->
                        <div class="absolute top-2 right-2 md:top-3 md:right-3 z-20 flex flex-col gap-2">
                            <button onclick="toggleFavorite(<?= $product['id'] ?>, this)" class="p-2 rounded-full bg-black/30 backdrop-blur-sm border border-white/10 hover:bg-white/20 transition group/fav" title="Favoriye Ekle"><i data-lucide="heart" class="w-4 h-4 md:w-5 md:h-5 transition-colors duration-300 <?= $isFav ? 'text-red-500 fill-red-500' : 'text-white group-hover/fav:text-red-400' ?>"></i></button>
                            <?php if(!$isOutOfStock): ?>
                                <button onclick="toggleCart(<?= $product['id'] ?>, this)" class="p-2 rounded-full bg-black/30 backdrop-blur-sm border border-white/10 hover:bg-white/20 transition group/cart" title="Sepete Ekle"><i data-lucide="shopping-cart" class="w-4 h-4 md:w-5 md:h-5 transition-colors duration-300 <?= $inCart ? 'text-green-500 fill-green-500' : 'text-white group-hover/cart:text-green-400' ?>"></i></button>
                            <?php endif; ?>
                            <?php if($showChat): ?>
                                <a href="<?= $chatHref ?>" class="p-2 rounded-full bg-black/30 backdrop-blur-sm border border-white/10 hover:bg-white/20 transition group/chat" title="Hızlı Sohbet">
                                    <i data-lucide="message-circle" class="w-4 h-4 md:w-5 md:h-5 text-white group-hover/chat:text-blue-400"></i>
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="w-1/3 sm:w-full h-full sm:h-64 flex items-center justify-center text-5xl md:text-8xl bg-gradient-to-b from-transparent to-black/40 flex-shrink-0 <?= $isOutOfStock ? 'grayscale' : '' ?>"><div class="group-hover:scale-110 transition duration-500 drop-shadow-2xl"><?= $product['image'] ?></div></div>
                        <div class="p-3 md:p-6 flex flex-col justify-center w-full">
                            <h3 class="font-bold text-base md:text-xl leading-tight mb-1 md:mb-2 line-clamp-1 <?= $isOutOfStock ? 'line-through opacity-50' : '' ?>"><?= htmlspecialchars($product['name']) ?></h3>
                            <p class="text-xs md:text-sm opacity-60 mb-2 md:mb-6 line-clamp-2 h-8 md:h-10"><?= htmlspecialchars($product['description']) ?></p>
                            <div class="flex items-center justify-between pt-2 md:pt-4 border-t <?= $tema['border'] ?> border-dashed mt-auto">
                                <div class="flex flex-col"><span class="hidden md:inline text-[10px] opacity-50 uppercase font-bold tracking-wider">Fiyat</span><span class="text-lg md:text-2xl font-black <?= $tema['accent_text'] ?>"><?= number_format($product['price'], 0, ',', '.') ?> ₺</span></div>
                                <button onclick="openModal(this)" data-product='<?= $productData ?>' class="p-2 md:p-3 rounded-xl md:rounded-2xl <?= $tema['primary'] ?> text-white shadow-lg transition active:scale-95"><i data-lucide="search" class="w-4 h-4 md:w-6 md:h-6"></i></button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-10 text-center"><button id="loadMoreBtn" onclick="loadMoreProducts()" class="hidden px-8 py-3 rounded-full font-bold text-white shadow-lg hover:scale-105 transition <?= $tema['primary'] ?>">DAHA FAZLA GÖSTER <i data-lucide="chevron-down" class="inline w-4 h-4 ml-1"></i></button></div>
        <?php else: ?>
            <div class="text-center py-20 opacity-50"><i data-lucide="package-open" class="w-16 h-16 mx-auto mb-4"></i><h3 class="text-xl font-bold">Bu kategoride ürün bulunamadı.</h3></div>
        <?php endif; ?>
    </div>

    <button id="backToTop" onclick="scrollToTop()" class="fixed bottom-6 right-6 p-3 rounded-full shadow-xl z-40 transition-all duration-300 transform hover:scale-110 hidden <?= $tema['primary'] ?> text-white"><i data-lucide="arrow-up"></i></button>

    <!-- Modal -->
    <div id="product_modal" class="fixed inset-0 bg-black/90 backdrop-blur-md z-[9999] hidden flex items-center justify-center p-4">
        <div class="w-full max-w-4xl <?= $tema['card_bg'] ?> rounded-3xl overflow-hidden shadow-2xl border <?= $tema['border'] ?> flex flex-col md:flex-row relative max-h-[90vh] overflow-y-auto">
            <button onclick="closeModal()" class="absolute top-4 right-4 bg-red-500 text-white p-2 rounded-full shadow-lg z-50 hover:bg-red-600 transition"><i data-lucide="x" class="w-6 h-6"></i></button>
            <div class="w-full md:w-1/2 p-10 flex flex-col items-center justify-center bg-gradient-to-br <?= $tema['gradient'] ?> relative min-h-[250px]">
                <div class="text-9xl animate-bounce drop-shadow-2xl relative z-10" id="m_image"></div>
                <div class="mt-6 text-center relative z-10">
                    <h2 class="text-2xl font-black text-white mb-2 px-4 leading-tight" id="m_name"></h2>
                    <div class="inline-block px-6 py-2 bg-white/20 backdrop-blur-md rounded-full border border-white/30 text-xl font-bold text-white" id="m_price"></div>
                </div>
            </div>
            <div class="w-full md:w-1/2 p-8 flex flex-col">
                <h3 class="text-lg font-bold uppercase tracking-widest opacity-50 <?= $tema['accent_text'] ?> mb-4">Ürün Detayı</h3>
                <p class="text-sm leading-relaxed mb-8 opacity-80 min-h-[60px]" id="m_desc"></p>
                <div id="m_stock_warning" class="hidden mb-4 bg-red-500/20 border border-red-500 text-red-500 p-3 rounded-xl font-bold text-center animate-pulse">BU ÜRÜN TÜKENDİ</div>
                <div class="mt-auto space-y-3">
                    <!-- MODAL İÇİ SOHBET BUTONU -->
                    <button id="btn_chat" class="w-full py-4 rounded-xl font-black bg-green-600 hover:bg-green-500 text-white shadow-lg hover:scale-105 transition flex items-center justify-center gap-2"><i data-lucide="message-circle"></i> SOHBET BAŞLAT</button>
                    <button id="btn_contact" onclick="toggleContact()" class="w-full py-4 rounded-xl font-black text-white shadow-lg hover:scale-105 transition <?= $tema['primary'] ?>">İLETİŞİM BİLGİLERİNİ GÖR</button>
                    <div id="box_contact" class="hidden p-4 rounded-2xl border bg-black/20 <?= $tema['border'] ?>"><h4 class="text-sm font-bold uppercase mb-4 flex items-center gap-2 <?= $tema['accent_text'] ?>"><i data-lucide="store"></i> Satıcı Bilgileri</h4><div class="space-y-3"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-full flex items-center justify-center font-bold <?= $tema['primary'] ?> text-white" id="m_seller_avatar"></div><div><div class="font-bold text-lg" id="m_seller_name"></div><div class="text-xs opacity-50 uppercase">Onaylı Satıcı</div></div></div><div class="space-y-1 text-sm opacity-80"><div class="flex items-center gap-2"><i data-lucide="phone" class="w-4 h-4"></i> <span id="m_seller_phone"></span></div><div class="flex items-center gap-2"><i data-lucide="mail" class="w-4 h-4"></i> <span id="m_seller_email"></span></div></div></div></div>
                </div>
            </div>
        </div>
    </div>

    <footer class="border-t <?= $tema['border'] ?> <?= $tema['card_bg'] ?> mt-auto"><div class="container mx-auto px-4 py-8 md:py-12"><div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8 text-center md:text-left"><div class="space-y-4"><div class="flex items-center justify-center md:justify-start gap-2"><div class="<?= $tema['primary'] ?> p-1.5 rounded-lg text-white"><i data-lucide="shopping-bag" class="w-5 h-5"></i></div><span class="text-xl font-black uppercase <?= $tema['accent_text'] ?>">Neon<span class="<?= $tema['text'] ?>">Pazar</span></span></div><p class="text-xs opacity-60 leading-relaxed">Geleceğin alışveriş deneyimi. En yeni teknoloji ve moda ürünleri burada.</p></div><div><h4 class="font-bold mb-4 <?= $tema['accent_text'] ?>">Sosyal Medya</h4><div class="flex justify-center md:justify-start gap-4"><a href="https://www.instagram.com/neopazar.shop/" class="opacity-60 hover:opacity-100 transition"><i data-lucide="instagram"></i></a><a href="https://x.com/Nepazar" class="opacity-60 hover:opacity-100 transition"><i data-lucide="twitter"></i></a><a href="https://github.com/cankyq61-droid" class="opacity-60 hover:opacity-100 transition"><i data-lucide="github"></i></a></div></div><div><h4 class="font-bold mb-4 <?= $tema['accent_text'] ?>">Hızlı Linkler</h4><ul class="space-y-2 text-xs opacity-60"><li><a href="hakkimizda.php" class="hover:opacity-100 hover:underline">Hakkımızda</a></li><li><a href="gizlilik.php" class="hover:opacity-100 hover:underline">Gizlilik Politikası</a></li><li><a href="satis-sozlesmesi.php" class="hover:opacity-100 hover:underline">Satış Sözleşmesi</a></li></ul></div><div><h4 class="font-bold mb-4 <?= $tema['accent_text'] ?>">İletişim</h4><ul class="space-y-2 text-xs opacity-60"><li class="flex items-center justify-center md:justify-start gap-2"><i data-lucide="mail" class="w-4 h-4"></i> admin@neonpazar.com</li></ul></div></div><div class="text-center text-[10px] opacity-40 border-t border-white/5 pt-6">&copy; <?= date('Y') ?> NeonPazar. Tüm hakları saklıdır.</div></div></footer>

    <script>
        lucide.createIcons();
        const currentUserId = <?= json_encode($currentUser['user_id'] ?? 0) ?>;

        // ARAMA FİLTRELEME (YENİLENMİŞ: startsWith yerine includes)
        function filterProducts(query) {
            const term = query.toLocaleLowerCase('tr-TR');
            const items = document.querySelectorAll('.product-item');
            const loadBtn = document.getElementById('loadMoreBtn');
            const countDisplay = document.getElementById('visible-count');

            if (term.length === 0) { updateVisibility(); return; }

            if(loadBtn) loadBtn.classList.add('hidden');

            let visibleCount = 0;
            items.forEach(item => {
                const name = item.querySelector('h3').innerText.toLocaleLowerCase('tr-TR');
                // GÜNCELLENEN SATIR: includes kullanıldı
                if (name.includes(term)) { 
                    item.style.display = 'flex';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            if(countDisplay) countDisplay.innerText = visibleCount;
        }

        // ARAMA EVENTLERİ
        const searchInputs = [document.getElementById('desktopSearch'), document.getElementById('mobileSearch')];
        searchInputs.forEach(input => { if(input) { input.addEventListener('input', (e) => filterProducts(e.target.value)); } });

        const backToTopBtn = document.getElementById('backToTop');
        window.addEventListener('scroll', () => { if (window.scrollY > 300) { backToTopBtn.classList.remove('hidden'); backToTopBtn.classList.add('flex'); } else { backToTopBtn.classList.add('hidden'); backToTopBtn.classList.remove('flex'); } });
        function scrollToTop() { window.scrollTo({ top: 0, behavior: 'smooth' }); }

        let visibleCount = 8;
        const items = document.querySelectorAll('.product-item');
        const loadBtn = document.getElementById('loadMoreBtn');
        const countDisplay = document.getElementById('visible-count');

        function updateVisibility() { items.forEach((item, index) => { if(index < visibleCount) item.style.display = 'flex'; else item.style.display = 'none'; }); if(countDisplay) countDisplay.innerText = Math.min(visibleCount, items.length); if(visibleCount >= items.length) loadBtn.classList.add('hidden'); else loadBtn.classList.remove('hidden'); }
        function loadMoreProducts() { visibleCount += 4; updateVisibility(); }
        if(items.length > 0) updateVisibility();
        
        function toggleFavorite(productId, btn) { if (currentUserId == 0) { window.location.href = 'giris.php'; return; } const icon = btn.querySelector('svg'); const formData = new FormData(); formData.append('product_id', productId); fetch('api_favorites.php', { method: 'POST', body: formData }).then(res => res.json()).then(data => { if (data.status === 'added') { icon.classList.remove('text-white'); icon.classList.add('text-red-500', 'fill-red-500', 'animate-heart'); } else if (data.status === 'removed') { icon.classList.remove('text-red-500', 'fill-red-500', 'animate-heart'); icon.classList.add('text-white'); const urlParams = new URLSearchParams(window.location.search); if (urlParams.get('cat') === 'favorites') { const card = btn.closest('.product-item'); card.style.display = 'none'; } } setTimeout(() => icon.classList.remove('animate-heart'), 300); }); }
        function toggleCart(productId, btn) { if (currentUserId == 0) { window.location.href = 'giris.php'; return; } const icon = btn.querySelector('svg'); const formData = new FormData(); formData.append('product_id', productId); fetch('api_cart.php', { method: 'POST', body: formData }).then(res => res.json()).then(data => { if (data.status === 'added') { icon.classList.remove('text-white'); icon.classList.add('text-green-500', 'fill-green-500', 'animate-heart'); } else if (data.status === 'removed') { icon.classList.remove('text-green-500', 'fill-green-500', 'animate-heart'); icon.classList.add('text-white'); if(window.location.search.includes('cat=cart')) location.reload(); } setTimeout(() => icon.classList.remove('animate-heart'), 300); }); }
        
        function openModal(btn) { 
            const data = JSON.parse(btn.getAttribute('data-product')); 
            document.getElementById('m_image').innerText = data.image; 
            document.getElementById('m_name').innerText = data.name; 
            document.getElementById('m_price').innerText = parseFloat(data.price).toLocaleString('tr-TR') + ' ₺'; 
            document.getElementById('m_desc').innerText = data.description; 
            
            const warning = document.getElementById('m_stock_warning');
            if(data.stock <= 0) warning.classList.remove('hidden'); else warning.classList.add('hidden');

            const sellerName = data.seller_name || data.seller_username; 
            document.getElementById('m_seller_name').innerText = sellerName; 
            document.getElementById('m_seller_phone').innerText = data.seller_phone || '-'; 
            document.getElementById('m_seller_email').innerText = data.seller_email || '-'; 
            document.getElementById('m_seller_avatar').innerText = sellerName.charAt(0).toUpperCase(); 
            
            const chatBtn = document.getElementById('btn_chat'); 
            if (currentUserId == 0) { 
                chatBtn.innerHTML = "SOHBET İÇİN GİRİŞ YAP"; 
                chatBtn.onclick = function() { window.location.href = 'giris.php'; };
                chatBtn.classList.remove('hidden'); 
            } 
            else if (data.owner_id == currentUserId) { 
                chatBtn.classList.add('hidden'); 
            } 
            else { 
                chatBtn.innerHTML = '<i data-lucide="message-circle"></i> SOHBET BAŞLAT'; 
                chatBtn.classList.remove('hidden'); 
                chatBtn.onclick = function() { window.location.href = `chat.php?user_id=${data.owner_id}&product_id=${data.id}`; }; 
            } 
            lucide.createIcons(); 
            document.getElementById('product_modal').classList.remove('hidden'); 
            document.getElementById('box_contact').classList.add('hidden'); 
            document.getElementById('btn_contact').classList.remove('hidden'); 
        }
        function closeModal() { document.getElementById('product_modal').classList.add('hidden'); }
        function toggleContact() { document.getElementById('btn_contact').classList.add('hidden'); document.getElementById('box_contact').classList.remove('hidden'); }
    </script>
</body>
</html>