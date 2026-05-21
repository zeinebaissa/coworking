<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo = getDB();

$rooms = $pdo->query(
    "SELECT r.id, r.name, r.type,
            p.id AS pricing_id, p.daily_rate, p.half_month_rate, p.monthly_rate
     FROM rooms r
     LEFT JOIN pricing p ON p.room_id = r.id
     ORDER BY r.name"
)->fetchAll();

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Pricing</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center px-8 sticky top-0 z-20">
        <h1 class="text-xl font-bold text-gray-800">Pricing Management</h1>
    </header>

    <div class="p-8 max-w-7xl mx-auto w-full">

        <?php if ($flashSuccess): ?>
        <div class="mb-4 bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <h2 class="text-lg font-bold text-gray-900">Room Pricing List</h2>
                <span class="text-sm text-gray-400">Click Edit to set rates for each room</span>
            </div>
            <div class="overflow-x-auto">
                <?php if (empty($rooms)): ?>
                <div class="px-6 py-12 text-center text-gray-400 text-sm">No rooms found. <a href="room-form.php" class="text-indigo-600 hover:underline">Add rooms first</a>.</div>
                <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-4 text-left">Room Name</th>
                            <th class="px-6 py-4 text-left">Type</th>
                            <th class="px-6 py-4 text-left">Daily Rate</th>
                            <th class="px-6 py-4 text-left">15-Day Rate</th>
                            <th class="px-6 py-4 text-left">Monthly Rate</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        <?php foreach ($rooms as $row): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap font-bold text-gray-900"><?= htmlspecialchars($row['name']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500 capitalize"><?= $row['type'] ?></td>
                            <td class="px-6 py-4 whitespace-nowrap font-medium <?= $row['daily_rate'] ? 'text-green-600' : 'text-gray-300' ?>">
                                <?= $row['daily_rate'] ? '$' . number_format($row['daily_rate'], 2) : '—' ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap font-medium <?= $row['half_month_rate'] ? 'text-green-600' : 'text-gray-300' ?>">
                                <?= $row['half_month_rate'] ? '$' . number_format($row['half_month_rate'], 2) : '—' ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap font-medium <?= $row['monthly_rate'] ? 'text-green-600' : 'text-gray-300' ?>">
                                <?= $row['monthly_rate'] ? '$' . number_format($row['monthly_rate'], 2) : '—' ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right font-medium">
                                <a href="pricing-form.php?room_id=<?= $row['id'] ?>"
                                   class="text-indigo-600 hover:text-indigo-900 px-3 py-1 border border-indigo-200 rounded text-xs">
                                    <?= $row['pricing_id'] ? 'Edit' : 'Set Pricing' ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
</body>
</html>
