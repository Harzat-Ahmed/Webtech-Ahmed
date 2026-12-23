<?php
require_once('../config.php');
startSession();
require_once('vetAuth.php');
require_once('../model/vetCaseModel.php');

vetRequire('case.view');
$id = (int)($_POST['case_id'] ?? 0);
$page = $id > 0 ? 'vetCaseDetails.php?id=' . $id : 'vetCases.php';

vetHandlePost($page, function() use ($id){
    $action = $_POST['action'] ?? '';
    if($action == 'create'){
        if(!vetCan('case.create')){ return "Not allowed!"; }
        $result = createVetCase($_POST, vetUserId());
        return is_int($result) ? ["", 'vetCaseDetails.php?id=' . $result] : $result;
    }

    $case = getVetCase($id, vetOwnerFilter());
    if($case == null){ return "Case not found!"; }

    if($action == 'comment'){
        $comment = trim($_POST['comment'] ?? '');
        if(mb_strlen($comment) < 3){ return "Comment needs at least 3 characters!"; }
        addCaseEvent($id, 'Comment', $comment, vetUserId());
        return "";
    }
    if($action == 'status'){
        $status = $_POST['status'] ?? '';
        $allowed = getNextStatuses($case, vetUserId(), vetCan('case.diagnose'), vetRole() == 'admin', vetCan('case.assign'));
        if(!in_array($status, $allowed)){ return "That status change is not allowed!"; }
        return updateCaseStatus($case, $status, vetUserId(), vetRole() == 'veterinarian');
    }
    if($action == 'assign' && vetCan('case.assign')){ return assignVet($case, (int)($_POST['vet_id'] ?? 0), vetUserId()); }
    if($action == 'diagnosis' && vetCan('case.diagnose')){ return saveDiagnosis($case, $_POST, vetUserId()); }
    if($action == 'outcome' && vetCan('case.diagnose')){ return saveOutcome($case, $_POST, vetUserId()); }
    return "Not allowed!";
});
?>
