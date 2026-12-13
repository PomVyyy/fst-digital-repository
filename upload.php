<?php
/**
 * Upload New Academic Document (Create)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = requireLogin();
$studyPrograms = getStudyPrograms();
$errors = [];

$form = [
    'title' => '',
    'author' => $user['full_name'],
    'publication_year' => date('Y'),
    'category' => 'Jurnal',
    'study_program_id' => $studyPrograms[0]['id'] ?? 1,
    'keywords' => '',
    'abstract' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('upload.php');

    $form['title'] = trim((string)($_POST['title'] ?? ''));
    $form['author'] = trim((string)($_POST['author'] ?? ''));
    $form['publication_year'] = (int)($_POST['publication_year'] ?? date('Y'));
    $form['category'] = (string)($_POST['category'] ?? '');
    $form['study_program_id'] = (int)($_POST['study_program_id'] ?? 0);
    $form['keywords'] = trim((string)($_POST['keywords'] ?? ''));
    $form['abstract'] = trim((string)($_POST['abstract'] ?? ''));

    if (mb_strlen($form['title']) < 5) {
        $errors[] = currentLang() === 'en' ? 'Title must be at least 5 characters.' : 'Judul dokumen minimal 5 karakter.';
    }
    if (mb_strlen($form['author']) < 2) {
        $errors[] = currentLang() === 'en' ? 'Author name is required.' : 'Nama penulis wajib diisi.';
    }
    if ($form['publication_year'] < 1950 || $form['publication_year'] > (int)date('Y') + 1) {
        $errors[] = currentLang() === 'en' ? 'Please enter a valid publication year.' : 'Tahun publikasi tidak valid.';
    }
    if (!in_array($form['category'], DOCUMENT_CATEGORIES, true)) {
        $errors[] = currentLang() === 'en' ? 'Invalid document category.' : 'Kategori dokumen tidak valid.';
    }
    if ($form['keywords'] === '') {
        $errors[] = currentLang() === 'en' ? 'Keywords are required.' : 'Kata kunci wajib diisi.';
    }
    if (mb_strlen($form['abstract']) < 20) {
        $errors[] = currentLang() === 'en' ? 'Abstract must be at least 20 characters.' : 'Abstrak minimal 20 karakter.';
    }

    $prodiChk = getDB()->prepare('SELECT id FROM study_programs WHERE id = ? LIMIT 1');
    $prodiChk->execute([$form['study_program_id']]);
    if (!$prodiChk->fetch()) {
        $errors[] = currentLang() === 'en' ? 'Please select a valid study program.' : 'Pilih program studi yang valid.';
    }

    $uploadRes = null;
    if (empty($errors)) {
        $uploadRes = handlePdfUpload($_FILES['pdf_file'] ?? []);
        if (!$uploadRes['ok']) {
            $errors[] = $uploadRes['error'];
        }
    }

    if (empty($errors) && $uploadRes !== null) {
        $now = date('Y-m-d H:i:s');
        $stmt = getDB()->prepare(
            'INSERT INTO documents (user_id, study_program_id, title, author, publication_year, category, keywords, abstract, file_name, original_file_name, file_size, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int)$user['id'],
            $form['study_program_id'],
            $form['title'],
            $form['author'],
            $form['publication_year'],
            $form['category'],
            $form['keywords'],
            $form['abstract'],
            $uploadRes['file_name'],
            $uploadRes['original_name'],
            $uploadRes['file_size'],
            $now,
            $now,
        ]);

        $newId = (int)getDB()->lastInsertId();
        setFlash('success', t('msg_doc_created'));
        redirect('document.php?id=' . $newId);
    }
}

$pageTitle = t('nav_upload');
$activePage = 'upload';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="card form-card">
        <h1 style="margin:0 0 6px;color:var(--navy);"><?= e(t('upload_title')) ?></h1>
        <p style="margin:0 0 22px;color:var(--text-muted);"><?= e(t('upload_subtitle')) ?></p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="margin-bottom:18px;flex-direction:column;align-items:flex-start;">
                <?php foreach ($errors as $err): ?>
                    <div>&bull; <?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="upload.php" enctype="multipart/form-data">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="title"><?= e(t('doc_title_label')) ?> *</label>
                <input type="text" id="title" name="title" class="form-control" value="<?= e($form['title']) ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="author"><?= e(t('doc_author_label')) ?> *</label>
                    <input type="text" id="author" name="author" class="form-control" value="<?= e($form['author']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="publication_year"><?= e(t('doc_year_label')) ?> *</label>
                    <input type="number" id="publication_year" name="publication_year" class="form-control" min="1950" max="<?= date('Y') + 1 ?>" value="<?= e((string)$form['publication_year']) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="category"><?= e(t('doc_category_label')) ?> *</label>
                    <select id="category" name="category" class="form-control" required>
                        <?php foreach (DOCUMENT_CATEGORIES as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $form['category'] === $cat ? 'selected' : '' ?>>
                                <?= e(categoryLabel($cat)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="study_program_id"><?= e(t('doc_prodi_label')) ?> *</label>
                    <select id="study_program_id" name="study_program_id" class="form-control" required>
                        <?php foreach ($studyPrograms as $prodi): ?>
                            <option value="<?= (int)$prodi['id'] ?>" <?= (int)$form['study_program_id'] === (int)$prodi['id'] ? 'selected' : '' ?>>
                                <?= e(prodiName($prodi)) ?> (<?= e($prodi['code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="keywords"><?= e(t('doc_keywords_label')) ?> *</label>
                <input type="text" id="keywords" name="keywords" class="form-control" placeholder="e.g. Machine Learning, Klasifikasi, Python" value="<?= e($form['keywords']) ?>" required>
            </div>

            <div class="form-group">
                <label for="abstract"><?= e(t('doc_abstract_label')) ?> *</label>
                <textarea id="abstract" name="abstract" class="form-control" rows="5" required><?= e($form['abstract']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="pdf_file"><?= e(t('doc_file_label')) ?> (.pdf) *</label>
                <input type="file" id="pdf_file" name="pdf_file" class="form-control" accept=".pdf,application/pdf" required>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= e(t('save_document')) ?></button>
                <a href="index.php" class="btn btn-secondary"><?= e(t('cancel')) ?></a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
