<?php
require_once('../config.php');
startSession();
require_once('vetAuth.php');
require_once('../model/vetWaterModel.php');

vetRequire('water.manage');
vetHandlePost('vetWaterHealth.php', function(){
    $action = $_POST['action'] ?? '';
    if($action == 'water'){ return saveWaterTest($_POST, vetUserId()); }
    if($action == 'health'){ return saveHealthRecord($_POST, vetUserId()); }
    if($action == 'treatment'){ return saveTreatment($_POST, vetUserId()); }
    return "Invalid action!";
});
?>
