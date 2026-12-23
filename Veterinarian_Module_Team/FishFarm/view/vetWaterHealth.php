<?php
require_once('../config.php');
startSession();
require_once('../controller/vetAuth.php');
vetRequire('water.manage');
require_once('../model/vetWaterModel.php');
$pondId = (int)($_GET['pond'] ?? 0);
$tests = getWaterTests($pondId);
$records = getHealthRecords($pondId);
$treatments = getTreatments($pondId);
$allRecords = getHealthRecords(0);
$editTest = vetRow("SELECT * FROM water_tests WHERE id = ?", [(int)($_GET['edit_test'] ?? 0)]);
$editHealth = vetRow("SELECT * FROM health_records WHERE id = ?", [(int)($_GET['edit_health'] ?? 0)]);
$editTreatment = vetRow("SELECT * FROM treatments WHERE id = ?", [(int)($_GET['edit_treatment'] ?? 0)]);
$today = vetToday();
$ponds = vetAllPonds();
function vetPondOptions($ponds, $selected){
    foreach($ponds as $pond){
        echo '<option value="' . (int)$pond['id'] . '"' . ($selected == $pond['id'] ? ' selected' : '') . '>' . e($pond['pond_name']) . '</option>';
    }
}

$pageTitle = 'Water Quality & Health';
$activeMenu = 'vetWaterHealth';
require_once('include/header.php');
?>

