<?php
[$label, $color] = [
    'active' => ['Active', 'text-ok'],
    'expired' => ['Terminée', 'text-faint'],
    'cancelled' => ['Résiliée', 'text-danger'],
][$rental['state']];
?>
<span class="inline-flex items-center gap-2 font-mono text-xs <?= $color ?>"><span class="status-dot"></span><?= $label ?></span>
