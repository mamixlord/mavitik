<?php
declare(strict_types=1);

const NVIDIA_API_URL = 'https://integrate.api.nvidia.com/v1/chat/completions';
const DEFAULT_MODEL = 'meta/llama-3.3-70b-instruct';
const ALLOWED_MODELS = [
    'meta/llama-3.3-70b-instruct',
    'nvidia/llama-3.1-nemotron-70b-instruct',
    'mistralai/mistral-nemo-12b-instruct',
    'qwen/qwen2.5-coder-32b-instruct',
];
const ALLOWED_LANGUAGES = ['PHP', 'HTML', 'CSS', 'JavaScript', 'TypeScript', 'Python', 'SQL', 'Genel'];
const MAX_PROMPT_LENGTH = 12000;
const MAX_HISTORY_MESSAGES = 20;

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('nvidia_coder_session');
    session_start();

    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    $_SESSION['history'] ??= [];
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

