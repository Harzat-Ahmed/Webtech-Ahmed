<?php
require_once(__DIR__ . '/vetCommonModel.php');

$vetSymptoms = ['Lethargy','Loss of appetite','Surface gasping','Red spots/ulcers','Fin/tail damage',
    'Gill discoloration','White spots','Parasites visible','Abnormal swimming','Mortality','Other'];
$vetSeverities = ['Low','Medium','High','Critical'];
$vetCaseStatuses = ['New','Under Review','Treatment Planned','Treating','Resolved','Closed'];
$vetCauses = ['Water quality','Parasite','Bacterial','Fungal','Viral','Nutritional','Environmental stress','Unknown'];
$vetOutcomes = ['Recovered','Improved','No change','Worse'];

function vetCaseSql(){
    return "SELECT c.*, p.pond_name, sp.species_name, u.full_name AS reporter, v.full_name AS vet_name
            FROM vet_cases c
            JOIN ponds p ON c.pond_id = p.id
            JOIN species sp ON c.species_id = sp.id
            LEFT JOIN users u ON c.created_by = u.id
            LEFT JOIN users v ON c.assigned_vet_id = v.id
            WHERE 1 = 1";
}

function getVetCase($id, $ownerId = 0){
    $sql = vetCaseSql() . " AND c.id = ?";
    $params = [(int)$id];
    if($ownerId > 0){
        $sql .= " AND c.created_by = ?";
        array_push($params, (int)$ownerId);
    }
    return vetRow($sql, $params);
}

function getVetCases($filter, $ownerId = 0){
    $sql = vetCaseSql();
    $params = [];
    if($ownerId > 0){
        $sql .= " AND c.created_by = ?";
        array_push($params, (int)$ownerId);
    }
    $conditions = ['status' => 'c.status = ?', 'severity' => 'c.severity = ?', 'pond' => 'c.pond_id = ?',
        'vet' => 'c.assigned_vet_id = ?', 'from' => 'c.reported_date >= ?', 'to' => 'c.reported_date <= ?'];
    foreach($conditions as $key => $condition){
        if(!empty($filter[$key]) && is_string($filter[$key])){
            $sql .= " AND " . $condition;
            array_push($params, $filter[$key]);
        }
    }
    if(!empty($filter['search']) && is_string($filter['search'])){
        $sql .= " AND c.id = ?";
        array_push($params, (int)preg_replace('/\D/', '', $filter['search']));
    }
    return vetSelect($sql . " ORDER BY c.id DESC", $params);
}

function addCaseEvent($caseId, $type, $details, $userId){
    vetRun("INSERT INTO case_events (case_id, event_type, details, user_id) VALUES (?, ?, ?, ?)",
        [(int)$caseId, $type, $details, (int)$userId]);
}

