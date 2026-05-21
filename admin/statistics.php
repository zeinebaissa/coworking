<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo = getDB();

// KPIs
$totalRevenue     = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM reservations WHERE status='approved'")->fetchColumn();
$thisMonthCount   = (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn();
$lastMonthCount   = (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE MONTH(created_at)=MONTH(CURDATE()-INTERVAL 1 MONTH) AND YEAR(created_at)=YEAR(CURDATE()-INTERVAL 1 MONTH)")->fetchColumn();

// Most booked room
$topRoom = $pdo->query(
    "SELECT rm.name, COUNT(r.id) AS cnt
     FROM reservations r JOIN rooms rm ON rm.id=r.room_id
     WHERE r.status='approved'
     GROUP BY r.room_id ORDER BY cnt DESC LIMIT 1"
)->fetch();

// Reservations per month (last 12 months)
$monthly = $pdo->query(
    "SELECT DATE_FORMAT(reservation_date,'%Y-%m') AS month, COUNT(*) AS cnt
     FROM reservations
     WHERE reservation_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
     GROUP BY month ORDER BY month ASC"
)->fetchAll();

// Revenue per month (last 12 months, approved only)
$revenueMonthly = $pdo->query(
    "SELECT DATE_FORMAT(reservation_date,'%Y-%m') AS month, SUM(total_amount) AS revenue
     FROM reservations
     WHERE status='approved' AND reservation_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
     GROUP BY month ORDER BY month ASC"
)->fetchAll();

// Room type distribution (approved)
$typeDistrib = $pdo->query(
    "SELECT rm.type, COUNT(r.id) AS cnt
     FROM reservations r JOIN rooms rm ON rm.id=r.room_id
     WHERE r.status='approved'
     GROUP BY rm.type"
)->fetchAll();

// Status distribution
$statusDistrib = $pdo->query(
    "SELECT status, COUNT(*) AS cnt FROM reservations GROUP BY status"
)->fetchAll();

// Total users
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$activeUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='active'")->fetchColumn();

// Build chart data
$monthLabels   = array_column($monthly, 'month');
$monthCounts   = array_column($monthly, 'cnt');
$revLabels     = array_column($revenueMonthly, 'month');
$revValues     = array_map(fn($r) => (float)$r['revenue'], $revenueMonthly);
$typeLabels    = array_column($typeDistrib, 'type');
$typeCounts    = array_column($typeDistrib, 'cnt');
$statusLabels  = array_column($statusDistrib, 'status');
$statusCounts  = array_column($statusDistrib, 'cnt');

$monthGrowth = $lastMonthCount > 0
    ? round((($thisMonthCount - $lastMonthCount) / $lastMonthCount) * 100, 1)
    : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Statistics</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center px-8 sticky top-0 z-20">
        <h1 class="text-xl font-bold text-gray-800">Analytics &amp; Statistics</h1>
    </header>

    <div class="p-8 max-w-7xl mx-auto w-full">

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-indigo-600 text-white rounded-xl shadow-sm p-6 flex flex-col">
                <span class="text-indigo-100 uppercase tracking-widest text-xs font-bold mb-2">Total Revenue</span>
                <h3 class="text-4xl font-extrabold">$<?= number_format($totalRevenue, 0) ?></h3>
                <span class="text-indigo-200 text-xs mt-1">Approved reservations</span>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col">
                <span class="text-gray-500 uppercase tracking-widest text-xs font-bold mb-2">This Month</span>
                <h3 class="text-4xl font-extrabold text-gray-800"><?= $thisMonthCount ?></h3>
                <span class="text-sm font-medium <?= $monthGrowth >= 0 ? 'text-green-500' : 'text-red-500' ?> mt-2">
                    <?= $monthGrowth >= 0 ? '+' : '' ?><?= $monthGrowth ?>% vs last month
                </span>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col">
                <span class="text-gray-500 uppercase tracking-widest text-xs font-bold mb-2">Active Users</span>
                <h3 class="text-4xl font-extrabold text-gray-800"><?= $activeUsers ?></h3>
                <span class="text-xs text-gray-400 mt-1"><?= $totalUsers ?> total registered</span>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col">
                <span class="text-gray-500 uppercase tracking-widest text-xs font-bold mb-2">Top Room</span>
                <?php if ($topRoom): ?>
                <h3 class="text-xl font-extrabold text-gray-800"><?= htmlspecialchars($topRoom['name']) ?></h3>
                <span class="text-sm font-medium text-indigo-600 mt-2"><?= $topRoom['cnt'] ?> bookings</span>
                <?php else: ?>
                <h3 class="text-xl font-extrabold text-gray-400">No data yet</h3>
                <?php endif; ?>
            </div>
        </div>

        <!-- Charts grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">

            <!-- Reservations per month -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Reservations per Month</h3>
                <?php if (empty($monthly)): ?>
                <div class="flex items-center justify-center h-48 text-gray-400 text-sm">No reservation data yet.</div>
                <?php else: ?>
                <canvas id="monthlyChart" height="200"></canvas>
                <?php endif; ?>
            </div>

            <!-- Room type distribution -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Bookings by Room Type</h3>
                <?php if (empty($typeDistrib)): ?>
                <div class="flex items-center justify-center h-48 text-gray-400 text-sm">No data yet.</div>
                <?php else: ?>
                <div class="flex items-center justify-center">
                    <canvas id="typeChart" height="220" style="max-width:280px"></canvas>
                </div>
                <?php endif; ?>
            </div>

            <!-- Revenue per month (full width) -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 lg:col-span-2">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Revenue Overview (Last 12 Months)</h3>
                <?php if (empty($revenueMonthly)): ?>
                <div class="flex items-center justify-center h-48 text-gray-400 text-sm">No revenue data yet.</div>
                <?php else: ?>
                <canvas id="revenueChart" height="120"></canvas>
                <?php endif; ?>
            </div>

            <!-- Reservation status distribution -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Reservation Status Breakdown</h3>
                <?php if (empty($statusDistrib)): ?>
                <div class="flex items-center justify-center h-48 text-gray-400 text-sm">No data yet.</div>
                <?php else: ?>
                <div class="flex items-center justify-center">
                    <canvas id="statusChart" height="220" style="max-width:280px"></canvas>
                </div>
                <?php endif; ?>
            </div>

            <!-- Summary table -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900">Status Summary</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3 text-left">Status</th>
                            <th class="px-6 py-3 text-right">Count</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($statusDistrib as $s):
                            $cls = match($s['status']) {
                                'pending'   => 'bg-yellow-100 text-yellow-800',
                                'approved'  => 'bg-green-100 text-green-800',
                                'rejected'  => 'bg-red-100 text-red-800',
                                'cancelled' => 'bg-gray-100 text-gray-600',
                                default     => 'bg-gray-100 text-gray-600',
                            };
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?= $cls ?> capitalize"><?= $s['status'] ?></span>
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-gray-700"><?= $s['cnt'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
const palette = ['#4F46E5','#7C3AED','#EC4899','#F59E0B','#10B981','#6366F1'];

<?php if (!empty($monthly)): ?>
new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($monthLabels) ?>,
        datasets: [{
            label: 'Reservations',
            data: <?= json_encode($monthCounts) ?>,
            backgroundColor: '#4F46E5',
            borderRadius: 4,
        }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
<?php endif; ?>

<?php if (!empty($typeDistrib)): ?>
new Chart(document.getElementById('typeChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($typeLabels) ?>,
        datasets: [{ data: <?= json_encode($typeCounts) ?>, backgroundColor: palette }]
    },
    options: { plugins: { legend: { position: 'bottom' } } }
});
<?php endif; ?>

<?php if (!empty($revenueMonthly)): ?>
new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($revLabels) ?>,
        datasets: [{
            label: 'Revenue ($)',
            data: <?= json_encode($revValues) ?>,
            borderColor: '#4F46E5',
            backgroundColor: 'rgba(79,70,229,0.08)',
            fill: true,
            tension: 0.3,
            pointRadius: 4,
        }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
<?php endif; ?>

<?php if (!empty($statusDistrib)): ?>
new Chart(document.getElementById('statusChart'), {
    type: 'pie',
    data: {
        labels: <?= json_encode($statusLabels) ?>,
        datasets: [{ data: <?= json_encode($statusCounts) ?>, backgroundColor: ['#FEF08A','#BBF7D0','#FECACA','#E5E7EB'] }]
    },
    options: { plugins: { legend: { position: 'bottom' } } }
});
<?php endif; ?>
</script>
</body>
</html>