<div class="container">
    <h1>Water Quality & Health</h1>
    <?php require_once('include/vetNav.php'); ?>
    <form class="vet-filter" method="get">
        <select name="pond"><option value="0">All ponds</option><?php vetPondOptions($ponds, $pondId); ?></select>
        <button type="submit" class="btn btn-secondary btn-small">Show</button>
    </form>

    <h3><?=$editTest ? 'Edit' : 'Add'?> Water Test</h3>
    <form class="vet-form" method="post" action="../controller/vetWaterController.php" onsubmit="return validateWaterForm(this)">
        <?=vetTokenField()?><input type="hidden" name="action" value="water"><input type="hidden" name="id" value="<?=(int)($editTest['id'] ?? 0)?>">
        <label>Pond</label><select name="pond_id" required><?php vetPondOptions($ponds, $editTest['pond_id'] ?? $pondId); ?></select>
        <label>Date</label><input type="date" name="test_date" value="<?=e($editTest['test_date'] ?? $today)?>" max="<?=$today?>" required>
        <label>pH</label><input type="number" name="ph" step="0.1" min="0" max="14" value="<?=e($editTest['ph'] ?? '')?>" required>
        <label>Temperature (C)</label><input type="number" name="temperature" step="0.1" value="<?=e($editTest['temperature'] ?? '')?>" required>
        <label>Dissolved oxygen (mg/L)</label><input type="number" name="dissolved_oxygen" step="0.1" min="0" value="<?=e($editTest['dissolved_oxygen'] ?? '')?>" required>
        <label>Next test date</label><input type="date" name="next_test_date" value="<?=e($editTest['next_test_date'] ?? '')?>">
        <p class="form-error"></p>
        <button type="submit" class="btn btn-primary">Save Water Test</button>
    </form>

    <table>
        <tr><th>Date</th><th>Pond</th><th>pH</th><th>Temp</th><th>Oxygen</th><th>Next test</th><th>Warnings</th><th></th></tr>
        <?php foreach($tests as $t): ?>
        <tr><td><?=e($t['test_date'])?></td><td><?=e($t['pond_name'])?></td><td><?=e($t['ph'])?></td><td><?=e($t['temperature'])?></td><td><?=e($t['dissolved_oxygen'])?></td>
            <td><?=e($t['next_test_date'])?> <?php if($t['next_test_date'] && $t['next_test_date'] < $today): ?><span class="overdue">Overdue</span><?php endif; ?></td>
            <td class="overdue"><?=e(implode(', ', getWaterWarnings($t)))?></td>
            <td><a href="?pond=<?=$pondId?>&edit_test=<?=(int)$t['id']?>">Edit</a></td></tr>
        <?php endforeach; ?>
    </table>

    <h3><?=$editHealth ? 'Edit' : 'Add'?> Health Observation</h3>
    <form class="vet-form" method="post" action="../controller/vetWaterController.php">
        <?=vetTokenField()?><input type="hidden" name="action" value="health"><input type="hidden" name="id" value="<?=(int)($editHealth['id'] ?? 0)?>">
        <label>Pond</label><select name="pond_id" required><?php vetPondOptions($ponds, $editHealth['pond_id'] ?? $pondId); ?></select>
        <label>Date</label><input type="date" name="record_date" value="<?=e($editHealth['record_date'] ?? $today)?>" max="<?=$today?>" required>
        <label>Symptom</label><input type="text" name="symptom" value="<?=e($editHealth['symptom'] ?? '')?>" required>
        <label>Description</label><textarea name="description"><?=e($editHealth['description'] ?? '')?></textarea>
        <button type="submit" class="btn btn-primary">Save Observation</button>
    </form>

    <table>
        <tr><th>Date</th><th>Pond</th><th>Symptom</th><th>Description</th><th></th></tr>
        <?php foreach($records as $r): ?>
        <tr><td><?=e($r['record_date'])?></td><td><?=e($r['pond_name'])?></td><td><?=e($r['symptom'])?></td><td><?=e($r['description'])?></td>
            <td><a href="?pond=<?=$pondId?>&edit_health=<?=(int)$r['id']?>">Edit</a> |
            <?php if($r['case_id']): ?><a href="vetCaseDetails.php?id=<?=(int)$r['case_id']?>">View Case</a>
            <?php else: ?><a href="vetCases.php?health_id=<?=(int)$r['id']?>">Open Case</a><?php endif; ?></td></tr>
        <?php endforeach; ?>
    </table>

    <h3><?=$editTreatment ? 'Edit' : 'Add'?> Treatment</h3>
    <form class="vet-form" method="post" action="../controller/vetWaterController.php">
        <?=vetTokenField()?><input type="hidden" name="action" value="treatment"><input type="hidden" name="id" value="<?=(int)($editTreatment['id'] ?? 0)?>">
        <label>Health observation</label>
        <select name="health_record_id" required>
            <?php foreach($allRecords as $r): ?>
            <option value="<?=(int)$r['id']?>" <?=($editTreatment && $editTreatment['health_record_id'] == $r['id']) ? 'selected' : ''?>><?=e($r['record_date'] . ' - ' . $r['pond_name'] . ' - ' . $r['symptom'])?></option>
            <?php endforeach; ?>
        </select>
        <label>Treatment</label><textarea name="treatment" required><?=e($editTreatment['treatment'] ?? '')?></textarea>
        <label>Treatment date</label><input type="date" name="treatment_date" value="<?=e($editTreatment['treatment_date'] ?? $today)?>" max="<?=$today?>" required>
        <label>Follow-up date</label><input type="date" name="followup_date" value="<?=e($editTreatment['followup_date'] ?? '')?>">
        <button type="submit" class="btn btn-primary">Save Treatment</button>
    </form>

    <table>
        <tr><th>Date</th><th>Pond</th><th>Symptom</th><th>Treatment</th><th>Follow-up</th><th></th></tr>
        <?php foreach($treatments as $t): ?>
        <tr><td><?=e($t['treatment_date'])?></td><td><?=e($t['pond_name'])?></td><td><?=e($t['symptom'])?></td><td><?=e($t['treatment'])?></td><td><?=e($t['followup_date'])?></td>
            <td><a href="?pond=<?=$pondId?>&edit_treatment=<?=(int)$t['id']?>">Edit</a></td></tr>
        <?php endforeach; ?>
    </table>
</div>

<script src="<?=BASE_URL?>asset/js/vetValidation.js"></script>
<?php require_once('include/footer.php'); ?>
