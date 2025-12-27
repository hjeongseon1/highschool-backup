<?php
// gemini.php - Gemini API 호출

function callGeminiAPI($messages, $tools, $systemPrompt) {
    if (empty(GEMINI_API_KEY)) {
        return ['success' => false, 'error' => 'Gemini API key not configured'];
    }
    
    // Tool 변환
    $geminiTools = [];
    foreach ($tools as $tool) {
        $geminiTools[] = [
            'functionDeclarations' => [[
                'name' => $tool['name'],
                'description' => $tool['description'],
                'parameters' => $tool['input_schema']
            ]]
        ];
    }
    
    // 메시지 변환
    $contents = [];
    foreach ($messages as $msg) {
        if ($msg['role'] === 'user') {
            if (is_array($msg['content']) && isset($msg['content'][0]['type']) && $msg['content'][0]['type'] === 'tool_result') {
                $parts = [];
                foreach ($msg['content'] as $result) {
                    $parts[] = ['functionResponse' => ['name' => 'tool', 'response' => ['result' => $result['content']]]];
                }
                $contents[] = ['role' => 'user', 'parts' => $parts];
            } else {
                $text = is_array($msg['content']) ? json_encode($msg['content']) : $msg['content'];
                $contents[] = ['role' => 'user', 'parts' => [['text' => $text]]];
            }
        } elseif ($msg['role'] === 'assistant') {
            $parts = [];
            if (is_array($msg['content'])) {
                foreach ($msg['content'] as $block) {
                    if ($block['type'] === 'text') {
                        $parts[] = ['text' => $block['text']];
                    } elseif ($block['type'] === 'tool_use') {
                        $parts[] = ['functionCall' => ['name' => $block['name'], 'args' => $block['input']]];
                    }
                }
            } else {
                $parts[] = ['text' => $msg['content']];
            }
            $contents[] = ['role' => 'model', 'parts' => $parts];
        }
    }
    
    $data = [
        'contents' => $contents,
        'tools' => $geminiTools,
        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]]
    ];
    
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash-exp:generateContent?key=' . GEMINI_API_KEY;
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json']
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        return [
            'success' => false,
            'error' => 'Gemini API error',
            'code' => $httpCode,
            'details' => json_decode($response, true)
        ];
    }
    
    $result = json_decode($response, true);
    
    // Claude 형식으로 변환
    $converted = ['content' => []];
    if (isset($result['candidates'][0]['content']['parts'])) {
        foreach ($result['candidates'][0]['content']['parts'] as $part) {
            if (isset($part['text'])) {
                $converted['content'][] = ['type' => 'text', 'text' => $part['text']];
            } elseif (isset($part['functionCall'])) {
                $converted['content'][] = [
                    'type' => 'tool_use',
                    'id' => uniqid('gemini_'),
                    'name' => $part['functionCall']['name'],
                    'input' => $part['functionCall']['args']
                ];
            }
        }
    }
    
    return ['success' => true, 'data' => $converted];
}