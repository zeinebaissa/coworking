<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo    = getDB();
$roomId = (int)($_GET['room_id'] ?? 0);
$errors = [];

if ($roomId < 1) { header('Location: pricing.php'); exit; }

$room = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
$room->execute([$roomId]);
$room = $room->fetch();
if (!$room) { header('Location: pricing.php'); exit; }

$pricing = $pdo->prepare("SELECT * FROM pricing WHERE room_id = ?");
$pricing->execute([$roomId]);
$pricing = $pricing->fetch() ?: ['id' => null, 'daily_rate' => '', 'half_month_rate' => '', 'monthly_rate' => '', 'notes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $daily      = (float)str_replace(',', '.', $_POST['daily_rate']     ?? 0);
    $halfMonth  = strlen(trim($_POST['half_month_rate'] ?? '')) > 0 ? (float)str_replace(',', '.', $_POST['half_month_rate']) : null;
    $monthly    = strlen(trim($_POST['monthly_rate']   ?? '')) > 0 ? (float)str_replace(',', '.', $_POST['monthly_rate'])    : null;
    $notes      = trim($_POST['notes'] ?? '');

    if ($daily <= 0) $errors[] = 'Daily rate must be greater than zero.';

    if (empty($errors)) {
        if ($pricing['id']) {
            $pdo->prepare("UPDATE pricing SET daily_rate=?, half_month_rate=?, monthly_rate=?, notes=? WHERE id=?")
                ->execute([$daily, $halfMonth, $monthly, $notes ?: null, $pricing['id']]);
        } else {
            $pdo->prepare("INSERT INTO pricing (room_id, daily_rate, half_month_rate, monthly_rate, notes) VALUES (?,?,?,?,?)")
                ->execute([$roomId, $daily, $halfMonth, $monthly, $notes ?: null]);
        }
        $_SESSION['flash_success'] = 'Pricing updated for ' . $room['name'] . '.';
        header('Location: pricing.php');
        exit;
    }
    $pricing = ['daily_rate' => $daily, 'half_month_rate' => $halfMonth, 'monthly_rate' => $monthly, 'notes' => $notes];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Edit Pricing</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center px-8 sticky top-0 z-20">
        <a href="pricing.php" class="text-indigo-600 mr-4 hover:underline text-sm">&larr; Back</a>
        <h1 class="text-xl font-bold text-gray-800">Edit Pricing: <?= htmlspecialchars($room['name']) ?></h1>
    </header>

    <div class="p-8 max-w-2xl mx-auto w-full">

        <?php if (!empty($errors)): ?>
        <div class="mb-6 bg-red-50 border border-red-200 rounded-lg px-4 py-3">
            <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
            <div class="mb-6 p-4 bg-indigo-50 rounded-lg">
                <p class="text-sm text-indigo-700">
                    <span class="font-semibold">Room:</span> <?= htmlspecialchars($room['name']) ?> &mdash;
                    <span class="capitalize"><?= $room['type'] ?></span> &mdash;
                    Capacity: <?= $room['capacity'] ?> people
                </p>
            </div>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Daily Rate ($) <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <span class="absolute left-3 top-3 text-gray-400">$</span>
                        <input type="number" name="daily_rate" step="0.01" min="0.01"
                               value="<?= htmlspecialchars($pricing['daily_rate']) ?>"
                               class="w-full border border-gray-300 rounded-lg py-3 pl-8 pr-3 text-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">15-Day Rate ($) <span class="text-gray-400 font-normal">(optional)</span></label>
                    <div class="relative">
                        <span class="absolute left-3 top-3 text-gray-400">$</span>
                        <input type="number" name="half_month_rate" step="0.01" min="0"
                               value="<?= htmlspecialchars($pricing['half_month_rate'] ?? '') ?>"
                               placeholder="Leave empty to disable"
                               class="w-full border border-gray-300 rounded-lg py-3 pl-8 pr-3 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Monthly Rate ($) <span class="text-gray-400 font-normal">(optional)</span></label>
                    <div class="relative">
                        <span class="absolute left-3 top-3 text-gray-400">$</span>
                        <input type="number" name="monthly_rate" step="0.01" min="0"
                               value="<?= htmlspecialchars($pricing['monthly_rate'] ?? '') ?>"
                               placeholder="Leave empty to disable"
                               class="w-full border border-gray-300 rounded-lg py-3 pl-8 pr-3 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea name="notes" rows="2" placeholder="e.g. includes parking"
                              class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-indigo-500 focus:border-indigo-500"><?= htmlspecialchars($pricing['notes'] ?? '') ?></textarea>
                </div>

                <div class="pt-4 border-t border-gray-100 flex justify-between">
                    <a href="pricing.php" class="px-6 py-2 border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 transition">Cancel</a>
                    <button type="submit" class="bg-indigo-600 text-white font-medium py-2 px-6 rounded-lg shadow-sm hover:bg-indigo-700 transition">Save Pricing</button>
                </div>
            </form>
        </div>
    </div>
</main>
</body>
</html>
