<?php
require_once('../config.php');
startSession();
require_once('vetAuth.php');
require_once('../model/vetVisitModel.php');

vetRequire('visit.write');
vetHandlePost('vetVisits.php', function(){
    if(($_POST['action'] ?? '') == 'create'){ return createVisit($_POST, vetUserId()); }
    return updateVisit((int)($_POST['id'] ?? 0), $_POST['status'] ?? '', $_POST['notes'] ?? '');
});
?>
