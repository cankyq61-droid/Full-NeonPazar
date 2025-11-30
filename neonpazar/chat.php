<?php
include 'baglanti.php';

if (!isset($_SESSION['user_id'])) { header("Location: giris.php"); exit; }

$currentUser = $_SESSION;
$tema = getActiveTheme($db, $THEMES);

// URL'den gelen veriler
$startUserId = $_GET['user_id'] ?? null;
$startProductId = $_GET['product_id'] ?? null;

// Konuşulan kişinin bilgilerini çek
$activeChatUser = null;
if ($startUserId) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$startUserId]);
    $activeChatUser = $stmt->fetch(PDO::FETCH_ASSOC);
}

// YENİ: Rolü Türkçe ve doğru göstermek için yardımcı fonksiyon (PHP Tarafı)
function getRoleLabel($role) {
    if ($role === 'admin') return 'Yönetici';
    if ($role === 'seller') return 'Satıcı';
    if ($role === 'customer') return 'Müşteri';
    return 'Kullanıcı';
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Mesajlar - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* Sohbet arka plan deseni */
        .chat-bg { 
            background-color: rgba(0,0,0,0.02);
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 20px 20px;
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> h-screen flex flex-col overflow-hidden transition-colors duration-500">

    <!-- NAVBAR -->
    <nav class="h-16 flex-shrink-0 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> flex items-center justify-between px-4 z-20">
        <a href="index.php" class="flex items-center gap-2 opacity-70 hover:opacity-100 transition">
            <i data-lucide="arrow-left"></i> <span class="hidden md:inline">NeonPazara Dön</span>
        </a>
        <div class="font-bold text-lg flex items-center gap-2">
            <i data-lucide="message-circle"></i> Mesajlaşma
        </div>
        <div class="w-20 text-right text-xs opacity-50 hidden md:block">
            <?= htmlspecialchars($currentUser['username']) ?>
        </div>
    </nav>

    <div class="flex flex-grow h-full overflow-hidden">
        
        <!-- SOL MENÜ: KİŞİ LİSTESİ -->
        <div id="contacts-list" class="w-full md:w-1/3 lg:w-1/4 border-r <?= $tema['border'] ?> <?= $tema['card_bg'] ?> flex flex-col <?= $startUserId ? 'hidden md:flex' : 'flex' ?>">
            <div class="p-4 border-b <?= $tema['border'] ?> flex justify-between items-center">
                <h3 class="font-bold opacity-70">Sohbetler</h3>
                <span id="loading-indicator" class="text-xs opacity-0 transition-opacity">Yenileniyor...</span>
            </div>
            <div id="contacts-container" class="flex-grow overflow-y-auto p-2 space-y-2">
                <!-- Kişiler JS ile buraya yüklenecek -->
                <div class="text-center opacity-50 text-sm mt-10 flex flex-col items-center gap-2">
                    <i data-lucide="loader-2" class="animate-spin"></i> Yükleniyor...
                </div>
            </div>
        </div>

        <!-- SAĞ TARAF: MESAJLAŞMA ALANI -->
        <div id="chat-area" class="w-full md:w-2/3 lg:w-3/4 flex flex-col relative <?= !$startUserId ? 'hidden md:flex' : 'flex' ?>">
            
            <?php if ($activeChatUser): ?>
                <!-- Sohbet Header -->
                <div class="h-16 border-b <?= $tema['border'] ?> <?= $tema['card_bg'] ?> flex items-center px-4 justify-between z-10 shadow-sm">
                    <div class="flex items-center gap-3">
                        <a href="chat.php" class="md:hidden text-gray-400 hover:text-white"><i data-lucide="arrow-left"></i></a>
                        <div class="w-10 h-10 rounded-full <?= $tema['primary'] ?> flex items-center justify-center font-bold text-white shadow-md">
                            <?= strtoupper(substr($activeChatUser['username'], 0, 1)) ?>
                        </div>
                        <div>
                            <div class="font-bold leading-none"><?= htmlspecialchars($activeChatUser['full_name'] ?: $activeChatUser['username']) ?></div>
                            
                            <!-- GÜNCELLENDİ: PHP tarafında rolü doğru göster -->
                            <div class="text-xs opacity-50">
                                <?= getRoleLabel($activeChatUser['role']) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mesajlar Kutusu -->
                <div id="messages-box" class="flex-grow overflow-y-auto p-4 space-y-4 chat-bg relative">
                    <!-- Mesajlar JS ile buraya gelecek -->
                </div>

                <!-- Mesaj Yazma Alanı -->
                <div class="p-3 <?= $tema['card_bg'] ?> border-t <?= $tema['border'] ?>">
                    <form id="chat-form" class="flex gap-2 items-end">
                        <input type="hidden" id="receiver_id" value="<?= $activeChatUser['id'] ?>">
                        <input type="hidden" id="product_id" value="<?= $startProductId ?>"> 
                        
                        <div class="flex-grow bg-black/10 border <?= $tema['border'] ?> rounded-2xl flex items-center px-3 py-1 focus-within:ring-2 focus-within:ring-current transition">
                            <input type="text" id="message-input" placeholder="Bir mesaj yazın..." autocomplete="off"
                                class="w-full bg-transparent border-none focus:ring-0 py-3 outline-none max-h-32">
                        </div>
                        
                        <button type="submit" class="p-3.5 rounded-full <?= $tema['primary'] ?> text-white shadow-lg hover:scale-105 transition flex-shrink-0">
                            <i data-lucide="send" class="w-5 h-5"></i>
                        </button>
                    </form>
                </div>

            <?php else: ?>
                <!-- Sohbet Seçilmediyse -->
                <div class="flex-grow flex flex-col items-center justify-center opacity-30 text-center p-10">
                    <div class="bg-white/10 p-6 rounded-full mb-4">
                        <i data-lucide="message-square" class="w-16 h-16"></i>
                    </div>
                    <h2 class="text-2xl font-bold">Bir sohbet seçin</h2>
                    <p class="mt-2 max-w-xs">Sol menüden bir kişi seçin veya vitrindeki ürünlerden bir satıcıyla iletişime geçin.</p>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <script>
        lucide.createIcons();
        const currentUserId = <?= $_SESSION['user_id'] ?>;
        const activeChatId = <?= $startUserId ?? 'null' ?>;
        let initialScrollDone = false;

        // --- 1. KİŞİLERİ YÜKLE (DÜZELTİLDİ: JS ROL KONTROLÜ) ---
        function loadContacts() {
            const indicator = document.getElementById('loading-indicator');
            if(indicator) indicator.classList.remove('opacity-0');

            const formData = new FormData();
            formData.append('action', 'get_contacts');

            fetch('api_chat.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                const container = document.getElementById('contacts-container');
                if (!container) return;

                if(indicator) indicator.classList.add('opacity-0');
                
                if (data.contacts.length > 0) {
                    let html = '';
                    data.contacts.forEach(user => {
                        const isActive = (user.id == activeChatId) ? 'bg-black/10 border-l-4 border-current' : 'hover:bg-black/5 opacity-70 hover:opacity-100';
                        
                        // GÜNCELLENDİ: Rol Etiketi Mantığı
                        let roleLabel = 'Kullanıcı';
                        if (user.role === 'admin') roleLabel = 'Yönetici';
                        else if (user.role === 'seller') roleLabel = 'Satıcı';
                        else if (user.role === 'customer') roleLabel = 'Müşteri';

                        html += `
                            <a href="chat.php?user_id=${user.id}" class="flex items-center gap-3 p-3 rounded-lg transition mb-1 ${isActive}">
                                <div class="w-10 h-10 flex-shrink-0 rounded-full bg-gray-500/30 flex items-center justify-center font-bold text-xs">
                                    ${user.username.charAt(0).toUpperCase()}
                                </div>
                                <div class="overflow-hidden min-w-0">
                                    <div class="font-bold truncate text-sm">${user.full_name || user.username}</div>
                                    <div class="text-[10px] opacity-50 uppercase truncate">${roleLabel}</div>
                                </div>
                            </a>
                        `;
                    });
                    
                    if (container.innerHTML !== html) {
                        container.innerHTML = html;
                    }
                } else {
                    container.innerHTML = '<div class="text-center opacity-40 text-xs mt-10 p-4">Henüz hiç mesajlaşma yok.</div>';
                }
            });
        }

        // --- 2. MESAJLARI YÜKLE ---
        function loadMessages() {
            if (!activeChatId) return;

            const formData = new FormData();
            formData.append('action', 'fetch');
            formData.append('other_user_id', activeChatId);

            fetch('api_chat.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                const box = document.getElementById('messages-box');
                if (!box) return;

                const isAtBottom = box.scrollHeight - box.scrollTop <= box.clientHeight + 100;
                
                let html = '';
                data.messages.forEach(msg => {
                    const align = msg.is_me ? 'justify-end' : 'justify-start';
                    const bubbleColor = msg.is_me ? '<?= $tema['primary'] ?> text-white rounded-br-none' : 'bg-white text-gray-800 rounded-bl-none border border-gray-200';
                    
                    let productCard = '';
                    if (msg.product_id && msg.product_name) {
                        productCard = `
                            <div class="mb-2 p-2 rounded-lg bg-black/10 flex items-center gap-3 cursor-pointer hover:bg-black/20 transition" onclick="window.location.href='index.php?cat=all'">
                                <div class="text-2xl">${msg.product_image}</div>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold truncate opacity-90">İlgilenilen Ürün:</div>
                                    <div class="font-bold truncate text-sm">${msg.product_name}</div>
                                    <div class="text-xs font-mono opacity-80">${msg.product_price}</div>
                                </div>
                            </div>
                        `;
                    }

                    html += `
                        <div class="flex ${align} animate-in fade-in slide-in-from-bottom-2 duration-300">
                            <div class="max-w-[85%] md:max-w-[70%] p-3 rounded-2xl shadow-sm ${bubbleColor} relative text-sm leading-relaxed">
                                ${productCard}
                                <div>${msg.message}</div>
                                <div class="text-[9px] opacity-60 text-right mt-1 font-mono">${msg.time}</div>
                            </div>
                        </div>
                    `;
                });
                
                if (box.innerHTML !== html) { 
                    box.innerHTML = html;
                    if (!initialScrollDone || isAtBottom) {
                        box.scrollTop = box.scrollHeight;
                        initialScrollDone = true;
                    }
                }
            });
        }

        // --- 3. MESAJ GÖNDER ---
        const chatForm = document.getElementById('chat-form');
        if (chatForm) {
            chatForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const input = document.getElementById('message-input');
                const msg = input.value.trim();
                const productIdField = document.getElementById('product_id');
                const productId = productIdField ? productIdField.value : null;

                if (!msg) return;

                input.value = '';

                const formData = new FormData();
                formData.append('action', 'send');
                formData.append('receiver_id', activeChatId);
                formData.append('message', msg);
                if (productId) formData.append('product_id', productId);

                fetch('api_chat.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        if(productIdField) productIdField.value = ''; 
                        loadMessages(); 
                        loadContacts(); 
                    }
                });
            });
        }

        loadContacts(); 
        
        // Liste ve mesajları sürekli yenile
        setInterval(loadContacts, 3000); 

        if (activeChatId) {
            loadMessages(); 
            setInterval(loadMessages, 2000); 
        }

    </script>
</body>
</html>