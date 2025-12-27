<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Auth & Config (Adapted for CraftBox)
require_once '../includes/auth.php';
requireAuth(); // Ensure admin
require_once '../includes/config.php';
// Define Constants from config.php
define('BASE_DIR', dirname(__DIR__));
define('CLAUDE_API_KEY', $ai_config['claude_api_key'] ?? '');
define('GEMINI_API_KEY', $ai_config['gemini_api_key'] ?? '');
define('OPENAI_API_KEY', $ai_config['openai_api_key'] ?? '');
define('DEFAULT_AI', $ai_config['default_ai'] ?? 'claude');
// Setup DB Connection (mysqli) for the tools
$conn = new mysqli($db_config['host'], $db_config['username'], $db_config['password'], $db_config['dbname']);
if ($conn->connect_error) {
    die(json_encode(['error' => 'DB Connection Failed: ' . $conn->connect_error]));
}
$conn->set_charset("utf8mb4");
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? $input['action'] ?? '';
// ============================================
// Tool 실행 함수
// ============================================
function executeTool($toolName, $toolInput)
{
    global $conn;
    // 폴더 스캔
    if ($toolName === 'scan_folder') {
        $path = $toolInput['path'] ?? '/';
        $fullPath = BASE_DIR . '/' . ltrim($path, '/');
        if (!is_dir($fullPath)) {
            return ['error' => 'Directory not found'];
        }
        $items = [];
        foreach (scandir($fullPath) as $file) {
            if ($file === '.' || $file === '..')
                continue;
            $itemPath = $fullPath . '/' . $file;
            $items[] = [
                'name' => $file,
                'type' => is_dir($itemPath) ? 'folder' : 'file',
                'size' => is_file($itemPath) ? filesize($itemPath) : 0
            ];
        }
        return ['path' => $path, 'items' => $items, 'count' => count($items)];
    }
    // 파일 읽기
    if ($toolName === 'read_file') {
        $path = $toolInput['path'] ?? '';
        $fullPath = BASE_DIR . '/' . ltrim($path, '/');
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            return ['error' => 'File not found'];
        }
        return ['path' => $path, 'content' => file_get_contents($fullPath), 'size' => filesize($fullPath)];
    }
    // 파일 내용 검색
    if ($toolName === 'search_in_files') {
        $keyword = $toolInput['keyword'] ?? '';
        $path = $toolInput['path'] ?? '/';
        $fullPath = BASE_DIR . '/' . ltrim($path, '/');
        if (!$keyword) {
            return ['error' => 'Keyword required'];
        }
        $results = [];
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($fullPath),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($files as $file) {
            if ($file->isFile() && preg_match('/\.(php|js|css|html|txt)$/', $file->getFilename())) {
                $content = file_get_contents($file->getPathname());
                if (stripos($content, $keyword) !== false) {
                    $results[] = [
                        'file' => str_replace(BASE_DIR, '', $file->getPathname()),
                        'matches' => substr_count(strtolower($content), strtolower($keyword))
                    ];
                }
            }
        }
        return ['keyword' => $keyword, 'results' => $results, 'count' => count($results)];
    }
    // DB 테이블 목록
    if ($toolName === 'list_tables') {
        if (!$conn) {
            return ['error' => 'Database connection not available'];
        }
        try {
            $result = $conn->query("SHOW TABLES");
            $tables = [];
            while ($row = $result->fetch_array()) {
                $tables[] = $row[0];
            }
            return ['tables' => $tables, 'count' => count($tables)];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    // 테이블 구조 보기
    if ($toolName === 'show_table_structure') {
        if (!$conn) {
            return ['error' => 'Database connection not available'];
        }
        $table = $toolInput['table'] ?? '';
        if (!$table) {
            return ['error' => 'Table name required'];
        }
        try {
            $result = $conn->query("DESCRIBE `$table`");
            $columns = [];
            while ($row = $result->fetch_assoc()) {
                $columns[] = $row;
            }
            return ['table' => $table, 'columns' => $columns];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    // 테이블 데이터 조회
    if ($toolName === 'query_table') {
        if (!$conn) {
            return ['error' => 'Database connection not available'];
        }
        $table = $toolInput['table'] ?? '';
        $limit = $toolInput['limit'] ?? 10;
        if (!$table) {
            return ['error' => 'Table name required'];
        }
        try {
            $result = $conn->query("SELECT * FROM `$table` LIMIT $limit");
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            return ['table' => $table, 'rows' => $rows, 'count' => count($rows)];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    return ['error' => 'Unknown tool'];
}
// Tool 정의
function getToolDefinitions()
{
    return [
        [
            'name' => 'scan_folder',
            'description' => 'Scan a directory and list all files and folders',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'path' => ['type' => 'string', 'description' => 'Folder path']
                ]
            ]
        ],
        [
            'name' => 'read_file',
            'description' => 'Read the complete content of a file',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'path' => ['type' => 'string', 'description' => 'File path']
                ]
            ]
        ],
        [
            'name' => 'search_in_files',
            'description' => 'Search for a keyword in all PHP/JS/CSS/HTML files',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'keyword' => ['type' => 'string', 'description' => 'Search keyword'],
                    'path' => ['type' => 'string', 'description' => 'Starting path (default /)']
                ]
            ]
        ],
        [
            'name' => 'list_tables',
            'description' => 'List all database tables',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'dummy' => ['type' => 'string', 'description' => 'Not used']
                ]
            ]
        ],
        [
            'name' => 'show_table_structure',
            'description' => 'Show the structure of a database table',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'table' => ['type' => 'string', 'description' => 'Table name']
                ]
            ]
        ],
        [
            'name' => 'query_table',
            'description' => 'Query data from a database table',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'table' => ['type' => 'string', 'description' => 'Table name'],
                    'limit' => ['type' => 'integer', 'description' => 'Row limit (default 10)']
                ]
            ]
        ],
        [
            'name' => 'propose_file',
            'description' => 'Propose creating or updating a file (requires user approval)',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'path' => ['type' => 'string', 'description' => 'File path'],
                    'content' => ['type' => 'string', 'description' => 'Complete file content'],
                    'reason' => ['type' => 'string', 'description' => 'Why this change is needed']
                ]
            ]
        ],
        [
            'name' => 'propose_sql',
            'description' => 'Propose executing SQL query (requires user approval)',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'query' => ['type' => 'string', 'description' => 'SQL query'],
                    'reason' => ['type' => 'string', 'description' => 'Why this query is needed']
                ]
            ]
        ],
        [
            'name' => 'propose_delete',
            'description' => 'Propose deleting a file (requires user approval)',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'path' => ['type' => 'string', 'description' => 'File path to delete'],
                    'reason' => ['type' => 'string', 'description' => 'Why delete this file']
                ]
            ]
        ]
    ];
}
// ============================================
// Claude API 호출
// ============================================
function callClaudeAPI($messages, $tools, $systemPrompt)
{
    if (empty(CLAUDE_API_KEY)) {
        return ['success' => false, 'error' => 'Claude API key not configured'];
    }
    $data = [
        'model' => 'claude-3-5-sonnet-20241022',
        'max_tokens' => 8000,
        'system' => $systemPrompt,
        'messages' => $messages,
        'tools' => $tools
    ];
    // API 호출 직전
    error_log('Claude Request: ' . json_encode($data, JSON_PRETTY_PRINT));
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
    // API 응답 직후
    error_log('Claude Response: ' . $response);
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
// ============================================
// Gemini API 호출
// ============================================
function callGeminiAPI($messages, $tools, $systemPrompt)
{
    if (empty(GEMINI_API_KEY)) {
        return ['success' => false, 'error' => 'Gemini API key not configured'];
    }
    // Tool 변환
    $geminiTools = [];
    foreach ($tools as $tool) {
        $geminiTools[] = [
            'functionDeclarations' => [
                [
                    'name' => $tool['name'],
                    'description' => $tool['description'],
                    'parameters' => $tool['input_schema']
                ]
            ]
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
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . GEMINI_API_KEY;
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
        return ['success' => false, 'error' => 'Gemini API error', 'code' => $httpCode, 'details' => json_decode($response, true)];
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
// ============================================
// OpenAI API 호출  
// ============================================
function callOpenAIAPI($messages, $tools, $systemPrompt)
{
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
                if ($text)
                    $message['content'] = $text;
                if (!empty($toolCalls))
                    $message['tool_calls'] = $toolCalls;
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
        return ['success' => false, 'error' => 'OpenAI API error', 'code' => $httpCode, 'details' => json_decode($response, true)];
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
// ============================================
// Chat 액션
// ============================================
if ($action === 'chat') {
    $messages = $input['messages'] ?? [];
    $selectedAI = $input['ai'] ?? DEFAULT_AI;
    if (empty($messages)) {
        die(json_encode(['error' => 'No messages']));
    }
    $tools = getToolDefinitions();
    // AI별 System Prompt
    if ($selectedAI === 'claude') {
        $systemPrompt = 'You are Claude, a powerful coding assistant with comprehensive file system and database tools.';
    } elseif ($selectedAI === 'gemini') {
        $systemPrompt = 'You are Gemini, Google\'s AI assistant with comprehensive file system and database tools.';
    } elseif ($selectedAI === 'openai') {
        $systemPrompt = 'You are ChatGPT, OpenAI\'s AI assistant with comprehensive file system and database tools.';
    } else {
        $systemPrompt = 'You are a powerful coding assistant with comprehensive file system and database tools.';
    }
    $systemPrompt .= '
CRITICAL RULES:
1. When user asks to CREATE/MAKE a file → MUST use propose_file tool
2. When user asks to READ a file → use read_file tool
3. When user asks to LIST/SCAN folder → use scan_folder tool
4. When user asks about DATABASE → use list_tables, show_table_structure, query_table
5. When user asks to SEARCH → use search_in_files tool
6. When user asks for SQL → use propose_sql tool
7. When user asks to DELETE → use propose_delete tool
ALWAYS use tools before text responses. Be proactive!';
    $maxIterations = 15;
    $iteration = 0;
    $proposals = [];
    while ($iteration < $maxIterations) {
        $iteration++;
        // AI 선택
        if ($selectedAI === 'claude') {
            $response = callClaudeAPI($messages, $tools, $systemPrompt);
        } elseif ($selectedAI === 'gemini') {
            $response = callGeminiAPI($messages, $tools, $systemPrompt);
        } elseif ($selectedAI === 'openai') {
            $response = callOpenAIAPI($messages, $tools, $systemPrompt);
        } else {
            die(json_encode(['error' => 'Unknown AI type']));
        }
        if (!$response['success']) {
            die(json_encode($response));
        }
        $result = $response['data'];
        $messages[] = ['role' => 'assistant', 'content' => $result['content']];
        // Tool 확인
        $toolUses = [];
        $hasToolUse = false;
        foreach ($result['content'] as $block) {
            if ($block['type'] === 'tool_use') {
                $hasToolUse = true;
                $toolUses[] = $block;
            }
        }
        // Tool 없으면 종료 (stop_reason 체크 추가)
        if (!$hasToolUse || (isset($result['stop_reason']) && $result['stop_reason'] === 'end_turn')) {
            $finalText = '';
            foreach ($result['content'] as $block) {
                if ($block['type'] === 'text') {
                    $finalText .= $block['text'];
                }
            }
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => $finalText,
                'proposals' => $proposals,
                'iterations' => $iteration
            ]);
            exit;
        }
        // Tool 실행
        $toolResults = [];
        foreach ($toolUses as $toolUse) {
            $toolName = $toolUse['name'];
            $toolInput = $toolUse['input'];
            $toolId = $toolUse['id'];
            // 승인 필요한 Tool
            if (in_array($toolName, ['propose_file', 'propose_sql', 'propose_delete'])) {
                $proposal = [
                    'id' => uniqid(),
                    'type' => $toolName === 'propose_sql' ? 'sql' : ($toolName === 'propose_delete' ? 'delete' : 'file'),
                    'reason' => $toolInput['reason']
                ];
                if ($toolName === 'propose_file') {
                    $proposal['path'] = $toolInput['path'];
                    $proposal['content'] = $toolInput['content'];
                } elseif ($toolName === 'propose_sql') {
                    $proposal['query'] = $toolInput['query'];
                } elseif ($toolName === 'propose_delete') {
                    $proposal['path'] = $toolInput['path'];
                }
                $proposals[] = $proposal;
                $toolResults[] = [
                    'type' => 'tool_result',
                    'tool_use_id' => $toolId,
                    'content' => 'Proposal created. Awaiting user approval.'
                ];
            } else {
                // 일반 Tool 실행
                $toolResult = executeTool($toolName, $toolInput);
                $toolResults[] = [
                    'type' => 'tool_result',
                    'tool_use_id' => $toolId,
                    'content' => json_encode($toolResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                ];
            }
        }
        if (!empty($toolResults)) {
            $messages[] = ['role' => 'user', 'content' => $toolResults];
        }
    }
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Max iterations reached',
        'proposals' => $proposals
    ]);
    exit;
}
// ============================================
// Execute 액션
// ============================================
if ($action === 'execute') {
    $type = $input['type'] ?? 'file';
    if ($type === 'file') {
        $path = $input['path'] ?? '';
        $content = $input['content'] ?? '';
        if (!$path || !$content) {
            die(json_encode(['error' => 'Missing path or content']));
        }
        $fullPath = BASE_DIR . '/' . ltrim($path, '/');
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_put_contents($fullPath, $content) !== false) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => '파일이 생성되었습니다']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => '파일 생성 실패']);
        }
        exit;
    }
    if ($type === 'sql') {
        $query = $input['query'] ?? '';
        if (!$query || !$conn) {
            die(json_encode(['error' => 'Missing query or DB connection']));
        }
        try {
            if ($conn->multi_query($query)) {
                $affectedRows = $conn->affected_rows;
                while ($conn->more_results()) {
                    $conn->next_result();
                }
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => "SQL 실행 완료 (영향받은 행: $affectedRows)"]);
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'SQL 오류: ' . $conn->error]);
            }
        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'SQL 실행 실패: ' . $e->getMessage()]);
        }
        exit;
    }
    if ($type === 'delete') {
        $path = $input['path'] ?? '';
        if (!$path) {
            die(json_encode(['error' => 'Missing path']));
        }
        $fullPath = BASE_DIR . '/' . ltrim($path, '/');
        if (file_exists($fullPath) && unlink($fullPath)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => '파일이 삭제되었습니다']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => '파일 삭제 실패']);
        }
        exit;
    }
    die(json_encode(['error' => 'Unknown type']));
}
header('Content-Type: application/json');
echo json_encode(['error' => 'Unknown action']);
?>