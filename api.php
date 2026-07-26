<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Yalnızca POST isteği desteklenir.'], 405);
}

$input = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($input)) {
    json_response(['ok' => false, 'error' => 'Geçersiz istek verisi.'], 400);
}

$csrf = (string) ($input['csrf_token'] ?? '');
if (!hash_equals((string) $_SESSION['csrf_token'], $csrf)) {
    json_response(['ok' => false, 'error' => 'Oturum doğrulanamadı. Sayfayı yenileyin.'], 403);
}

$action = (string) ($input['action'] ?? '');

if ($action === 'save_key') {
    $key = trim((string) ($input['api_key'] ?? ''));
    if ($key === '' || strlen($key) > 500) {
        json_response(['ok' => false, 'error' => 'Geçerli bir NVIDIA API anahtarı girin.'], 422);
    }
    session_regenerate_id(true);
    $_SESSION['nvidia_api_key'] = $key;
    json_response(['ok' => true, 'message' => 'API anahtarı yalnızca bu oturum için kaydedildi.']);
}

if ($action === 'clear_history') {
    $_SESSION['history'] = [];
    json_response(['ok' => true]);
}

if ($action !== 'chat') {
    json_response(['ok' => false, 'error' => 'Bilinmeyen işlem.'], 400);
}

if (empty($_SESSION['nvidia_api_key'])) {
    json_response(['ok' => false, 'error' => 'Önce NVIDIA API anahtarınızı kaydedin.'], 401);
}

$prompt = trim((string) ($input['prompt'] ?? ''));
$language = (string) ($input['language'] ?? 'PHP');
$model = (string) ($input['model'] ?? DEFAULT_MODEL);
if ($prompt === '' || mb_strlen($prompt) > MAX_PROMPT_LENGTH) {
    json_response(['ok' => false, 'error' => 'Görev 1–' . MAX_PROMPT_LENGTH . ' karakter arasında olmalıdır.'], 422);
}
if (!in_array($language, ALLOWED_LANGUAGES, true) || !in_array($model, ALLOWED_MODELS, true)) {
    json_response(['ok' => false, 'error' => 'Geçersiz dil veya model seçimi.'], 422);
}

$systemPrompt = "Sen kıdemli ve güvenlik odaklı bir yazılım geliştiricisin. Kullanıcının görevini {$language} dilinde çöz. "
    . 'Doğrudan uygulanabilir, eksiksiz kod ver. Açıklamaları kısa tut; kodu Markdown kod bloklarında ve uygun dil etiketiyle sun.';
$messages = [['role' => 'system', 'content' => $systemPrompt]];
foreach (array_slice($_SESSION['history'], -MAX_HISTORY_MESSAGES) as $message) {
    $messages[] = ['role' => $message['role'], 'content' => $message['content']];
}
$messages[] = ['role' => 'user', 'content' => $prompt];

$payload = json_encode([
    'model' => $model,
    'messages' => $messages,
    'temperature' => 0.2,
    'top_p' => 0.9,
    'max_tokens' => 4096,
    'stream' => false,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$curl = curl_init(NVIDIA_API_URL);
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT => 120,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $_SESSION['nvidia_api_key'],
        'Content-Type: application/json',
        'Accept: application/json',
    ],
    CURLOPT_POSTFIELDS => $payload,
]);
$response = curl_exec($curl);
$curlError = curl_error($curl);
$status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

if ($response === false) {
    json_response(['ok' => false, 'error' => 'NVIDIA API bağlantısı kurulamadı: ' . $curlError], 502);
}

$decoded = json_decode($response, true);
if ($status < 200 || $status >= 300) {
    $apiMessage = $decoded['error']['message'] ?? $decoded['detail'] ?? 'NVIDIA API isteği başarısız oldu.';
    $friendly = $status === 401 ? 'API anahtarı geçersiz veya yetkisiz.' : (string) $apiMessage;
    json_response(['ok' => false, 'error' => $friendly], $status >= 400 && $status < 600 ? $status : 502);
}

$answer = trim((string) ($decoded['choices'][0]['message']['content'] ?? ''));
if ($answer === '') {
    json_response(['ok' => false, 'error' => 'Model boş bir cevap döndürdü. Lütfen yeniden deneyin.'], 502);
}

$_SESSION['history'][] = ['role' => 'user', 'content' => $prompt];
$_SESSION['history'][] = ['role' => 'assistant', 'content' => $answer];
$_SESSION['history'] = array_slice($_SESSION['history'], -(MAX_HISTORY_MESSAGES * 2));

json_response(['ok' => true, 'answer' => $answer]);
