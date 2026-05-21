<?php
// ─── rooms/availability.php ───────────────────────────────────────────────────
// Shows a date-picker and checks whether a room is available.
// GET  ?room_id=X              → show the form pre-filled with that room
// POST room_id, start_date, duration → return availability result
 
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth_check.php';
 
$db = getDB();
 
// Load all active rooms for the dropdown
$rooms = $db->query(
    'SELECT r.id, r.name, r.type, p.daily_rate, p.half_month_rate, p.monthly_rate
     FROM rooms r LEFT JOIN pricing p ON p.room_id = r.id
     WHERE r.status = "active" ORDER BY r.id'
)->fetchAll();
 
$selectedRoom = (int) ($_GET['room_id'] ?? $_POST['room_id'] ?? 0);
$result       = null;
$room         = null;
$conflicts    = [];
 
// ─── Handle availability check (POST) ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roomId    = (int) $_POST['room_id'];
    $startDate = $_POST['start_date'] ?? '';
    $duration  = (int) ($_POST['duration'] ?? 1); // 1, 15, or 30 days
    $selectedRoom = $roomId;
 
    // Validate
    if ($roomId > 0 && $startDate && $duration > 0) {
        $endDate = date('Y-m-d', strtotime($startDate . ' +' . ($duration - 1) . ' days'));
 
        // Find conflicting approved/pending reservations
        $stmt = $db->prepare(
            'SELECT r.id, r.reservation_date, r.duration, r.status,
                    u.name AS user_name
             FROM reservations r
             JOIN users u ON u.id = r.user_id
             WHERE r.room_id = ?
               AND r.status IN ("pending","approved")
               AND r.reservation_date <= ?
               AND DATE_ADD(r.reservation_date, INTERVAL r.duration - 1 DAY) >= ?'
        );
        $stmt->execute([$roomId, $endDate, $startDate]);
        $conflicts = $stmt->fetchAll();
 
        // Fetch room + pricing info for display
        $stmt = $db->prepare(
            'SELECT r.*, p.daily_rate, p.half_month_rate, p.monthly_rate
             FROM rooms r LEFT JOIN pricing p ON p.room_id = r.id
             WHERE r.id = ? LIMIT 1'
        );
        $stmt->execute([$roomId]);
        $room = $stmt->fetch();
 
        // Calculate price
        $price = null;
        if ($room) {
            $price = match(true) {
                $duration === 1  => $room['daily_rate'],
                $duration === 15 => $room['half_month_rate'],
                $duration >= 30  => $room['monthly_rate'],
                default          => $room['daily_rate'] * $duration,
            };
        }
 
        $result = [
            'available'  => empty($conflicts),
            'start'      => $startDate,
            'end'        => $endDate,
            'duration'   => $duration,
            'price'      => $price,
            'room_id'    => $roomId,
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
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex flex-col min-h-screen">
 
    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="../home.html" class="font-bold text-2xl text-indigo-600">CoWork</a>
                    <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
                        <a href="../home.html" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Home</a>
                        <a href="list.php" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Spaces</a>
                        <a href="../pricing.html" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Pricing</a>
                        <a href="availability.php" class="border-indigo-500 text-gray-900 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Search</a>
                    </div>
                </div>
                <div class="hidden sm:flex sm:items-center space-x-4">
                    <?php if (isLoggedIn()): ?>
                        <a href="../user/dashboard.php" class="text-gray-500 hover:text-gray-700 text-sm font-medium"><?= htmlspecialchars($_SESSION['name']) ?></a>
                        <a href="../auth/logout.php" class="bg-indigo-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-indigo-700 transition">Log out</a>
                    <?php else: ?>
                        <a href="../login.html" class="text-gray-500 hover:text-gray-700 text-sm font-medium">Log in</a>
                        <a href="../register.html" class="bg-indigo-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-indigo-700 transition">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
 
    <main class="flex-grow max-w-3xl mx-auto py-12 px-4 sm:px-6 lg:px-8 w-full">
        <h1 class="text-4xl font-extrabold text-gray-900 mb-8 text-center">Check Availability</h1>
 
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
            <form method="POST" action="availability.php" class="space-y-6">
                <!-- Space selector -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select a space</label>
                    <select name="room_id" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">— Choose a space —</option>
                        <?php foreach ($rooms as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= $selectedRoom === (int) $r['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r['name']) ?> — from <?= number_format($r['daily_rate'], 0) ?> dt/day
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
 
                <!-- Start date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start date</label>
                    <input type="date" name="start_date" required min="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-indigo-500">
                </div>
 
                <!-- Duration -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Duration</label>
                    <div class="grid grid-cols-3 gap-3">
                        <?php
                        $durations = [1 => 'Daily (1 day)', 15 => '15 Days', 30 => 'Monthly (30 days)'];
                        $selectedDuration = (int) ($_POST['duration'] ?? 1);
                        foreach ($durations as $val => $label):
                        ?>
                        <label class="border-2 rounded-lg p-3 cursor-pointer text-center text-sm font-medium transition
                            <?= $selectedDuration === $val ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-600 hover:border-indigo-300' ?>">
                            <input type="radio" name="duration" value="<?= $val ?>" class="sr-only" <?= $selectedDuration === $val ? 'checked' : '' ?>>
                            <?= $label ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
 
                <button type="submit" class="w-full bg-indigo-600 text-white py-3 px-4 rounded-lg font-semibold hover:bg-indigo-700 transition">
                    Check Availability
                </button>
            </form>
        </div>
 
        <!-- Result -->
        <?php if ($result !== null): ?>
        <div class="mt-8 <?= $result['available'] ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200' ?> border rounded-xl p-8">
            <?php if ($result['available']): ?>
                <div class="flex items-center mb-4">
                    <svg class="h-8 w-8 text-green-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h2 class="text-2xl font-bold text-green-800">Available!</h2>
                </div>
                <p class="text-green-700 mb-2">
                    <strong><?= htmlspecialchars($room['name']) ?></strong> is available from
                    <strong><?= date('M j, Y', strtotime($result['start'])) ?></strong> to
                    <strong><?= date('M j, Y', strtotime($result['end'])) ?></strong>.
                </p>
                <?php if ($result['price']): ?>
                <p class="text-green-700 mb-6">Total estimated: <strong class="text-2xl"><?= number_format($result['price'], 0) ?> dt</strong></p>
                <?php endif; ?>
                <?php if (isLoggedIn()): ?>
                <a href="../reservations/create.php?room_id=<?= $result['room_id'] ?>&start_date=<?= $result['start'] ?>&duration=<?= $result['duration'] ?>"
                   class="inline-block bg-indigo-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-indigo-700 transition">
                    Reserve this space
                </a>
                <?php else: ?>
                <a href="../register.html" class="inline-block bg-indigo-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-indigo-700 transition">
                    Register to reserve
                </a>
                <?php endif; ?>
            <?php else: ?>
                <div class="flex items-center mb-4">
                    <svg class="h-8 w-8 text-red-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h2 class="text-2xl font-bold text-red-800">Not Available</h2>
                </div>
                <p class="text-red-700">The selected dates conflict with an existing reservation. Please try different dates.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </main>
 
    <footer class="bg-gray-800 mt-auto">
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-center">
            <span class="font-bold text-xl text-white tracking-wider">CoWork</span>
            <div class="text-center md:text-right text-gray-400 text-sm mt-4 md:mt-0">
                <p>&copy; 2026 CoWork Space. All rights reserved.</p>
            </div>
        </div>
    </footer>
 
</body>
</html>