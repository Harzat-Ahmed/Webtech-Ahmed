<?php
require_once('../config.php');
startSession();
require_once('vetAuth.php');
require_once('../model/vetReportModel.php');

vetRequire('report.view');
$reportTypes = ['water' => 'Water Quality', 'health' => 'Health & Mortality', 'growth' => 'Growth'];
$type = $_GET['type'] ?? 'water';
if(!is_string($type) || !isset($reportTypes[$type])){ $type = 'water'; }
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
if(!is_string($from) || !vetIsDate($from)){ $from = vetAddDays(vetToday(), -30); }
if(!is_string($to) || !vetIsDate($to)){ $to = vetToday(); }
$pondId = (int)($_GET['pond'] ?? 0);
$reportError = $to < $from ? "End date must not be before start date!" : "";
$tables = $reportError == "" ? getVetReport($type, $from, $to, $pondId) : [];

if(isset($_GET['csv']) && $reportError == ""){
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $type . '-report-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    foreach($tables as $table){
        fputcsv($out, [$table[0]], ',', '"', '');
        fputcsv($out, $table[1], ',', '"', '');
        foreach($table[2] as $row){
            $cells = [];
            foreach($row as $cell){

                if(is_string($cell) && preg_match('/^[=+\-@]/', $cell) && !is_numeric($cell)){ $cell = "'" . $cell; }
                array_push($cells, $cell);
            }
            fputcsv($out, $cells, ',', '"', '');
        }
        fputcsv($out, [], ',', '"', '');
    }
    exit();
}
?>
