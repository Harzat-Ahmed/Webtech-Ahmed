<?php
require_once(__DIR__ . '/vetPrescriptionModel.php');
require_once(__DIR__ . '/vetWaterModel.php');

function getVetDashboard(){
    $today = vetToday();
    $open = "c.status NOT IN ('Resolved','Closed')";
    $join = "FROM vet_cases c JOIN ponds p ON c.pond_id = p.id";

    $data = [];
    $data['today'] = $today;
    $data['open_cases'] = (int)vetValue("SELECT COUNT(*) FROM vet_cases c WHERE $open");
    $data['critical_cases'] = (int)vetValue("SELECT COUNT(*) FROM vet_cases c WHERE $open AND c.severity = 'Critical'");
    $data['queue'] = vetSelect("SELECT c.*, p.pond_name $join WHERE $open ORDER BY
        CASE c.severity WHEN 'Critical' THEN 1 WHEN 'High' THEN 2 WHEN 'Medium' THEN 3 ELSE 4 END, c.id LIMIT 5");
    $data['followups'] = vetSelect("SELECT c.*, p.pond_name $join WHERE c.followup_date IS NOT NULL
        AND c.followup_date <= ? AND c.status <> 'Closed' ORDER BY c.followup_date", [$today]);
    $data['treatment'] = vetSelect("SELECT p.pond_name, MAX(r.withdrawal_end) AS end_date FROM prescriptions r
        JOIN ponds p ON r.pond_id = p.id
        WHERE r.status NOT IN ('Draft','Cancelled') AND (r.status <> 'Completed' OR r.withdrawal_end >= ?)
        GROUP BY p.id, p.pond_name", [$today]);
    $data['warnings'] = getWarningPonds();
    $data['visits'] = vetSelect("SELECT * FROM vet_visits WHERE status = 'Planned' AND visit_date >= ?
        ORDER BY visit_date, visit_time LIMIT 5", [$today]);
    return $data;
}
?>
