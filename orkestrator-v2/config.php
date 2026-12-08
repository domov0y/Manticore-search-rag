<?php
define('LLAMACPP_HOST',"https://api.vsellm.ru/");
define('LLAMACPP_MODEL_NAME',"openai/gpt-oss-20b");
define('SEARXNG_HOST','http://localhost:8080');
define('TRAFILATURA_HOST','http://localhost:5000');
define('openrouter_key', getenv('VSELLM_API_KEY') ?: '');

// Корень всех сессий. Каждая сессия хранится в отдельном каталоге.
define('SESSION_ROOT', __DIR__ . '/sessions');
define('SKILLS_DIR', __DIR__ . '/skills');

// Эти инструменты доступны каждому скиллу, если они зарегистрированы.
// Конкретный tool.list может только добавить инструменты, но не убрать эти.
define('SKILL_ALWAYS_AVAILABLE_TOOLS', [
    'summarize_history',
    'summarize_tool_calls',
]);


define('SESSION_DIR', create_session_directory(requested_session_key()));
define('SESSION_KEY', basename(SESSION_DIR));
?>
