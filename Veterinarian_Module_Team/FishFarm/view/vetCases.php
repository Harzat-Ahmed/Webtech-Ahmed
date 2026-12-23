<?php
require_once('../config.php');
startSession();
require_once('../controller/vetAuth.php');
vetRequire('case.view');
require_once('../model/vetCaseModel.php');
$cases = getVetCases($_GET, vetOwnerFilter());
$healthId = (int)($_GET['health_id'] ?? 0);
$health = $healthId > 0 ? vetRow("SELECT * FROM health_records WHERE id = ?", [$healthId]) : null;
function vetFilterValue($key){ return isset($_GET[$key]) && is_string($_GET[$key]) ? $_GET[$key] : ''; }

$pageTitle = 'Veterinary Cases';
$activeMenu = 'vetCases';
require_once('include/header.php');
?>

<div class="container">
    <h1>Veterinary Cases</h1>
    <?php require_once('include/vetNav.php'); ?>
    <?php if(vetCan('case.create')): ?>
    <h3>New Case</h3>
    <form class="vet-form" method="post" action="../controller/vetCaseController.php" onsubmit="return validateCaseForm(this)">
        <?=vetTokenField()?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="health_record_id" value="<?=(int)($health['id'] ?? 0)?>">
        <label>Pond</label>
        <select name="pond_id" class="pond-select" required>
            <option value="">Select Pond</option>
            <?php foreach(vetActivePonds() as $pond): ?>
            <option value="<?=(int)$pond['id']?>" <?=($health && $health['pond_id'] == $pond['id']) ? 'selected' : ''?>><?=e($pond['pond_name'])?></option>
            <?php endforeach; ?>
        </select>
        <label>Species</label>
        <select name="species_id" class="species-select" required><option value="">Select pond first</option></select>
        <label>Symptoms</label>
        <div class="check-list">
            <?php foreach($vetSymptoms as $symptom): ?>
            <label><input type="checkbox" name="symptoms[]" value="<?=e($symptom)?>"> <?=e($symptom)?></label>
            <?php endforeach; ?>
        </div>
        <label>Affected %</label>
        <input type="number" name="affected_pct" min="0" max="100" required>
        <label>Severity</label>
        <select name="severity">
            <?php foreach($vetSeverities as $severity): ?><option><?=$severity?></option><?php endforeach; ?>
        </select>
        <label>Description</label>
        <textarea name="description" required><?=e($health ? trim($health['symptom'] . ' ' . $health['description']) : '')?></textarea>
        <p class="form-error"></p>
        <button type="submit" class="btn btn-primary">Save Case</button>
    </form>
    <?php endif; ?>

    <h3>All Cases</h3>
    <form class="vet-filter" method="get">
        <input type="text" name="search" placeholder="CASE-0001" value="<?=e(vetFilterValue('search'))?>">
        <select name="status"><option value="">All status</option>
            <?php foreach($vetCaseStatuses as $status): ?><option <?=vetFilterValue('status') == $status ? 'selected' : ''?>><?=$status?></option><?php endforeach; ?></select>
        <select name="severity"><option value="">All severity</option>
            <?php foreach($vetSeverities as $severity): ?><option <?=vetFilterValue('severity') == $severity ? 'selected' : ''?>><?=$severity?></option><?php endforeach; ?></select>
        <select name="pond"><option value="">All ponds</option>
            <?php foreach(vetAllPonds() as $pond): ?><option value="<?=(int)$pond['id']?>" <?=vetFilterValue('pond') == $pond['id'] ? 'selected' : ''?>><?=e($pond['pond_name'])?></option><?php endforeach; ?></select>
        <select name="vet"><option value="">All vets</option>
            <?php foreach(vetVetList() as $vet): ?><option value="<?=(int)$vet['id']?>" <?=vetFilterValue('vet') == $vet['id'] ? 'selected' : ''?>><?=e($vet['full_name'])?></option><?php endforeach; ?></select>
        From <input type="date" name="from" value="<?=e(vetFilterValue('from'))?>">
        To <input type="date" name="to" value="<?=e(vetFilterValue('to'))?>">
        <button type="submit" class="btn btn-secondary btn-small">Filter</button>
        <a href="vetCases.php">Clear</a>
    </form>
    <table>
        <tr><th>Case</th><th>Pond</th><th>Species</th><th>Reported by</th><th>Date</th><th>Severity</th><th>Status</th><th>Vet</th></tr>
        <?php foreach($cases as $case): ?>
        <tr>
            <td><a href="vetCaseDetails.php?id=<?=(int)$case['id']?>"><?=vetCode('CASE', $case['id'])?></a></td>
            <td><?=e($case['pond_name'])?></td><td><?=e($case['species_name'])?></td><td><?=e($case['reporter'])?></td>
            <td><?=e($case['reported_date'])?></td>
            <td><span class="sev sev-<?=e(strtolower($case['severity']))?>"><?=e($case['severity'])?></span></td>
            <td><?=e($case['status'])?></td><td><?=e($case['vet_name'] ?? '-')?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(count($cases) == 0): ?><tr><td colspan="8">No cases found.</td></tr><?php endif; ?>
    </table>
</div>

<script src="<?=BASE_URL?>asset/js/vetValidation.js"></script>
<?php require_once('include/footer.php'); ?>
