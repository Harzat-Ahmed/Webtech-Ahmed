<?php
require_once('../config.php');
startSession();
require_once('../controller/vetAuth.php');
vetRequire('disease.view');
require_once('../model/vetDiseaseModel.php');
$diseases = getDiseases();
$edit = vetCan('disease.write') ? getDisease((int)($_GET['edit'] ?? 0)) : null;

$pageTitle = 'Disease Reference List';
$activeMenu = 'vetDiseases';
require_once('include/header.php');
?>

<div class="container">
    <h1>Disease Reference List</h1>
    <?php require_once('include/vetNav.php'); ?>
    <div class="alert alert-info">Reference list for demonstration - not veterinary advice</div>
    <?php if(vetCan('disease.write')): ?>
    <h3><?=$edit ? 'Edit Entry' : 'Add Entry'?></h3>
    <form class="vet-form" method="post" action="../controller/vetDiseaseController.php">
        <?=vetTokenField()?><input type="hidden" name="id" value="<?=(int)($edit['id'] ?? 0)?>">
        <label>Name</label><input type="text" name="disease_name" value="<?=e($edit['disease_name'] ?? '')?>" required>
        <label>Typical signs</label><input type="text" name="typical_signs" value="<?=e($edit['typical_signs'] ?? '')?>" required>
        <label>First checks</label><input type="text" name="first_checks" value="<?=e($edit['first_checks'] ?? '')?>" required>
        <button type="submit" class="btn btn-primary">Save</button>
    </form>
    <?php endif; ?>
    <table>
        <tr><th>Disease</th><th>Typical signs</th><th>First checks</th><th></th></tr>
        <?php foreach($diseases as $d): ?>
        <tr><td><?=e($d['disease_name'])?></td><td><?=e($d['typical_signs'])?></td><td><?=e($d['first_checks'])?></td>
            <td><?php if(vetCan('disease.write')): ?><a href="?edit=<?=(int)$d['id']?>">Edit</a><?php endif; ?></td></tr>
        <?php endforeach; ?>
    </table>
</div>

<script src="<?=BASE_URL?>asset/js/vetValidation.js"></script>
<?php require_once('include/footer.php'); ?>
