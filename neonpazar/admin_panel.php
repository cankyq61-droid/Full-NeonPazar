<?php
include 'baglanti.php';

if (!isset($_SESSION['user_id'])) { header("Location: giris.php"); exit; }

$currentUser = $_SESSION;
$userId = $currentUser['user_id'];
$userRole = $currentUser['role'];

// GÜVENLİK: Müşteriler giremez
if ($userRole == 'customer') { header("Location: index.php"); exit; }

$tema = getActiveTheme($db, $THEMES);

$iconLibrary = [
    'Teknoloji' => ['💻', '📱', '🎧', '📷', '⌚', '⌨️', '🖱️', '🔌', '🔋', '💾', '🖨️', '🎮'],
    'Giyim & Moda' => ['👕', '👗', '👟', '👠', '🧢', '🕶️', '👜', '🎒', '💍', '💄', '👔', '🧦'],
    'Ev & Yaşam' => ['🛋️', '🛏️', '🪑', '🚪', '🪴', '🛁', '💡', '🧹', '🧸', '📚', '🖼️', '⏰'],
    'Araç & Gereç' => ['🚗', '🏍️', '🚲', '🛴', '✈️', '🛥️', '⛽', '🔧', '🔨', '🧰', '🚧', '🛞'],
    'Yiyecek' => ['🍎', '🍔', '🍕', '☕', '🍷', '🍽️', '🍳', '🔪', '🧊', '🥤', '🍫', '🍿'],
    'Diğer' => ['📦', '🎁', '⚽', '🎸', '🎨', '🐶', '🐱', '💊', '🔭', '💎', '🔑', '✈️']
];

$usersQuery = $db->query("SELECT * FROM users ORDER BY role ASC, id ASC");
$users = $usersQuery->fetchAll(PDO::FETCH_ASSOC);

// ŞİFRE TALEPLERİNİ ÇEK
$resetRequests = [];
if ($userRole === 'admin') {
    $reqQuery = $db->query("SELECT * FROM users WHERE reset_request = 1");
    $resetRequests = $reqQuery->fetchAll(PDO::FETCH_ASSOC);
}

// MESAJLARI ÇEK
$contactMessages = [];
if ($userRole === 'admin') {
    $msgQuery = $db->query("SELECT * FROM contact_messages ORDER BY id DESC");
    $contactMessages = $msgQuery->fetchAll(PDO::FETCH_ASSOC);
}

