<?php

$tools['list_skills'] = [
    'description' => [
        'type' => 'function',
        'function' => [
            'name' => 'list_skills',
            'description' => 'Возвращает список доступных скиллов и их краткие описания.',
            'parameters' => [
                'type' => 'object',
                'properties' => [],
                'required' => []
            ]
        ]
    ],
    'command' => 'list_skills'
];

$tools['get_skill_info'] = [
    'description' => [
        'type' => 'function',
        'function' => [
            'name' => 'get_skill_info',
            'description' => 'Возвращает инструкции, описание и список инструментов скилла.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'description' => 'Имя скилла, то есть имя каталога внутри skills'
                    ]
                ],
                'required' => ['name']
            ]
        ]
    ],
    'command' => 'get_skill_info'
];

$tools['execute_skill'] = [
    'description' => [
        'type' => 'function',
        'function' => [
            'name' => 'execute_skill',
            'description' => 'Запускает скилл с его системными инструкциями и разрешёнными инструментами.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'description' => 'Имя скилла'
                    ],
                    'request' => [
                        'type' => 'string',
                        'description' => 'Задача, которую должен выполнить скилл'
                    ],
                    'tools' => [
                        'type' => 'array',
                        'items' => ['type' => 'string'],
                        'description' => 'Дополнительное ограничение списка инструментов. Расширить tool.list нельзя.'
                    ]
                ],
                'required' => ['name', 'request']
            ]
        ]
    ],
    'command' => 'execute_skill'
];

function list_skills(array $params = []): string
{
    if (!is_dir(SKILLS_DIR)) {
        return json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    $result = [];
    foreach (scandir(SKILLS_DIR) as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }

        $directory = skill_directory($name);
        if ($directory === null) {
            continue;
        }

        $result[] = [
            'name' => $name,
            'description' => trim(read_skill_file($directory, 'description.md'))
        ];
    }

    return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function get_skill_info(array $params): string
{
    $name = trim((string)($params['name'] ?? ''));
    $directory = skill_directory($name);
    if ($directory === null) {
        return "Ошибка: скилл не найден или имя скилла некорректно: {$name}";
    }

    try {
        $result = [
            'name' => $name,
            'description' => trim(read_skill_file($directory, 'description.md')),
            'instructions' => read_skill_file($directory, 'skill.md', true),
            'tools' => read_skill_tools($directory)
        ];
    } catch (Throwable $error) {
        return 'Ошибка чтения скилла: ' . $error->getMessage();
    }

    return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function execute_skill(array $skill_params): string
{
    global $params, $tools;

    $name = trim((string)($skill_params['name'] ?? ''));
    $request = trim((string)($skill_params['request'] ?? ''));
    $directory = skill_directory($name);

    if ($directory === null) {
        return "Ошибка: скилл не найден или имя скилла некорректно: {$name}";
    }
    if ($request === '') {
        return 'Ошибка: не задана задача скилла (request).';
    }

    try {
        $instructions = read_skill_file($directory, 'skill.md', true);
        $requested_tools = isset($skill_params['tools']) && is_array($skill_params['tools']) ? $skill_params['tools'] : null;
        $tool_names = skill_tool_names($directory, $requested_tools);
        $tool_descriptions = [];
        foreach ($tool_names as $tool_name) {
            $tool_descriptions[] = $tools[$tool_name]['description'];
        }

        $agent_params = is_array($params ?? null) ? $params : [];
        $answer = llm_agent($instructions, $request, $tool_descriptions, $agent_params, []);

        return is_array($answer) && isset($answer['content'])
            ? $answer['content']
            : 'Ошибка: скилл не вернул текстовый ответ.';
    } catch (Throwable $error) {
        return 'Ошибка выполнения скилла: ' . $error->getMessage();
    }
}