function getCaseEvents($caseId){
    return vetSelect("SELECT e.*, u.full_name FROM case_events e LEFT JOIN users u ON e.user_id = u.id
        WHERE e.case_id = ? ORDER BY e.id DESC", [(int)$caseId]);
}

function createVetCase($data, $userId){
    global $vetSymptoms, $vetSeverities;
    $pondId = (int)($data['pond_id'] ?? 0);
    $speciesId = (int)($data['species_id'] ?? 0);
    $symptoms = array_intersect($vetSymptoms, (array)($data['symptoms'] ?? []));
    $affected = trim($data['affected_pct'] ?? '');
    $severity = $data['severity'] ?? '';
    $description = trim($data['description'] ?? '');
    $healthId = (int)($data['health_record_id'] ?? 0);

    if(!vetIsActivePond($pondId)){ return "Select an active pond!"; }
    if(!vetIsPondSpecies($pondId, $speciesId)){ return "Select a species stocked in that pond!"; }
    if(count($symptoms) == 0){ return "Select at least one symptom!"; }
    if(!ctype_digit($affected) || $affected > 100){ return "Affected % must be 0-100!"; }
    if(!in_array($severity, $vetSeverities)){ return "Select severity!"; }
    if(mb_strlen($description) < 10){ return "Description needs at least 10 characters!"; }
    if($healthId > 0){
        if(vetValue("SELECT COUNT(*) FROM health_records WHERE id = ? AND pond_id = ?", [$healthId, $pondId]) == 0){
            return "Health record does not belong to this pond!";
        }
        if(vetValue("SELECT COUNT(*) FROM vet_cases WHERE health_record_id = ?", [$healthId]) > 0){
            return "This health record already has a case!";
        }
    }

    $id = vetInsert("INSERT INTO vet_cases (pond_id, species_id, health_record_id, symptoms, affected_pct, severity, description, reported_date, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$pondId, $speciesId, $healthId > 0 ? $healthId : null, implode(', ', $symptoms), (int)$affected, $severity, $description, vetToday(), (int)$userId]);
    addCaseEvent($id, 'Created', 'Case created', $userId);
    return (int)$id;
}

function getNextStatuses($case, $userId, $isVet, $isAdmin, $canClose){
    global $vetCaseStatuses;
    $next = [];
    $assigned = (int)$case['assigned_vet_id'];
    $position = array_search($case['status'], $vetCaseStatuses);
    if($isVet && ($isAdmin || $assigned == 0 || $assigned == $userId)){
        if($position < 4){ array_push($next, $vetCaseStatuses[$position + 1]); }
        if($position >= 1 && $position < 3){ array_push($next, 'Resolved'); }
    }
    if($canClose){
        array_push($next, $case['status'] == 'Closed' ? 'Under Review' : 'Closed');
    }
    return array_values(array_unique($next));
}

function updateCaseStatus($case, $status, $userId, $isVetRole){
    if($status == 'Resolved' && empty($case['outcome'])){
        return "Record a treatment outcome before resolving!";
    }
    vetExecute("UPDATE vet_cases SET status = ? WHERE id = ?", [$status, (int)$case['id']]);
    if($isVetRole && (int)$case['assigned_vet_id'] == 0){
        vetExecute("UPDATE vet_cases SET assigned_vet_id = ? WHERE id = ?", [(int)$userId, (int)$case['id']]);
    }
    addCaseEvent($case['id'], 'Status', $case['status'] . ' to ' . $status, $userId);
    return "";
}

function assignVet($case, $vetId, $userId){
    foreach(vetVetList() as $vet){
        if($vet['id'] == $vetId){
            vetExecute("UPDATE vet_cases SET assigned_vet_id = ? WHERE id = ?", [(int)$vetId, (int)$case['id']]);
            addCaseEvent($case['id'], 'Assigned', 'Assigned to ' . $vet['full_name'], $userId);
            return "";
        }
    }
    return "Select an active vet!";
}

function saveDiagnosis($case, $data, $userId){
    global $vetCauses;
    $diagnosis = trim($data['diagnosis'] ?? '');
    $certainty = $data['certainty'] ?? '';
    $cause = $data['cause_category'] ?? '';
    $risk = $data['spread_risk'] ?? '';
    $recommendation = trim($data['recommendation'] ?? '');
    $labTest = ($data['lab_test'] ?? '') == 'Yes' ? 'Yes' : 'No';

    if($case['status'] == 'Closed'){ return "Case is closed!"; }
    if($diagnosis == ''){ return "Enter a diagnosis!"; }
    if(!in_array($certainty, ['Suspected', 'Confirmed'])){ return "Select certainty!"; }
    if(!in_array($cause, $vetCauses)){ return "Select cause category!"; }
    if(!in_array($risk, ['Low', 'Medium', 'High'])){ return "Select risk of spread!"; }
    if(mb_strlen($recommendation) < 10){ return "Recommendation needs at least 10 characters!"; }

    vetExecute("UPDATE vet_cases SET diagnosis = ?, certainty = ?, cause_category = ?, spread_risk = ?, recommendation = ?, lab_test = ? WHERE id = ?",
        [$diagnosis, $certainty, $cause, $risk, $recommendation, $labTest, (int)$case['id']]);
    addCaseEvent($case['id'], 'Diagnosis', $certainty . ': ' . $diagnosis, $userId);
    return "";
}

function saveOutcome($case, $data, $userId){
    global $vetOutcomes;
    $outcome = $data['outcome'] ?? '';
    $followup = $data['followup_date'] ?? '';

    if($case['status'] == 'Closed'){ return "Case is closed!"; }
    if(!in_array($outcome, $vetOutcomes)){ return "Select an outcome!"; }
    if($followup != '' && (!vetIsDate($followup) || $followup < vetToday())){ return "Follow-up date cannot be in the past!"; }

    vetExecute("UPDATE vet_cases SET outcome = ?, followup_date = ? WHERE id = ?",
        [$outcome, $followup == '' ? null : $followup, (int)$case['id']]);
    addCaseEvent($case['id'], 'Outcome', $outcome . ($followup == '' ? '' : ', follow-up ' . $followup), $userId);
    return "";
}
?>
