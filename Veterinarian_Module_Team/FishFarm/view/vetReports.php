<?php
require_once('../controller/vetReportController.php');

$pageTitle = 'Health Reports';
$activeMenu = 'vetReports';
require_once('include/header.php');
?>

<div class="container">
    <h1>Health Reports</h1>
    <?php require_once('include/vetNav.php'); ?>
    <form class="vet-filter" method="get">
        <select name="type"><?php foreach($reportTypes as $key => $label): ?><option value="<?=$key?>" <?=$type == $key ? 'selected' : ''?>><?=e($label)?></option><?php endforeach; ?></select>
        From <input type="date" name="from" value="<?=e($from)?>"> To <input type="date" name="to" value="<?=e($to)?>">
        <select name="pond"><option value="0">All ponds</option>
            <?php foreach(vetAllPonds() as $p): ?><option value="<?=(int)$p['id']?>" <?=$pondId == $p['id'] ? 'selected' : ''?>><?=e($p['pond_name'])?></option><?php endforeach; ?></select>
        <button type="submit" class="btn btn-primary btn-small">Show</button>
        <button type="submit" name="csv" value="1" class="btn btn-secondary btn-small">Export CSV</button>
        <button type="button" onclick="window.print()" class="btn btn-secondary btn-small">Print</button>
    </form>
    <?php if($reportError != ""): ?><div class="alert alert-error"><?=e($reportError)?></div><?php endif; ?>
    <?php foreach($tables as $table): ?>
        <h3><?=e($table[0])?></h3>
        <table>
            <tr><?php foreach($table[1] as $heading): ?><th><?=e($heading)?></th><?php endforeach; ?></tr>
            <?php foreach($table[2] as $row): ?><tr><?php foreach($row as $cell): ?><td><?=e($cell ?? '-')?></td><?php endforeach; ?></tr><?php endforeach; ?>
            <?php if(count($table[2]) == 0): ?><tr><td colspan="<?=count($table[1])?>">No data.</td></tr><?php endif; ?>
        </table>
    <?php endforeach; ?>
</div>

<script src="<?=BASE_URL?>asset/js/vetValidation.js"></script>
<?php require_once('include/footer.php'); ?>
