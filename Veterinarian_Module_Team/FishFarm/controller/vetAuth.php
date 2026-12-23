<?php

require_once(__DIR__ . '/authCheck.php');

$vetPermissions = [
    'dashboard'       => ['veterinarian', 'admin'],
    'case.view'       => ['veterinarian', 'admin', 'manager', 'staff'],
    'case.create'     => ['veterinarian', 'admin', 'manager', 'staff'],
    'case.diagnose'   => ['veterinarian', 'admin'],
    'case.assign'     => ['manager', 'admin'],
    'rx.view'         => ['veterinarian', 'admin', 'manager', 'staff'],
    'rx.write'        => ['veterinarian', 'admin'],
    'rx.ack'          => ['manager', 'admin'],
    'dose.give'       => ['veterinarian', 'admin', 'manager', 'staff'],
    'visit.view'      => ['veterinarian', 'admin', 'manager', 'staff'],
    'visit.write'     => ['veterinarian', 'admin', 'manager'],
    'disease.view'    => ['veterinarian', 'admin', 'manager', 'staff'],
    'disease.write'   => ['veterinarian', 'admin'],
    'water.manage'    => ['veterinarian', 'admin', 'manager'],
    'growth.view'     => ['veterinarian', 'admin', 'manager', 'staff'],
    'growth.add'      => ['veterinarian', 'admin', 'manager', 'staff'],
    'growth.cause'    => ['veterinarian', 'admin', 'manager'],
    'report.view'     => ['veterinarian', 'admin'],
];

function vetRole(){
    $role = strtolower($_SESSION['role'] ?? '');
    return $role == 'vet' ? 'veterinarian' : $role;
}

function vetUserId(){
    return (int)($_SESSION['user_id'] ?? 0);
}

function vetOwnerFilter(){
    return vetRole() == 'staff' ? vetUserId() : 0;
}

function vetCan($permission){
    global $vetPermissions;
    return isset($vetPermissions[$permission]) && in_array(vetRole(), $vetPermissions[$permission]);
}

function vetRequire($permission){
    if(vetUserId() == 0){
        header('location: ' . BASE_URL . 'view/login.php');
        exit();
    }
    if(!vetCan($permission)){
        header('location: ' . BASE_URL . 'view/dashboard.php?error=forbidden');
        exit();
    }
}

function vetToken(){
    if(empty($_SESSION['vet_token'])){
        $_SESSION['vet_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['vet_token'];
}

function vetTokenField(){
    return '<input type="hidden" name="token" value="' . vetToken() . '">';
}

function vetHandlePost($page, $action){
    if($_SERVER['REQUEST_METHOD'] != 'POST' || !hash_equals(vetToken(), (string)($_POST['token'] ?? ''))){
        header('location: ' . BASE_URL . 'view/' . $page);
        exit();
    }

    foreach($_POST as $key => $value){
        if(is_array($value) && $key != 'symptoms' && $key != 'ponds'){ $_POST[$key] = ''; }
    }
    try {
        mysqli_begin_transaction(vetCon());
        $result = $action();
        $error = is_array($result) ? $result[0] : $result;
        if($error == ""){
            mysqli_commit(vetCon());
            $_SESSION['vet_success'] = "Saved successfully!";
            if(is_array($result)){ $page = $result[1]; }
        } else {
            mysqli_rollback(vetCon());
            $_SESSION['vet_error'] = $error;
        }
    } catch(Exception $ex){
        mysqli_rollback(vetCon());
        $_SESSION['vet_error'] = "Database error. Please check the input.";
        error_log($ex->getMessage());
    }
    header('location: ' . BASE_URL . 'view/' . $page);
    exit();
}
?>
