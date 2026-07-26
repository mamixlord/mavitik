<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
start_secure_session();

header("Content-Security-Policy: default-src 'self'; connect-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

$history = array_map(static fn(array $item): array => [
    'role' => $item['role'] ?? 'assistant',
    'content' => $item['content'] ?? '',
], $_SESSION['history']);
$bootstrap = [
    'csrfToken' => $_SESSION['csrf_token'],
    'hasApiKey' => !empty($_SESSION['nvidia_api_key']),
    'history' => $history,
];
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="NVIDIA API destekli, tarayıcı tabanlı AI kodlama aracı">
    <title>NVIDIA AI Kodlama Aracı</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand"><span class="brand-mark">N</span><div><strong>Neural Coder</strong><small>NVIDIA API destekli</small></div></div>
        <button class="button primary full" id="newChatButton" type="button">＋ Yeni sohbet</button>

        <section class="settings-card">
            <label for="apiKey">NVIDIA API anahtarı</label>
            <div class="key-row">
                <input id="apiKey" type="password" autocomplete="off" placeholder="nvapi-…" spellcheck="false">
                <button class="icon-button" id="toggleKeyButton" type="button" aria-label="Anahtarı göster">◉</button>
            </div>
            <button class="button secondary full" id="saveKeyButton" type="button">Anahtarı session'a kaydet</button>
            <p class="hint" id="keyStatus"><?= !empty($_SESSION['nvidia_api_key']) ? 'Anahtar bu oturumda hazır.' : 'Anahtar yalnızca PHP session içinde tutulur.' ?></p>
        </section>

        <section class="settings-card compact">
            <label for="modelSelect">Model</label>
            <select id="modelSelect">
                <?php foreach (ALLOWED_MODELS as $model): ?>
                    <option value="<?= htmlspecialchars($model, ENT_QUOTES, 'UTF-8') ?>" <?= $model === DEFAULT_MODEL ? 'selected' : '' ?>><?= htmlspecialchars($model, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
            <label for="languageSelect">Hedef dil</label>
            <select id="languageSelect">
                <?php foreach (ALLOWED_LANGUAGES as $language): ?>
                    <option value="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </section>

        <div class="sidebar-actions">
            <button class="text-button danger" id="clearButton" type="button">Geçmişi temizle</button>
            <button class="text-button" id="themeButton" type="button">☾ Koyu tema</button>
        </div>
    </aside>

    <main class="main-panel">
        <header class="mobile-header"><button class="icon-button" id="menuButton" type="button" aria-label="Menüyü aç">☰</button><strong>Neural Coder</strong><span></span></header>
        <div class="messages" id="messages" aria-live="polite">
            <section class="welcome" id="welcome">
                <div class="welcome-icon">&lt;/&gt;</div>
                <h1>Bugün ne geliştirelim?</h1>
                <p>Görevini ayrıntılı yaz; seçtiğin dilde çalıştırılabilir kod üretelim.</p>
                <div class="suggestions">
                    <button type="button" data-prompt="Güvenli bir PHP iletişim formu oluştur.">PHP iletişim formu</button>
                    <button type="button" data-prompt="Mobil uyumlu bir ürün kartı tasarla.">Ürün kartı tasarla</button>
                    <button type="button" data-prompt="JavaScript ile yapılacaklar listesi oluştur.">Yapılacaklar listesi</button>
                </div>
            </section>
        </div>

        <div class="composer-wrap">
            <form class="composer" id="promptForm">
                <textarea id="promptInput" rows="1" maxlength="<?= MAX_PROMPT_LENGTH ?>" placeholder="Bir yazılım görevi yazın…" required></textarea>
                <button class="send-button" id="sendButton" type="submit" aria-label="Gönder">➜</button>
            </form>
            <p class="composer-note">AI çıktısını kullanmadan önce güvenlik ve doğruluk açısından kontrol edin.</p>
        </div>
    </main>
</div>
<div class="toast" id="toast" role="status"></div>
<script id="app-data" type="application/json"><?= json_encode($bootstrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="assets/js/app.js" defer></script>
</body>
</html>
