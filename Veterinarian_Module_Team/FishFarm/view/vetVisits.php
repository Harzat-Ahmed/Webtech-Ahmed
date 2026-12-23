<?php
require_once('../config.php');
startSession();
require_once('../controller/vetAuth.php');
vetRequire('visit.view');
require_once('../model/vetVisitModel.php');
$visits = getVisits();

$pageTitle = 'Vet Visit Schedule';
$activeMenu = 'vetVisits';
require_once('include/header.php');
?>

<div class="container">
    <h1>Vet Visit Schedule</h1>
    <?php require_once('include/vetNav.php'); ?>
    <?php if(vetCan('visit.write')): ?>
    <h3>Add Visit</h3>
    <form class="vet-form" method="post" action="../controller/vetVisitController.php" onsubmit="return validateVisitForm(this)">
        <?=vetTokenField()?><input type="hidden" name="action" value="create">
        <label>Date</label><input type="date" name="visit_date" min="<?=vetToday()?>" required>
        <label>Time</label><input type="time" name="visit_time" required>
        <label>Vet</label>
        <select name="vet_id"><?php foreach(vetVetList() as $vet): ?><option value="<?=(int)$vet['id']?>" <?=$vet['id'] == vetUserId() ? 'selected' : ''?>><?=e($vet['full_name'])?></option><?php endforeach; ?></select>
        <label>Ponds</label>
        <div class="check-list"><?php foreach(vetActivePonds() as $pond): ?><label><input type="checkbox" name="ponds[]" value="<?=(int)$pond['id']?>"> <?=e($pond['pond_name'])?></label><?php endforeach; ?></div>
        <label>Purpose</label><input type="text" name="purpose" required>
        <label>Notes</label><textarea name="notes"></textarea>
        <p class="form-error"></p>
        <button type="submit" class="btn btn-primary">Schedule Visit</button>
    </form>
    <?php endif; ?>

    <h3>Visits</h3>
    <table>
        <tr><th>Visit</th><th>Date and time</th><th>Vet</th><th>Ponds</th><th>Purpose</th><th>Status / notes</th></tr>
        <?php foreach($visits as $visit): ?>
        <tr>
            <td><?=vetCode('VS', $visit['id'])?></td>
            <td><?=e($visit['visit_date'] . ' ' . $visit['visit_time'])?>
                <?php if($visit['status'] == 'Planned' && $visit['visit_date'] == vetAddDays(vetToday(), 1)): ?><strong>(Tomorrow)</strong><?php endif; ?></td>
            <td><?=e($visit['vet_name'])?></td><td><?=e($visit['ponds'])?></td><td><?=e($visit['purpose'])?></td>
            <td>
            <?php if(vetCan('visit.write')): ?>
                <form class="vet-inline" method="post" action="../controller/vetVisitController.php">
                    <?=vetTokenField()?><input type="hidden" name="id" value="<?=(int)$visit['id']?>">
                    <select name="status"><?php foreach(['Planned','Done','Cancelled'] as $s): ?><option <?=$visit['status'] == $s ? 'selected' : ''?>><?=$s?></option><?php endforeach; ?></select>
                    <input type="text" name="notes" value="<?=e($visit['notes'])?>">
                    <button type="submit" class="btn btn-secondary btn-small">Save</button>
                </form>
            <?php else: ?><?=e($visit['status'])?> <?=e($visit['notes'])?><?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if(count($visits) == 0): ?><tr><td colspan="6">No visits yet.</td></tr><?php endif; ?>
    </table>
</div>

<script src="<?=BASE_URL?>asset/js/vetValidation.js"></script>
<?php require_once('include/footer.php'); ?>
