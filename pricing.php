<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/api/auth_check.php';

$pdo = getDB();
$rooms = $pdo->query("
    SELECT r.id, r.name, r.type, r.capacity,
           p.daily_rate, p.half_month_rate, p.monthly_rate
    FROM rooms r
    LEFT JOIN pricing p ON p.room_id = r.id
    WHERE r.status = 'active'
    ORDER BY r.type, r.name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoWork - Pricing</title>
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
                        <a href="spaces.php" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Spaces</a>
                        <a href="pricing.php" class="border-indigo-500 text-gray-900 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Pricing</a>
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

    <main class="flex-grow max-w-7xl mx-auto py-16 px-4 sm:px-6 lg:px-8 w-full">
        <div class="text-center mb-16">
            <h1 class="text-4xl font-extrabold text-gray-900">Simple, transparent pricing</h1>
            <p class="mt-4 text-xl text-gray-500">No hidden fees. Choose the plan and space that works best for you.</p>
        </div>

        <?php if (empty($rooms)): ?>
        <p class="text-center text-gray-500">No pricing information available at the moment.</p>
        <?php else: ?>

        <div class="space-y-16">
            <?php
            $first = true;
            foreach ($rooms as $room):
                if (!$room['daily_rate']) continue;
                $typeLabel = match($room['type']) {
                    'shared'  => 'Shared Working Space',
                    'private' => 'Private Office',
                    'meeting' => 'Meeting Room',
                    default   => ucfirst($room['type']),
                };
            ?>
            <?php if (!$first): ?>
            <div class="border-t border-gray-200 pt-16"></div>
            <?php endif; $first = false; ?>

            <div>
                <h2 class="text-3xl font-bold text-indigo-600 mb-2 text-center"><?= htmlspecialchars($room['name']) ?></h2>
                <p class="text-center text-gray-500 mb-10"><?= $typeLabel ?> &middot; Capacity: <?= (int)$room['capacity'] ?></p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">

                    <!-- Daily -->
                    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-8 flex flex-col text-center hover:shadow-lg transition">
                        <h3 class="text-xl font-semibold text-gray-900 mb-4">Daily Pass</h3>
                        <div class="mt-4 flex justify-center items-baseline text-5xl font-extrabold text-gray-900 mb-6">
                            <?= number_format($room['daily_rate'], 0) ?>
                            <span class="text-xl font-medium text-gray-500 ml-1">dt/day</span>
                        </div>
                        <p class="text-gray-500 mb-8 flex-grow">Perfect for drop-ins and occasional visits.</p>
                        <a href="availability.php?room_id=<?= $room['id'] ?>"
                           class="w-full bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold py-3 px-4 border border-transparent rounded-md transition">
                            Book Now
                        </a>
                    </div>

                    <!-- 15 Days -->
                    <?php if ($room['half_month_rate']): ?>
                    <div class="bg-white border-2 border-indigo-500 rounded-2xl shadow-md p-8 flex flex-col relative transform scale-105 z-10 hover:shadow-xl transition text-center">
                        <div class="absolute top-0 right-0 -mr-1 -mt-4">
                            <span class="bg-indigo-500 text-white px-3 py-1 text-xs font-bold uppercase tracking-wider rounded-full">Popular</span>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-4">15 Days Pass</h3>
                        <div class="mt-4 flex justify-center items-baseline text-5xl font-extrabold text-gray-900 mb-6">
                            <?= number_format($room['half_month_rate'], 0) ?>
                            <span class="text-xl font-medium text-gray-500 ml-1">dt/15d</span>
                        </div>
                        <p class="text-gray-500 mb-8 flex-grow">Great for semi-regular workers.</p>
                        <a href="availability.php?room_id=<?= $room['id'] ?>"
                           class="w-full bg-indigo-600 text-white hover:bg-indigo-700 font-semibold py-3 px-4 border border-transparent rounded-md transition">
                            Book Now
                        </a>
                    </div>
                    <?php else: ?>
                    <div></div>
                    <?php endif; ?>

                    <!-- Monthly -->
                    <?php if ($room['monthly_rate']): ?>
                    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-8 flex flex-col text-center hover:shadow-lg transition">
                        <h3 class="text-xl font-semibold text-gray-900 mb-4">Monthly Pass</h3>
                        <div class="mt-4 flex justify-center items-baseline text-5xl font-extrabold text-gray-900 mb-6">
                            <?= number_format($room['monthly_rate'], 0) ?>
                            <span class="text-xl font-medium text-gray-500 ml-1">dt/mo</span>
                        </div>
                        <p class="text-gray-500 mb-8 flex-grow">Unlimited 24/7 access for a full month.</p>
                        <a href="availability.php?room_id=<?= $room['id'] ?>"
                           class="w-full bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold py-3 px-4 border border-transparent rounded-md transition">
                            Book Now
                        </a>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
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
