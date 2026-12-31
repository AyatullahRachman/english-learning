<?php
/**
 * Field form vocabulary (dipakai create.php dan edit.php).
 *
 * Variabel yang dibutuhkan:
 *   $input        array nilai field
 *   $submitLabel  teks tombol submit
 */

$posOptions = VOCAB_PARTS_OF_SPEECH;

// Pertahankan nilai lama yang di luar daftar agar tidak hilang diam-diam
if (
    $input['part_of_speech'] !== '' &&
    !in_array($input['part_of_speech'], $posOptions, true)
) {
    $posOptions[] = $input['part_of_speech'];
}
?>

<?= csrf_field() ?>

<div class="form-group">
    <label for="word">Word *</label>
    <input
        type="text"
        id="word"
        name="word"
        maxlength="100"
        value="<?= e($input['word']) ?>"
        required
    >
</div>

<div class="form-group">
    <label for="meaning">Meaning *</label>
    <textarea
        id="meaning"
        name="meaning"
        rows="3"
        maxlength="2000"
        required
    ><?= e($input['meaning']) ?></textarea>
</div>

<div class="form-group">
    <label for="part_of_speech">Part of Speech</label>
    <select id="part_of_speech" name="part_of_speech">
        <option value="">-- Not set --</option>
        <?php foreach ($posOptions as $option): ?>
            <option
                value="<?= e($option) ?>"
                <?= $input['part_of_speech'] === $option ? 'selected' : '' ?>
            >
                <?= e($option) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<div class="form-group">
    <label for="pronunciation">Pronunciation</label>
    <input
        type="text"
        id="pronunciation"
        name="pronunciation"
        maxlength="150"
        value="<?= e($input['pronunciation']) ?>"
    >
    <small class="form-help">Example: /ˈæp.əl/</small>
</div>

<div class="form-group">
    <label for="example_sentence">Example Sentence</label>
    <textarea
        id="example_sentence"
        name="example_sentence"
        rows="2"
        maxlength="1000"
    ><?= e($input['example_sentence']) ?></textarea>
</div>

<div class="form-group">
    <label for="level">Level</label>
    <select id="level" name="level">
        <option value="">-- Not set --</option>
        <?php foreach (VOCAB_LEVELS as $level): ?>
            <option
                value="<?= e($level) ?>"
                <?= $input['level'] === $level ? 'selected' : '' ?>
            >
                <?= e($level) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<div class="form-group">
    <label for="category">Category</label>
    <input
        type="text"
        id="category"
        name="category"
        maxlength="100"
        value="<?= e($input['category']) ?>"
    >
    <small class="form-help">Free text, e.g. Food, Travel, Work.</small>
</div>

<div class="form-group">
    <label for="audio">Audio</label>
    <input
        type="text"
        id="audio"
        name="audio"
        maxlength="255"
        value="<?= e($input['audio']) ?>"
    >
    <small class="form-help">
        File name (e.g. apple.mp3) or a full http(s) URL. Optional.
    </small>
</div>

<div class="form-actions">
    <button type="submit" class="btn">
        <?= e($submitLabel) ?>
    </button>

    <a class="btn btn-secondary" href="<?= BASE_URL ?>admin/vocabulary/">
        Cancel
    </a>
</div>