<?php
require_once('../config.php');
startSession();
require_once('../controller/vetAuth.php');
vetRequire('dashboard');
require_once('../model/vetDashboardModel.php');
markMissedDoses();
$data = getVetDashboard();

$pageTitle = 'Veterinarian Dashboard';
$activeMenu = 'vetDashboard';
require_once('include/header.php');
?>

<div class="container">
    <h1>Veterinarian Dashboard</h1>
    <?php require_once('include/vetNav.php'); ?>
    <p>Welcome, <?=e($_SESSION['full_name'] ?? '')?> | Today: <?=e($data['today'])?></p>

    <div class="dashboard-cards">
        <div class="card"><h3>Open Cases</h3><div class="card-number"><?=$data['open_cases']?></div>
            <a href="vetCases.php" class="btn btn-secondary btn-small">View Cases</a></div>
        <div class="card"><h3>Critical Cases</h3><div class="card-number"><?=$data['critical_cases']?></div>
            <a href="vetCases.php?severity=Critical" class="btn btn-secondary btn-small">View</a></div>
        <div class="card"><h3>Follow-ups Due</h3><div class="card-number"><?=count($data['followups'])?></div></div>
        <div class="card"><h3>Ponds Under Treatment</h3><div class="card-number"><?=count($data['treatment'])?></div>
            <a href="vetPrescriptions.php" class="btn btn-secondary btn-small">View</a></div>
        <div class="card"><h3>Water Warnings</h3><div class="card-number"><?=count($data['warnings'])?></div>
            <a href="vetWaterHealth.php" class="btn btn-secondary btn-small">View</a></div>
    </div>

    <h3>Case Queue (top 5)</h3>
    <table>
        <tr><th>Case</th><th>Pond</th><th>Severity</th><th>Status</th></tr>
        <?php foreach($data['queue'] as $case): ?>
        <tr>
            <td><a href="vetCaseDetails.php?id=<?=(int)$case['id']?>"><?=vetCode('CASE', $case['id'])?></a></td>
            <td><?=e($case['pond_name'])?></td>
            <td><span class="sev sev-<?=e(strtolower($case['severity']))?>"><?=e($case['severity'])?></span></td>
            <td><?=e($case['status'])?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(count($data['queue']) == 0): ?><tr><td colspan="4">No open cases.</td></tr><?php endif; ?>
    </table>

    <h3>Follow-ups Due</h3>
    <?php foreach($data['followups'] as $case): ?>
        <p class="<?=$case['followup_date'] < $data['today'] ? 'overdue' : ''?>">
            <a href="vetCaseDetails.php?id=<?=(int)$case['id']?>"><?=vetCode('CASE', $case['id'])?></a>
            | <?=e($case['pond_name'])?> | <?=e($case['followup_date'])?></p>
    <?php endforeach; ?>
    <?php if(count($data['followups']) == 0): ?><div class="alert alert-info">Nothing due.</div><?php endif; ?>

    <h3>Ponds Under Treatment</h3>
    <?php foreach($data['treatment'] as $row): ?>
        <p><?=e($row['pond_name'])?> | withdrawal ends <?=e($row['end_date'])?></p>
    <?php endforeach; ?>
    <?php if(count($data['treatment']) == 0): ?><div class="alert alert-info">None.</div><?php endif; ?>

    <h3>Water Warnings</h3>
    <?php foreach($data['warnings'] as $row): ?>
        <p class="overdue"><?=e($row['pond_name'])?> (<?=e($row['test_date'])?>): <?=e(implode(', ', $row['warnings']))?></p>
    <?php endforeach; ?>
    <?php if(count($data['warnings']) == 0): ?><div class="alert alert-success">No warnings.</div><?php endif; ?>

    <h3>Upcoming Visits</h3>
    <?php foreach($data['visits'] as $visit): ?>
        <p><?=e($visit['visit_date'])?> <?=e($visit['visit_time'])?> | <?=e($visit['purpose'])?>
        <?php if($visit['visit_date'] == vetAddDays($data['today'], 1)): ?><strong>(Tomorrow)</strong><?php endif; ?></p>
    <?php endforeach; ?>
    <?php if(count($data['visits']) == 0): ?><div class="alert alert-info">No planned visits.</div><?php endif; ?>
</div>

<script src="<?=BASE_URL?>asset/js/vetValidation.js"></script>
<?php require_once('include/footer.php'); ?>
