<?php
/**
 * Data Export & Import - table list
 *
 * @var array $tables  short table name => row count
 */
$tables = $tables ?? array();
$formats = array('csv' => 'CSV', 'xlsx' => 'XLSX', 'docx' => 'DOCX', 'pdf' => 'PDF');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-arrow-down-up me-2"></i><?= e(lang('export_import.title', 'Data Export & Import')) ?></h1>
</div>

<div class="alert alert-info d-flex align-items-start gap-2 py-2">
    <i class="bi bi-info-circle mt-1"></i>
    <div class="small">
        <?= e(lang('export_import.help', 'Export any table to CSV, XLSX, DOCX or PDF. Import CSV, XLSX or DOCX files - the first row must contain the column names.')) ?>
        <span class="d-block mt-1 text-muted">PDF: <?= e(lang('export_import.pdf_note', 'Latin text only (Arabic is exported with XLSX/DOCX/CSV).')) ?></span>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th><?= e(lang('export_import.table', 'Table')) ?></th>
                        <th><?= e(lang('export_import.rows', 'Rows')) ?></th>
                        <th class="text-end" style="width: 340px;"><?= e(lang('export_import.transfer', 'Transfer')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tables as $name => $count): ?>
                        <tr>
                            <td><code><?= e($name) ?></code></td>
                            <td><span class="badge bg-secondary"><?= number_format($count) ?></span></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                                            <i class="bi bi-download me-1"></i><?= e(lang('export.title', 'Export')) ?>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <?php foreach ($formats as $fmt => $label): ?>
                                                <li>
                                                    <a class="dropdown-item" href="<?= url('index.php?module=data_export&action=download&table=' . urlencode($name) . '&format=' . $fmt) ?>">
                                                        <i class="bi bi-file-earmark-arrow-down me-1"></i><?= e($label) ?>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= url('index.php?module=data_export&action=import&table=' . urlencode($name)) ?>">
                                        <i class="bi bi-upload me-1"></i><?= e(lang('import.title', 'Import')) ?>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
