<?php
require_once('../config.php');
startSession();
require_once('../controller/vetAuth.php');
vetRequire('growth.view');
require_once('../model/vetGrowthModel.php');
$pondId = (int)($_GET['pond'] ?? 0);
$summary = getGrowthSummary($pondId);
$deaths = getMortalityRecords($_GET);
$samples = getGrowthSamples($pondId);

$series = [];
foreach($samples as $s){ $series[$s['pond_name'] . ' - ' . $s['species_name']][] = $s; }
$today = vetToday();
function vetGet($key){ return isset($_GET[$key]) && is_string($_GET[$key]) ? $_GET[$key] : ''; }

$pageTitle = 'Growth & Mortality';
$activeMenu = 'vetGrowth';
require_once('include/header.php');
?>

<div class="container">
    <h1>Growth & Mortality</h1>
    <?php require_once('include/vetNav.php'); ?>
    <h3>Summary (estimates)</h3>
    <table>
        <tr><th>Pond</th><th>Species</th><th>Stock</th><th>Mortality %</th><th>Average g</th><th>Biomass kg</th><th>FCR</th></tr>
        <?php foreach($summary as $row): ?>
        <tr><td><?=e($row['pond_name'])?></td><td><?=e($row['species_name'])?></td><td><?=(int)$row['stock']?></td>
            <td class="<?=$row['rate'] > 5 ? 'overdue' : ''?>"><?=$row['rate']?>%
                <?php if($row['rate'] > 5): ?><a href="vetCases.php">Raise Vet Case</a><?php endif; ?></td>
            <td><?=e($row['avg_g'] ?? 'No sample yet')?></td><td><?=e($row['biomass'] ?? '-')?></td><td><?=e($row['fcr'] ?? 'Insufficient data')?></td></tr>
        <?php endforeach; ?>
    </table>

    <?php if(vetCan('growth.add')): ?>
    <h3>Add Mortality</h3>
    <form class="vet-form" method="post" action="../controller/vetGrowthController.php">
        <?=vetTokenField()?><input type="hidden" name="action" value="mortality">
        <label>Pond</label>
        <select name="pond_id" class="pond-select" required><option value="">Select Pond</option>
            <?php foreach(vetActivePonds() as $p): ?><option value="<?=(int)$p['id']?>"><?=e($p['pond_name'])?></option><?php endforeach; ?></select>
        <label>Species</label><select name="species_id" class="species-select" required><option value="">Select pond first</option></select>
        <label>Date</label><input type="date" name="record_date" value="<?=$today?>" max="<?=$today?>" required>
        <label>Dead count</label><input type="number" name="dead_count" min="1" required>
        <label>Cause</label><select name="cause"><?php foreach($vetDeathCauses as $c): ?><option><?=$c?></option><?php endforeach; ?></select>
        <label>Notes</label><input type="text" name="notes">
        <button type="submit" class="btn btn-primary">Save Mortality</button>
    </form>

    <h3>Add Growth Sample</h3>
    <form class="vet-form" method="post" action="../controller/vetGrowthController.php">
        <?=vetTokenField()?><input type="hidden" name="action" value="sample">
        <label>Pond</label>
        <select name="pond_id" class="pond-select" required><option value="">Select Pond</option>
            <?php foreach(vetActivePonds() as $p): ?><option value="<?=(int)$p['id']?>"><?=e($p['pond_name'])?></option><?php endforeach; ?></select>
        <label>Species</label><select name="species_id" class="species-select" required><option value="">Select pond first</option></select>
        <label>Date</label><input type="date" name="sample_date" value="<?=$today?>" max="<?=$today?>" required>
        <label>Sample size (fish)</label><input type="number" name="sample_size" min="1" required>
        <label>Total weight (kg)</label><input type="number" name="total_kg" step="0.01" min="0.01" required>
        <div class="check-list"><label><input type="checkbox" name="confirm_drop" value="1"> Confirm large weight drop</label></div>
        <button type="submit" class="btn btn-primary">Save Sample</button>
    </form>
    <?php endif; ?>

    <h3>Mortality Records</h3>
    <form class="vet-filter" method="get">
        <select name="pond"><option value="">All ponds</option>
            <?php foreach(vetAllPonds() as $p): ?><option value="<?=(int)$p['id']?>" <?=$pondId == $p['id'] ? 'selected' : ''?>><?=e($p['pond_name'])?></option><?php endforeach; ?></select>
        <select name="species"><option value="">All species</option>
            <?php foreach(vetSelect("SELECT id, species_name FROM species ORDER BY species_name") as $s): ?><option value="<?=(int)$s['id']?>" <?=vetGet('species') == $s['id'] ? 'selected' : ''?>><?=e($s['species_name'])?></option><?php endforeach; ?></select>
        <select name="cause"><option value="">All causes</option>
            <?php foreach($vetDeathCauses as $c): ?><option <?=vetGet('cause') == $c ? 'selected' : ''?>><?=$c?></option><?php endforeach; ?></select>
        From <input type="date" name="from" value="<?=e(vetGet('from'))?>"> To <input type="date" name="to" value="<?=e(vetGet('to'))?>">
        <button type="submit" class="btn btn-secondary btn-small">Filter</button>
    </form>
    <p>Total dead: <strong><?=array_sum(array_column($deaths, 'dead_count'))?></strong></p>
    <table>
        <tr><th>Date</th><th>Pond</th><th>Species</th><th>Dead</th><th>Cause</th><th>Notes</th></tr>
        <?php foreach($deaths as $m): ?>
        <tr><td><?=e($m['record_date'])?></td><td><?=e($m['pond_name'])?></td><td><?=e($m['species_name'])?></td><td><?=(int)$m['dead_count']?></td>
            <td><?php if(vetCan('growth.cause')): ?>
                <form class="vet-inline" method="post" action="../controller/vetGrowthController.php">
                    <?=vetTokenField()?><input type="hidden" name="action" value="cause"><input type="hidden" name="id" value="<?=(int)$m['id']?>">
                    <select name="cause"><?php foreach($vetDeathCauses as $c): ?><option <?=$m['cause'] == $c ? 'selected' : ''?>><?=$c?></option><?php endforeach; ?></select>
                    <button type="submit" class="btn btn-secondary btn-small">Update</button>
                </form>
                <?php else: ?><?=e($m['cause'])?><?php endif; ?></td>
            <td><?=e($m['notes'])?></td></tr>
        <?php endforeach; ?>
    </table>

    <h3>Growth History</h3>
    <p>Based on recorded samples</p>
    <?php if(count($samples) == 0): ?><div class="alert alert-info">No samples for this selection.</div><?php endif; ?>
    <?php foreach($series as $name => $points):
        $max = max(array_column($points, 'avg_g'));
        $line = '';
        foreach($points as $i => $point){
            $x = count($points) > 1 ? 10 + $i * 380 / (count($points) - 1) : 200;
            $y = 110 - $point['avg_g'] / $max * 100;
            $line .= round($x) . ',' . round($y) . ' ';
        } ?>
        <p><strong><?=e($name)?></strong> (highest <?=(float)$max?> g)</p>
        <svg class="growth-chart" viewBox="0 0 400 120">
            <polyline points="<?=trim($line)?>" fill="none" stroke="#287a50" stroke-width="2"/>
            <?php foreach(explode(' ', trim($line)) as $xy): list($x, $y) = explode(',', $xy); ?><circle cx="<?=$x?>" cy="<?=$y?>" r="3" fill="#287a50"/><?php endforeach; ?>
        </svg>
        <table>
            <tr><th>Date</th><th>Fish</th><th>Total kg</th><th>Average g</th></tr>
            <?php foreach($points as $s): ?><tr><td><?=e($s['sample_date'])?></td><td><?=(int)$s['sample_size']?></td><td><?=e($s['total_kg'])?></td><td><?=e($s['avg_g'])?></td></tr><?php endforeach; ?>
        </table>
    <?php endforeach; ?>
</div>

<script src="<?=BASE_URL?>asset/js/vetValidation.js"></script>
<?php require_once('include/footer.php'); ?>
