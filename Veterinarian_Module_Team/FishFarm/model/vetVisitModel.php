<?php
require_once(__DIR__ . '/vetCommonModel.php');

function getVisits(){
    $visits = vetSelect("SELECT v.*, u.full_name AS vet_name FROM vet_visits v LEFT JOIN users u ON v.vet_id = u.id
        ORDER BY v.visit_date DESC, v.visit_time");
    foreach($visits as $i => $visit){
        $ponds = vetSelect("SELECT p.pond_name FROM vet_visit_ponds vp JOIN ponds p ON vp.pond_id = p.id WHERE vp.visit_id = ?", [(int)$visit['id']]);
        $visits[$i]['ponds'] = implode(', ', array_column($ponds, 'pond_name'));
    }
    return $visits;
}

function createVisit($data, $userId){
    $date = $data['visit_date'] ?? '';
    $time = $data['visit_time'] ?? '';
    $vetId = (int)($data['vet_id'] ?? 0);
    $purpose = trim($data['purpose'] ?? '');
    $ponds = array_intersect(array_column(vetActivePonds(), 'id'), (array)($data['ponds'] ?? []));

    if(!vetIsDate($date) || $date < vetToday()){ return "Visit date cannot be in the past!"; }
    if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)){ return "Enter a valid time!"; }
    if(!in_array($vetId, array_column(vetVetList(), 'id'))){ return "Select a vet!"; }
    if(count($ponds) == 0){ return "Select at least one pond!"; }
    if($purpose == ''){ return "Enter the purpose!"; }

    $id = vetInsert("INSERT INTO vet_visits (visit_date, visit_time, vet_id, purpose, notes, created_by) VALUES (?, ?, ?, ?, ?, ?)",
        [$date, $time, $vetId, $purpose, trim($data['notes'] ?? ''), (int)$userId]);
    foreach($ponds as $pondId){
        vetRun("INSERT INTO vet_visit_ponds (visit_id, pond_id) VALUES (?, ?)", [(int)$id, (int)$pondId]);
    }
    return "";
}

function updateVisit($id, $status, $notes){
    if(!in_array($status, ['Planned','Done','Cancelled'])){ return "Invalid status!"; }
    vetExecute("UPDATE vet_visits SET status = ?, notes = ? WHERE id = ?", [$status, trim($notes), (int)$id]);
    return "";
}
?>
