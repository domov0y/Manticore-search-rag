<?php

// Запуск из каталога orkestrator-v2:
//   php tests/skill-test.php
//
// Тест проверяет чтение скилла, передачу tool.list субагенту,
// выполнение задания и вызов get_current_date.

include(__DIR__ . '/../lib/session.php');
include(__DIR__ . '/config.php');
include(__DIR__ . '/../lib/http.php');
include(__DIR__ . '/../lib/llama.php');
include(__DIR__ . '/../lib/conversation.php');
include(__DIR__ . '/../lib/agent.php');
include(__DIR__ . '/../lib/skill.php');

include(__DIR__ . '/../tools/datetime.php');
include(__DIR__ . '/../tools/skill.php');

$params = [
    'api_key' => openrouter_key,
    'model' => LLAMACPP_MODEL_NAME,
    'temperature' => 0.0,
    'max_tokens' => 300
];

$skill_name = 'text-cleanup';
$skill_info = json_decode(get_skill_info(['name' => $skill_name]), true);

if (!is_array($skill_info)) {
    fwrite(STDERR, "FAIL: get_skill_info вернул некорректный JSON\n");
    exit(1);
}

if (($skill_info['tools'] ?? []) !== ['get_current_date']) {
    fwrite(STDERR, "FAIL: tool.list скилла прочитан неверно\n");
    print_r($skill_info);
    exit(1);
}

echo "Skill info:\n";
echo json_encode($skill_info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n\n";

$request = "Очисти следующий текст строго по инструкциям скилла:\n\n"
    . "  Привет,    мир!  Это   тест   скилла.  \n\n"
    . "Не исправляй слова и не меняй знаки препинания. "
    . "Обязательно вызови get_current_date и добавь дату в требуемом формате.";

$answer = execute_skill([
    'name' => $skill_name,
    'request' => $request
]);

echo "Subagent answer:\n" . $answer . "\n";

$normalized_text_found = str_contains($answer, 'Привет, мир! Это тест скилла.');
$date_found = preg_match('/Дата проверки:\s*(Текущая дата:\s*)?\d{2}\.\d{2}\.\d{4}/u', $answer) === 1;

if (!$normalized_text_found) {
    fwrite(STDERR, "FAIL: в ответе не найден ожидаемый очищенный текст\n");
    exit(1);
}

if (!$date_found) {
    fwrite(STDERR, "FAIL: в ответе не найден результат get_current_date\n");
    exit(1);
}

echo "PASS\n";
