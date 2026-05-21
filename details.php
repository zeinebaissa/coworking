<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/api/auth_check.php';

$pdo    = getDB();
$roomId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($roomId <= 0) {
    header('Location: spaces.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT r.*, p.daily_rate, p.half_month_rate, p.monthly_rate
    FROM rooms r
    LEFT JOIN pricing p ON p.room_id = r.id
    WHERE r.id = ? AND r.status = 'active'
");
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room) {
    header('Location: spaces.php');
    exit;
}

// Fetch equipment
$stmtEq = $pdo->prepare("
    SELECT e.name FROM equipment e
    JOIN room_equipment re ON re.equipment_id = e.id
    WHERE re.room_id = ?
    ORDER BY e.name
");
$stmtEq->execute([$roomId]);
$equipment = $stmtEq->fetchAll(PDO::FETCH_COLUMN);

$images = json_decode($room['images'] ?? '[]', true);
$bannerImg = !empty($images[0]) ? htmlspecialchars($images[0])
    : 'https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&q=80&w=1600';

$typeLabel = match($room['type']) {
    'shared'  => 'Shared Working Space',
    'private' => 'Private Office',
    'meeting' => 'Meeting Room',
    default   => ucfirst($room['type']),
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoWork - <?= htmlspecialchars($room['name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex flex-col min-h-screen">

    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="home.html" class="font-bold text-2xl text-indigo-600">CoWork</a>
                    <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
                        <a href="home.html" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Home</a>
                        <a href="spaces.php" class="border-indigo-500 text-gray-900 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Spaces</a>
                        <a href="pricing.php" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Pricing</a>
                        <a href="availability.php" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Search</a>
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

    <div class="w-full h-80 lg:h-96 relative">
        <img src="<?= $bannerImg ?>" alt="<?= htmlspecialchars($room['name']) ?>" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-black bg-opacity-40 flex flex-col items-center justify-center text-center px-4">
            <span class="text-indigo-300 text-sm font-semibold uppercase tracking-widest mb-2"><?= $typeLabel ?></span>
            <h1 class="text-white text-4xl lg:text-5xl font-extrabold tracking-tight"><?= htmlspecialchars($room['name']) ?></h1>
            <p class="text-gray-200 mt-2 text-lg">Capacity: <?= (int)$room['capacity'] ?> person<?= $room['capacity'] > 1 ? 's' : '' ?></p>
        </div>
    </div>

    <?php if (count($images) > 1): ?>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <?php foreach (array_slice($images, 1, 4) as $img): ?>
            <img src="<?= htmlspecialchars($img) ?>" alt="" class="w-full h-28 object-cover rounded-lg">
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 lg:grid-cols-3 gap-10">

        <div class="lg:col-span-2 space-y-8">
            <section class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">About This Space</h2>
                <p class="text-gray-600 leading-relaxed text-lg">
                    <?= htmlspecialchars($room['description'] ?? "A professional workspace designed for productivity. Featuring modern amenities and a comfortable environment, this space is ideal for individuals and teams seeking a dedicated work area.") ?>
                </p>
                <div class="mt-6 grid grid-cols-2 gap-4 text-sm">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-gray-500 font-medium">Type</p>
                        <p class="text-gray-900 font-bold mt-1"><?= $typeLabel ?></p>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-gray-500 font-medium">Capacity</p>
                        <p class="text-gray-900 font-bold mt-1"><?= (int)$room['capacity'] ?> person<?= $room['capacity'] > 1 ? 's' : '' ?></p>
                    </div>
                </div>
            </section>

            <?php if (!empty($equipment)): ?>
            <section class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">Features & Equipment</h2>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-y-4 gap-x-6">
                    <?php foreach ($equipment as $item): ?>
                    <div class="flex items-center text-gray-700">
                        <svg class="h-5 w-5 text-indigo-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <?= htmlspecialchars($item) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>

        <div class="space-y-8">
            <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-100">
                <h3 class="text-xl font-bold text-gray-900 mb-6 text-center">Pricing Options</h3>
                <ul class="space-y-4 mb-8">
                    <?php if ($room['daily_rate']): ?>
                    <li class="flex justify-between items-center py-3 border-b border-gray-100">
                        <span class="text-gray-600">Daily Pass</span>
                        <span class="text-2xl font-bold text-gray-900"><?= number_format($room['daily_rate'], 0) ?> dt</span>
                    </li>
                    <?php endif; ?>
                    <?php if ($room['half_month_rate']): ?>
                    <li class="flex justify-between items-center py-3 border-b border-gray-100">
                        <span class="text-gray-600">15 Days Pass<br><span class="text-sm text-gray-400">(Half-month)</span></span>
                        <span class="text-2xl font-bold text-gray-900"><?= number_format($room['half_month_rate'], 0) ?> dt</span>
                    </li>
                    <?php endif; ?>
                    <?php if ($room['monthly_rate']): ?>
                    <li class="flex justify-between items-center py-3">
                        <span class="text-gray-600">Monthly Pass</span>
                        <span class="text-2xl font-bold text-indigo-600"><?= number_format($room['monthly_rate'], 0) ?> dt</span>
                    </li>
                    <?php endif; ?>
                </ul>

                <div class="space-y-4">
                    <a href="availability.php?room_id=<?= $room['id'] ?>"
                       class="w-full flex justify-center py-3 px-4 border border-indigo-600 rounded-md text-sm font-medium text-indigo-600 bg-white hover:bg-indigo-50 transition">
                        Check availability
                    </a>
                    <?php if (isLoggedIn()): ?>
                    <a href="api/reserve.php?room_id=<?= $room['id'] ?>"
                       class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 transition">
                        Reserve Now
                    </a>
                    <?php else: ?>
                    <a href="register.html"
                       class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 transition">
                        Register to Reserve
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <a href="spaces.php" class="block text-center text-sm text-indigo-600 hover:underline">
                &larr; Back to all spaces
            </a>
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

</body>
</html>
