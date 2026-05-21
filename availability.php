<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/api/auth_check.php';

$pdo = getDB();

$rooms = $pdo->query("
    SELECT r.id, r.name, r.type, r.capacity, p.daily_rate, p.half_month_rate, p.monthly_rate
    FROM rooms r
    LEFT JOIN pricing p ON p.room_id = r.id
    WHERE r.status = 'active'
    ORDER BY r.name
")->fetchAll();

$selectedRoomId  = (int) ($_GET['room_id'] ?? $_POST['room_id'] ?? 0);
$result          = null;
$selectedRoom    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roomId    = (int) ($_POST['room_id'] ?? 0);
    $startDate = trim($_POST['start_date'] ?? '');
    $duration  = (int) ($_POST['duration'] ?? 1);
    $selectedRoomId = $roomId;

    if ($roomId > 0 && $startDate && $duration > 0) {
        $endDate = date('Y-m-d', strtotime($startDate . ' +' . ($duration - 1) . ' days'));

        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM reservations
            WHERE room_id = ?
              AND status IN ('pending','approved')
              AND reservation_date <= ?
              AND DATE_ADD(reservation_date, INTERVAL duration - 1 DAY) >= ?
        ");
        $stmt->execute([$roomId, $endDate, $startDate]);
        $conflict = (int) $stmt->fetchColumn() > 0;

        $stmtRoom = $pdo->prepare("
            SELECT r.*, p.daily_rate, p.half_month_rate, p.monthly_rate
            FROM rooms r LEFT JOIN pricing p ON p.room_id = r.id
            WHERE r.id = ? LIMIT 1
        ");
        $stmtRoom->execute([$roomId]);
        $selectedRoom = $stmtRoom->fetch();

        $price = null;
        if ($selectedRoom) {
            if ($duration >= 30 && $selectedRoom['monthly_rate'])
                $price = $selectedRoom['monthly_rate'] * ceil($duration / 30);
            elseif ($duration >= 15 && $selectedRoom['half_month_rate'])
                $price = $selectedRoom['half_month_rate'] * ceil($duration / 15);
            else
                $price = $selectedRoom['daily_rate'] * $duration;
        }

        $result = [
            'available' => !$conflict,
            'start'     => $startDate,
            'end'       => $endDate,
            'duration'  => $duration,
            'price'     => $price,
            'room_id'   => $roomId,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoWork - Check Availability</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .dur-label { border: 1.5px solid #e5e7eb; border-radius: 0.5rem; padding: 0.875rem 1rem; cursor: pointer; transition: all 0.15s; }
        .dur-label:hover { background: #f9fafb; }
        .dur-label.selected { border-color: #6366f1; background: #eef2ff; color: #4338ca; }
    </style>
</head>
<body class="bg-gray-50 flex flex-col min-h-screen">

    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="home.html" class="font-bold text-2xl text-indigo-600">CoWork</a>
                    <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
                        <a href="home.html" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Home</a>
                        <a href="spaces.php" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Spaces</a>
                        <a href="pricing.php" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Pricing</a>
                        <a href="availability.php" class="border-indigo-500 text-gray-900 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Search</a>
                    </div>
                </div>
                <div class="hidden sm:flex sm:items-center space-x-4">
                    <?php if (isLoggedIn()): ?>
                        <a href="api/dashboard.php" class="text-gray-500 hover:text-gray-700 text-sm font-medium"><?= htmlspecialchars($_SESSION['name']) ?></a>
                        <a href="api/logout.php" class="bg-indigo-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-indigo-700 transition">Log out</a>
                    <?php else: ?>
                        <a href="login.html" class="text-gray-500 hover:text-gray-700 text-sm font-medium">Log in</a>
                        <a href="register.html" class="bg-indigo-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-indigo-700 transition">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow max-w-4xl mx-auto py-12 px-4 sm:px-6 lg:px-8 w-full">
        <div class="bg-white shadow-xl rounded-2xl overflow-hidden border border-gray-100">
            <div class="bg-indigo-600 py-6 px-8 text-white">
                <h1 class="text-3xl font-bold">Search Availability</h1>
                <p class="mt-2 text-indigo-100 text-sm">Find the perfect space for your dates.</p>
            </div>

            <div class="p-8">
                <form method="POST" action="availability.php" class="space-y-8">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select a Space</label>
                        <select name="room_id" required
                                class="block w-full pl-3 pr-10 py-3 text-sm border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">— Choose a space —</option>
                            <?php foreach ($rooms as $r): ?>
                            <option value="<?= $r['id'] ?>" <?= $selectedRoomId === (int)$r['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r['name']) ?> — from <?= number_format($r['daily_rate'], 0) ?> dt/day
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Start Date</label>
                            <input type="date" name="start_date" required min="<?= date('Y-m-d') ?>"
                                   value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>"
                                   class="block w-full py-3 px-3 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Duration</label>
                            <?php $selDur = (int)($_POST['duration'] ?? 1); ?>
                            <div class="grid grid-cols-3 gap-2">
                                <?php foreach ([1 => '1 day', 15 => '15 days', 30 => '30 days'] as $val => $lbl): ?>
                                <label class="dur-label text-center text-sm font-medium <?= $selDur === $val ? 'selected' : 'text-gray-600' ?>">
                                    <input type="radio" name="duration" value="<?= $val ?>" class="sr-only" <?= $selDur === $val ? 'checked' : '' ?>>
                                    <?= $lbl ?>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-base font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition">
                        Search Availability
                    </button>
                </form>

                <?php if ($result !== null): ?>
                <div class="mt-10 pt-8 border-t border-gray-200">
                    <?php if ($result['available']): ?>
                    <div class="rounded-xl bg-green-50 border border-green-200 p-6">
                        <div class="flex items-center mb-4">
                            <svg class="h-8 w-8 text-green-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <h2 class="text-2xl font-bold text-green-800">Available!</h2>
                        </div>
                        <p class="text-green-700 mb-2">
                            <strong><?= htmlspecialchars($selectedRoom['name']) ?></strong> is available from
                            <strong><?= date('d M Y', strtotime($result['start'])) ?></strong> to
                            <strong><?= date('d M Y', strtotime($result['end'])) ?></strong>
                            (<?= $result['duration'] ?> day<?= $result['duration'] > 1 ? 's' : '' ?>).
                        </p>
                        <?php if ($result['price']): ?>
                        <p class="text-green-700 mb-6">Estimated total: <strong class="text-2xl"><?= number_format($result['price'], 0) ?> dt</strong></p>
                        <?php endif; ?>
                        <?php if (isLoggedIn()): ?>
                        <a href="api/reserve.php?room_id=<?= $result['room_id'] ?>"
                           class="inline-block bg-indigo-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-indigo-700 transition">
                            Reserve this space
                        </a>
                        <?php else: ?>
                        <a href="register.html"
                           class="inline-block bg-indigo-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-indigo-700 transition">
                            Register to reserve
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="rounded-xl bg-red-50 border border-red-200 p-6">
                        <div class="flex items-center mb-4">
                            <svg class="h-8 w-8 text-red-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <h2 class="text-2xl font-bold text-red-800">Not Available</h2>
                        </div>
                        <p class="text-red-700">The selected dates conflict with an existing reservation. Please try different dates or a different space.</p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 mt-auto">
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-center">
            <span class="font-bold text-xl text-white tracking-wider">CoWork</span>
            <div class="text-center md:text-right text-gray-400 text-sm mt-4 md:mt-0">
                <p>&copy; 2026 CoWork Space. All rights reserved.</p>
                <p class="mt-1">Contact us: info@coworkspace.com | +216 55 123 456</p>
            </div>
        </div>
    </footer>

<script>
document.querySelectorAll('.dur-label').forEach(label => {
    label.addEventListener('click', () => {
        document.querySelectorAll('.dur-label').forEach(l => l.classList.remove('selected'));
        label.classList.add('selected');
    });
});
</script>
</body>
</html>
