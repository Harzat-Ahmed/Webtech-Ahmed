<?php
require_once('../config.php');
startSession();
require_once('vetAuth.php');
require_once('../model/vetCommonModel.php');

vetRequire('case.view');
header('Content-Type: application/json');
echo json_encode(vetPondSpecies((int)($_GET['pond_id'] ?? 0)));
?>
