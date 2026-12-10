<?php
include(__DIR__ . '/../lib/session.php');
include(__DIR__ . '/config.php');
include(__DIR__ . '/../lib/llama.php');
include(__DIR__ . '/../lib/conversation.php');

include(__DIR__ . '/../tools/datetime.php');
$messages = [
    [
        "role" => "user",
        "content" => "Привет. назови текущие дату и время. это нужно чтобы проверить возможность вызова инструментов"
    ]
];


$my_tools=getTools();

$params=    [
        'api_key' => openrouter_key,
        'model' => LLAMACPP_MODEL_NAME,
        'temperature' => 0.7,
        'max_tokens' => 512
    ];
//$result = sendToLlama($messages, array(), $params);
$result =  llm_conversation( $messages, $my_tools, $params );
print_r($result);