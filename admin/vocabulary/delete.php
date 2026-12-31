<?php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_admin();

if (!is_post()) {
    http_response_code(405);
    exit('Method Not Allowed.');
}

verify_csrf_token();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('Invalid vocabulary ID.');
}

$stmt = $pdo->prepare("
    SELECT id
    FROM vocabulary
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

if (!$stmt->fetch()) {
    exit('Vocabulary not found.');
}

// user_vocabulary ikut terhapus otomatis (ON DELETE CASCADE)
$stmt = $pdo->prepare("
    DELETE FROM vocabulary
    WHERE id = ?
");

$stmt->execute([$id]);

redirect(BASE_URL . 'admin/vocabulary/');