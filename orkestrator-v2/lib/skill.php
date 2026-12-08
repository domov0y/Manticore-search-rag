<?php

/**
 * Вспомогательные функции работы со скиллами.
 *
 * Структура скилла:
 *   skills/<name>/skill.md
 *   skills/<name>/description.md
 *   skills/<name>/tool.list
 */

function skill_name_is_valid(string $name): bool
{
    return preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name) === 1;
}

function skill_directory(string $name): ?string
{
    if (!skill_name_is_valid($name)) {
        return null;
    }

    $directory = SKILLS_DIR . DIRECTORY_SEPARATOR . $name;
    return is_dir($directory) ? $directory : null;
}

function read_skill_file(string $directory, string $filename, bool $required = false): string
{
    $path = $directory . DIRECTORY_SEPARATOR . $filename;
    if (!is_file($path) || !is_readable($path)) {
        if ($required) {
            throw new RuntimeException("Файл скилла не найден или недоступен: {$filename}");
        }
        return '';
    }

    $content = file_get_contents($path);
    if ($content === false) {
        throw new RuntimeException("Не удалось прочитать файл скилла: {$filename}");
    }

    return $content;
}

function read_skill_tools(string $directory): array
{
    $content = read_skill_file($directory, 'tool.list');
    if ($content === '') {
        return [];
    }

    $names = [];
    foreach (preg_split('/\R/', $content) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (skill_name_is_valid($line)) {
            $names[] = $line;
        }
    }

    return array_values(array_unique($names));
}

function skill_tool_names(string $directory, ?array $requested_tools = null): array
{
    global $tools;

    $always_available = array_values(array_unique(SKILL_ALWAYS_AVAILABLE_TOOLS));
    $skill_tools = read_skill_tools($directory);

    // tools в вызове execute_skill сужает только список инструментов скилла.
    // Постоянно доступные инструменты не могут быть отключены этим параметром.
    if ($requested_tools !== null) {
        $skill_tools = array_values(array_intersect($skill_tools, $requested_tools));
    }

    $allowed = array_values(array_unique(array_merge($always_available, $skill_tools)));

    // В описание LLM попадают только реально зарегистрированные инструменты.
    return array_values(array_filter($allowed, static function (string $name) use ($tools): bool {
        return isset($tools[$name]);
    }));
}
