<?php
require_once(__DIR__ . '/db.php');


function getSingleValue($con, $sql){
    $result = mysqli_query($con, $sql);

    if($result){
        $row = mysqli_fetch_row($result);
        if($row && $row[0] != null){
            return $row[0];
        }
    }
    return 0;
}


function getToday(){
    $con = getConnection();
    return getSingleValue($con, "SELECT CURDATE()");
}


function getDashboardStats(){
    $con = getConnection();
    $stats = [];

    
    $stats['active_ponds'] = (int)getSingleValue($con, "SELECT COUNT(*) FROM ponds WHERE status = 'active'");
    $stats['total_ponds'] = (int)getSingleValue($con, "SELECT COUNT(*) FROM ponds");

  
    $stocked = (int)getSingleValue($con, "SELECT SUM(fingerling_count) FROM stockings");
    $adjusted = (int)getSingleValue($con, "SELECT SUM(adjustment_count) FROM stock_adjustments");
    $harvested = (int)getSingleValue($con, "SELECT SUM(harvested_count) FROM harvests");
    $dead = (int)getSingleValue($con, "SELECT SUM(dead_count) FROM mortality_records");
    $stock = $stocked + $adjusted - $harvested - $dead;
    if($stock < 0){
        $stock = 0;
    }
    $stats['fish_stock'] = $stock;

  
    $stats['feed_today_kg'] = (float)getSingleValue($con, "SELECT SUM(quantity_kg) FROM feed_records WHERE feed_date = CURDATE()");
    $stats['feed_today_cost'] = (float)getSingleValue($con, "SELECT SUM(total_cost) FROM feed_records WHERE feed_date = CURDATE()");

    
    $stats['income'] = (float)getSingleValue($con, "SELECT SUM(total_amount) FROM sales");
    $stats['dues'] = (float)getSingleValue($con, "SELECT SUM(due_amount) FROM sales");
    $stats['expense'] = (float)getSingleValue($con, "SELECT SUM(amount) FROM expenses");
    $stats['profit'] = $stats['income'] - $stats['expense'];

   
    $stats['pending_users'] = (int)getSingleValue($con, "SELECT COUNT(*) FROM users WHERE status = 'pending'");

    return $stats;
}


function getTodayFeedByPond(){
    $con = getConnection();

    $sql = "SELECT p.pond_name, SUM(f.quantity_kg) AS total_kg, SUM(f.total_cost) AS total_cost
            FROM feed_records f
            JOIN ponds p ON f.pond_id = p.id
            WHERE f.feed_date = CURDATE()
            GROUP BY p.id, p.pond_name
            ORDER BY p.pond_name";
    $result = mysqli_query($con, $sql);

    $rows = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($rows, $row);
    }
    return $rows;
}


function getDashboardAlerts(){
    $con = getConnection();
    $alerts = [];


    $sql = "SELECT item_name, unit, quantity, reorder_level FROM inventory_items
            WHERE quantity <= reorder_level ORDER BY item_name";
    $result = mysqli_query($con, $sql);
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($alerts, [
            'severity' => 'medium',
            'message' => 'Low stock: ' . $row['item_name'] . ' (' . (float)$row['quantity'] . ' ' . $row['unit'] . ' left, reorder level ' . (float)$row['reorder_level'] . ')',
            'module' => 'inventory'
        ]);
    }

  
    $sql = "SELECT p.pond_name, w.next_test_date FROM water_tests w
            JOIN ponds p ON w.pond_id = p.id
            WHERE p.status = 'active'
            AND w.next_test_date IS NOT NULL
            AND w.next_test_date < CURDATE()
            AND w.id = (SELECT MAX(w2.id) FROM water_tests w2 WHERE w2.pond_id = w.pond_id)
            ORDER BY w.next_test_date";
    $result = mysqli_query($con, $sql);
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($alerts, [
            'severity' => 'high',
            'message' => 'Water test overdue for ' . $row['pond_name'] . ' (was due on ' . $row['next_test_date'] . ')',
            'module' => 'water'
        ]);
    }

    
    $sql = "SELECT pond_name FROM ponds WHERE status = 'active' AND water_condition = 'poor' ORDER BY pond_name";
    $result = mysqli_query($con, $sql);
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($alerts, [
            'severity' => 'medium',
            'message' => $row['pond_name'] . ' water condition is marked poor',
            'module' => 'ponds'
        ]);
    }

    return $alerts;
}


function getRecentActivities($includeHarvest, $includeFinance){
    $con = getConnection();
    $parts = [];

 
    array_push($parts, "SELECT s.stocking_date AS activity_date, 'Stocking' AS activity_type, p.pond_name AS pond_name,
            CONCAT(s.fingerling_count, ' ', sp.species_name, ' fingerlings stocked') AS summary, s.created_at AS created_time
            FROM stockings s
            JOIN ponds p ON s.pond_id = p.id
            JOIN species sp ON s.species_id = sp.id");

    
    array_push($parts, "SELECT f.feed_date, 'Feed', p.pond_name,
            CONCAT(f.quantity_kg, ' kg ', f.feed_type, ' fed'), f.created_at
            FROM feed_records f
            JOIN ponds p ON f.pond_id = p.id");

    
    array_push($parts, "SELECT w.test_date, 'Water Test', p.pond_name,
            CONCAT('pH ', w.ph, ', temp ', w.temperature, ' C, oxygen ', w.dissolved_oxygen, ' mg/L'), w.created_at
            FROM water_tests w
            JOIN ponds p ON w.pond_id = p.id");


    array_push($parts, "SELECT h.record_date, 'Health', p.pond_name,
            CONCAT('Symptom noted: ', h.symptom), h.created_at
            FROM health_records h
            JOIN ponds p ON h.pond_id = p.id");

    
    if($includeHarvest){
        array_push($parts, "SELECT hv.harvest_date, 'Harvest', p.pond_name,
                CONCAT(hv.saleable_kg, ' kg ', sp.species_name, ' harvested'), hv.created_at
                FROM harvests hv
                JOIN ponds p ON hv.pond_id = p.id
                JOIN species sp ON hv.species_id = sp.id");
    }

    
    if($includeFinance){
        array_push($parts, "SELECT sl.sale_date, 'Sale', '-',
                CONCAT(sl.weight_kg, ' kg sold to ', c.customer_name), sl.created_at
                FROM sales sl
                JOIN customers c ON sl.customer_id = c.id");

        array_push($parts, "SELECT e.expense_date, 'Expense', IFNULL(p.pond_name, '-'),
                CONCAT(e.category, ': Tk ', e.amount), e.created_at
                FROM expenses e
                LEFT JOIN ponds p ON e.pond_id = p.id");
    }

    $sql = "SELECT * FROM (" . implode(" UNION ALL ", $parts) . ") AS activities
            ORDER BY activity_date DESC, created_time DESC LIMIT 5";
    $result = mysqli_query($con, $sql);

    $activities = [];
    while($result && $row = mysqli_fetch_assoc($result)){
        array_push($activities, $row);
    }
    return $activities;
}
?>