<link rel="stylesheet" href="<?=BASE_URL?>asset/css/vet.css">
<div class="vet-nav">
<?php
$vetMenu = ['vetDashboard' => ['dashboard', 'Vet Dashboard'], 'vetCases' => ['case.view', 'Cases'],
    'vetPrescriptions' => ['rx.view', 'Prescriptions'], 'vetVisits' => ['visit.view', 'Visits'],
    'vetDiseases' => ['disease.view', 'Disease List'], 'vetWaterHealth' => ['water.manage', 'Water & Health'],
    'vetGrowth' => ['growth.view', 'Growth & Mortality'], 'vetReports' => ['report.view', 'Reports']];
foreach($vetMenu as $file => $item):
    if(!vetCan($item[0])){ continue; }
?>
    <a href="<?=BASE_URL?>view/<?=$file?>.php" class="<?=basename($_SERVER['SCRIPT_NAME']) == $file . '.php' ? 'active' : ''?>"><?=$item[1]?></a>
<?php endforeach; ?>
</div>
<?php if(!empty($_SESSION['vet_success'])): ?>
    <div class="alert alert-success"><?=e($_SESSION['vet_success'])?></div>
<?php endif; ?>
<?php if(!empty($_SESSION['vet_error'])): ?>
    <div class="alert alert-error"><?=e($_SESSION['vet_error'])?></div>
<?php endif; ?>
<?php unset($_SESSION['vet_success'], $_SESSION['vet_error']); ?>
