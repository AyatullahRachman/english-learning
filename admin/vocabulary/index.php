<?php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/vocabulary_helpers.php';

require_admin();

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/

$search = (isset($_GET['q']) && is_string($_GET['q']))
    ? trim($_GET['q'])
    : '';

$level = (isset($_GET['level']) && is_string($_GET['level']))
    ? $_GET['level']
    : '';

if (!in_array($level, VOCAB_LEVELS, true)) {
    $level = '';
}

$perPage = 20;
$page    = max(1, (int) ($_GET['page'] ?? 1));

$where  = [];
$params = [];

if ($search !== '') {

    $like = '%' . addcslashes($search, '%_\\') . '%';

    $where[] = '(
        vocabulary.word LIKE ?
        OR vocabulary.meaning LIKE ?
        OR vocabulary.category LIKE ?
    )';

    array_push($params, $like, $like, $like);
}

if ($level !== '') {
    $where[]  = 'vocabulary.level = ?';
    $params[] = $level;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

/*
|--------------------------------------------------------------------------
| Count + page
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM vocabulary
    $whereSql
");

$stmt->execute($params);

$total      = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

// LIMIT/OFFSET memakai integer hasil cast, aman dari injection
$stmt = $pdo->prepare("
    SELECT
        vocabulary.id,
        vocabulary.word,
        vocabulary.meaning,
        vocabulary.part_of_speech,
        vocabulary.level,
        vocabulary.category,
        (
            SELECT COUNT(*)
            FROM user_vocabulary
            WHERE user_vocabulary.vocabulary_id = vocabulary.id
        ) AS learner_count
    FROM vocabulary
    $whereSql
    ORDER BY
        vocabulary.word ASC,
        vocabulary.id ASC
    LIMIT " . (int) $perPage . "
    OFFSET " . (int) $offset . "
");

$stmt->execute($params);

$items = $stmt->fetchAll();

function vocabulary_page_url($page, $search, $level)
{
    $query = ['page' => $page];

    if ($search !== '') {
        $query['q'] = $search;
    }

    if ($level !== '') {
        $query['level'] = $level;
    }

    return BASE_URL . 'admin/vocabulary/?' . http_build_query($query);
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Vocabulary - <?= e(APP_NAME) ?></title>

    <link
        rel="stylesheet"
        href="<?= e(BASE_URL . 'assets/css/style.css') ?>"
    >

</head>

<body>

    <div class="container">

        <div class="page-header">
            <h1>Vocabulary</h1>
            <a class="btn" href="<?= BASE_URL ?>admin/vocabulary/create.php">
                + Add Vocabulary
            </a>
        </div>

        <p>
            <a href="<?= BASE_URL ?>admin/">&larr; Admin Dashboard</a>
        </p>

        <form method="GET" class="card">

            <div class="form-group">
                <label for="q">Search</label>
                <input
                    type="text"
                    id="q"
                    name="q"
                    placeholder="Word, meaning, or category"
                    value="<?= e($search) ?>"
                >
            </div>

            <div class="form-group">
                <label for="level">Level</label>
                <select id="level" name="level">
                    <option value="">All levels</option>
                    <?php foreach (VOCAB_LEVELS as $option): ?>
                        <option
                            value="<?= e($option) ?>"
                            <?= $level === $option ? 'selected' : '' ?>
                        >
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn">Filter</button>
                <a
                    class="btn btn-secondary"
                    href="<?= BASE_URL ?>admin/vocabulary/"
                >
                    Reset
                </a>
            </div>

        </form>

        <p><?= $total ?> word<?= $total === 1 ? '' : 's' ?> found.</p>

        <?php if (empty($items)): ?>

            <div class="alert alert-info">No vocabulary found.</div>

        <?php else: ?>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Word</th>
                            <th>Part of Speech</th>
                            <th>Meaning</th>
                            <th>Level</th>
                            <th>Category</th>
                            <th>Learners</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($items as $item): ?>

                            <?php
                                $learners = (int) $item['learner_count'];

                                $confirmMessage = 'Delete "' . $item['word'] . '"?';

                                if ($learners > 0) {
                                    $confirmMessage .=
                                        "\n\n" . $learners
                                        . ' learner(s) have this word in their '
                                        . 'study list. Their progress for it '
                                        . 'will be deleted too.';
                                }
                            ?>

                            <tr>

                                <td><?= (int) $item['id'] ?></td>

                                <td><strong><?= e($item['word']) ?></strong></td>

                                <td><?= e($item['part_of_speech']) ?></td>

                                <td>
                                    <?= e(mb_strimwidth(
                                        $item['meaning'],
                                        0,
                                        80,
                                        '...'
                                    )) ?>
                                </td>

                                <td>
                                    <?php if ($item['level']): ?>
                                        <span class="badge badge-blue">
                                            <?= e($item['level']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td><?= e($item['category']) ?></td>

                                <td><?= $learners ?></td>

                                <td>

                                    <div class="actions">

                                        <a
                                            class="btn btn-sm"
                                            href="<?= BASE_URL ?>admin/vocabulary/edit.php?id=<?= (int) $item['id'] ?>"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="<?= BASE_URL ?>admin/vocabulary/delete.php"
                                            onsubmit="return confirm(<?= e(json_encode($confirmMessage)) ?>);"
                                        >
                                            <?= csrf_field() ?>
                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $item['id'] ?>"
                                            >
                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-danger"
                                            >
                                                Delete
                                            </button>
                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <?php if ($totalPages > 1): ?>

                <p>

                    <?php if ($page > 1): ?>
                        <a href="<?= e(vocabulary_page_url($page - 1, $search, $level)) ?>">
                            &larr; Previous
                        </a>
                    <?php endif; ?>

                    Page <?= $page ?> of <?= $totalPages ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e(vocabulary_page_url($page + 1, $search, $level)) ?>">
                            Next &rarr;
                        </a>
                    <?php endif; ?>

                </p>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</body>

</html>