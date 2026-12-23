<?php
require_once(__DIR__ . '/vetCaseModel.php');

$vetSlots = [1 => ['Morning'], 2 => ['Morning','Evening'], 3 => ['Morning','Noon','Evening'], 4 => ['Morning','Noon','Evening','Night']];

function getWithdrawalEnd($startDate, $days, $withdrawalDays){
    return vetAddDays($startDate, $days - 1 + $withdrawalDays);
}

function checkWithdrawal($pondId, $date){
    $end = vetValue("SELECT MAX(withdrawal_end) FROM prescriptions WHERE pond_id = ? AND status NOT IN ('Draft','Cancelled')
        AND start_date <= ? AND withdrawal_end >= ?", [(int)$pondId, $date, $date]);
    return $end ? $end : null;
}

function markMissedDoses(){
    vetExecute("UPDATE prescription_doses SET status = 'Missed' WHERE status = 'Pending' AND dose_date < ?", [vetToday()]);
    vetExecute("UPDATE prescriptions SET status = 'Completed' WHERE status IN ('Issued','Acknowledged','In Progress')
        AND NOT EXISTS (SELECT 1 FROM prescription_doses d WHERE d.prescription_id = prescriptions.id AND d.status = 'Pending')");
}

function getMedicines(){
    return vetSelect("SELECT id, item_name, unit, quantity, expiry_date FROM inventory_items WHERE LOWER(category) = 'medicine' ORDER BY item_name");
}

function isExpired($expiryDate){
    return !empty($expiryDate) && $expiryDate < vetToday();
}

function prescriptionSql(){
    return "SELECT r.*, p.pond_name, i.item_name, i.unit, i.quantity AS stock, i.expiry_date, c.severity
            FROM prescriptions r
            JOIN ponds p ON r.pond_id = p.id
            JOIN inventory_items i ON r.item_id = i.id
            JOIN vet_cases c ON r.case_id = c.id
            WHERE 1 = 1";
}

function getPrescription($id){
    return vetRow(prescriptionSql() . " AND r.id = ?", [(int)$id]);
}

function getPrescriptions($status = '', $caseId = 0){
    $sql = prescriptionSql();
    $params = [];
    if($status != ''){ $sql .= " AND r.status = ?"; array_push($params, $status); }
    if($caseId > 0){ $sql .= " AND r.case_id = ?"; array_push($params, (int)$caseId); }
    return vetSelect($sql . " ORDER BY r.id DESC", $params);
}

function getDoses($prescriptionId){
    return vetSelect("SELECT d.*, u.full_name FROM prescription_doses d LEFT JOIN users u ON d.given_by = u.id
        WHERE d.prescription_id = ? ORDER BY d.id", [(int)$prescriptionId]);
}

function createPrescription($data, $userId){
    $case = getVetCase((int)($data['case_id'] ?? 0));
    $item = vetRow("SELECT * FROM inventory_items WHERE id = ? AND LOWER(category) = 'medicine'", [(int)($data['item_id'] ?? 0)]);
    $doseQty = $data['dose_qty'] ?? '';
    $perDay = (int)($data['per_day'] ?? 0);
    $days = (int)($data['days'] ?? 0);
    $startDate = $data['start_date'] ?? '';
    $withdrawal = $data['withdrawal_days'] ?? '';

    if($case == null || in_array($case['status'], ['Resolved', 'Closed'])){ return "Choose an open case!"; }
    if($item == null || isExpired($item['expiry_date'])){ return "Choose a medicine that is not expired!"; }
    if(!is_numeric($doseQty) || $doseQty <= 0){ return "Dose quantity must be above 0!"; }
    if($perDay < 1 || $perDay > 4){ return "Frequency must be 1-4 per day!"; }
    if($days < 1 || $days > 30){ return "Duration must be 1-30 days!"; }
    if(!ctype_digit($withdrawal) || $withdrawal > 60){ return "Withdrawal must be 0-60 days!"; }
    if(!vetIsDate($startDate) || $startDate < $case['reported_date']){ return "Start date cannot be before the case date!"; }

    $id = vetInsert("INSERT INTO prescriptions (case_id, pond_id, item_id, dose_qty, per_day, days, start_date, withdrawal_days, withdrawal_end, instructions, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [(int)$case['id'], (int)$case['pond_id'], (int)$item['id'], (float)$doseQty, $perDay, $days, $startDate, (int)$withdrawal,
         getWithdrawalEnd($startDate, $days, (int)$withdrawal), trim($data['instructions'] ?? ''), (int)$userId]);
    addCaseEvent($case['id'], 'Prescription', vetCode('RX', $id) . ' drafted (' . $item['item_name'] . ')', $userId);
    return (int)$id;
}

function addDoseRows($rx, $fromDay, $toDay){
    global $vetSlots;
    for($day = $fromDay; $day < $toDay; $day++){
        foreach($vetSlots[(int)$rx['per_day']] as $slot){
            vetRun("INSERT INTO prescription_doses (prescription_id, dose_date, time_slot, planned_qty) VALUES (?, ?, ?, ?)",
                [(int)$rx['id'], vetAddDays($rx['start_date'], $day), $slot, (float)$rx['dose_qty']]);
        }
    }
}

function issuePrescription($rx, $userId){
    if($rx['status'] != 'Draft'){ return "Only a draft can be issued!"; }
    if(isExpired($rx['expiry_date'])){ return "Medicine has expired!"; }
    vetExecute("UPDATE prescriptions SET status = 'Issued' WHERE id = ?", [(int)$rx['id']]);
    addDoseRows($rx, 0, (int)$rx['days']);
    addCaseEvent($rx['case_id'], 'Prescription', vetCode('RX', $rx['id']) . ' issued', $userId);
    markMissedDoses();
    return "";
}

function acknowledgePrescription($rx){
    if($rx['status'] != 'Issued'){ return "Only an issued plan can be acknowledged!"; }
    vetExecute("UPDATE prescriptions SET status = 'Acknowledged' WHERE id = ?", [(int)$rx['id']]);
    return "";
}

function flagEmergency($rx, $userId){
    if($rx['status'] != 'Issued' || $rx['severity'] != 'Critical'){ return "Emergency is only for an issued plan of a Critical case!"; }
    vetExecute("UPDATE prescriptions SET emergency = 1 WHERE id = ?", [(int)$rx['id']]);
    addCaseEvent($rx['case_id'], 'Emergency', vetCode('RX', $rx['id']) . ' flagged Emergency', $userId);
    return "";
}

function extendPrescription($rx, $extra, $userId){
    $extra = (int)$extra;
    if(!in_array($rx['status'], ['Issued','Acknowledged','In Progress'])){ return "This plan cannot be extended!"; }
    if($extra < 1 || $rx['days'] + $extra > 30){ return "Total duration cannot exceed 30 days!"; }
    $days = (int)$rx['days'] + $extra;
    addDoseRows($rx, (int)$rx['days'], $days);
    vetExecute("UPDATE prescriptions SET days = ?, withdrawal_end = ? WHERE id = ?",
        [$days, getWithdrawalEnd($rx['start_date'], $days, (int)$rx['withdrawal_days']), (int)$rx['id']]);
    addCaseEvent($rx['case_id'], 'Prescription', vetCode('RX', $rx['id']) . ' extended by ' . $extra . ' day(s)', $userId);
    return "";
}

function cancelPrescription($rx, $userId){
    if(in_array($rx['status'], ['Completed','Cancelled'])){ return "This plan cannot be cancelled!"; }
    vetExecute("UPDATE prescriptions SET status = 'Cancelled' WHERE id = ?", [(int)$rx['id']]);
    vetExecute("DELETE FROM prescription_doses WHERE prescription_id = ? AND status = 'Pending'", [(int)$rx['id']]);
    addCaseEvent($rx['case_id'], 'Prescription', vetCode('RX', $rx['id']) . ' cancelled', $userId);
    return "";
}

function canGiveDose($rx){
    return in_array($rx['status'], ['Acknowledged','In Progress']) || ($rx['status'] == 'Issued' && $rx['emergency'] == 1);
}

function changeMedicineStock($itemId, $change, $purpose, $userId){
    $changed = vetExecute("UPDATE inventory_items SET quantity = quantity + ? WHERE id = ? AND quantity + ? >= 0",
        [(float)$change, (int)$itemId, (float)$change]);
    if($changed != 1){ return false; }
    vetRun("INSERT INTO inventory_movements (item_id, movement_type, quantity, unit_cost, movement_date, purpose, created_by) VALUES (?, ?, ?, 0, ?, ?, ?)",
        [(int)$itemId, $change < 0 ? 'out' : 'in', (float)abs($change), vetToday(), $purpose, (int)$userId]);
    return true;
}

function giveDose($rx, $doseId, $qty, $note, $userId){
    if(!canGiveDose($rx)){ return "Waiting for acknowledgment (or flag as Emergency)!"; }
    $dose = vetRow("SELECT * FROM prescription_doses WHERE id = ? AND prescription_id = ?", [(int)$doseId, (int)$rx['id']]);
    if($dose == null || $dose['status'] != 'Pending'){ return "Dose is not pending!"; }
    if($dose['dose_date'] > vetToday()){ return "A future dose cannot be given yet!"; }
    if(isExpired($rx['expiry_date'])){ return "This medicine is expired!"; }
    if(!is_numeric($qty) || $qty <= 0){ return "Quantity must be above 0!"; }

    $changed = vetExecute("UPDATE prescription_doses SET status = 'Given', given_qty = ?, given_by = ?, given_at = ?, note = ?
        WHERE id = ? AND status = 'Pending'", [(float)$qty, (int)$userId, date('Y-m-d H:i:s'), $note, (int)$doseId]);
    if($changed != 1){ return "Dose was already updated!"; }
    if(!changeMedicineStock($rx['item_id'], -(float)$qty, 'Treatment ' . vetCode('RX', $rx['id']), $userId)){
        return "Insufficient medicine stock!";
    }
    $left = vetValue("SELECT COUNT(*) FROM prescription_doses WHERE prescription_id = ? AND status = 'Pending'", [(int)$rx['id']]);
    vetExecute("UPDATE prescriptions SET status = ? WHERE id = ?", [$left > 0 ? 'In Progress' : 'Completed', (int)$rx['id']]);
    return "";
}

function correctDose($rx, $doseId, $qty, $reason, $userId){
    $dose = vetRow("SELECT * FROM prescription_doses WHERE id = ? AND prescription_id = ? AND status = 'Given'", [(int)$doseId, (int)$rx['id']]);
    if($dose == null){ return "Only a given dose can be corrected!"; }
    if(!is_numeric($qty) || $qty <= 0){ return "Quantity must be above 0!"; }
    if(mb_strlen($reason) < 3){ return "Enter a reason!"; }
    $difference = (float)$dose['given_qty'] - (float)$qty;
    if($difference != 0 && !changeMedicineStock($rx['item_id'], $difference, 'Dose correction ' . vetCode('RX', $rx['id']), $userId)){
        return "Insufficient medicine stock!";
    }
    vetExecute("UPDATE prescription_doses SET given_qty = ?, note = ? WHERE id = ?", [(float)$qty, 'Corrected: ' . $reason, (int)$doseId]);
    addCaseEvent($rx['case_id'], 'Correction', 'Dose ' . $dose['dose_date'] . ': ' . $dose['given_qty'] . ' to ' . $qty . ' (' . $reason . ')', $userId);
    return "";
}

function getShortfall($rx){
    if($rx['status'] == 'Draft'){
        $need = $rx['dose_qty'] * $rx['per_day'] * $rx['days'];
    } else {
        $need = (float)vetValue("SELECT SUM(planned_qty) FROM prescription_doses WHERE prescription_id = ? AND status = 'Pending'", [(int)$rx['id']]);
    }
    return max(0, round($need - $rx['stock'], 2));
}

function hasPurchaseRequest($prescriptionId){
    return vetValue("SELECT COUNT(*) FROM purchase_requests WHERE prescription_id = ?", [(int)$prescriptionId]) > 0;
}

function requestPurchase($rx, $userId){
    $short = getShortfall($rx);
    if($short <= 0){ return "Stock is sufficient!"; }
    if(hasPurchaseRequest($rx['id'])){ return "Already requested!"; }
    vetRun("INSERT INTO purchase_requests (prescription_id, item_id, quantity, created_by) VALUES (?, ?, ?, ?)",
        [(int)$rx['id'], (int)$rx['item_id'], (float)$short, (int)$userId]);
    return "";
}
?>
