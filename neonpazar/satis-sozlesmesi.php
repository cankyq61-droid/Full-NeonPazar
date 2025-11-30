<?php
include 'baglanti.php';

// Temayı Çek
$tema = getActiveTheme($db, $THEMES);
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesafeli Satış Sözleşmesi - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        /* Metin Okunabilirliği İçin */
        .prose h3 { font-weight: 800; margin-top: 1.5rem; margin-bottom: 0.5rem; font-size: 1.1rem; }
        .prose p { margin-bottom: 1rem; line-height: 1.7; opacity: 0.8; }
        .prose ul { list-style-type: disc; padding-left: 1.5rem; margin-bottom: 1rem; opacity: 0.8; }
        .prose li { margin-bottom: 0.5rem; }
        .prose strong { opacity: 1; font-weight: 700; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col transition-colors duration-500">

    <!-- Navbar -->
    <nav class="sticky top-0 z-50 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> backdrop-blur-md">
        <div class="container mx-auto px-4 h-16 md:h-20 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-2 md:gap-3 group">
                <div class="<?= $tema['primary'] ?> p-1.5 md:p-2 rounded-xl text-white shadow-lg group-hover:rotate-12 transition">
                    <i data-lucide="shopping-bag" class="w-5 h-5 md:w-6 md:h-6"></i>
                </div>
                <span class="text-lg md:text-2xl font-black tracking-widest uppercase <?= $tema['accent_text'] ?>">
                    Neon<span class="<?= $tema['text'] ?>">Pazar</span>
                </span>
            </a>
            <div class="flex items-center gap-4">
                <a href="index.php" class="text-sm font-bold opacity-70 hover:opacity-100 transition flex items-center gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> NeonPazara Dön
                </a>
            </div>
        </div>
    </nav>

    <!-- İçerik -->
    <div class="container mx-auto px-4 py-12 flex-grow">
        <div class="max-w-4xl mx-auto <?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-8 md:p-12 shadow-2xl">
            
            <h1 class="text-3xl md:text-4xl font-black mb-2 <?= $tema['accent_text'] ?>">Mesafeli Satış Sözleşmesi</h1>
            <div class="text-xs font-mono opacity-50 mb-8 border-b <?= $tema['border'] ?> pb-4">
                YÜRÜRLÜK TARİHİ: <?= date('d/m/Y') ?>
            </div>

            <div class="prose max-w-none text-sm md:text-base">
                <p>İşbu sözleşme, <strong>NeonPazar Platformu</strong> üzerinden alışveriş yapan ALICI ile SATICI arasındaki hak ve yükümlülükleri düzenler.</p>

                <h3>1. TARAFLAR</h3>
                <p><strong>1.1. SATICI:</strong> NeonPazar Platformu üzerinde ürünlerini listeleyen ve satışa sunan kişi veya kurumdur (Bundan böyle "SATICI" olarak anılacaktır).</p>
                <p><strong>1.2. ALICI:</strong> www.neonpazar.com internet sitesine üye olan ve/veya ürün satın alan gerçek veya tüzel kişidir (Bundan böyle "ALICI" olarak anılacaktır).</p>

                <h3>2. KONU</h3>
                <p>İşbu Sözleşme'nin konusu, ALICI'nın SATICI'ya ait internet sitesi üzerinden elektronik ortamda siparişini verdiği aşağıda nitelikleri ve satış fiyatı belirtilen ürünün satışı ve teslimi ile ilgili olarak 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği hükümleri gereğince tarafların hak ve yükümlülüklerinin saptanmasıdır.</p>

                <h3>3. GENEL HÜKÜMLER</h3>
                <p>3.1. ALICI, NeonPazar internet sitesinde sözleşme konusu ürünün temel nitelikleri, satış fiyatı ve ödeme şekli ile teslimata ilişkin ön bilgileri okuyup bilgi sahibi olduğunu ve elektronik ortamda gerekli teyidi verdiğini beyan eder.</p>
                <p>3.2. NeonPazar, platform sağlayıcı konumundadır. Ürünlerin kalitesi, teslimatı ve garantisinden doğrudan ilgili SATICI sorumludur. Ancak NeonPazar, müşteri memnuniyeti kapsamında süreçlere arabuluculuk yapabilir.</p>
                <p>3.3. Sözleşme konusu ürün, yasal 30 günlük süreyi aşmamak koşulu ile her bir ürün için ALICI'nın yerleşim yerinin uzaklığına bağlı olarak internet sitesinde ön bilgiler içinde açıklanan süre içinde ALICI veya gösterdiği adresteki kişi/kuruluşa teslim edilir.</p>
                <p>3.4. 18 yaşından küçük kişiler NeonPazar'dan alışveriş yapamaz.</p>

                <h3>4. CAYMA HAKKI</h3>
                <p>ALICI; mal satışına ilişkin mesafeli sözleşmelerde, ürünün kendisine veya gösterdiği adresteki kişi/kuruluşa teslim tarihinden itibaren <strong>14 (on dört) gün</strong> içerisinde hiçbir hukuki ve cezai sorumluluk üstlenmeksizin ve hiçbir gerekçe göstermeksizin malı reddederek sözleşmeden cayma hakkına sahiptir.</p>
                <p>Cayma hakkının kullanılması için bu süre içinde SATICI'ya veya NeonPazar müşteri hizmetlerine bildirimde bulunulması şarttır.</p>

                <h3>5. CAYMA HAKKI KULLANILAMAYACAK ÜRÜNLER</h3>
                <ul>
                    <li>ALICI'nın istekleri veya açıkça kişisel ihtiyaçları doğrultusunda hazırlanan ürünler.</li>
                    <li>Niteliği itibarıyla geri gönderilmeye elverişli olmayan, iç giyim alt parçaları, mayo ve bikini altları, makyaj malzemeleri, tek kullanımlık ürünler.</li>
                    <li>Tesliminden sonra ambalajı açılmış olan; ses veya görüntü kayıtları, yazılım programları.</li>
                </ul>

                <h3>6. UYUŞMAZLIKLARIN ÇÖZÜMÜ</h3>
                <p>İşbu sözleşmenin uygulanmasında, Gümrük ve Ticaret Bakanlığınca ilan edilen değere kadar Tüketici Hakem Heyetleri ile ALICI'nın veya SATICI'nın yerleşim yerindeki Tüketici Mahkemeleri yetkilidir.</p>

                <h3>7. YÜRÜRLÜK</h3>
                <p>ALICI, Site üzerinden verdiği siparişe ait ödemeyi gerçekleştirdiğinde işbu sözleşmenin tüm şartlarını kabul etmiş sayılır.</p>
            </div>

            <div class="mt-8 pt-6 border-t <?= $tema['border'] ?> text-center">
                <a href="index.php" class="inline-flex items-center gap-2 <?= $tema['primary'] ?> text-white px-6 py-3 rounded-xl font-bold shadow-lg transition hover:scale-105">
                    <i data-lucide="check-circle"></i> Okudum, Onaylıyorum
                </a>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <footer class="border-t <?= $tema['border'] ?> <?= $tema['card_bg'] ?> mt-auto">
        <div class="container mx-auto px-4 py-8 text-center">
            <div class="text-[10px] opacity-40">
                &copy; <?= date('Y') ?> NeonPazar. Tüm hakları saklıdır.
            </div>
        </div>
    </footer>

    <script>lucide.createIcons();</script>
</body>
</html>