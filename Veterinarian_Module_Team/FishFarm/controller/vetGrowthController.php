<?php
require_once('../config.php');
startSession();
require_once('vetAuth.php');
require_once('../model/vetGrowthModel.php');

vetRequire('growth.view');
vetHandlePost('vetGrowth.php', function(){
    $action = $_POST['action'] ?? '';
    if($action == 'mortality' && vetCan('growth.add')){ return saveMortality($_POST, vetUserId()); }
    if($action == 'sample' && vetCan('growth.add')){ return saveGrowthSample($_POST, vetUserId()); }
    if($action == 'cause' && vetCan('growth.cause')){ return updateDeathCause((int)($_POST['id'] ?? 0), $_POST['cause'] ?? ''); }
    return "Not allowed!";
});
?>
