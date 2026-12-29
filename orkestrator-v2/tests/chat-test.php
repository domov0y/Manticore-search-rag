<?php
if (PHP_OS_FAMILY === 'Windows') 
{
    $codePage = trim(shell_exec('chcp'));

    if (!str_contains($codePage, '65001')) {
        system('chcp 65001 > nul');
    }
}

include(__DIR__ . '/../lib/session.php');
include(__DIR__ . '/config.php');

include(__DIR__ . '/../lib/http.php');
include(__DIR__ . '/../lib/llama.php');
include(__DIR__ . '/../lib/conversation.php');

include(__DIR__ . '/../tools/datetime.php');
include(__DIR__ . '/../tools/searxng_search.php');
include(__DIR__ . '/../tools/fetch_page.php');
include(__DIR__ . '/../tools/artefact.php');

$my_tools=getTools();

$params=    [
        'api_key' => openrouter_key,
        'model' => LLAMACPP_MODEL_NAME,
        'temperature' => 0.7,
        'max_tokens' => 512
    ];


$history=[];

while (true)
{
  $user_message= readline("\nUser: ");
  if (in_array($user_message,['exit','quit'])) break;

  $message=['role' => 'user', 'content' => $user_message];
  $history[] = $message;
  log_llm('journal',$message);
  $answer= llm_conversation($history, $my_tools, $params);
  $message=[ 'content' => $answer['content'], 'role' =>$answer['role']];
  $history[]= $message;
  log_llm('journal',$message);
  echo  $answer['role'].": ".$answer['content'];
}


