<?php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/vocabulary_helpers.php';

require_admin();

$input  = vocabulary_default_input();
$errors = [];

if (is_post()) {

    verify_csrf_token();

    $input  = vocabulary_read_input($_POST);
    $errors = vocabulary_validate($pdo, $input);

    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare("
                INSERT INTO vocabulary
                (
                    word,
                    meaning,
                    part_of_speech,
                    pronunciation,
                    example_sentence,
                    level,
                    category,
                    audio
                )
                VALUES
                (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute(vocabulary_db_values($input));

            redirect(BASE_URL . 'admin/vocabulary/');

        } catch (Throwable $e) {

            error_log('Vocabulary create failed: ' . $e->getMessage());

            $errors[] = 'Failed to save vocabulary. Please try again.';
        }
    }
}

$submitLabel = 'Save Vocabulary';

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Add Vocabulary - <?= e(APP_NAME) ?></title>

    <link
        rel="stylesheet"
        href="<?= e(BASE_URL . 'assets/css/style.css') ?>"
    >

</head>

<body>

    <div class="container-small">

        <h1>Add Vocabulary</h1>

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

        <form method="POST" class="card form-card">
            <?php require __DIR__ . '/../../includes/vocabulary_form.php'; ?>
        </form>

    </div>

</body>

</html>