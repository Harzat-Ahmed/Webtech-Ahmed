<?php
require_once(__DIR__ . '/vetCommonModel.php');

$vetDeathCauses = ['Disease','Low oxygen','Predation','Handling','Temperature stress','Unknown','Other'];

function getMortalityRate($pondId, $speciesId){
    $p = [(int)$pondId, (int)$speciesId];
    $stocked = (int)vetValue("SELECT SUM(fingerling_count) FROM stockings WHERE pond_id = ? AND species_id = ?", $p);
    $dead = (int)vetValue("SELECT SUM(dead_count) FROM mortality_records WHERE pond_id = ? AND species_id = ?", $p);
    return $stocked > 0 ? round($dead / $stocked * 100, 2) : 0;
}

function getMortalityRecords($filter){
    $sql = "SELECT m.*, p.pond_name, sp.species_name FROM mortality_records m
        JOIN ponds p ON m.pond_id = p.id JOIN species sp ON m.species_id = sp.id WHERE 1 = 1";
    $params = [];
    $conditions = ['pond' => 'm.pond_id = ?', 'species' => 'm.species_id = ?', 'cause' => 'm.cause = ?',
        'from' => 'm.record_date >= ?', 'to' => 'm.record_date <= ?'];
    foreach($conditions as $key => $condition){
        if(!empty($filter[$key]) && is_string($filter[$key])){
            $sql .= " AND " . $condition;
            array_push($params, $filter[$key]);
        }
    }
    return vetSelect($sql . " ORDER BY m.record_date DESC, m.id DESC", $params);
}

function getGrowthSamples($pondId){
    $sql = "SELECT g.*, p.pond_name, sp.species_name FROM growth_samples g
        JOIN ponds p ON g.pond_id = p.id JOIN species sp ON g.species_id = sp.id";
    if($pondId > 0){ return vetSelect($sql . " WHERE g.pond_id = ? ORDER BY g.sample_date, g.id", [(int)$pondId]); }
    return vetSelect($sql . " ORDER BY g.sample_date, g.id");
}

function saveMortality($data, $userId){
    global $vetDeathCauses;
    $pondId = (int)($data['pond_id'] ?? 0);
    $speciesId = (int)($data['species_id'] ?? 0);
    $date = $data['record_date'] ?? '';
    $dead = $data['dead_count'] ?? '';
    $cause = $data['cause'] ?? '';

    if(!vetIsActivePond($pondId) || !vetIsPondSpecies($pondId, $speciesId)){ return "Select a pond and a species stocked in it!"; }
    if(!vetIsDate($date) || $date > vetToday()){ return "Date cannot be in the future!"; }
    $stock = vetStockEstimate($pondId, $speciesId);
    if(!ctype_digit($dead) || $dead < 1 || $dead > $stock){ return "Dead count must be between 1 and the stock estimate (" . max(0, $stock) . ")!"; }
    if(!in_array($cause, $vetDeathCauses)){ return "Select a cause!"; }

    vetRun("INSERT INTO mortality_records (pond_id, species_id, record_date, dead_count, cause, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$pondId, $speciesId, $date, (int)$dead, $cause, trim($data['notes'] ?? ''), (int)$userId]);
    return "";
}

function updateDeathCause($id, $cause){
    global $vetDeathCauses;
    if(!in_array($cause, $vetDeathCauses)){ return "Select a cause!"; }
    vetExecute("UPDATE mortality_records SET cause = ? WHERE id = ?", [$cause, (int)$id]);
    return "";
}

function saveGrowthSample($data, $userId){
    $pondId = (int)($data['pond_id'] ?? 0);
    $speciesId = (int)($data['species_id'] ?? 0);
    $date = $data['sample_date'] ?? '';
    $size = $data['sample_size'] ?? '';
    $totalKg = $data['total_kg'] ?? '';

    if(!vetIsActivePond($pondId) || !vetIsPondSpecies($pondId, $speciesId)){ return "Select a pond and a species stocked in it!"; }
    if(!vetIsDate($date) || $date > vetToday()){ return "Date cannot be in the future!"; }
    if(!ctype_digit($size) || $size < 1){ return "Sample size must be at least 1!"; }
    if(!is_numeric($totalKg) || $totalKg <= 0){ return "Total weight must be above 0!"; }

    $average = round($totalKg * 1000 / $size, 1);
    $previous = (float)vetValue("SELECT avg_g FROM growth_samples WHERE pond_id = ? AND species_id = ? AND sample_date <= ?
        ORDER BY sample_date DESC, id DESC LIMIT 1", [$pondId, $speciesId, $date]);
    if($previous > 0 && $average < $previous * 0.8 && ($data['confirm_drop'] ?? '') != '1'){
        return "Average $average g is more than 20% below the previous $previous g. Tick confirm if correct!";
    }
    vetRun("INSERT INTO growth_samples (pond_id, species_id, sample_date, sample_size, total_kg, avg_g, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$pondId, $speciesId, $date, (int)$size, (float)$totalKg, (float)$average, (int)$userId]);
    return "";
}

function getGrowthSummary($pondFilter){
    $pairs = vetSelect("SELECT DISTINCT s.pond_id, s.species_id, p.pond_name, sp.species_name FROM stockings s
        JOIN ponds p ON s.pond_id = p.id JOIN species sp ON s.species_id = sp.id ORDER BY p.pond_name, sp.species_name");
    $speciesCount = array_count_values(array_column($pairs, 'pond_id'));
    $summary = [];
    foreach($pairs as $pair){
        if($pondFilter > 0 && $pair['pond_id'] != $pondFilter){ continue; }
        $samples = vetSelect("SELECT sample_date, avg_g FROM growth_samples WHERE pond_id = ? AND species_id = ? ORDER BY sample_date, id",
            [(int)$pair['pond_id'], (int)$pair['species_id']]);
        $stock = vetStockEstimate($pair['pond_id'], $pair['species_id']);
        $last = count($samples) > 0 ? $samples[count($samples) - 1] : null;
        $fcr = null;

        if(count($samples) >= 2 && $speciesCount[$pair['pond_id']] == 1){
            $gain = $stock * ($last['avg_g'] - $samples[0]['avg_g']) / 1000;
            $feed = (float)vetValue("SELECT SUM(quantity_kg) FROM feed_records WHERE pond_id = ? AND feed_date > ? AND feed_date <= ?",
                [(int)$pair['pond_id'], $samples[0]['sample_date'], $last['sample_date']]);
            if($gain > 0 && $feed > 0){ $fcr = round($feed / $gain, 2); }
        }
        $pair['stock'] = $stock;
        $pair['rate'] = getMortalityRate($pair['pond_id'], $pair['species_id']);
        $pair['avg_g'] = $last ? $last['avg_g'] : null;
        $pair['biomass'] = $last ? round($stock * $last['avg_g'] / 1000, 1) : null;
        $pair['fcr'] = $fcr;
        array_push($summary, $pair);
    }
    return $summary;
}
?>
