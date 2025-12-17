<?php
// ai-modules/tools.php - 공통 Tool 실행 함수들

function executeTool($toolName, $toolInput) {
    global $conn;
    
    if ($toolName === 'scan_folder') {
        $path = $toolInput['path'] ?? '/';
        $fullPath = BASE_DIR . '/' . ltrim($path, '/');
        
        if (!is_dir($fullPath)) {
            return ['error' => 'Directory not found'];
        }
        
        $items = [];
        foreach (scandir($fullPath) as $file) {
            if ($file === '.' || $file === '..') continue;
            $itemPath = $fullPath . '/' . $file;
            $items[] = [
                'name' => $file,
                'type' => is_dir($itemPath) ? 'folder' : 'file',
                'size' => is_file($itemPath) ? filesize($itemPath) : 0
            ];
        }
        
        return [
            'path' => $path,
            'items' => $items,
            'count' => count($items)
        ];
    }
    
    if ($toolName === 'read_file') {
        $path = $toolInput['path'] ?? '';
        $fullPath = BASE_DIR . '/' . ltrim($path, '/');
        
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            return ['error' => 'File not found'];
        }
        
        return [
            'path' => $path,
            'content' => file_get_contents($fullPath),
            'size' => filesize($fullPath)
        ];
    }
    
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
    
    return ['error' => 'Unknown tool'];
}

// Tool 정의
function getToolDefinitions() {
    return [
        [
            'name' => 'scan_folder',
            'description' => 'Scan a directory and list all files and folders',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'path' => ['type' => 'string', 'description' => 'Folder path']
                ],
                'required' => ['path']
            ]
        ],
        [
            'name' => 'read_file',
            'description' => 'Read the complete content of a file',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'path' => ['type' => 'string', 'description' => 'File path']
                ],
                'required' => ['path']
            ]
        ],
        [
            'name' => 'list_tables',
            'description' => 'List all database tables',
            'input_schema' => [
                'type' => 'object',
                'properties' => []
            ]
        ],
        [
            'name' => 'show_table_structure',
            'description' => 'Show the structure of a database table',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'table' => ['type' => 'string', 'description' => 'Table name']
                ],
                'required' => ['table']
            ]
        ],
        [
            'name' => 'propose_sql',
            'description' => 'Propose executing SQL query (requires user approval)',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'query' => ['type' => 'string', 'description' => 'SQL query'],
                    'reason' => ['type' => 'string', 'description' => 'Why needed']
                ],
                'required' => ['query', 'reason']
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
                    'reason' => ['type' => 'string', 'description' => 'Why needed']
                ],
                'required' => ['path', 'content', 'reason']
            ]
        ]
    ];
}