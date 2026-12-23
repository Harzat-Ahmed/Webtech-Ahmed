<?php
require_once('../config.php');
startSession();
require_once('vetAuth.php');
require_once('../model/vetPrescriptionModel.php');

vetRequire('rx.view');
$id = (int)($_POST['prescription_id'] ?? 0);
$page = $id > 0 ? 'vetPrescriptionDetails.php?id=' . $id : 'vetPrescriptions.php';

vetHandlePost($page, function() use ($id){
    $action = $_POST['action'] ?? '';
    if($action == 'create'){
        if(!vetCan('rx.write')){ return "Not allowed!"; }
        $result = createPrescription($_POST, vetUserId());
        return is_int($result) ? ["", 'vetPrescriptionDetails.php?id=' . $result] : $result;
    }

    $rx = getPrescription($id);
    if($rx == null){ return "Prescription not found!"; }
    $doseId = (int)($_POST['dose_id'] ?? 0);

    if($action == 'ack' && vetCan('rx.ack')){ return acknowledgePrescription($rx); }
    if($action == 'give' && vetCan('dose.give')){ return giveDose($rx, $doseId, $_POST['qty'] ?? '', trim($_POST['note'] ?? ''), vetUserId()); }
    if($action == 'purchase' && (vetCan('rx.write') || vetCan('rx.ack'))){ return requestPurchase($rx, vetUserId()); }
    if(vetCan('rx.write')){
        if($action == 'issue'){ return issuePrescription($rx, vetUserId()); }
        if($action == 'emergency'){ return flagEmergency($rx, vetUserId()); }
        if($action == 'extend'){ return extendPrescription($rx, $_POST['extra_days'] ?? 0, vetUserId()); }
        if($action == 'cancel'){ return cancelPrescription($rx, vetUserId()); }
        if($action == 'correct'){ return correctDose($rx, $doseId, $_POST['qty'] ?? '', trim($_POST['reason'] ?? ''), vetUserId()); }
    }
    return "Not allowed!";
});
?>
