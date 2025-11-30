<?php
$host = "localhost";
$kullanici = "root";
$sifre = "";
$veritabani = "eticaret_db";

try {
    $db = new PDO("mysql:host=$host;dbname=$veritabani;charset=utf8mb4", $kullanici, $sifre);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Bağlantı Hatası: " . $e->getMessage());
}

session_start();

// --- TEMA MOTORU (SON EKLENEN: KAHVE TUTKUSU) ---
$THEMES = [
    // --- KOYU TEMALAR ---
    'cyberpunk' => [
        'name' => 'Cyberpunk Neon',
        'bg' => 'bg-gray-900',
        'card_bg' => 'bg-gray-800',
        'text' => 'text-gray-100',
        'primary' => 'bg-purple-600 hover:bg-purple-500',
        'accent_text' => 'text-purple-400',
        'border' => 'border-purple-500/30',
        'gradient' => 'from-indigo-900 via-purple-900 to-black',
        'glass' => 'bg-gray-900/90'
    ],
    'forest' => [
        'name' => 'Gece Ormanı',
        'bg' => 'bg-zinc-950',
        'card_bg' => 'bg-zinc-900',
        'text' => 'text-emerald-50',
        'primary' => 'bg-emerald-600 hover:bg-emerald-500',
        'accent_text' => 'text-emerald-400',
        'border' => 'border-emerald-500/30',
        'gradient' => 'from-green-900 via-zinc-900 to-black',
        'glass' => 'bg-zinc-950/90'
    ],
    'sunset' => [
        'name' => 'Kızıl Gün Batımı',
        'bg' => 'bg-red-950',
        'card_bg' => 'bg-red-900/40',
        'text' => 'text-orange-50',
        'primary' => 'bg-orange-600 hover:bg-orange-500',
        'accent_text' => 'text-orange-400',
        'border' => 'border-orange-500/30',
        'gradient' => 'from-red-900 via-orange-900 to-black',
        'glass' => 'bg-red-950/90'
    ],
    'ocean' => [
        'name' => 'Derin Okyanus',
        'bg' => 'bg-slate-900',
        'card_bg' => 'bg-slate-800',
        'text' => 'text-blue-50',
        'primary' => 'bg-blue-600 hover:bg-blue-500',
        'accent_text' => 'text-cyan-400',
        'border' => 'border-blue-500/30',
        'gradient' => 'from-blue-900 via-slate-900 to-black',
        'glass' => 'bg-slate-900/90'
    ],
    'royal' => [
        'name' => 'Kraliyet Altını',
        'bg' => 'bg-neutral-950',
        'card_bg' => 'bg-neutral-900/90',
        'text' => 'text-amber-50',
        'primary' => 'bg-amber-600 hover:bg-amber-700',
        'accent_text' => 'text-amber-400',
        'border' => 'border-amber-500/40',
        'gradient' => 'from-amber-700 via-yellow-600 to-orange-800',
        'glass' => 'bg-neutral-950/90'
    ],
    'midnight' => [
        'name' => 'Gece Yarısı',
        'bg' => 'bg-slate-950', 
        'card_bg' => 'bg-slate-900/90', 
        'text' => 'text-indigo-100', 
        'primary' => 'bg-indigo-600 hover:bg-indigo-500',
        'accent_text' => 'text-indigo-400',
        'border' => 'border-indigo-500/20',
        'gradient' => 'from-slate-900 via-indigo-950 to-black',
        'glass' => 'bg-slate-950/90'
    ],

    // --- AÇIK TEMALAR ---
    'candy' => [
        'name' => 'Şeker Pembesi',
        'bg' => 'bg-pink-200',
        'card_bg' => 'bg-white/90',
        'text' => 'text-pink-950',
        'primary' => 'bg-pink-600 hover:bg-pink-700',
        'accent_text' => 'text-pink-700',
        'border' => 'border-pink-400',
        'gradient' => 'from-pink-500 via-rose-500 to-fuchsia-600',
        'glass' => 'bg-pink-200/90'
    ],
    'glacier' => [
        'name' => 'Buzul Ferahlığı',
        'bg' => 'bg-sky-200',
        'card_bg' => 'bg-white/90',
        'text' => 'text-slate-900',
        'primary' => 'bg-sky-600 hover:bg-sky-700',
        'accent_text' => 'text-sky-700',
        'border' => 'border-sky-400',
        'gradient' => 'from-sky-500 via-cyan-500 to-blue-600',
        'glass' => 'bg-sky-200/90'
    ],
    'lavender' => [
        'name' => 'Lavanta Rüyası',
        'bg' => 'bg-violet-200',
        'card_bg' => 'bg-white/90', 
        'text' => 'text-violet-950', 
        'primary' => 'bg-violet-600 hover:bg-violet-700',
        'accent_text' => 'text-violet-700',
        'border' => 'border-violet-400',
        'gradient' => 'from-violet-500 via-purple-500 to-fuchsia-500',
        'glass' => 'bg-violet-200/90'
    ],
    'autumn' => [
        'name' => 'Sonbahar',
        'bg' => 'bg-orange-200',
        'card_bg' => 'bg-white/90', 
        'text' => 'text-orange-950', 
        'primary' => 'bg-orange-600 hover:bg-orange-700',
        'accent_text' => 'text-orange-800',
        'border' => 'border-orange-400',
        'gradient' => 'from-orange-500 via-amber-600 to-yellow-600',
        'glass' => 'bg-orange-200/90'
    ],
    'mint' => [
        'name' => 'Mint Ferahlığı',
        'bg' => 'bg-emerald-200',
        'card_bg' => 'bg-white/90', 
        'text' => 'text-emerald-950', 
        'primary' => 'bg-emerald-600 hover:bg-emerald-700',
        'accent_text' => 'text-emerald-800',
        'border' => 'border-emerald-400',
        'gradient' => 'from-emerald-500 via-teal-500 to-green-600',
        'glass' => 'bg-emerald-200/90'
    ],
    'coffee' => [
        'name' => 'Kahve Tutkusu',
        'bg' => 'bg-stone-300', 
        'card_bg' => 'bg-stone-100/90', 
        'text' => 'text-stone-900', 
        'primary' => 'bg-stone-700 hover:bg-stone-800', 
        'accent_text' => 'text-stone-800', 
        'border' => 'border-stone-500', 
        'gradient' => 'from-stone-600 via-stone-700 to-stone-900',
        'glass' => 'bg-stone-300/90'
    ]
];

function getActiveTheme($db, $themes) {
    try {
        $stmt = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_id'");
        $themeId = $stmt->fetchColumn();
    } catch (Exception $e) {
        $themeId = 'cyberpunk';
    }
    return $themes[$themeId] ?? $themes['cyberpunk'];
}
?>