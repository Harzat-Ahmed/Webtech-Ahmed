<?php
require_once('../config.php');
startSession();
require_once('vetAuth.php');
require_once('../model/vetDiseaseModel.php');

vetRequire('disease.write');
vetHandlePost('vetDiseases.php', function(){
    return saveDisease($_POST);
});
?>
