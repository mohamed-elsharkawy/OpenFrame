<?php
/**
 * Data Export & Import - import into a table
 *
 * @var string $table
 * @var array  $columnTypes
 * @var array  $importErrors
 * @var array|null $preview
 * @var array|null $summary
 * @var string $importUrl
 */
$importErrors = $importErrors ?? array();
$preview = $preview ?? null;
$summary = $summary ?? null;
$columnTypes = $columnTypes ?? array();
$importUrl = $importUrl ?? url('index.php?module=data_export');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-upload me-2"></i><?= e(lang('import.title', 'Import data')) ?> - <code><?= e($table) ?></code></h1>
    <a href="<?= url('index.php?module=data_export') ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i><?= e(lang('back', 'Back')) ?>
    </a>
</div>

<?php foreach ($importErrors as $error): ?>
    <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-1"></i><?= e($error) ?></div>
<?php endforeach; ?>

<?php if ($summary !== null): ?>
    <div class="alert alert-<?= $summary['failed'] ? 'warning' : 'success' ?>">
        <i class="bi bi-check-circle me-1"></i>
        <?= e(lang('import.done', 'Import finished')) ?>:
        <strong><?= (int) $summary['inserted'] ?></strong> <?= e(lang('import.inserted', 'rows inserted')) ?>,
        <strong><?= (int) $summary['failed'] ?></strong> <?= e(lang('import.failed', 'failed')) ?>.
        <a class="alert-link ms-2" href="<?= url('index.php?module=data_export&action=import&table=' . urlencode($table)) ?>"><?= e(lang('import.again', 'Import more')) ?></a>
    </div>
<?php endif; ?>

<?php if ($preview === null): ?>
    <div class="card">
        <div class="card-body">
            <form method="post" action="<?= e($importUrl) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="preview">
                <div class="mb-3">
                    <label class="form-label"><?= e(lang('import.file', 'File')) ?> (CSV, XLSX, DOCX)</label>
                    <input type="file" class="form-control" name="import_file" accept=".csv,.xlsx,.docx" required>
                    <div class="form-text">
                        <?= e(lang('import.header_help', 'The first row must contain the column names (field names or labels).')) ?>
                        <br><?= e(lang('export_import.table_columns', 'Columns of this table')) ?>:
                        <code><?= e(implode(', ', array_slice(array_keys($columnTypes), 0, 15))) ?><?= count($columnTypes) > 15 ? ', ...' : '' ?></code>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="bi bi-eye me-1"></i><?= e(lang('import.preview', 'Preview')) ?></button>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?= e(lang('import.preview', 'Preview')) ?>: <?= e($preview['file']) ?></h5>
            <span class="badge bg-info"><?= count($preview['records']) ?> <?= e(lang('import.rows', 'rows')) ?></span>
        </div>
        <div class="card-body">
            <p class="mb-2 small">
                <strong><?= e(lang('import.mapped', 'Matched columns')) ?>:</strong>
                <?php foreach ($preview['mapped'] as $column => $header): ?>
                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle"><?= e($header) ?> &rarr; <code><?= e($column) ?></code></span>
                <?php endforeach; ?>
            </p>
            <?php if (!empty($preview['ignored'])): ?>
                <p class="mb-2 small text-muted"><strong><?= e(lang('import.ignored', 'Ignored columns')) ?>:</strong> <?= e(implode(', ', $preview['ignored'])) ?></p>
            <?php endif; ?>

            <div class="table-responsive" style="max-height: 320px;">
                <table class="table table-sm table-striped mb-0">
                    <thead class="table-light" style="position: sticky; top: 0;">
                        <tr>
                            <?php foreach (array_keys($preview['mapped']) as $column): ?>
                                <th><code><?= e($column) ?></code></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($preview['records'], 0, 10) as $record): ?>
                            <tr>
                                <?php foreach (array_keys($preview['mapped']) as $column): ?>
                                    <td><?= e($record[$column] ?? '') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex gap-2">
            <form method="post" action="<?= e($importUrl) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="confirm">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-lg me-1"></i><?= e(lang('import.confirm', 'Import')) ?> <?= count($preview['records']) ?> <?= e(lang('import.rows', 'rows')) ?>
                </button>
            </form>
            <a href="<?= e($importUrl) ?>" class="btn btn-outline-secondary"><?= e(lang('cancel', 'Cancel')) ?></a>
        </div>
    </div>
<?php endif; ?>
