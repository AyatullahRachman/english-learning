<?php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/vocabulary_helpers.php';

require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(404);
    exit('Invalid vocabulary ID.');
}

$stmt = $pdo->prepare("
    SELECT
        word,
        meaning,
        part_of_speech,
        pronunciation,
        example_sentence,
        level,
        category,
        audio
    FROM vocabulary
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    exit('Vocabulary not found.');
}

$currentPartOfSpeech = (string) ($row['part_of_speech'] ?? '');

// NULL dari database menjadi string kosong untuk form
$input = array_map(
    fn($value) => (string) ($value ?? ''),
    $row
);

$errors = [];

if (is_post()) {

    verify_csrf_token();

    $input  = vocabulary_read_input($_POST);
    $errors = vocabulary_validate(
        $pdo,
        $input,
        $id,
        $currentPartOfSpeech
    );

    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare("
                UPDATE vocabulary
                SET
                    word             = ?,
                    meaning          = ?,
                    part_of_speech   = ?,
                    pronunciation    = ?,
                    example_sentence = ?,
                    level            = ?,
                    category         = ?,
                    audio            = ?
                WHERE id = ?
            ");

            $stmt->execute(
                array_merge(vocabulary_db_values($input), [$id])
            );

            redirect(BASE_URL . 'admin/vocabulary/');

        } catch (Throwable $e) {

            error_log('Vocabulary update failed: ' . $e->getMessage());

            $errors[] = 'Failed to update vocabulary. Please try again.';
        }
    }
}

$submitLabel = 'Update Vocabulary';

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Edit Vocabulary - <?= e(APP_NAME) ?></title>

    <link
        rel="stylesheet"
        href="<?= e(BASE_URL . 'assets/css/style.css') ?>"
    >

</head>

<body>

    <div class="container-small">

        <h1>Edit Vocabulary</h1>

        <p>
            <a href="<?= BASE_URL ?>admin/vocabulary/">
                &larr; Back to Vocabulary
            </a>
        </p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <strong>Please fix the following:</strong>
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form
            method="POST"
            action="<?= BASE_URL ?>admin/vocabulary/edit.php?id=<?= (int) $id ?>"
            class="card form-card"
        >
            <?php require __DIR__ . '/../../includes/vocabulary_form.php'; ?>
        </form>

    </div>

</body>

</html>