<?php
require_once('../config.php');
startSession();
require_once('../controller/vetAuth.php');
vetRequire('rx.view');
require_once('../model/vetPrescriptionModel.php');
markMissedDoses();
$status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$prescriptions = getPrescriptions($status);
$selectedCase = (int)($_GET['case_id'] ?? 0);

$pageTitle = 'Prescriptions & Treatment';
$activeMenu = 'vetPrescriptions';
require_once('include/header.php');
?>

<div class="container">
    <h1>Prescriptions & Treatment</h1>
    <?php require_once('include/vetNav.php'); ?>
    <?php if(vetCan('rx.write')): ?>
    <h3>Create Prescription</h3>
    <form class="vet-form" method="post" action="../controller/vetPrescriptionController.php" onsubmit="return validatePrescriptionForm(this)">
        <?=vetTokenField()?><input type="hidden" name="action" value="create">
        <label>Case</label>
        <select name="case_id" required>
            <?php foreach(getVetCases([]) as $case): if(in_array($case['status'], ['Resolved','Closed'])){ continue; } ?>
            <option value="<?=(int)$case['id']?>" <?=$selectedCase == $case['id'] ? 'selected' : ''?>><?=vetCode('CASE', $case['id'])?> - <?=e($case['pond_name'])?> - <?=e($case['species_name'])?></option>
            <?php endforeach; ?>
        </select>
        <label>Medicine</label>
        <select name="item_id" required>
            <?php foreach(getMedicines() as $item): if(isExpired($item['expiry_date'])){ continue; } ?>
            <option value="<?=(int)$item['id']?>"><?=e($item['item_name'])?> (<?=e($item['quantity'] . ' ' . $item['unit'])?> in stock)</option>
            <?php endforeach; ?>
        </select>
        <label>Dose per application (item unit)</label><input type="number" name="dose_qty" step="0.01" min="0.01" required>
        <label>Times per day (1-4)</label><input type="number" name="per_day" min="1" max="4" value="1" required>
        <label>Duration in days (1-30)</label><input type="number" name="days" min="1" max="30" value="5" required>
        <label>Start date</label><input type="date" name="start_date" value="<?=vetToday()?>" required>
        <label>Withdrawal days (0-60)</label><input type="number" name="withdrawal_days" min="0" max="60" value="7" required>
        <label>Instructions</label><textarea name="instructions"></textarea>
        <p class="form-error"></p>
        <button type="submit" class="btn btn-primary">Save Draft</button>
    </form>
    <?php endif; ?>

    <h3>Prescription List</h3>
    <p><a href="vetPrescriptions.php">All</a>
    <?php foreach(['Draft','Issued','Acknowledged','In Progress','Completed','Cancelled'] as $s): ?> | <a href="?status=<?=urlencode($s)?>"><?=$s?></a><?php endforeach; ?></p>
    <table>
        <tr><th>Rx</th><th>Case</th><th>Pond</th><th>Medicine</th><th>Plan</th><th>Withdrawal ends</th><th>Status</th></tr>
        <?php foreach($prescriptions as $rx): ?>
        <tr>
            <td><a href="vetPrescriptionDetails.php?id=<?=(int)$rx['id']?>"><?=vetCode('RX', $rx['id'])?></a></td>
            <td><?=vetCode('CASE', $rx['case_id'])?></td><td><?=e($rx['pond_name'])?></td><td><?=e($rx['item_name'])?></td>
            <td><?=e($rx['dose_qty'] . ' ' . $rx['unit'])?> x <?=(int)$rx['per_day']?>/day x <?=(int)$rx['days']?> days</td>
            <td><?=$rx['status'] == 'Cancelled' ? '-' : e($rx['withdrawal_end'])?></td><td><?=e($rx['status'])?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(count($prescriptions) == 0): ?><tr><td colspan="7">No prescriptions.</td></tr><?php endif; ?>
    </table>
</div>

<script src="<?=BASE_URL?>asset/js/vetValidation.js"></script>
<?php require_once('include/footer.php'); ?>
