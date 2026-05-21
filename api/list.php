<?php
// ─── rooms/list.php ───────────────────────────────────────────────────────────
// Fetches all active rooms with their pricing and renders the spaces page.
 
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth_check.php';
 
$db = getDB();
 
// Fetch rooms with their pricing (LEFT JOIN so rooms without pricing still appear)
$stmt = $db->query(
    'SELECT r.id, r.name, r.type, r.capacity, r.images,
            p.daily_rate, p.half_month_rate, p.monthly_rate
     FROM rooms r
     LEFT JOIN pricing p ON p.room_id = r.id
     WHERE r.status = "active"
     ORDER BY r.id ASC'
);
$rooms = $stmt->fetchAll();
 
// Helper: decode images JSON, return first image or a placeholder
function firstImage(string|null $json, string $fallback = ''): string {
    if (!$json) return $fallback;
    $images = json_decode($json, true);
    return (is_array($images) && !empty($images)) ? htmlspecialchars($images[0]) : $fallback;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoWork - Spaces</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex flex-col min-h-screen">
 
    <!-- Header -->
    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="../home.html" class="font-bold text-2xl text-indigo-600">CoWork</a>
                    <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
                        <a href="../home.html" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Home</a>
                        <a href="list.php" class="border-indigo-500 text-gray-900 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Spaces</a>
                        <a href="../pricing.html" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Pricing</a>
                        <a href="../availability.html" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Search</a>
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
 
    <main class="flex-grow max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8 w-full">
        <h1 class="text-4xl font-extrabold text-gray-900 mb-8 text-center">Our Spaces</h1>
 
        <?php if (empty($rooms)): ?>
            <p class="text-center text-gray-500">No spaces available at the moment. Check back soon!</p>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
            <?php foreach ($rooms as $room):
                $image = firstImage($room['images'],
                    $room['type'] === 'shared'
                        ? 'https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&q=80&w=800'
                        : 'https://images.unsplash.com/photo-1517502884422-41eaead166d4?auto=format&fit=crop&q=80&w=800'
                );
                $typeLabel = match($room['type']) {
                    'shared'  => 'Open Area',
                    'private' => 'Exclusive',
                    'meeting' => 'Meeting Room',
                    default   => ucfirst($room['type']),
                };
            ?>
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden flex flex-col hover:shadow-xl transition">
                <img src="<?= $image ?>" alt="<?= htmlspecialchars($room['name']) ?>" class="h-64 w-full object-cover">
                <div class="p-6 flex-grow flex flex-col">
                    <p class="text-sm font-medium text-indigo-600"><?= $typeLabel ?></p>
                    <h2 class="text-2xl font-bold text-gray-900 mt-1"><?= htmlspecialchars($room['name']) ?></h2>
                    <p class="mt-3 text-gray-600">Capacity: up to <strong><?= (int) $room['capacity'] ?></strong> people.</p>
 
                    <?php if ($room['daily_rate']): ?>
                    <div class="mt-4 bg-gray-50 rounded-lg p-4">
                        <p class="text-sm font-semibold text-gray-800 mb-2">Price Summary:</p>
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>Per day: <strong class="text-gray-900"><?= number_format($room['daily_rate'], 0) ?> dt</strong></span>
                            <?php if ($room['half_month_rate']): ?>
                            <span>15 days: <strong class="text-gray-900"><?= number_format($room['half_month_rate'], 0) ?> dt</strong></span>
                            <?php endif; ?>
                            <?php if ($room['monthly_rate']): ?>
                            <span>Month: <strong class="text-gray-900"><?= number_format($room['monthly_rate'], 0) ?> dt</strong></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
 
                    <div class="mt-6 flex flex-col sm:flex-row gap-3">
                        <a href="details.php?id=<?= $room['id'] ?>" class="flex-1 text-center bg-white border border-indigo-600 text-indigo-600 hover:bg-indigo-50 px-4 py-2 rounded-md text-sm font-medium transition">View details</a>
                        <a href="../rooms/availability.php?room_id=<?= $room['id'] ?>" class="flex-1 text-center bg-indigo-600 text-white hover:bg-indigo-700 px-4 py-2 rounded-md text-sm font-medium transition">Check availability</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>
 
    <footer class="bg-gray-800 mt-auto">
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-center">
            <span class="font-bold text-xl text-white tracking-wider">CoWork</span>
            <div class="text-center md:text-right text-gray-400 text-sm">
                <p>&copy; 2026 CoWork Space. All rights reserved.</p>
                <p class="mt-1">Contact us: info@coworkspace.com | +1 (555) 123-4567</p>
            </div>
        </div>
    </footer>
 
</body>
</html>