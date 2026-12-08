<?php
/**
 * Возвращает ключ сессии из аргументов командной строки.
 *
 * Поддерживаются оба варианта:
 *   php main.php SESSION_KEY
 *   php main.php --session=SESSION_KEY
 */
function requested_session_key(): ?string
{
    global $argv;

    foreach (($argv ?? []) as $argument) {
        if (strpos($argument, '--session=') === 0) {
            return substr($argument, strlen('--session='));
        }
    }

    return isset($argv[1]) && strpos($argv[1], '--') !== 0
        ? $argv[1]
        : null;
}

function create_session_directory(?string $requested_key): string
{
    if (!is_dir(SESSION_ROOT) && !mkdir(SESSION_ROOT, 0775, true) && !is_dir(SESSION_ROOT)) {
        throw new RuntimeException('Не удалось создать каталог сессий: ' . SESSION_ROOT);
    }

    if ($requested_key !== null && $requested_key !== '') {
        // Ключ является только именем каталога: запрещаем пути и спецсимволы.
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $requested_key)) {
            throw new InvalidArgumentException('Некорректный ключ сессии: ' . $requested_key);
        }

        $session_key = $requested_key;
        $session_dir = SESSION_ROOT . DIRECTORY_SEPARATOR . $session_key;
        if (!is_dir($session_dir)) {
            throw new RuntimeException('Сессия не найдена: ' . $session_key);
        }
    } else {
        $session_key = 'session-' . date('Y-m-d-H-i-s') . '-' . bin2hex(random_bytes(3));
        $session_dir = SESSION_ROOT . DIRECTORY_SEPARATOR . $session_key;

        if (!mkdir($session_dir, 0775, true) && !is_dir($session_dir)) {
            throw new RuntimeException('Не удалось создать каталог сессии: ' . $session_dir);
        }
    }

    return $session_dir;
}
