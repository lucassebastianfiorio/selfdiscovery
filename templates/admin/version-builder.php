<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Security;

$app = App::getInstance();
$isDraft = ($version['status'] ?? '') === 'draft';
?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <div>
        <h1 style="margin:0;"><?php echo Security::e((string)$version['slug']); ?> — v<?php echo (int)$version['version_number']; ?></h1>
        <p class="text-muted" style="margin:0;">Status: <strong><?php echo Security::e(strtoupper((string)$version['status'])); ?></strong> &middot; Algorithm: <code><?php echo Security::e((string)$version['scoring_algorithm']); ?></code></p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <?php if (!$isDraft): ?>
            <form method="post" action="<?php echo Security::e($app->url('/admin/versions/' . $version['id'] . '/clone')); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <button type="submit" class="btn btn-outline btn-sm">Clone to New Draft</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?php echo Security::e($app->url('/admin/versions/' . $version['id'] . '/publish')); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <button type="submit" class="btn btn-primary btn-sm" <?php echo !empty($validationErrors) ? 'disabled' : ''; ?>>Publish Version</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($validationErrors)): ?>
    <div class="alert alert-error">
        <strong>Pre-publication Validation Errors (must fix before publishing):</strong>
        <ul style="margin:8px 0 0; padding-left:18px;">
            <?php foreach ($validationErrors as $err): ?>
                <li><?php echo Security::e((string)$err); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success">All pre-publication validation checks passed.</div>
<?php endif; ?>

<div class="admin-grid-2">
    <div class="card">
        <h2>Dimensions (<?php echo count($dimensions); ?>)</h2>
        <table class="data-table">
            <thead><tr><th>Code</th><th>EN</th><th>ES</th><th>Color</th></tr></thead>
            <tbody>
                <?php foreach ($dimensions as $d): ?>
                    <tr>
                        <td><code><?php echo Security::e((string)$d['code']); ?></code></td>
                        <td><?php echo Security::e((string)$d['name_en']); ?></td>
                        <td><?php echo Security::e((string)$d['name_es']); ?></td>
                        <td><span style="display:inline-block;width:16px;height:16px;border-radius:4px;background:<?php echo Security::e((string)$d['color_hex']); ?>;"></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($isDraft): ?>
            <h3 style="margin-top:20px;">Add Dimension</h3>
            <form method="post" action="<?php echo Security::e($app->url('/admin/versions/' . $version['id'] . '/dimensions')); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <div class="form-field"><label class="form-label">Code</label><input class="form-input" name="code" required placeholder="SEC"></div>
                <div class="form-field"><label class="form-label">Color Hex</label><input class="form-input" name="color_hex" value="#6258E8"></div>
                <div class="form-field"><label class="form-label">Name (EN)</label><input class="form-input" name="name_en" required></div>
                <div class="form-field"><label class="form-label">Name (ES)</label><input class="form-input" name="name_es" required></div>
                <div class="form-field"><label class="form-label">Teaser (EN)</label><textarea class="form-input" name="teaser_en" required></textarea></div>
                <div class="form-field"><label class="form-label">Teaser (ES)</label><textarea class="form-input" name="teaser_es" required></textarea></div>
                <button type="submit" class="btn btn-outline btn-sm">Add Dimension</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Variants &amp; Questions</h2>
        <table class="data-table" style="margin-bottom: 16px;">
            <thead><tr><th>Variant</th><th>Slug</th><th>Questions</th><th>Default</th></tr></thead>
            <tbody>
                <?php foreach ($variants as $v): ?>
                    <?php $isDef = (int)($v['is_default'] ?? 0) === 1; ?>
                    <tr>
                        <td><strong><?php echo Security::e((string)$v['name']); ?></strong></td>
                        <td><code><?php echo Security::e((string)$v['slug']); ?></code></td>
                        <td><?php echo count($questionsByVariant[(int)$v['id']] ?? []); ?></td>
                        <td>
                            <?php if ($isDef): ?>
                                <span class="badge" style="margin:0;">Default</span>
                            <?php else: ?>
                                <form method="post" action="<?php echo Security::e($app->url('/admin/versions/' . $version['id'] . '/variants/default')); ?>" class="inline-form">
                                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                    <input type="hidden" name="variant_id" value="<?php echo (int)$v['id']; ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">Set Default</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($isDraft && !empty($variants)): ?>
            <h3 style="margin-top:20px;">Add Question to Draft</h3>
            <form method="post" action="<?php echo Security::e($app->url('/admin/versions/' . $version['id'] . '/questions')); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <div class="form-field">
                    <label class="form-label">Variant</label>
                    <select class="form-input" name="variant_id">
                        <?php foreach ($variants as $v): ?>
                            <option value="<?php echo (int)$v['id']; ?>"><?php echo Security::e((string)$v['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label class="form-label">Question Type</label>
                    <select class="form-input" name="question_type">
                        <option value="single_choice">single_choice</option>
                        <option value="multiple_choice">multiple_choice</option>
                        <option value="scale">scale (1-5)</option>
                        <option value="binary">binary</option>
                        <option value="weighted">weighted</option>
                    </select>
                </div>
                <div class="form-field"><label class="form-label">Question Text (EN)</label><input class="form-input" name="text_en"></div>
                <div class="form-field"><label class="form-label">Question Text (ES)</label><input class="form-input" name="text_es"></div>
                <div class="form-field"><label class="form-label">Option A (EN / ES / Dim Code)</label>
                    <input class="form-input" name="opt_a_en" placeholder="Option A EN" style="margin-bottom:6px;">
                    <input class="form-input" name="opt_a_es" placeholder="Option A ES" style="margin-bottom:6px;">
                    <input class="form-input" name="dim_a" placeholder="Dimension code (e.g. W)">
                </div>
                <div class="form-field"><label class="form-label">Option B (EN / ES / Dim Code)</label>
                    <input class="form-input" name="opt_b_en" placeholder="Option B EN" style="margin-bottom:6px;">
                    <input class="form-input" name="opt_b_es" placeholder="Option B ES" style="margin-bottom:6px;">
                    <input class="form-input" name="dim_b" placeholder="Dimension code (e.g. Q)">
                </div>
                <button type="submit" class="btn btn-outline btn-sm">Add Question</button>
            </form>
        <?php endif; ?>
    </div>
</div>

