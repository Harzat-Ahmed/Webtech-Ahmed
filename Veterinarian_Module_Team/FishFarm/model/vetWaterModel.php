<?php
require_once(__DIR__ . '/vetCommonModel.php');

function getWaterWarnings($test){
    $warnings = [];
    if($test['ph'] < 6.5 || $test['ph'] > 8.5){ array_push($warnings, 'pH ' . (float)$test['ph']); }
    if($test['temperature'] < 25 || $test['temperature'] > 32){ array_push($warnings, 'temperature ' . (float)$test['temperature'] . ' C'); }
    if($test['dissolved_oxygen'] < 5){ array_push($warnings, 'low oxygen ' . (float)$test['dissolved_oxygen'] . ' mg/L'); }
    return $warnings;
}

function getWarningPonds(){
    $tests = vetSelect("SELECT w.*, p.pond_name FROM water_tests w JOIN ponds p ON w.pond_id = p.id
        WHERE p.status = 'active' ORDER BY w.test_date DESC, w.id DESC");
    $seen = [];
    $list = [];
    foreach($tests as $test){
        if(isset($seen[$test['pond_id']])){ continue; }
        $seen[$test['pond_id']] = true;
        $test['warnings'] = getWaterWarnings($test);
        if(count($test['warnings']) > 0){ array_push($list, $test); }
    }
    return $list;
}

function getWaterTests($pondId){
    $sql = "SELECT w.*, p.pond_name FROM water_tests w JOIN ponds p ON w.pond_id = p.id";
    if($pondId > 0){ return vetSelect($sql . " WHERE w.pond_id = ? ORDER BY w.test_date DESC, w.id DESC", [(int)$pondId]); }
    return vetSelect($sql . " ORDER BY w.test_date DESC, w.id DESC");
}

function getHealthRecords($pondId){
    $sql = "SELECT h.*, p.pond_name, c.id AS case_id FROM health_records h
        JOIN ponds p ON h.pond_id = p.id
        LEFT JOIN vet_cases c ON c.health_record_id = h.id";
    if($pondId > 0){ return vetSelect($sql . " WHERE h.pond_id = ? ORDER BY h.record_date DESC, h.id DESC", [(int)$pondId]); }
    return vetSelect($sql . " ORDER BY h.record_date DESC, h.id DESC");
}

function getTreatments($pondId){
    $sql = "SELECT t.*, h.symptom, h.pond_id, p.pond_name FROM treatments t
        JOIN health_records h ON t.health_record_id = h.id
        JOIN ponds p ON h.pond_id = p.id";
    if($pondId > 0){ return vetSelect($sql . " WHERE h.pond_id = ? ORDER BY t.treatment_date DESC, t.id DESC", [(int)$pondId]); }
    return vetSelect($sql . " ORDER BY t.treatment_date DESC, t.id DESC");
}

function saveWaterTest($data, $userId){
    $id = (int)($data['id'] ?? 0);
    $pondId = (int)($data['pond_id'] ?? 0);
    $date = $data['test_date'] ?? '';
    $ph = $data['ph'] ?? '';
    $temperature = $data['temperature'] ?? '';
    $oxygen = $data['dissolved_oxygen'] ?? '';
    $next = $data['next_test_date'] ?? '';

    if($pondId <= 0){ return "Select a pond!"; }
    if(!vetIsDate($date) || $date > vetToday()){ return "Enter a valid test date (not in the future)!"; }
    if(!is_numeric($ph) || $ph < 0 || $ph > 14){ return "pH must be 0-14!"; }
    if(!is_numeric($temperature) || $temperature < -10 || $temperature > 60){ return "Temperature must be -10 to 60!"; }
    if(!is_numeric($oxygen) || $oxygen < 0){ return "Oxygen cannot be negative!"; }
    if($next != '' && (!vetIsDate($next) || $next < $date)){ return "Next test date cannot be before the test date!"; }

    $values = [$pondId, $date, (float)$ph, (float)$temperature, (float)$oxygen, $next == '' ? null : $next];
    if($id > 0){
        array_push($values, $id);
        vetExecute("UPDATE water_tests SET pond_id = ?, test_date = ?, ph = ?, temperature = ?, dissolved_oxygen = ?, next_test_date = ? WHERE id = ?", $values);
    } else {
        array_push($values, (int)$userId);
        vetRun("INSERT INTO water_tests (pond_id, test_date, ph, temperature, dissolved_oxygen, next_test_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)", $values);
    }
    return "";
}

function saveHealthRecord($data, $userId){
    $id = (int)($data['id'] ?? 0);
    $pondId = (int)($data['pond_id'] ?? 0);
    $date = $data['record_date'] ?? '';
    $symptom = trim($data['symptom'] ?? '');
    $description = trim($data['description'] ?? '');

    if($pondId <= 0){ return "Select a pond!"; }
    if(!vetIsDate($date) || $date > vetToday()){ return "Enter a valid date!"; }
    if($symptom == ''){ return "Enter the symptom!"; }
    if($id > 0){
        $linked = vetRow("SELECT pond_id FROM vet_cases WHERE health_record_id = ?", [$id]);
        if($linked != null && $linked['pond_id'] != $pondId){ return "Pond cannot change after a case is linked!"; }
        vetExecute("UPDATE health_records SET pond_id = ?, record_date = ?, symptom = ?, description = ? WHERE id = ?",
            [$pondId, $date, $symptom, $description, $id]);
    } else {
        vetRun("INSERT INTO health_records (pond_id, record_date, symptom, description, created_by) VALUES (?, ?, ?, ?, ?)",
            [$pondId, $date, $symptom, $description, (int)$userId]);
    }
    return "";
}

function saveTreatment($data, $userId){
    $id = (int)($data['id'] ?? 0);
    $healthId = (int)($data['health_record_id'] ?? 0);
    $treatment = trim($data['treatment'] ?? '');
    $date = $data['treatment_date'] ?? '';
    $followup = $data['followup_date'] ?? '';

    if(vetValue("SELECT COUNT(*) FROM health_records WHERE id = ?", [$healthId]) == 0){ return "Select a health record!"; }
    if($treatment == ''){ return "Describe the treatment!"; }
    if(!vetIsDate($date) || $date > vetToday()){ return "Enter a valid treatment date!"; }
    if($followup != '' && (!vetIsDate($followup) || $followup < $date)){ return "Follow-up cannot be before the treatment date!"; }

    $values = [$healthId, $treatment, $date, $followup == '' ? null : $followup];
    if($id > 0){
        array_push($values, $id);
        vetExecute("UPDATE treatments SET health_record_id = ?, treatment = ?, treatment_date = ?, followup_date = ? WHERE id = ?", $values);
    } else {
        array_push($values, (int)$userId);
        vetRun("INSERT INTO treatments (health_record_id, treatment, treatment_date, followup_date, created_by) VALUES (?, ?, ?, ?, ?)", $values);
    }
    return "";
}
?>
