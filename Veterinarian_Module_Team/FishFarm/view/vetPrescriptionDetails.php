<?php
require_once('../config.php');
startSession();
require_once('../controller/vetAuth.php');
vetRequire('rx.view');
require_once('../model/vetPrescriptionModel.php');
markMissedDoses();
$rx = getPrescription((int)($_GET['id'] ?? 0));
if($rx == null){
    header('location: vetPrescriptions.php');
    exit();
}
$doses = getDoses($rx['id']);
$shortfall = getShortfall($rx);
$active = in_array($rx['status'], ['Issued','Acknowledged','In Progress']);
$hidden = vetTokenField() . '<input type="hidden" name="prescription_id" value="' . (int)$rx['id'] . '">';
function vetActionButton($hidden, $action, $label){
    echo '<form class="vet-inline" method="post" action="../controller/vetPrescriptionController.php">' . $hidden
        . '<button type="submit" name="action" value="' . $action . '" class="btn btn-secondary btn-small">' . $label . '</button></form>';
}

$pageTitle = 'Prescription Details';
$activeMenu = 'vetPrescriptions';
require_once('include/header.php');
?>

<div class="container">
    <h1>Prescription Details</h1>
    <?php require_once('include/vetNav.php'); ?>
    <h3><?=vetCode('RX', $rx['id'])?> - <?=e($rx['item_name'])?></h3>
    <p>Status: <strong><?=e($rx['status'])?></strong> <?=$rx['emergency'] ? '<span class="sev sev-critical">Emergency</span>' : ''?></p>
    <p><a href="vetCaseDetails.php?id=<?=(int)$rx['case_id']?>"><?=vetCode('CASE', $rx['case_id'])?></a> | <?=e($rx['pond_name'])?></p>
    <p><?=e($rx['dose_qty'] . ' ' . $rx['unit'])?> x <?=(int)$rx['per_day']?>/day x <?=(int)$rx['days']?> days from <?=e($rx['start_date'])?></p>
    <p>Withdrawal: <?=(int)$rx['withdrawal_days']?> days, ends <strong><?=$rx['status'] == 'Cancelled' ? '-' : e($rx['withdrawal_end'])?></strong></p>
    <p><?=nl2br(e($rx['instructions']))?></p>

    <?php
    if(vetCan('rx.write') && $rx['status'] == 'Draft'){ vetActionButton($hidden, 'issue', 'Issue'); }
    if(vetCan('rx.ack') && $rx['status'] == 'Issued'){ vetActionButton($hidden, 'ack', 'Acknowledge'); }
    if(vetCan('rx.write') && $rx['status'] == 'Issued' && !$rx['emergency'] && $rx['severity'] == 'Critical'){ vetActionButton($hidden, 'emergency', 'Flag Emergency'); }
    if(vetCan('rx.write') && ($active || $rx['status'] == 'Draft')){ vetActionButton($hidden, 'cancel', 'Cancel Plan'); }
    ?>
    <?php if(vetCan('rx.write') && $active): ?>
    <form class="vet-inline" method="post" action="../controller/vetPrescriptionController.php">
        <?=$hidden?><input type="number" name="extra_days" min="1" max="30" placeholder="days" required>
        <button type="submit" name="action" value="extend" class="btn btn-secondary btn-small">Extend</button>
    </form>
    <?php endif; ?>

    <?php if($shortfall > 0 && ($active || $rx['status'] == 'Draft')): ?>
        <div class="alert alert-error">Medicine short by <?=e($shortfall . ' ' . $rx['unit'])?></div>
        <?php if(hasPurchaseRequest($rx['id'])): ?><p>Purchase requested.</p>
        <?php elseif(vetCan('rx.write') || vetCan('rx.ack')): vetActionButton($hidden, 'purchase', 'Request Purchase'); endif; ?>
    <?php endif; ?>

    <h3>Dose Schedule</h3>
    <table>
        <tr><th>Date</th><th>Time</th><th>Planned</th><th>Status</th><th>Given</th><th>Action</th></tr>
        <?php foreach($doses as $dose): ?>
        <tr>
            <td><?=e($dose['dose_date'])?></td><td><?=e($dose['time_slot'])?></td><td><?=e($dose['planned_qty'])?></td><td><?=e($dose['status'])?></td>
            <td><?php if($dose['status'] == 'Given'): ?><?=e($dose['given_qty'])?> by <?=e($dose['full_name'])?>, <?=e($dose['given_at'])?><br><small><?=e($dose['note'])?></small><?php endif; ?></td>
            <td>
            <?php if($dose['status'] == 'Pending' && $dose['dose_date'] <= vetToday() && canGiveDose($rx) && vetCan('dose.give')): ?>
                <form class="vet-inline" method="post" action="../controller/vetPrescriptionController.php">
                    <?=$hidden?><input type="hidden" name="dose_id" value="<?=(int)$dose['id']?>">
                    <input type="number" name="qty" step="0.01" min="0.01" value="<?=e($dose['planned_qty'])?>" required>
                    <input type="text" name="note" placeholder="note">
                    <button type="submit" name="action" value="give" class="btn btn-primary btn-small">Give</button>
                </form>
            <?php elseif($dose['status'] == 'Given' && vetCan('rx.write')): ?>
                <form class="vet-inline" method="post" action="../controller/vetPrescriptionController.php">
                    <?=$hidden?><input type="hidden" name="dose_id" value="<?=(int)$dose['id']?>">
                    <input type="number" name="qty" step="0.01" min="0.01" value="<?=e($dose['given_qty'])?>" required>
                    <input type="text" name="reason" placeholder="reason" required>
                    <button type="submit" name="action" value="correct" class="btn btn-secondary btn-small">Correct</button>
                </form>
            <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if(count($doses) == 0): ?><tr><td colspan="6">Doses are created when the plan is issued.</td></tr><?php endif; ?>
    </table>
</div>

<script src="<?=BASE_URL?>asset/js/vetValidation.js"></script>
<?php require_once('include/footer.php'); ?>
