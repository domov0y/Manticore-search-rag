<?php
if (PHP_OS_FAMILY === 'Windows') 
{
    $codePage = trim(shell_exec('chcp'));

    if (!str_contains($codePage, '65001')) {
        system('chcp 65001 > nul');
    }
}

include("./lib/session.php");
include("./config.php");

include("./lib/http.php");
include("./lib/llama.php");
include("./lib/conversation.php");
include("./lib/agent.php");
include("./lib/skill.php");

echo "Сессия: " . SESSION_KEY . "\n";

include("./tools/datetime.php");
include("./tools/searxng_search.php");
include("./tools/fetch_page.php");

include("./tools/list_directory.php");
include("./tools/read_file.php");
include("./tools/artefact.php");
include("./tools/run_agent.php");
include("./tools/skill.php");
//include("../tools/write_file.php");


//$my_tools=getTools();
    
    $tool_descriptions = [];
        foreach (MAIN_AGENT_TOOLS as $tool_name) {
            $tool_descriptions[] = $tools[$tool_name]['description'];
        }


$params=    [
        'api_key' => openrouter_key,
        'model' => LLAMACPP_MODEL_NAME,
        'temperature' => 0.7,
        'max_tokens' => 20000
    ];
$history=[];

$system_prompt_file = __DIR__ . '/system_prompt.md';
$system_prompt = is_file($system_prompt_file) ? trim((string)file_get_contents($system_prompt_file)) : '';

while (true)
{
  $user_message= readline("\nUser: ");
  if (in_array($user_message,['exit', 'quit'])) break;

   if ($user_message === false) {
        echo "\n[EOF] выход\n";
        break;
  }

  if (trim($user_message) === '') continue;

  $message=['role' => 'user', 'content' => $user_message];
  log_llm('journal',$message);
  $answer= llm_agent($system_prompt, $user_message, $tool_descriptions, $params, $history, SESSION_KEY);
  $history[] = $message;
  $message=[ 'content' => $answer['content'], 'role' =>$answer['role']];
  $history[]= $message;
  log_llm('journal',$message);
  echo  $answer['role'].": ".$answer['content'];
}