<?php
echo "TEST OK";
echo json_encode(['test' => 'working', 'action' => $_GET['action'] ?? 'none']);
?>