<?php
require_once('../config.php');
startSession();
require_once('../controller/vetAuth.php');
vetRequire('case.view');
require_once('../model/vetPrescriptionModel.php');
require_once('../model/vetDiseaseModel.php');
$case = getVetCase((int)($_GET['id'] ?? 0), vetOwnerFilter());
if($case == null){
    header('location: vetCases.php');
    exit();
}
$events = getCaseEvents($case['id']);
$prescriptions = getPrescriptions('', (int)$case['id']);
$nextStatuses = getNextStatuses($case, vetUserId(), vetCan('case.diagnose'), vetRole() == 'admin', vetCan('case.assign'));
$hidden = vetTokenField() . '<input type="hidden" name="case_id" value="' . (int)$case['id'] . '">';

$pageTitle = 'Case Details';
$activeMenu = 'vetCases';
require_once('include/header.php');
?>

<div class="container">
    <h1>Case Details</h1>
    <?php require_once('include/vetNav.php'); ?>
    <h3><?=vetCode('CASE', $case['id'])?> - <?=e($case['pond_name'])?> (<?=e($case['species_name'])?>)</h3>
    <p><span class="sev sev-<?=e(strtolower($case['severity']))?>"><?=e($case['severity'])?></span> Status: <strong><?=e($case['status'])?></strong></p>
    <p>Reported by <?=e($case['reporter'])?> on <?=e($case['reported_date'])?> | <?=(int)$case['affected_pct']?>% affected | Vet: <?=e($case['vet_name'] ?? 'Not assigned')?></p>
    <p><strong>Symptoms:</strong> <?=e($case['symptoms'])?></p>
    <p><?=nl2br(e($case['description']))?></p>
    <p><a href="vetGrowth.php?pond=<?=(int)$case['pond_id']?>">Mortality and growth history</a>
       <?php if(vetCan('water.manage')): ?> | <a href="vetWaterHealth.php?pond=<?=(int)$case['pond_id']?>">Water history</a><?php endif; ?></p>

    <?php foreach($nextStatuses as $status): ?>
    <form class="vet-inline" method="post" action="../controller/vetCaseController.php">
        <?=$hidden?><input type="hidden" name="action" value="status">
        <button type="submit" name="status" value="<?=e($status)?>" class="btn btn-secondary btn-small">Move to <?=e($status)?></button>
    </form>
    <?php endforeach; ?>
    <?php if(vetCan('case.assign')): ?>
    <form class="vet-inline" method="post" action="../controller/vetCaseController.php">
        <?=$hidden?><input type="hidden" name="action" value="assign">
        <select name="vet_id"><?php foreach(vetVetList() as $vet): ?><option value="<?=(int)$vet['id']?>"><?=e($vet['full_name'])?></option><?php endforeach; ?></select>
        <button type="submit" class="btn btn-secondary btn-small">Assign Vet</button>
    </form>
    <?php endif; ?>

    <h3>Diagnosis</h3>
    <?php if($case['diagnosis']): ?>
        <p><strong><?=e($case['diagnosis'])?></strong> (<?=e($case['certainty'])?>) | Cause: <?=e($case['cause_category'])?> | Spread risk: <?=e($case['spread_risk'])?> | Lab test: <?=e($case['lab_test'])?></p>
        <p><?=nl2br(e($case['recommendation']))?></p>
    <?php else: ?>
        <div class="alert alert-info">Diagnosis: pending</div>
    <?php endif; ?>
    <?php if(vetCan('case.diagnose') && $case['status'] != 'Closed'): ?>
    <form class="vet-form" method="post" action="../controller/vetCaseController.php" onsubmit="return validateDiagnosisForm(this)">
        <?=$hidden?><input type="hidden" name="action" value="diagnosis">
        <label>Diagnosis</label>
        <input type="text" name="diagnosis" list="diseaseList" value="<?=e($case['diagnosis'])?>" required>
        <datalist id="diseaseList"><?php foreach(getDiseases() as $d): ?><option value="<?=e($d['disease_name'])?>"><?php endforeach; ?></datalist>
        <label>Certainty</label>
        <select name="certainty"><?php foreach(['Suspected','Confirmed'] as $v): ?><option <?=$case['certainty'] == $v ? 'selected' : ''?>><?=$v?></option><?php endforeach; ?></select>
        <label>Cause category</label>
        <select name="cause_category"><?php foreach($vetCauses as $v): ?><option <?=$case['cause_category'] == $v ? 'selected' : ''?>><?=$v?></option><?php endforeach; ?></select>
        <label>Risk of spread</label>
        <select name="spread_risk"><?php foreach(['Low','Medium','High'] as $v): ?><option <?=$case['spread_risk'] == $v ? 'selected' : ''?>><?=$v?></option><?php endforeach; ?></select>
        <label>Lab test needed</label>
        <select name="lab_test"><?php foreach(['No','Yes'] as $v): ?><option <?=$case['lab_test'] == $v ? 'selected' : ''?>><?=$v?></option><?php endforeach; ?></select>
        <label>Recommendation</label>
        <textarea name="recommendation" required><?=e($case['recommendation'])?></textarea>
        <p class="form-error"></p>
        <button type="submit" class="btn btn-primary">Save Diagnosis</button>
    </form>
    <?php endif; ?>

    <h3>Prescriptions</h3>
    <?php foreach($prescriptions as $rx): ?>
        <p><a href="vetPrescriptionDetails.php?id=<?=(int)$rx['id']?>"><?=vetCode('RX', $rx['id'])?></a> | <?=e($rx['item_name'])?> | <?=e($rx['status'])?></p>
    <?php endforeach; ?>
    <?php if(vetCan('rx.write') && !in_array($case['status'], ['Resolved','Closed'])): ?>
        <a href="vetPrescriptions.php?case_id=<?=(int)$case['id']?>" class="btn btn-primary btn-small">Create Prescription</a>
    <?php endif; ?>

    <h3>Outcome and Follow-up</h3>
    <p>Outcome: <?=e($case['outcome'] ?? 'Not recorded')?> | Follow-up: <?=e($case['followup_date'] ?? '-')?></p>
    <?php if(vetCan('case.diagnose') && $case['status'] != 'Closed'): ?>
    <form class="vet-inline" method="post" action="../controller/vetCaseController.php">
        <?=$hidden?><input type="hidden" name="action" value="outcome">
        <select name="outcome"><?php foreach($vetOutcomes as $v): ?><option <?=$case['outcome'] == $v ? 'selected' : ''?>><?=$v?></option><?php endforeach; ?></select>
        <input type="date" name="followup_date" value="<?=e($case['followup_date'])?>" min="<?=vetToday()?>">
        <button type="submit" class="btn btn-secondary btn-small">Save Outcome</button>
    </form>
    <?php endif; ?>

    <h3>Timeline</h3>
    <form class="vet-inline" method="post" action="../controller/vetCaseController.php">
        <?=$hidden?><input type="hidden" name="action" value="comment">
        <input type="text" name="comment" placeholder="Add comment" minlength="3" required>
        <button type="submit" class="btn btn-secondary btn-small">Add</button>
    </form>
    <table>
        <tr><th>Time</th><th>Type</th><th>Details</th><th>By</th></tr>
        <?php foreach($events as $event): ?>
        <tr><td><?=e($event['created_at'])?></td><td><?=e($event['event_type'])?></td><td><?=e($event['details'])?></td><td><?=e($event['full_name'])?></td></tr>
        <?php endforeach; ?>
    </table>
</div>

<script src="<?=BASE_URL?>asset/js/vetValidation.js"></script>
<?php require_once('include/footer.php'); ?>
