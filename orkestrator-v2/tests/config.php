<?php
// Конфиг для тестов (каталог tests/).
// Здесь настраивается то, к чему ходят тесты: сервер инференса, модель, ключ.
// Основной конфиг проекта лежит в ../config.php и на тесты не влияет.
//
// Внимание: этот файл ожидает, что lib/session.php уже подключён
// (использует create_session_directory() и requested_session_key()).
//
// Адрес VDS и модель берутся из ../config.local.php (он не коммитится, см. .gitignore).

$local = file_exists(__DIR__ . '/../config.local.php')
    ? (array) include __DIR__ . '/../config.local.php'
    : [];

define('LLAMACPP_HOST', $local['LLAMACPP_HOST'] ?? 'https://api.vsellm.ru/');
define('LLAMACPP_MODEL_NAME', $local['LLAMACPP_MODEL_NAME'] ?? 'openai/gpt-oss-20b');

// Ключ: сначала из config.local.php, иначе из переменной окружения LLAMACPP_API_KEY.
define('openrouter_key', ($local['LLAMACPP_API_KEY'] ?? '') ?: (getenv('LLAMACPP_API_KEY') ?: ''));


// Уровень размышлений модели: 'off' | 'low' | 'medium' | 'high'
define('LLM_REASONING_EFFORT',"medium");


define('SEARXNG_HOST','http://localhost:8080');
define('TRAFILATURA_HOST','http://localhost:5000');

// Корень всех сессий. Каждая сессия хранится в отдельном каталоге.
define('SESSION_ROOT', __DIR__ . '/../sessions');
define('SKILLS_DIR', __DIR__ . '/../skills');

// Эти инструменты доступны каждому скиллу, если они зарегистрированы.
// Конкретный tool.list может только добавить инструменты, но не убрать эти.
define('SKILL_ALWAYS_AVAILABLE_TOOLS', [
    'summarize_history',
    'summarize_tool_calls',
]);

define('SESSION_DIR', create_session_directory(requested_session_key()));
define('SESSION_KEY', basename(SESSION_DIR));