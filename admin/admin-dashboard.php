<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo = getDB();

// Stats
$totalReservations = $pdo->query("SELECT COUNT(*) FROM reservations")->fetchColumn();
$pendingCount      = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();
$totalRevenue      = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM reservations WHERE status = 'approved'")->fetchColumn();
$activeUsers       = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND status = 'active'")->fetchColumn();

// Current month reservations
$monthRes = $pdo->query("SELECT COUNT(*) FROM reservations WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn();

// Pending reservations (last 8)
$pending = $pdo->query(
    "SELECT r.id, u.name AS user_name, rm.name AS room_name, r.reservation_date, r.duration, r.total_amount
     FROM reservations r
     JOIN users u ON u.id = r.user_id
     JOIN rooms rm ON rm.id = r.room_id
     WHERE r.status = 'pending'
     ORDER BY r.created_at DESC
     LIMIT 8"
)->fetchAll();

// Flash message
$flash = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-20">
        <h1 class="text-xl font-bold text-gray-800">Admin Dashboard</h1>
        <div class="flex items-center space-x-3">
            <span class="text-sm text-gray-500"><?= htmlspecialchars($_SESSION['name']) ?></span>
            <div class="h-8 w-8 bg-indigo-100 text-indigo-700 rounded-full flex items-center justify-center font-bold text-sm">
                <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
            </div>
        </div>
    </header>

    <div class="p-8 max-w-7xl mx-auto w-full">

        <?php if ($flash): ?>
        <div class="mb-6 bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm">
            <?= htmlspecialchars($flash) ?>
        </div>
        <?php endif; ?>

        <!-- KPI Widgets -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col hover:shadow-md transition">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Total Reservations</span>
                <h3 class="text-3xl font-extrabold text-gray-900 mb-1"><?= number_format($totalReservations) ?></h3>
                <span class="text-xs text-indigo-500 font-medium"><?= $monthRes ?> this month</span>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col hover:shadow-md transition">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Pending Approval</span>
                <h3 class="text-3xl font-extrabold text-gray-900 mb-1"><?= $pendingCount ?></h3>
                <a href="reservations.php?status=pending" class="text-xs text-yellow-600 font-medium hover:underline">View pending</a>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col hover:shadow-md transition">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Total Revenue</span>
                <h3 class="text-3xl font-extrabold text-gray-900 mb-1">$<?= number_format($totalRevenue, 0) ?></h3>
                <span class="text-xs text-green-500 font-medium">Approved reservations</span>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col hover:shadow-md transition">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Active Users</span>
                <h3 class="text-3xl font-extrabold text-gray-900 mb-1"><?= $activeUsers ?></h3>
                <a href="users.php" class="text-xs text-indigo-500 font-medium hover:underline">Manage users</a>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mb-8">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Quick Actions</h2>
            <div class="flex flex-wrap gap-4">
                <a href="room-form.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 transition shadow-sm">
                    + Add Room
                </a>
                <a href="reservations.php?status=pending" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 transition shadow-sm">
                    View Pending Reservations
                    <?php if ($pendingCount > 0): ?>
                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="promo-form.php" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 transition shadow-sm">
                    Create Promotion
                </a>
            </div>
        </div>

        <!-- Recent Pending Reservations -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-900">Recent Pending Reservations</h3>
                <a href="reservations.php" class="text-sm text-indigo-600 hover:underline">View all</a>
            </div>
            <?php if (empty($pending)): ?>
            <div class="px-6 py-10 text-center text-gray-400 text-sm">No pending reservations.</div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold">User</th>
                            <th class="px-6 py-3 text-left font-semibold">Space</th>
                            <th class="px-6 py-3 text-left font-semibold">Date</th>
                            <th class="px-6 py-3 text-left font-semibold">Duration</th>
                            <th class="px-6 py-3 text-left font-semibold">Amount</th>
                            <th class="px-6 py-3 text-left font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200 text-sm">
                        <?php foreach ($pending as $r): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900"><?= htmlspecialchars($r['user_name']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500"><?= htmlspecialchars($r['room_name']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500"><?= date('M j, Y', strtotime($r['reservation_date'])) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500"><?= $r['duration'] ?> day<?= $r['duration'] > 1 ? 's' : '' ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-700 font-medium">$<?= number_format($r['total_amount'], 2) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="reservations.php?highlight=<?= $r['id'] ?>" class="text-indigo-600 hover:text-indigo-900 text-xs font-medium">Review</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>
</main>
</body>
</html>
