<?php
require_once('../config.php');
startSession();
require_once('../controller/authCheck.php');
checkAccess('dashboard');

if(in_array(strtolower($_SESSION['role']), ['veterinarian', 'vet'])){
    header('location: vetDashboard.php');
    exit();
}
require_once('../model/dashboardModel.php');

$stats = getDashboardStats();
$todayFeed = getTodayFeedByPond();
$alerts = getDashboardAlerts();
$activities = getRecentActivities(canAccess('harvest'), canAccess('sales'));
$today = getToday();

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
require_once('include/header.php');
?>

<div class="container">
    <div class="dashboard-header">
        <h1>Welcome, <?=e($_SESSION['full_name'])?>!</h1>
        <p>Logged in as <strong><?=e(ucfirst($_SESSION['role']))?></strong> | Today: <?=e($today)?></p>
    </div>

    <?php
    if(isset($_REQUEST['error']) && $_REQUEST['error'] == "forbidden"){
        echo "<div class='alert alert-error'>You do not have permission to open that page!</div>";
    }
    ?>

    
    <div class="dashboard-cards">
        <div class="card">
            <h3>Active Ponds</h3>
            <div class="card-number"><?=$stats['active_ponds']?></div>
            <p>of <?=$stats['total_ponds']?> total ponds</p>
            <?php if(canAccess('ponds')): ?>
                <a href="<?=BASE_URL?>view/<?=$menuItems['ponds'][1]?>" class="btn btn-secondary btn-small">View Ponds</a>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3>Fish Stock</h3>
            <div class="card-number"><?=number_format($stats['fish_stock'])?></div>
            <p>estimated fish count</p>
            <?php if(canAccess('stock')): ?>
                <a href="<?=BASE_URL?>view/<?=$menuItems['stock'][1]?>" class="btn btn-secondary btn-small">View Stock</a>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3>Feed Today</h3>
            <div class="card-number"><?=number_format($stats['feed_today_kg'], 2)?> kg</div>
            <p>cost: Tk <?=number_format($stats['feed_today_cost'], 2)?></p>
            <?php if(canAccess('feed')): ?>
                <a href="<?=BASE_URL?>view/<?=$menuItems['feed'][1]?>" class="btn btn-secondary btn-small">View Feed</a>
            <?php endif; ?>
        </div>

        <?php if(canAccess('sales')): ?>
        <div class="card">
            <h3>Income</h3>
            <div class="card-number">Tk <?=number_format($stats['income'], 2)?></div>
            <p>dues: Tk <?=number_format($stats['dues'], 2)?></p>
            <a href="<?=BASE_URL?>view/<?=$menuItems['sales'][1]?>" class="btn btn-secondary btn-small">View Sales</a>
        </div>
        <?php endif; ?>

        <?php if(canAccess('finance')): ?>
        <div class="card">
            <h3>Expense</h3>
            <div class="card-number">Tk <?=number_format($stats['expense'], 2)?></div>
            <p>recorded expenses</p>
            <a href="<?=BASE_URL?>view/<?=$menuItems['finance'][1]?>" class="btn btn-secondary btn-small">View Expenses</a>
        </div>

        <div class="card">
            <h3>Net Profit</h3>
            <div class="card-number" <?php if($stats['profit'] < 0){ echo "style='color:#cc0000;'"; } ?>>Tk <?=number_format($stats['profit'], 2)?></div>
            <p>income - expense</p>
            <a href="<?=BASE_URL?>view/<?=$menuItems['finance'][1]?>" class="btn btn-secondary btn-small">View Finance</a>
        </div>
        <?php endif; ?>

        <?php if(canAccess('users')): ?>
        <div class="card">
            <h3>Pending Approvals</h3>
            <div class="card-number"><?=$stats['pending_users']?></div>
            <p>new accounts waiting</p>
            <a href="<?=BASE_URL?>view/<?=$menuItems['users'][1]?>" class="btn btn-secondary btn-small">Manage Users</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Today's Feed + Alerts -->
    <div class="dashboard-cards" style="grid-template-columns: 1fr 1fr;">
        <div class="card" style="text-align: left;">
            <h3>Today's Feed</h3>

            <?php if(count($todayFeed) == 0): ?>
                <div class="alert alert-info">No feed recorded today.</div>
            <?php else: ?>
                <table>
                    <tr>
                    <th>Pond</th>
                    <th>Feed (kg)</th>
                    <th>Cost (Tk)</th>
                    </tr>
                    <?php foreach($todayFeed as $feed): ?>
                    <tr>
                    <td><?=e($feed['pond_name'])?></td>
                    <td><?=number_format($feed['total_kg'], 2)?></td>
                    <td><?=number_format($feed['total_cost'], 2)?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td><strong><?=number_format($stats['feed_today_kg'], 2)?></strong></td>
                        <td><strong><?=number_format($stats['feed_today_cost'], 2)?></strong></td>
                    </tr>
                </table>
            <?php endif; ?>
        </div>

        <div class="card" style="text-align: left;">
            <h3>Important Alerts</h3>

            <?php if(count($alerts) == 0): ?>
                <div class="alert alert-success">No alerts. Everything looks fine.</div>
            <?php else: ?>
                <?php foreach($alerts as $alert): ?>
                <p>
                    <?php
                    if($alert['severity'] == 'high'){
                        echo "<span class='status status-rejected'>High</span>";
                    } else {
                        echo "<span class='status status-pending'>Medium</span>";
                    }
                    ?>
                    <?=e($alert['message'])?>
                    <?php if(canAccess($alert['module'])): ?>
                        <a href="<?=BASE_URL?>view/<?=$menuItems[$alert['module']][1]?>">View</a>
                    <?php endif; ?>
                </p>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

     
    <h3>Recent Activity</h3>

    <?php if(count($activities) == 0): ?>
        <div class="alert alert-info">No recent activity.</div>
    <?php else: ?>
        <table>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Pond</th>
                <th>Summary</th>
            </tr>
            <?php foreach($activities as $activity): ?>
            <tr>
                <td><?=e($activity['activity_date'])?></td>
                <td><?=e($activity['activity_type'])?></td>
                <td><?=e($activity['pond_name'])?></td>
                <td><?=e($activity['summary'])?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<?php require_once('include/footer.php'); ?>