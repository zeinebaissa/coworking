 · PHP
Copier

<?php
// ─── rooms/details.php ────────────────────────────────────────────────────────
// Displays details for a single room: description, equipment, and pricing.
 
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
 
$roomId = (int) ($_GET['id'] ?? 0);
if ($roomId <= 0) {
    header('Location: list.php');
    exit;
}
 
$db = getDB();
 
// Room + pricing
$stmt = $db->prepare(
    'SELECT r.*, p.daily_rate, p.half_month_rate, p.monthly_rate, p.notes AS pricing_notes
     FROM rooms r
     LEFT JOIN pricing p ON p.room_id = r.id
     WHERE r.id = ? AND r.status = "active"
     LIMIT 1'
);
$stmt->execute([$roomId]);
$room = $stmt->fetch();
 
if (!$room) {
    header('Location: list.php');
    exit;
}
 
// Equipment list
$stmt = $db->prepare(
    'SELECT e.name, e.icon, re.quantity
     FROM room_equipment re
     JOIN equipment e ON e.id = re.equipment_id
     WHERE re.room_id = ?'
);
$stmt->execute([$roomId]);
$equipment = $stmt->fetchAll();
 
// Images
$images = json_decode($room['images'] ?? '[]', true) ?: [];
$banner = $images[0] ?? 'https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&q=80&w=1600';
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
 
    <!-- Header -->
    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="../home.html" class="font-bold text-2xl text-indigo-600">CoWork</a>
                    <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
                        <a href="../home.html" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Home</a>
                        <a href="list.php" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Spaces</a>
                        <a href="../pricing.html" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Pricing</a>
                        <a href="availability.php?room_id=<?= $roomId ?>" class="border-transparent text-gray-500 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Search</a>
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
 
    <!-- Banner -->
    <div class="w-full h-80 lg:h-96 relative">
        <img src="<?= htmlspecialchars($banner) ?>" alt="<?= htmlspecialchars($room['name']) ?>" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center">
            <h1 class="text-white text-4xl lg:text-5xl font-extrabold tracking-tight"><?= htmlspecialchars($room['name']) ?></h1>
        </div>
    </div>
 
    <!-- Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 lg:grid-cols-3 gap-10">
        <div class="lg:col-span-2 space-y-8">
            <!-- About -->
            <section class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">About This Space</h2>
                <div class="flex gap-6 text-sm text-gray-500 mb-4">
                    <span><strong class="text-gray-800">Type:</strong> <?= ucfirst($room['type']) ?></span>
                    <span><strong class="text-gray-800">Capacity:</strong> up to <?= (int) $room['capacity'] ?> people</span>
                </div>
                <p class="text-gray-600 leading-relaxed text-lg">
                    Immerse yourself in a dynamic and collaborative environment designed for modern professionals
                    seeking flexibility, reliable infrastructure, and networking opportunities.
                </p>
            </section>
 
            <!-- Equipment -->
            <?php if (!empty($equipment)): ?>
            <section class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">Features &amp; Equipment</h2>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-y-4 gap-x-6">
                    <?php foreach ($equipment as $item): ?>
                    <div class="flex items-center text-gray-700">
                        <svg class="h-6 w-6 text-indigo-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <?= htmlspecialchars($item['name']) ?>
                        <?php if ((int) $item['quantity'] > 1): ?>
                            <span class="ml-1 text-xs text-gray-400">(×<?= (int) $item['quantity'] ?>)</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
 
            <!-- Additional images -->
            <?php if (count($images) > 1): ?>
            <section class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">Gallery</h2>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    <?php foreach (array_slice($images, 1) as $img): ?>
                    <img src="<?= htmlspecialchars($img) ?>" alt="Space photo" class="w-full h-40 object-cover rounded-lg">
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>
 
        <!-- Pricing & actions -->
        <div>
            <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-100 sticky top-6">
                <h3 class="text-xl font-bold text-gray-900 mb-6 text-center">Pricing Options</h3>
                <ul class="space-y-4 mb-8">
                    <?php if ($room['daily_rate']): ?>
                    <li class="flex justify-between items-center py-3 border-b border-gray-100">
                        <span class="text-gray-600">Daily Pass</span>
                        <span class="text-2xl font-bold text-gray-900">$<?= number_format($room['daily_rate'], 0) ?></span>
                    </li>
                    <?php endif; ?>
                    <?php if ($room['half_month_rate']): ?>
                    <li class="flex justify-between items-center py-3 border-b border-gray-100">
                        <span class="text-gray-600">15 Days Pass</span>
                        <span class="text-2xl font-bold text-gray-900">$<?= number_format($room['half_month_rate'], 0) ?></span>
                    </li>
                    <?php endif; ?>
                    <?php if ($room['monthly_rate']): ?>
                    <li class="flex justify-between items-center py-3">
                        <span class="text-gray-600">Monthly Pass</span>
                        <span class="text-2xl font-bold text-indigo-600">$<?= number_format($room['monthly_rate'], 0) ?></span>
                    </li>
                    <?php endif; ?>
                </ul>
 
                <?php if ($room['pricing_notes']): ?>
                <p class="text-sm text-gray-500 mb-6 italic"><?= htmlspecialchars($room['pricing_notes']) ?></p>
                <?php endif; ?>
 
                <div class="space-y-3">
                    <a href="availability.php?room_id=<?= $roomId ?>" class="w-full flex justify-center py-3 px-4 border border-indigo-600 rounded-md text-sm font-medium text-indigo-600 bg-white hover:bg-indigo-50 transition">
                        Check availability
                    </a>
                    <?php if (isLoggedIn()): ?>
                    <a href="../reservations/create.php?room_id=<?= $roomId ?>" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 transition">
                        Reserve Now
                    </a>
                    <?php else: ?>
                    <a href="../register.html" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 transition">
                        Register to Reserve
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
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
</html>}