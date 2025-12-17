<?php
// openai.php - OpenAI API 호출

function callOpenAIAPI($messages, $tools, $systemPrompt) {
    if (empty(OPENAI_API_KEY)) {
        return ['success' => false, 'error' => 'OpenAI API key not configured'];
    }
    
    // Tool 변환
    $openaiTools = [];
    foreach ($tools as $tool) {
        $openaiTools[] = [
            'type' => 'function',
            'function' => [
                'name' => $tool['name'],
                'description' => $tool['description'],
                'parameters' => $tool['input_schema']
            ]
        ];
    }
    
    // 메시지 변환
    $openaiMessages = [['role' => 'system', 'content' => $systemPrompt]];
    
    foreach ($messages as $msg) {
        if ($msg['role'] === 'user') {
            if (is_array($msg['content']) && isset($msg['content'][0]['type']) && $msg['content'][0]['type'] === 'tool_result') {
                foreach ($msg['content'] as $result) {
                    $openaiMessages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $result['tool_use_id'],
                        'content' => $result['content']
                    ];
                }
            } else {
                $content = is_array($msg['content']) ? json_encode($msg['content']) : $msg['content'];
                $openaiMessages[] = ['role' => 'user', 'content' => $content];
            }
        } elseif ($msg['role'] === 'assistant') {
            $message = ['role' => 'assistant'];
            
            if (is_array($msg['content'])) {
                $text = '';
                $toolCalls = [];
                
                foreach ($msg['content'] as $block) {
                    if ($block['type'] === 'text') {
                        $text .= $block['text'];
                    } elseif ($block['type'] === 'tool_use') {
                        $toolCalls[] = [
                            'id' => $block['id'],
                            'type' => 'function',
                            'function' => [
                                'name' => $block['name'],
                                'arguments' => json_encode($block['input'])
                            ]
                        ];
                    }
                }
                
                if ($text) $message['content'] = $text;
                if (!empty($toolCalls)) $message['tool_calls'] = $toolCalls;
            } else {
                $message['content'] = $msg['content'];
            }
            
            $openaiMessages[] = $message;
        }
    }
    
    $data = [
        'model' => 'gpt-4o',
        'messages' => $openaiMessages,
        'tools' => $openaiTools,
        'max_tokens' => 8000
    ];
    
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . OPENAI_API_KEY
        ]
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        return [
            'success' => false,
            'error' => 'OpenAI API error',
            'code' => $httpCode,
            'details' => json_decode($response, true)
        ];
    }
    
    $result = json_decode($response, true);
    
    // Claude 형식으로 변환
    $converted = ['content' => []];
    $message = $result['choices'][0]['message'];
    
    if (isset($message['content']) && $message['content']) {
        $converted['content'][] = ['type' => 'text', 'text' => $message['content']];
    }
    
    if (isset($message['tool_calls'])) {
        foreach ($message['tool_calls'] as $toolCall) {
            $converted['content'][] = [
                'type' => 'tool_use',
                'id' => $toolCall['id'],
                'name' => $toolCall['function']['name'],
                'input' => json_decode($toolCall['function']['arguments'], true)
            ];
        }
    }
    
    return ['success' => true, 'data' => $converted];
}