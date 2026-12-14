<?php
/**
 * Ringkasan galat validasi entitas (aksesibel: role=alert). Dipakai semua formulir admin.
 * @var \Cake\View\View $this
 * @var \Cake\Datasource\EntityInterface $entity
 */
$messages = [];
foreach ($entity->getErrors() as $field => $errs) {
    foreach ((array)$errs as $msg) {
        if (is_string($msg)) {
            $messages[] = $msg;
        }
    }
}
if ($messages === []) {
    return;
}
?>
<div class="flash flash--error" role="alert"><ul><?php foreach ($messages as $m) : ?><li><?= h($m) ?></li><?php endforeach; ?></ul></div>
