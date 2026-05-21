<?php
require_once __DIR__ . '/auth_guard.php';

$pdo = getDB();

$stmtUpcoming = $pdo->prepare("
    SELECT COUNT(*) FROM reservations
    WHERE user_id = ? AND status IN ('pending','approved')
    AND reservation_date >= CURDATE()
");
$stmtUpcoming->execute([$currentUserId]);
$upcomingCount = (int) $stmtUpcoming->fetchColumn();

$stmtPast = $pdo->prepare("
    SELECT COUNT(*) FROM reservations
    WHERE user_id = ?
    AND (status = 'cancelled' OR (status IN ('approved','rejected') AND reservation_date < CURDATE()))
");
$stmtPast->execute([$currentUserId]);
$pastCount = (int) $stmtPast->fetchColumn();

$rooms = $pdo->query("
    SELECT r.*, p.daily_rate, p.monthly_rate
    FROM rooms r
    LEFT JOIN pricing p ON p.room_id = r.id
    WHERE r.status = 'active'
    ORDER BY r.type
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoWork - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden">

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="md:hidden flex items-center justify-between bg-white border-b border-gray-200 px-4 py-3 w-full absolute top-0 z-50">
        <span class="font-bold text-2xl text-indigo-600">CoWork</span>
        <button class="text-gray-500 focus:outline-none">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    <main class="flex-1 overflow-y-auto bg-gray-50 mt-14 md:mt-0">
        <div class="p-8 max-w-6xl mx-auto w-full">

            <div class="flex justify-between items-center mb-10">
                <div>
                    <h1 class="text-3xl font-extrabold text-gray-900">Welcome back, <?= htmlspecialchars($currentUserName) ?> 👋</h1>
                    <p class="mt-2 text-sm text-gray-500">Here's what's happening with your bookings today.</p>
                </div>
                <div class="hidden sm:flex items-center space-x-3">
                    <span class="text-sm font-medium text-gray-700"><?= htmlspecialchars($currentUserName) ?></span>
                    <div class="h-10 w-10 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold text-sm">
                        <?= strtoupper(substr($currentUserName, 0, 1)) ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center hover:shadow-md transition">
                    <div class="p-3 bg-indigo-100 text-indigo-600 rounded-lg">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div class="ml-5">
                        <p class="text-sm font-medium text-gray-500">Upcoming Reservations</p>
                        <h3 class="text-2xl font-bold text-gray-900"><?= $upcomingCount ?></h3>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center hover:shadow-md transition">
                    <div class="p-3 bg-green-100 text-green-600 rounded-lg">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div class="ml-5">
                        <p class="text-sm font-medium text-gray-500">Past Reservations</p>
                        <h3 class="text-2xl font-bold text-gray-900"><?= $pastCount ?></h3>
                    </div>
                </div>
            </div>

            <h2 class="text-xl font-bold text-gray-900 mb-6">Explore Workspaces</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-8">
                <?php foreach ($rooms as $room):
                    $images = json_decode($room['images'] ?? '[]', true);
                    $imgSrc = !empty($images[0]) ? htmlspecialchars($images[0])
                        : 'https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&q=80&w=800';
                    $typeLabel = ['shared' => 'Shared Space', 'private' => 'Private Office', 'meeting' => 'Meeting Room'][$room['type']] ?? ucfirst($room['type']);
                    $price = $room['daily_rate'] ? number_format($room['daily_rate'], 0) : '—';
                ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col group hover:shadow-lg transition">
                    <div class="h-48 overflow-hidden relative">
                        <img class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                             src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($room['name']) ?>">
                        <div class="absolute top-4 right-4 bg-white px-3 py-1 rounded-full text-xs font-semibold text-gray-800 shadow">
                            From <?= $price ?> dt/day
                        </div>
                        <div class="absolute top-4 left-4 bg-indigo-600 text-white px-2 py-1 rounded text-xs font-medium">
                            <?= $typeLabel ?>
                        </div>
                    </div>
                    <div class="p-6 flex-1 flex flex-col">
                        <h3 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($room['name']) ?></h3>
                        <p class="mt-1 text-sm text-gray-500 mb-4 flex-1">
                            Capacity: <?= $room['capacity'] ?> person<?= $room['capacity'] > 1 ? 's' : '' ?>
                        </p>
                        <a href="reserve.php?room_id=<?= $room['id'] ?>"
                           class="w-full flex justify-center py-2.5 border border-indigo-600 rounded-md text-sm font-medium text-indigo-600 bg-white hover:bg-indigo-50 transition">
                            Reserve
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($rooms)): ?>
                <div class="col-span-full text-center py-12 text-gray-400">
                    <p>No spaces available at the moment.</p>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </main>
</body>
</html>