$settingsQuery = $db->query("SELECT * FROM settings");
$settings = [];
while($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$currentThemeId = $settings['theme_id'] ?? 'cyberpunk';

$filterCat = $_GET['cat'] ?? 'all';
$sql = "SELECT * FROM products WHERE 1=1";
$params = [];

if ($userRole !== 'admin') {
    $sql .= " AND owner_id = :uid";
    $params['uid'] = $userId;
}

if ($filterCat !== 'all') {
    $sql .= " AND category = :cat";
    $params['cat'] = $filterCat;
}

$sql .= " ORDER BY id DESC";
$myProductsQuery = $db->prepare($sql);
$myProductsQuery->execute($params);
$myProducts = $myProductsQuery->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Yönetim Paneli</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .icon-scroll::-webkit-scrollbar { height: 6px; }
        .icon-scroll::-webkit-scrollbar-track { background: rgba(255,255,255,0.05); }
        .icon-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 4px; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    <script>
        function selectIcon(icon) {
            document.getElementById('selected_icon_input').value = icon;
            document.getElementById('selected_icon_display').innerText = icon;
        }
        function selectEditIcon(icon) {
            document.getElementById('edit_image_input').value = icon;
            document.getElementById('edit_icon_display').innerText = icon;
        }
        function openEditModal(id, name, price, stock, desc, image, category) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_stock').value = stock; 
            document.getElementById('edit_description').value = desc;
            document.getElementById('edit_category').value = category;
            document.getElementById('edit_image_input').value = image;
            document.getElementById('edit_icon_display').innerText = image;
            document.getElementById('edit_modal').classList.remove('hidden');
        }
        function closeEditModal() { document.getElementById('edit_modal').classList.add('hidden'); }

        function openUserEditModal(id, username, fullName, phone, email, role) {
            document.getElementById('user_edit_id').value = id;
            document.getElementById('user_edit_username').value = username;
            document.getElementById('user_edit_fullname').value = fullName;
            document.getElementById('user_edit_phone').value = phone;
            document.getElementById('user_edit_email').value = email;
            document.getElementById('user_edit_role').value = role;
            document.getElementById('user_edit_password').value = '';
            
            if(id == 1) {
                document.getElementById('user_edit_username').disabled = true;
                document.getElementById('user_edit_username').classList.add('opacity-50', 'cursor-not-allowed');
                document.getElementById('user_edit_password').disabled = true;
                document.getElementById('user_edit_password').classList.add('opacity-50', 'cursor-not-allowed');
                document.getElementById('user_edit_role').disabled = true;
                document.getElementById('user_edit_role').classList.add('opacity-50', 'cursor-not-allowed');
                document.getElementById('user_edit_password').placeholder = "Süper Admin kilitli";
            } else {
                document.getElementById('user_edit_username').disabled = false;
                document.getElementById('user_edit_username').classList.remove('opacity-50', 'cursor-not-allowed');
                document.getElementById('user_edit_password').disabled = false;
                document.getElementById('user_edit_password').classList.remove('opacity-50', 'cursor-not-allowed');
                document.getElementById('user_edit_role').disabled = false;
                document.getElementById('user_edit_role').classList.remove('opacity-50', 'cursor-not-allowed');
                document.getElementById('user_edit_password').placeholder = "Boş bırakırsan değişmez";
            }

            document.getElementById('user_edit_modal').classList.remove('hidden');
        }
        function closeUserEditModal() { document.getElementById('user_edit_modal').classList.add('hidden'); }

        function readMessage(name, email, subject, message, id) {
            alert(`GÖNDEREN: ${name} (${email})\n\nKONU: ${subject}\n\nMESAJ:\n${message}`);
            if(confirm("Bu mesajı okundu olarak işaretleyip silmek ister misiniz?")) {
                document.getElementById('del_msg_id').value = id;
                document.getElementById('del_msg_form').submit();
            }
        }
    </script>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col transition-colors duration-500">

    <!-- GİZLİ MESAJ SİLME FORMU -->
    <form id="del_msg_form" action="admin_islem.php" method="POST" style="display:none;">
        <input type="hidden" name="islem" value="iletisim_sil">
        <input type="hidden" name="id" id="del_msg_id">
    </form>

    <nav class="sticky top-0 z-50 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> backdrop-blur-md mb-8">
        <div class="container mx-auto px-4 h-16 md:h-20 flex items-center justify-between">
            
            <a href="index.php" class="flex items-center gap-2 md:gap-3 group" title="NeonPazara Dön">
                <div class="<?= $tema['primary'] ?> p-1.5 md:p-2 rounded-xl text-white shadow-lg group-hover:rotate-12 transition">
                    <i data-lucide="shopping-bag" class="w-5 h-5 md:w-6 md:h-6"></i>
                </div>
                <span class="text-lg md:text-2xl font-black tracking-widest uppercase <?= $tema['accent_text'] ?>">
                    Neon<span class="<?= $tema['text'] ?>">Pazar</span>
                </span>
            </a>

            <div class="flex items-center gap-3">
                <div class="text-right hidden md:block">
                    <div class="text-sm font-bold <?= $tema['accent_text'] ?>"><?= htmlspecialchars($currentUser['full_name'] ?? $currentUser['username']) ?></div>
                    <div class="text-[10px] uppercase tracking-widest opacity-60"><?= $userRole ?></div>
                </div>
                <a href="cikis.php" class="bg-red-500/20 p-2 rounded-lg text-red-400 hover:bg-red-500 hover:text-white transition">
                    <i data-lucide="log-out"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 flex-grow">
        <h1 class="text-2xl md:text-3xl font-black mb-8 flex items-center gap-3">
            <i data-lucide="terminal" class="<?= $tema['accent_text'] ?>"></i> YÖNETİM KONSOLU
        </h1>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- SOL KOLON (ÜRÜNLER) -->
            <div class="lg:col-span-2 space-y-8">
                
                <!-- Ürün Ekleme Formu -->
                <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-4 md:p-6 shadow-2xl">
                    <h2 class="text-xl font-bold mb-6 flex items-center gap-2 <?= $tema['accent_text'] ?>">
                        <i data-lucide="package-plus"></i> Yeni Ürün Ekle
                    </h2>
                    <form action="admin_islem.php" method="POST" class="space-y-6">
                        <input type="hidden" name="islem" value="urun_ekle">
                        <input type="hidden" name="image" id="selected_icon_input" value="📦">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="md:col-span-2 space-y-4">
                                <input type="text" name="name" placeholder="Ürün Adı" required class="w-full p-3 md:p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                                <div class="flex flex-col md:flex-row gap-4">
                                    <!-- FİYAT VE STOK YAN YANA -->
                                    <div class="flex-1">
                                        <input type="number" name="price" placeholder="Fiyat (TL)" required class="w-full p-3 md:p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                                    </div>
                                    <div class="flex-1">
                                        <input type="number" name="stock" placeholder="Stok Adedi" required class="w-full p-3 md:p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                                    </div>
                                </div>
                                <!-- KATEGORİ -->
                                <select name="category" class="w-full p-3 md:p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition [&>option]:text-black">
                                    <?php foreach(array_keys($iconLibrary) as $cat): ?>
                                        <option value="<?= $cat ?>"><?= $cat ?></option>
                                    <?php endforeach; ?>
                                </select>

                                <textarea name="description" placeholder="Kısa açıklama..." rows="2" class="w-full p-3 md:p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></textarea>
                                <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3 rounded-xl shadow-lg transition">KAYDET</button>
                            </div>
                            <div class="bg-black/20 rounded-xl p-4 border <?= $tema['border'] ?> flex flex-col h-full">
                                <div class="flex justify-between items-center mb-2">
                                    <span class="text-xs font-bold opacity-50 uppercase">İkon Seç</span>
                                    <span id="selected_icon_display" class="text-2xl bg-black/20 p-2 rounded-lg border border-white/10">📦</span>
                                </div>
                                <div class="overflow-y-auto h-40 icon-scroll pr-1 space-y-3">
                                    <?php foreach($iconLibrary as $category => $icons): ?>
                                        <div>
                                            <div class="text-[10px] font-bold opacity-40 uppercase mb-1"><?= $category ?></div>
                                            <div class="grid grid-cols-4 gap-1">
                                                <?php foreach($icons as $icon): ?>
                                                    <button type="button" onclick="selectIcon('<?= $icon ?>')" class="text-xl p-1 hover:bg-white/10 rounded transition cursor-pointer"><?= $icon ?></button>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Ürün Listesi -->
                <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-4 md:p-6">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                        <h2 class="text-xl font-bold opacity-70 flex items-center gap-2">
                            <i data-lucide="list"></i> Yönetilebilir Ürünler
                            <span class="text-xs opacity-50 ml-2">(<span id="admin-visible-count">0</span>/<?= count($myProducts) ?>)</span>
                        </h2>
                        
                        <div class="flex overflow-x-auto max-w-full gap-2 no-scrollbar pb-2 md:pb-0 w-full md:w-auto">
                            <a href="admin_panel.php?cat=all" class="flex-shrink-0 px-3 py-1 rounded-lg text-xs font-bold border transition whitespace-nowrap <?= $filterCat == 'all' ? $tema['primary'] . ' text-white border-transparent' : 'border-white/10 hover:bg-white/10' ?>">Tümü</a>
                            <?php foreach(array_keys($iconLibrary) as $cat): ?>
                                <a href="admin_panel.php?cat=<?= urlencode($cat) ?>" class="flex-shrink-0 px-3 py-1 rounded-lg text-xs font-bold border transition whitespace-nowrap <?= $filterCat == $cat ? $tema['primary'] . ' text-white border-transparent' : 'border-white/10 hover:bg-white/10' ?>"><?= $cat ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm opacity-80 min-w-[600px]">
                            <thead class="bg-black/20 uppercase font-bold text-xs">
                                <tr>
                                    <th class="p-4 rounded-l-xl">Ürün</th>
                                    <th class="p-4">Kategori</th>
                                    <th class="p-4">Fiyat</th>
                                    <th class="p-4">Stok</th>
                                    <th class="p-4 rounded-r-xl text-right">İşlem</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/10">
                                <?php foreach($myProducts as $product): ?>
                                    <!-- YENİ: Ürün satırlarına product-row sınıfı ve gizli olma stili eklendi -->
                                    <tr class="product-row hover:bg-white/5 transition" style="display: none;">
                                        <td class="p-4 flex items-center gap-3">
                                            <span class="text-2xl"><?= $product['image'] ?></span>
                                            <span class="font-bold truncate max-w-[150px]"><?= htmlspecialchars($product['name']) ?></span>
                                        </td>
                                        <td class="p-4 text-xs opacity-50 uppercase"><?= htmlspecialchars($product['category'] ?? 'Diğer') ?></td>
                                        <td class="p-4 <?= $tema['accent_text'] ?> font-mono"><?= number_format($product['price'], 0) ?> ₺</td>
                                        
                                        <td class="p-4">
                                            <span class="px-2 py-1 rounded text-xs font-bold <?= $product['stock'] > 0 ? 'bg-green-500/20 text-green-400' : 'bg-red-500/20 text-red-400' ?>">
                                                <?= $product['stock'] ?> Adet
                                            </span>
                                        </td>

                                        <td class="p-4 text-right flex justify-end gap-2">
                                            <button onclick="openEditModal(
                                                '<?= $product['id'] ?>', 
                                                '<?= addslashes($product['name']) ?>', 
                                                '<?= $product['price'] ?>', 
                                                '<?= $product['stock'] ?>', 
                                                '<?= addslashes($product['description']) ?>', 
                                                '<?= $product['image'] ?>', 
                                                '<?= $product['category'] ?>')" 
                                                class="text-blue-400 hover:text-white hover:bg-blue-600 p-2 rounded-lg transition">
                                                <i data-lucide="edit"></i>
                                            </button>
                                            <form action="admin_islem.php" method="POST" onsubmit="return confirm('Silinsin mi?');">
                                                <input type="hidden" name="islem" value="urun_sil">
                                                <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                                <button type="submit" class="text-red-400 hover:text-white hover:bg-red-600 p-2 rounded-lg transition">
                                                    <i data-lucide="trash-2"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-6 text-center">
                        <button id="loadMoreAdminBtn" onclick="loadMoreAdminProducts()" class="hidden px-6 py-2 rounded-full font-bold text-xs text-white shadow-lg hover:scale-105 transition <?= $tema['primary'] ?>">
                            DAHA FAZLA GÖSTER <i data-lucide="chevron-down" class="inline w-3 h-3 ml-1"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- SAĞ KOLON -->
            <div class="space-y-8">
                
                <?php if($userRole === 'admin'): ?>
                    
                    <!-- GELEN MESAJLAR KUTUSU -->
                    <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-6 shadow-lg relative overflow-hidden">
                         <h2 class="text-lg font-bold mb-4 flex items-center gap-2 text-blue-400">
                            <i data-lucide="mail"></i> Gelen Mesajlar
                            <span class="text-xs bg-blue-500/20 text-blue-400 px-2 py-0.5 rounded-full"><?= count($contactMessages) ?></span>
                        </h2>
                        <div class="space-y-3 max-h-60 overflow-y-auto icon-scroll pr-1">
                            <?php if(empty($contactMessages)): ?>
                                <div class="text-center opacity-50 text-xs py-4">Henüz yeni mesaj yok.</div>
                            <?php else: ?>
                                <?php foreach($contactMessages as $msg): ?>
                                    <div class="bg-black/20 p-3 rounded-xl border border-white/5 hover:bg-black/30 transition cursor-pointer"
                                         onclick="readMessage('<?= addslashes($msg['name'] . ' ' . $msg['surname']) ?>', '<?= addslashes($msg['email']) ?>', '<?= addslashes($msg['subject']) ?>', '<?= addslashes(str_replace(array("\r", "\n"), '', $msg['message'])) ?>', '<?= $msg['id'] ?>')">
                                        <div class="flex justify-between items-start mb-1">
                                            <span class="text-xs font-bold"><?= htmlspecialchars($msg['name']) ?></span>
                                            <span class="text-[9px] opacity-50"><?= date('d.m H:i', strtotime($msg['created_at'])) ?></span>
                                        </div>
                                        <div class="text-xs opacity-70 truncate font-bold mb-0.5"><?= htmlspecialchars($msg['subject']) ?></div>
                                        <div class="text-[10px] opacity-50 truncate"><?= htmlspecialchars($msg['message']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ŞİFRE SIFIRLAMA TALEPLERİ -->
                    <?php if(count($resetRequests) > 0): ?>
                        <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-3xl p-6 shadow-lg relative overflow-hidden animate-bounce-in">
                            <div class="absolute top-0 left-0 w-1 h-full bg-yellow-500"></div>
                            <h2 class="text-lg font-bold mb-4 flex items-center gap-2 text-yellow-500">
                                <i data-lucide="key-round"></i> Şifre Talepleri (<?= count($resetRequests) ?>)
                            </h2>
                            <div class="space-y-3">
                                <?php foreach($resetRequests as $req): 
                                    $jsUsername = addslashes($req['username']);
                                    $jsFullname = addslashes($req['full_name']);
                                    $jsPhone = addslashes($req['phone']);
                                    $jsEmail = addslashes($req['email']);
                                    $jsRole = $req['role'];
                                ?>
                                    <div class="bg-black/20 p-3 rounded-xl flex items-center justify-between">
                                        <div>
                                            <div class="text-sm font-bold"><?= htmlspecialchars($req['username']) ?></div>
                                            <div class="text-[10px] opacity-60"><?= htmlspecialchars($req['email']) ?></div>
                                        </div>
                                        <button onclick="openUserEditModal('<?= $req['id'] ?>', '<?= $jsUsername ?>', '<?= $jsFullname ?>', '<?= $jsPhone ?>', '<?= $jsEmail ?>', '<?= $jsRole ?>')" 
                                            class="text-xs bg-blue-600 hover:bg-blue-500 text-white px-3 py-1.5 rounded-lg font-bold shadow transition flex items-center gap-2">
                                            <i data-lucide="edit" class="w-3 h-3"></i> DÜZENLE
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Ayarlar -->
                    <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-6 shadow-lg relative overflow-hidden">
                        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r <?= $tema['gradient'] ?>"></div>
                        <h2 class="text-lg font-bold mb-4 flex items-center gap-2"><i data-lucide="palette"></i> Site Ayarları</h2>
                        <form action="admin_islem.php" method="POST" class="space-y-4">
                            <input type="hidden" name="islem" value="ayar_guncelle">
                            <div><label class="text-xs font-bold opacity-50 uppercase">Banner Yazısı</label><input type="text" name="banner_text" value="<?= htmlspecialchars($settings['banner_text'] ?? '') ?>" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm focus:ring-2 outline-none"></div>
                            <div>
                                <label class="text-xs font-bold opacity-50 uppercase">Tema Seç</label>
                                <div class="grid grid-cols-2 gap-2 mt-2"><?php foreach($THEMES as $key => $t): ?><label class="cursor-pointer relative"><input type="radio" name="theme_id" value="<?= $key ?>" <?= $currentThemeId == $key ? 'checked' : '' ?> class="peer sr-only"><div class="p-3 rounded-xl border border-white/10 bg-black/40 peer-checked:border-white peer-checked:bg-white/10 hover:bg-white/5 transition text-center"><div class="text-xs font-bold mb-1"><?= $t['name'] ?></div><div class="h-1 w-full rounded-full bg-gradient-to-r <?= $t['gradient'] ?>"></div></div></label><?php endforeach; ?></div>
                            </div>
                            <button type="submit" class="w-full bg-white/10 hover:bg-white/20 font-bold py-3 rounded-xl transition text-sm border border-white/10">GÜNCELLE</button>
                        </form>
                    </div>

                    <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-6">
                        <h2 class="text-lg font-bold mb-4 flex items-center gap-2"><i data-lucide="user-plus"></i> Personel Ekle</h2>
                        <form action="admin_islem.php" method="POST" class="space-y-3">
                            <input type="hidden" name="islem" value="kullanici_ekle">
                            <input type="text" name="full_name" placeholder="Ad Soyad" required class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2"><input type="text" name="username" placeholder="Kullanıcı Adı" required class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm"><input type="text" name="password" placeholder="Şifre" required class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm"></div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2"><input type="text" name="phone" placeholder="Telefon" class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm"><select name="role" class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm [&>option]:text-black"><option value="seller">Satıcı</option><option value="admin">Admin</option></select></div>
                            <input type="email" name="email" placeholder="E-posta" class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm">
                            <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3 rounded-xl transition text-sm shadow-lg">KAYDET</button>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-6">
                    <h2 class="text-lg font-bold mb-4 opacity-70 flex items-center gap-2"><i data-lucide="users"></i> Personel / Müşteri Listesi</h2>
                    <div class="space-y-3">
                        <?php foreach($users as $u): ?>
                            <div class="flex flex-col md:flex-row items-start md:items-center justify-between p-3 rounded-xl bg-black/20 border border-white/5 gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center font-bold text-xs"><?= strtoupper(substr($u['username'], 0, 1)) ?></div>
                                    <div><div class="text-sm font-bold"><?= htmlspecialchars($u['full_name'] ?: $u['username']) ?></div><div class="text-[10px] opacity-50 uppercase"><?= $u['role'] ?></div></div>
                                </div>
                                <?php if($userRole === 'admin' && $u['id'] != $userId && $u['id'] != 1): ?>
                                    <div class="flex gap-1 w-full md:w-auto justify-end">
                                        <button onclick="openUserEditModal('<?= $u['id'] ?>', '<?= addslashes($u['username']) ?>', '<?= addslashes($u['full_name']) ?>', '<?= addslashes($u['phone']) ?>', '<?= addslashes($u['email']) ?>', '<?= $u['role'] ?>')" 
                                            class="flex-1 md:flex-none justify-center text-[10px] px-2 py-1 rounded border border-yellow-500 text-yellow-400 hover:bg-yellow-500 hover:text-white transition flex items-center gap-1">
                                            <i data-lucide="edit-2" class="w-3 h-3"></i>
                                        </button>
                                        <form action="admin_islem.php" method="POST" class="flex-1 md:flex-none"><input type="hidden" name="islem" value="kullanici_rol_degistir"><input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="hidden" name="new_role" value="<?= $u['role'] == 'admin' ? 'seller' : 'admin' ?>"><button type="submit" class="w-full md:w-auto text-[10px] px-2 py-1 rounded border border-blue-500 text-blue-400 hover:bg-blue-500 hover:text-white transition" title="Rolü Değiştir"><?= $u['role'] == 'admin' ? 'S' : 'A' ?></button></form>
                                        <form action="admin_islem.php" method="POST" class="flex-1 md:flex-none"><input type="hidden" name="islem" value="kullanici_durum"><input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="hidden" name="status" value="<?= $u['status'] == 'active' ? 'passive' : 'active' ?>"><button class="w-full md:w-auto text-[10px] px-2 py-1 rounded border <?= $u['status']=='active' ? 'border-green-500 text-green-400' : 'border-red-500 text-red-400' ?>"><?= $u['status'] == 'active' ? 'AKTİF' : 'PASİF' ?></button></form>
                                    </div>
                                <?php endif; ?>
                                <?php if($u['id'] == 1): ?><span class="text-[9px] bg-yellow-500/20 text-yellow-500 px-2 py-1 rounded border border-yellow-500/30">SUPER ADMIN</span><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- GİZLİ ÜRÜN DÜZENLEME MODALI -->
    <div id="edit_modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-8 shadow-2xl w-full max-w-4xl relative overflow-y-auto max-h-[90vh]">
            <button onclick="closeEditModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            <h2 class="text-xl font-bold mb-6 flex items-center gap-2 <?= $tema['accent_text'] ?>">
                <i data-lucide="edit"></i> Ürünü Düzenle
            </h2>
            <form action="admin_islem.php" method="POST" class="space-y-4">
                <input type="hidden" name="islem" value="urun_guncelle">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="image" id="edit_image_input">
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2 space-y-4">
                        <div>
                            <label class="text-xs font-bold opacity-50 uppercase">Ürün Adı</label>
                            <input type="text" name="name" id="edit_name" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                        </div>
                        <div class="flex flex-col md:flex-row gap-2">
                            <div class="flex-1">
                                <label class="text-xs font-bold opacity-50 uppercase">Fiyat (TL)</label>
                                <input type="number" name="price" id="edit_price" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                            </div>
                            <div class="flex-1">
                                <label class="text-xs font-bold opacity-50 uppercase">Stok Adedi</label>
                                <input type="number" name="stock" id="edit_stock" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                            </div>
                        </div>
                        
                        <div>
                            <label class="text-xs font-bold opacity-50 uppercase">Kategori</label>
                            <select name="category" id="edit_category" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition [&>option]:text-black">
                                <?php foreach(array_keys($iconLibrary) as $cat): ?>
                                    <option value="<?= $cat ?>"><?= $cat ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="text-xs font-bold opacity-50 uppercase">Açıklama</label>
                            <textarea name="description" id="edit_description" rows="3" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></textarea>
                        </div>
                        <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3 rounded-xl shadow-lg transition mt-2">GÜNCELLE VE KAYDET</button>
                    </div>
                    <div class="bg-black/20 rounded-xl p-4 border <?= $tema['border'] ?> flex flex-col h-full">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-xs font-bold opacity-50 uppercase">İkon Değiştir</span>
                            <span id="edit_icon_display" class="text-2xl bg-black/20 p-2 rounded-lg border border-white/10"></span>
                        </div>
                        <div class="overflow-y-auto h-40 md:h-64 icon-scroll pr-1 space-y-3">
                            <?php foreach($iconLibrary as $category => $icons): ?>
                                <div>
                                    <div class="text-[10px] font-bold opacity-40 uppercase mb-1"><?= $category ?></div>
                                    <div class="grid grid-cols-4 gap-1">
                                        <?php foreach($icons as $icon): ?>
                                            <button type="button" onclick="selectEditIcon('<?= $icon ?>')" class="text-xl p-1 hover:bg-white/10 rounded transition cursor-pointer"><?= $icon ?></button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- KULLANICI DÜZENLEME MODALI -->
    <div id="user_edit_modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-8 shadow-2xl w-full max-w-md relative">
            <button onclick="closeUserEditModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            <h2 class="text-xl font-bold mb-6 flex items-center gap-2 <?= $tema['accent_text'] ?>">
                <i data-lucide="user-cog"></i> Personel Düzenle
            </h2>
            <form action="admin_islem.php" method="POST" class="space-y-4">
                <input type="hidden" name="islem" value="kullanici_guncelle">
                <input type="hidden" name="id" id="user_edit_id">
                <div>
                    <label class="text-xs font-bold opacity-50 uppercase">Ad Soyad</label>
                    <input type="text" name="full_name" id="user_edit_fullname" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                </div>
                
                <div>
                    <label class="text-xs font-bold opacity-50 uppercase">Rol</label>
                    <select name="role" id="user_edit_role" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition [&>option]:text-black">
                        <option value="customer">Müşteri</option>
                        <option value="seller">Satıcı</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div>
                        <label class="text-xs font-bold opacity-50 uppercase">Kullanıcı Adı</label>
                        <input type="text" name="username" id="user_edit_username" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                    </div>
                    <div>
                        <label class="text-xs font-bold opacity-50 uppercase text-red-400">Yeni Şifre</label>
                        <input type="text" name="password" id="user_edit_password" placeholder="Boş bırakırsan değişmez" class="w-full p-3 mt-1 rounded-xl bg-black/20 border border-red-500/30 focus:ring-2 focus:ring-red-500 outline-none transition">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div>
                        <label class="text-xs font-bold opacity-50 uppercase">Telefon</label>
                        <input type="text" name="phone" id="user_edit_phone" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                    </div>
                    <div>
                        <label class="text-xs font-bold opacity-50 uppercase">E-posta</label>
                        <input type="email" name="email" id="user_edit_email" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                    </div>
                </div>
                <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3 rounded-xl shadow-lg transition mt-2">PERSONEL BİLGİLERİNİ GÜNCELLE</button>
            </form>
        </div>
    </div>
    
    <!-- Footer (EKLENDİ) -->
    <footer class="border-t <?= $tema['border'] ?> <?= $tema['card_bg'] ?> mt-12">
        <div class="container mx-auto px-4 py-8 md:py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8 text-center md:text-left">
                <div class="space-y-4">
                    <div class="flex items-center justify-center md:justify-start gap-2">
                        <div class="<?= $tema['primary'] ?> p-1.5 rounded-lg text-white">
                            <i data-lucide="shopping-bag" class="w-5 h-5"></i>
                        </div>
                        <span class="text-xl font-black uppercase <?= $tema['accent_text'] ?>">Neon<span class="<?= $tema['text'] ?>">Pazar</span></span>
                    </div>
                    <p class="text-xs opacity-60 leading-relaxed">Yönetim Paneli</p>
                </div>
                
                <div>
                    <h4 class="font-bold mb-4 <?= $tema['accent_text'] ?>">Sosyal Medya</h4>
                    <div class="flex justify-center md:justify-start gap-4">
                        <a href="https://www.instagram.com/neopazar.shop/" class="opacity-60 hover:opacity-100 transition"><i data-lucide="instagram"></i></a>
                        <a href="https://x.com/Nepazar" class="opacity-60 hover:opacity-100 transition"><i data-lucide="twitter"></i></a>
                        <a href="https://github.com/cankyq61-droid" class="opacity-60 hover:opacity-100 transition"><i data-lucide="github"></i></a>
                    </div>
                </div>

                <div>
                    <h4 class="font-bold mb-4 <?= $tema['accent_text'] ?>">Hızlı Linkler</h4>
                    <ul class="space-y-2 text-xs opacity-60">
                        <li><a href="hakkimizda.php" class="hover:opacity-100 hover:underline">Hakkımızda</a></li>
                        <li><a href="gizlilik.php" class="hover:opacity-100 hover:underline">Gizlilik Politikası</a></li>
                        <li><a href="satis-sozlesmesi.php" class="hover:opacity-100 hover:underline">Satış Sözleşmesi</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="font-bold mb-4 <?= $tema['accent_text'] ?>">İletişim</h4>
                    <ul class="space-y-2 text-xs opacity-60">
                        <li class="flex items-center justify-center md:justify-start gap-2"><i data-lucide="mail" class="w-4 h-4"></i> admin@neonpazar.com</li>
                    </ul>
                </div>
            </div>
            <div class="text-center text-[10px] opacity-40 border-t border-white/5 pt-6">
                &copy; <?= date('Y') ?> NeonPazar. Tüm hakları saklıdır.
            </div>
        </div>
    </footer>

    <!-- YUKARI ÇIK BUTONU (EKLENDİ) -->
    <button id="backToTop" onclick="scrollToTop()" class="fixed bottom-6 right-6 p-3 rounded-full shadow-xl z-50 transition-all duration-300 transform hover:scale-110 hidden <?= $tema['primary'] ?> text-white">
        <i data-lucide="arrow-up"></i>
    </button>

    <script>
        lucide.createIcons();

        // YUKARI ÇIK BUTONU MANTIĞI
        const backToTopBtn = document.getElementById('backToTop');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) {
                backToTopBtn.classList.remove('hidden');
                backToTopBtn.classList.add('flex');
            } else {
                backToTopBtn.classList.add('hidden');
                backToTopBtn.classList.remove('flex');
            }
        });

        function scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // DAHA FAZLA GÖSTER MANTIĞI (ADMİN)
        let adminVisibleCount = 8;
        const adminProductRows = document.querySelectorAll('.product-row');
        const loadMoreAdminBtn = document.getElementById('loadMoreAdminBtn');
        const adminVisibleCountDisplay = document.getElementById('admin-visible-count');

        function initAdminGrid() {
            adminProductRows.forEach((item, index) => {
                if (index < adminVisibleCount) {
                    item.style.display = 'table-row';
                } else {
                    item.style.display = 'none';
                }
            });
            updateAdminUI();
        }

        function loadMoreAdminProducts() {
            const nextCount = adminVisibleCount + 8;
            adminProductRows.forEach((item, index) => {
                if (index < nextCount) {
                    item.style.display = 'table-row';
                }
            });
            adminVisibleCount = nextCount;
            updateAdminUI();
        }

        function updateAdminUI() {
            const currentVisible = Math.min(adminVisibleCount, adminProductRows.length);
            if(adminVisibleCountDisplay) adminVisibleCountDisplay.innerText = currentVisible;

            if (adminVisibleCount >= adminProductRows.length) {
                loadMoreAdminBtn.classList.add('hidden');
            } else {
                loadMoreAdminBtn.classList.remove('hidden');
            }
        }

        if(adminProductRows.length > 0) {
            initAdminGrid();
        }
    </script>
</body>
</html>