<?php
//lib/conversation.php

function log_llm($filename, $data)
{
    $file = SESSION_DIR . DIRECTORY_SEPARATOR . basename($filename) . ".jsonl";

    $json = json_encode(  $data,  JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR   );

    if ($json !== false) {
        file_put_contents(   $file,    $json . PHP_EOL,  FILE_APPEND | LOCK_EX );
    }
}

function llm_tool_log($tool_name, $tool_args, $tool_answer, $tool_call_id, $started_at, $duration, $message_id = 0, $actor_id = 0)
{
    // служебные инструменты чтения журнала/артефактов сами не записываем
    if (in_array($tool_name, ['get_artefact', 'list_tool_calls'], true)) {
        return;
    }

    // полный ответ сохраняем в отдельный артефакт
    $artefact_dir = SESSION_DIR . DIRECTORY_SEPARATOR . 'artefacts';
    if (!is_dir($artefact_dir)) {
        mkdir($artefact_dir, 0775, true);
    }
    $artefact_file = $artefact_dir . DIRECTORY_SEPARATOR . md5($tool_call_id) . '.artefact';
    file_put_contents($artefact_file, $tool_answer, LOCK_EX);

    // в журнал попадает только краткий ответ
    $tool_answer = mb_substr($tool_answer, 0, 200);

    $file = SESSION_DIR . DIRECTORY_SEPARATOR . 'tool_calls.jsonl';
    $dir = dirname($file);

    $data = [
        'timestamp' => date('c'),
        'message_id' => $message_id,
        'actor_id' => $actor_id,
        'tool_call_id' => $tool_call_id,
        'tool_name' => $tool_name,
        'arguments' => $tool_args,
        'answer' => $tool_answer,
        'started_at' => date('c', (int) $started_at),
        'duration_seconds' => $duration
    ];

    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
    );

    file_put_contents($file, $json . PHP_EOL, FILE_APPEND | LOCK_EX);
}

$tools = [];

function getTools()
{
  global $tools;
  $tmp=[];
  foreach($tools as $tool)
  {
   $tmp[]=$tool['description'];
  }
  return $tmp;
}

/*---------------------------------------------------------------------------------------------------------------------*/
function exec_tool($asktool, $message_id = 0, $actor_id = 0)
{
//    print_r($asktool);
    global $tools;
    $tool_name = $asktool['function']['name'];
    $tool_args = json_decode($asktool['function']['arguments'],true);

    if (isset($tools[$tool_name]))
    {

      if (isset($tools[$tool_name]['create_child_actor']) && $tools[$tool_name]['create_child_actor']=='y'){
         $tool_args['child_actor_id']='subagent_'.$asktool['id'];
      }

      echo "\n[TOOL] Выполняется: {$tool_name}\n";
      echo "[ARGS] " . json_encode( $tool_args, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n";
      $start_time=microtime(true);

      $tool_command = $tools[$tool_name]['command'];
      $tool_answer = call_user_func($tool_command, $tool_args);
      $duration=microtime(true) -$start_time;
      llm_tool_log($tool_name, $tool_args, $tool_answer, $asktool['id'], $start_time, $duration, $message_id, $actor_id);
      echo "[DONE] {$tool_name} ({$duration} сек.)\n";
    }
    else
    $tool_answer = "инструмент не найден";


   $tmp=[
            'tool_call_id' => $asktool['id'],
            'role' => 'tool',
            'name' => $tool_name,
            'content' => $tool_answer
        ];
return $tmp;
}

/*---------------------------------------------------------------------------------------------------------------------*/

function  llm_conversation( $conversation, $tools=array(), $parameters=array(), $actor_id = 0 )
{
  $result = [ 'role' => 'assistant', 'content' => '' ];
  $message_id = time();

   $disable_thinking=0;



   for ($i = 0; $i < 10; $i++) {
    $response = sendToLlama( $conversation, $tools, $parameters );

    if (isset($response['choices'][0]['message']['tool_calls'])) {
       $conversation[] = [
        "role" => "assistant",
        "content" => null,
        "tool_calls" => $response['choices'][0]['message']['tool_calls']
      ];

       foreach ($response['choices'][0]['message']['tool_calls'] as $asktool) {
         $conversation[] = exec_tool($asktool, $message_id, $actor_id);
       }
    }
    else
    {
      $message=$response['choices'][0]['message'];
      $conversation[] =$message; //$response['choices'][0]['message'];
      if (trim($message['content'] ?? '') === '') {
        echo "\n[WARN] Модель вернула пустой ответ. Просим сформировать итог.\n";
        $conversation[] = [
            'role' => 'user',
            'content' => 'Продолжи выполнение предыдущего запроса, учитывая весь контекст диалога.'
        ];
        continue;
      }
      $result=$response['choices'][0]['message'];
      break;
    }
  }
  return $result;
}
