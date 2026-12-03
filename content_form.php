<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$user = require_login();
$uid = (int) $user['user_id'];

$id = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['id'] ?? 0);
$item = null;

if ($id) {
    // Ownership check: another user's record is indistinguishable from a missing one (Test 13)
    $item = q_one('SELECT * FROM contents WHERE content_id = ? AND user_id = ?', [$id, $uid]);
    if (!$item) {
        http_response_code(404);
        page_start('Not found', 'contents');
        echo '<div class="card"><p class="empty">That content record was not found. <a href="contents.php">Back to all content</a></p></div>';
        page_end();
        exit;
    }
}

$pillars = q_all('SELECT pillar_id, pillar_name FROM content_pillars WHERE user_id = ? ORDER BY pillar_name', [$uid]);
$validPillarIds = array_map('intval', array_column($pillars, 'pillar_id'));

$data = $item ?: [
    'title' => '', 'platform' => cfg('platforms')[0], 'pillar_id' => '', 'caption' => '',
    'description' => '', 'planned_date' => valid_date($_GET['date'] ?? '') ? $_GET['date'] : '', 'status' => 'Planned',
];
$errors = [];

if (is_post()) {
    csrf_verify();
    $data = [
        'title'        => trim($_POST['title'] ?? ''),
        'platform'     => $_POST['platform'] ?? '',
        'pillar_id'    => $_POST['pillar_id'] ?? '',
        'caption'      => trim($_POST['caption'] ?? ''),
        'description'  => trim($_POST['description'] ?? ''),
        'planned_date' => trim($_POST['planned_date'] ?? ''),
        'status'       => $_POST['status'] ?? '',
    ];

    if ($data['title'] === '') $errors['title'] = 'Enter a title or content idea.';
    elseif (mb_strlen($data['title']) > 200) $errors['title'] = 'Title must be 200 characters or fewer.';
    if (!in_array($data['platform'], cfg('platforms'), true)) $errors['platform'] = 'Choose a platform from the list.';
    if (!in_array($data['status'], cfg('statuses'), true)) $errors['status'] = 'Choose a valid status.';
    if ($data['planned_date'] !== '' && !valid_date($data['planned_date'])) $errors['planned_date'] = 'Enter a valid date.';
    if ($data['pillar_id'] !== '' && !in_array((int) $data['pillar_id'], $validPillarIds, true)) $errors['pillar_id'] = 'Choose one of your own pillars.';
    if (mb_strlen($data['caption']) > 10000) $errors['caption'] = 'Caption is too long (max 10,000 characters).';
    if (mb_strlen($data['description']) > 10000) $errors['description'] = 'Description is too long (max 10,000 characters).';

    if (!$errors) {
        $vals = [
            $data['pillar_id'] === '' ? null : (int) $data['pillar_id'],
            $data['title'], $data['platform'], $data['caption'] ?: null, $data['description'] ?: null,
            $data['planned_date'] ?: null, $data['status'],
        ];
        if ($item) {
            q_run('UPDATE contents SET pillar_id = ?, title = ?, platform = ?, caption = ?, description = ?, planned_date = ?, status = ?,
                   updated_at = CURRENT_TIMESTAMP WHERE content_id = ? AND user_id = ?', [...$vals, $id, $uid]);
            flash('success', 'Content updated successfully.');
        } else {
            q_run('INSERT INTO contents (user_id, pillar_id, title, platform, caption, description, planned_date, status)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$uid, ...$vals]);
            flash('success', 'Content saved successfully.');
        }
        redirect('contents.php');
    }
}

$limits = cfg('char_limits');
page_start($item ? 'Edit content' : 'New content', $item ? 'contents' : 'add');
?>
<div class="page-head">
    <div><p class="eyebrow"><?= $item ? 'Editing' : 'Create' ?></p><h1><?= $item ? 'Edit content' : 'New content' ?></h1></div>
    <a class="btn btn-ghost" href="contents.php">← Back</a>
</div>

<?php if ($errors): ?><div class="flash flash-error">Please fix the highlighted fields and save again.</div><?php endif; ?>

<form method="post" class="card form form-wide" novalidate id="contentForm" data-limits='<?= e(json_encode($limits)) ?>'>
    <?= csrf_field() ?>
    <?php if ($item): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>

    <label class="<?= isset($errors['title']) ? 'has-error' : '' ?>">Title / content idea *
        <input name="title" required maxlength="200" value="<?= e($data['title']) ?>" placeholder="e.g. 5 tips for a faster workflow">
        <?php if (isset($errors['title'])): ?><span class="err"><?= e($errors['title']) ?></span><?php endif; ?>
    </label>

    <div class="row-3">
        <label class="<?= isset($errors['platform']) ? 'has-error' : '' ?>">Platform *
            <select name="platform" id="platform">
                <?php foreach (cfg('platforms') as $p): ?><option <?= $data['platform'] === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['platform'])): ?><span class="err"><?= e($errors['platform']) ?></span><?php endif; ?>
        </label>
        <label class="<?= isset($errors['pillar_id']) ? 'has-error' : '' ?>">Content pillar
            <select name="pillar_id">
                <option value="">— None —</option>
                <?php foreach ($pillars as $p): ?>
                    <option value="<?= (int) $p['pillar_id'] ?>" <?= (string) $data['pillar_id'] === (string) $p['pillar_id'] ? 'selected' : '' ?>><?= e($p['pillar_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!$pillars): ?><small><a href="pillars.php">Create a pillar</a> to group your content.</small><?php endif; ?>
            <?php if (isset($errors['pillar_id'])): ?><span class="err"><?= e($errors['pillar_id']) ?></span><?php endif; ?>
        </label>
        <label class="<?= isset($errors['status']) ? 'has-error' : '' ?>">Status *
            <select name="status">
                <?php foreach (cfg('statuses') as $s): ?><option <?= $data['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['status'])): ?><span class="err"><?= e($errors['status']) ?></span><?php endif; ?>
        </label>
    </div>

    <label class="<?= isset($errors['planned_date']) ? 'has-error' : '' ?>">Planned publication date
        <input type="date" name="planned_date" value="<?= e($data['planned_date']) ?>">
        <small>Leave blank to keep it as an unscheduled idea.</small>
        <?php if (isset($errors['planned_date'])): ?><span class="err"><?= e($errors['planned_date']) ?></span><?php endif; ?>
    </label>

    <label class="<?= isset($errors['caption']) ? 'has-error' : '' ?>">Caption
        <textarea name="caption" id="caption" rows="5" placeholder="Write the caption you plan to post…"><?= e($data['caption']) ?></textarea>
        <small class="counter" id="counter" aria-live="polite"></small>
        <?php if (isset($errors['caption'])): ?><span class="err"><?= e($errors['caption']) ?></span><?php endif; ?>
    </label>

    <label class="<?= isset($errors['description']) ? 'has-error' : '' ?>">Description / notes
        <textarea name="description" rows="4" placeholder="Visual direction, hashtags, links, who is involved…"><?= e($data['description']) ?></textarea>
        <?php if (isset($errors['description'])): ?><span class="err"><?= e($errors['description']) ?></span><?php endif; ?>
    </label>

    <div class="form-actions">
        <button class="btn"><?= $item ? 'Save changes' : 'Save content' ?></button>
        <a class="btn btn-ghost" href="contents.php">Cancel</a>
    </div>
</form>
<?php page_end();
