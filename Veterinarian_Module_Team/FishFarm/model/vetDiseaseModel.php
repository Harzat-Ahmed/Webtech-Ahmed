<?php
require_once(__DIR__ . '/vetCommonModel.php');

function getDiseases(){
    return vetSelect("SELECT * FROM diseases ORDER BY disease_name");
}

function getDisease($id){
    return vetRow("SELECT * FROM diseases WHERE id = ?", [(int)$id]);
}

function saveDisease($data){
    $id = (int)($data['id'] ?? 0);
    $name = trim($data['disease_name'] ?? '');
    $signs = trim($data['typical_signs'] ?? '');
    $checks = trim($data['first_checks'] ?? '');

    if($name == '' || $signs == '' || $checks == ''){ return "All fields are required!"; }
    if(vetValue("SELECT COUNT(*) FROM diseases WHERE disease_name = ? AND id <> ?", [$name, $id]) > 0){ return "That name already exists!"; }
    if($id > 0){
        vetExecute("UPDATE diseases SET disease_name = ?, typical_signs = ?, first_checks = ? WHERE id = ?", [$name, $signs, $checks, $id]);
    } else {
        vetRun("INSERT INTO diseases (disease_name, typical_signs, first_checks) VALUES (?, ?, ?)", [$name, $signs, $checks]);
    }
    return "";
}
?>
