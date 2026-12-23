<?php
require_once(__DIR__ . '/vetGrowthModel.php');

function getVetReport($type, $from, $to, $pondId){
    $params = [$from, $to];
    if($pondId > 0){ array_push($params, (int)$pondId); }
    $pond = function($column) use ($pondId){ return $pondId > 0 ? " AND $column = ?" : ""; };
    $tables = [];

    if($type == 'water'){
        array_push($tables, ['Water tests', ['Date', 'Pond', 'pH', 'Temperature', 'Oxygen'],
            vetSelect("SELECT w.test_date, p.pond_name, w.ph, w.temperature, w.dissolved_oxygen FROM water_tests w
                JOIN ponds p ON w.pond_id = p.id WHERE w.test_date BETWEEN ? AND ?" . $pond('w.pond_id') . " ORDER BY w.test_date", $params)]);
    }
    if($type == 'health'){
        $where = "WHERE reported_date BETWEEN ? AND ?" . $pond('pond_id');
        array_push($tables, ['Cases', ['Opened', 'Resolved / Closed'],
            vetSelect("SELECT COUNT(*) AS opened, COALESCE(SUM(CASE WHEN status IN ('Resolved','Closed') THEN 1 ELSE 0 END), 0) AS done FROM vet_cases $where", $params)]);
        array_push($tables, ['Cases by cause', ['Cause', 'Cases'],
            vetSelect("SELECT COALESCE(cause_category, 'Not diagnosed') AS cause_name, COUNT(*) AS total FROM vet_cases $where GROUP BY cause_category", $params)]);
        array_push($tables, ['Treatments and outcomes', ['Case ID', 'Diagnosis', 'Outcome'],
            vetSelect("SELECT id, diagnosis, outcome FROM vet_cases $where ORDER BY id", $params)]);
        $deaths = vetSelect("SELECT p.pond_name, sp.species_name, SUM(m.dead_count) AS dead, m.pond_id, m.species_id FROM mortality_records m
            JOIN ponds p ON m.pond_id = p.id JOIN species sp ON m.species_id = sp.id
            WHERE m.record_date BETWEEN ? AND ?" . $pond('m.pond_id') . " GROUP BY p.pond_name, sp.species_name, m.pond_id, m.species_id", $params);
        $rows = [];
        foreach($deaths as $d){
            array_push($rows, [$d['pond_name'], $d['species_name'], $d['dead'], getMortalityRate($d['pond_id'], $d['species_id'])]);
        }
        array_push($tables, ['Mortality', ['Pond', 'Species', 'Dead in period', 'Total rate %'], $rows]);
    }
    if($type == 'growth'){
        array_push($tables, ['Growth samples', ['Date', 'Pond', 'Species', 'Fish', 'Total kg', 'Average g'],
            vetSelect("SELECT g.sample_date, p.pond_name, sp.species_name, g.sample_size, g.total_kg, g.avg_g FROM growth_samples g
                JOIN ponds p ON g.pond_id = p.id JOIN species sp ON g.species_id = sp.id
                WHERE g.sample_date BETWEEN ? AND ?" . $pond('g.pond_id') . " ORDER BY g.sample_date", $params)]);
    }
    return $tables;
}
?>
