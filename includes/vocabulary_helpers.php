<?php

/**
 * Helper untuk CRUD vocabulary (admin).
 * Dimuat setelah functions.php dan auth.php.
 */

const VOCAB_LEVELS = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

const VOCAB_PARTS_OF_SPEECH = [
    'noun',
    'verb',
    'adjective',
    'adverb',
    'pronoun',
    'preposition',
    'conjunction',
    'interjection',
    'determiner',
    'phrasal verb',
    'idiom',
    'phrase'
];

function vocabulary_default_input()
{
    return [
        'word'             => '',
        'meaning'          => '',
        'part_of_speech'   => '',
        'pronunciation'    => '',
        'example_sentence' => '',
        'level'            => '',
        'category'         => '',
        'audio'            => ''
    ];
}

/**
 * Ambil dan bersihkan input form (hanya kolom yang diizinkan).
 */
function vocabulary_read_input(array $source)
{
    $input = vocabulary_default_input();

    foreach ($input as $field => $default) {

        $value = $source[$field] ?? '';

        $input[$field] = is_string($value) ? trim($value) : '';
    }

    return $input;
}

/**
 * Validasi input di server.
 *
 * @param int|null $ignoreId  ID yang dikecualikan saat cek duplikat (mode edit)
 * @param string   $currentPartOfSpeech  nilai lama part_of_speech (mode edit),
 *                 agar data lama di luar daftar tidak ditolak saat diedit
 * @return string[] daftar pesan error
 */
function vocabulary_validate(
    PDO $pdo,
    array $input,
    $ignoreId = null,
    $currentPartOfSpeech = ''
) {
    $errors = [];

    // Word
    if ($input['word'] === '') {
        $errors[] = 'Word is required.';
    } elseif (mb_strlen($input['word']) > 100) {
        $errors[] = 'Word must be at most 100 characters.';
    }

    // Meaning
    if ($input['meaning'] === '') {
        $errors[] = 'Meaning is required.';
    } elseif (mb_strlen($input['meaning']) > 2000) {
        $errors[] = 'Meaning must be at most 2000 characters.';
    }

    // Part of speech
    $allowedPos = VOCAB_PARTS_OF_SPEECH;

    if ($currentPartOfSpeech !== '') {
        $allowedPos[] = $currentPartOfSpeech;
    }

    if (
        $input['part_of_speech'] !== '' &&
        !in_array($input['part_of_speech'], $allowedPos, true)
    ) {
        $errors[] = 'Invalid part of speech.';
    }

    // Pronunciation
    if (mb_strlen($input['pronunciation']) > 150) {
        $errors[] = 'Pronunciation must be at most 150 characters.';
    }

    // Example sentence
    if (mb_strlen($input['example_sentence']) > 1000) {
        $errors[] = 'Example sentence must be at most 1000 characters.';
    }

    // Level
    if (
        $input['level'] !== '' &&
        !in_array($input['level'], VOCAB_LEVELS, true)
    ) {
        $errors[] = 'Invalid level.';
    }

    // Category
    if (mb_strlen($input['category']) > 100) {
        $errors[] = 'Category must be at most 100 characters.';
    }

    // Audio: URL http(s) atau nama file audio
    if ($input['audio'] !== '') {

        if (mb_strlen($input['audio']) > 255) {

            $errors[] = 'Audio must be at most 255 characters.';

        } else {

            $isUrl = (bool) preg_match('#^https?://#i', $input['audio'])
                && filter_var($input['audio'], FILTER_VALIDATE_URL);

            $isFile = (bool) preg_match(
                '/^[A-Za-z0-9_\-. ]+\.(mp3|wav|ogg|m4a)$/i',
                $input['audio']
            );

            if (!$isUrl && !$isFile) {
                $errors[] =
                    'Audio must be an http(s) URL or a file name '
                    . 'ending in .mp3, .wav, .ogg, or .m4a.';
            }
        }
    }

    // Duplikat: kata yang sama dengan jenis kata yang sama
    if ($input['word'] !== '' && empty($errors)) {

        $sql = "
            SELECT id
            FROM vocabulary
            WHERE word = ?
                AND part_of_speech <=> ?
        ";

        $params = [
            $input['word'],
            $input['part_of_speech'] !== '' ? $input['part_of_speech'] : null
        ];

        if ($ignoreId) {
            $sql .= " AND id <> ?";
            $params[] = $ignoreId;
        }

        $sql .= " LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($stmt->fetch()) {
            $errors[] =
                'This word with the same part of speech already exists.';
        }
    }

    return $errors;
}

/**
 * Ubah string kosong menjadi NULL untuk kolom yang boleh NULL.
 */
function vocabulary_db_values(array $input)
{
    $nullable = fn($value) => $value !== '' ? $value : null;

    return [
        $input['word'],
        $input['meaning'],
        $nullable($input['part_of_speech']),
        $nullable($input['pronunciation']),
        $nullable($input['example_sentence']),
        $nullable($input['level']),
        $nullable($input['category']),
        $nullable($input['audio'])
    ];
}