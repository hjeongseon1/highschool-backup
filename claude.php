<?php
// claude.php - Claude API 호출 (Tool 1개)

function callClaudeAPI($messages, $tools, $systemPrompt) {
    if (empty(CLAUDE_API_KEY)) {
        return ['success' => false, 'error' => 'Claude API key not configured'];
    }
    
    $data = [
        'model' => 'claude-sonnet-4-20250514',
        'max_tokens' => 8000,
        'system' => $systemPrompt,
        'messages' => $messages,
        'tools' => $tools  // Tool 추가!
    ];
    
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-api-key: ' . CLAUDE_API_KEY,
            'anthropic-version: 2023-06-01'
        ]
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        return [
            'success' => false,
            'error' => 'Claude API error',
            'code' => $httpCode,
            'details' => json_decode($response, true)
        ];
    }
    
    return ['success' => true, 'data' => json_decode($response, true)];
}