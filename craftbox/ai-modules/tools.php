<?php
// tools.php - Tool 3개

function executeTool($toolName, $toolInput) {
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
        
        return ['path' => $path, 'items' => $items, 'count' => count($items)];
    }
    
    if ($toolName === 'read_file') {
        $path = $toolInput['path'] ?? '';
        $fullPath = BASE_DIR . '/' . ltrim($path, '/');
        
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            return ['error' => 'File not found'];
        }
        
        return ['path' => $path, 'content' => file_get_contents($fullPath)];
    }
    
    return ['error' => 'Unknown tool'];
}

function getToolDefinitions() {
    return [
        [
            'name' => 'scan_folder',
            'description' => 'Scan a directory and list all files and folders',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'path' => [
                        'type' => 'string',
                        'description' => 'Folder path'
                    ]
                ]
            ]
        ],
        [
            'name' => 'read_file',
            'description' => 'Read the complete content of a file',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'path' => [
                        'type' => 'string',
                        'description' => 'File path'
                    ]
                ]
            ]
        ],
        [
            'name' => 'propose_file',
            'description' => 'Propose creating or updating a file',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'path' => [
                        'type' => 'string',
                        'description' => 'File path'
                    ],
                    'content' => [
                        'type' => 'string',
                        'description' => 'File content'
                    ],
                    'reason' => [
                        'type' => 'string',
                        'description' => 'Why needed'
                    ]
                ]
            ]
        ]
    ];
}