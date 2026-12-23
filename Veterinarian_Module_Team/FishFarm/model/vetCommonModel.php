<?php
require_once(__DIR__ . '/db.php');

function vetCon(){
    static $con = null;
    if($con == null){
        $con = getConnection();
    }
    return $con;
}

function vetRun($sql, $params = []){
    $stmt = mysqli_prepare(vetCon(), $sql);
    if(count($params) > 0){
        $types = '';
        foreach($params as $value){
            if(is_int($value)){ $types .= 'i'; }
            else if(is_float($value)){ $types .= 'd'; }
            else { $types .= 's'; }
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

function vetSelect($sql, $params = []){
    $result = mysqli_stmt_get_result(vetRun($sql, $params));
    $rows = [];
    while($row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}

function vetRow($sql, $params = []){
    $rows = vetSelect($sql, $params);
    return count($rows) > 0 ? $rows[0] : null;
}

function vetValue($sql, $params = []){
    $row = vetRow($sql, $params);
    if($row == null){ return 0; }
    $value = reset($row);
    return $value === null ? 0 : $value;
}

function vetExecute($sql, $params = []){
    return mysqli_stmt_affected_rows(vetRun($sql, $params));
}

function vetInsert($sql, $params = []){
    vetRun($sql, $params);
    return mysqli_insert_id(vetCon());
}

function vetToday(){
    return vetValue("SELECT CURDATE()");
}

function vetAddDays($date, $days){
    return date('Y-m-d', strtotime($date . ' ' . (int)$days . ' days'));
}

function vetIsDate($date){
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') == $date;
}

function vetCode($prefix, $id){
    return $prefix . '-' . str_pad($id, 4, '0', STR_PAD_LEFT);
}

function vetActivePonds(){
    return vetSelect("SELECT id, pond_name FROM ponds WHERE status = 'active' ORDER BY pond_name");
}

function vetAllPonds(){
    return vetSelect("SELECT id, pond_name FROM ponds ORDER BY pond_name");
}

function vetPondSpecies($pondId){
    return vetSelect("SELECT DISTINCT sp.id, sp.species_name FROM stockings s
        JOIN species sp ON s.species_id = sp.id WHERE s.pond_id = ? ORDER BY sp.species_name", [(int)$pondId]);
}

function vetIsActivePond($pondId){
    return vetValue("SELECT COUNT(*) FROM ponds WHERE id = ? AND status = 'active'", [(int)$pondId]) > 0;
}

function vetIsPondSpecies($pondId, $speciesId){
    return vetValue("SELECT COUNT(*) FROM stockings WHERE pond_id = ? AND species_id = ?", [(int)$pondId, (int)$speciesId]) > 0;
}

function vetVetList(){
    return vetSelect("SELECT id, full_name FROM users WHERE LOWER(role) IN ('veterinarian','vet') AND status = 'active' ORDER BY full_name");
}

function vetStockEstimate($pondId, $speciesId){
    $p = [(int)$pondId, (int)$speciesId];
    $stocked = (int)vetValue("SELECT SUM(fingerling_count) FROM stockings WHERE pond_id = ? AND species_id = ?", $p);
    $adjusted = (int)vetValue("SELECT SUM(adjustment_count) FROM stock_adjustments WHERE pond_id = ? AND species_id = ?", $p);
    $harvested = (int)vetValue("SELECT SUM(harvested_count) FROM harvests WHERE pond_id = ? AND species_id = ?", $p);
    $dead = (int)vetValue("SELECT SUM(dead_count) FROM mortality_records WHERE pond_id = ? AND species_id = ?", $p);
    return $stocked + $adjusted - $harvested - $dead;
}
?>
