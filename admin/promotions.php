<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo = getDB();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'delete') {
    $id = (int)$_POST['id'];
    $pdo->prepare("DELETE FROM promotions WHERE id=?")->execute([$id]);
    $_SESSION['flash_success'] = 'Promo code deleted.';
    header('Location: promotions.php');
    exit;
}

// Handle toggle active
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'toggle') {
    $id    = (int)$_POST['id'];
    $state = (int)$_POST['is_active'] === 1 ? 0 : 1;
    $pdo->prepare("UPDATE promotions SET is_active=? WHERE id=?")->execute([$state, $id]);
    $_SESSION['flash_success'] = 'Promo status updated.';
    header('Location: promotions.php');
    exit;
}

$promos = $pdo->query(
    "SELECT p.*, COUNT(r.id) AS usage_count
     FROM promotions p
     LEFT JOIN reservations r ON r.promo_code_id = p.id
     GROUP BY p.id
     ORDER BY p.created_at DESC"
)->fetchAll();

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Promotions</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center px-8 sticky top-0 z-20">
        <h1 class="text-xl font-bold text-gray-800">Promotions Management</h1>
    </header>

    <div class="p-8 max-w-7xl mx-auto w-full">

        <?php if ($flashSuccess): ?>
        <div class="mb-4 bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>

        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-gray-900">All Promo Codes</h2>
            <a href="promo-form.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-sm hover:bg-indigo-700 transition">
                + Add Promo Code
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <?php if (empty($promos)): ?>
                <div class="px-6 py-12 text-center text-gray-400 text-sm">No promo codes yet. <a href="promo-form.php" class="text-indigo-600 hover:underline">Create one</a>.</div>
                <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-4 text-left">Promo Code</th>
                            <th class="px-6 py-4 text-left">Discount</th>
                            <th class="px-6 py-4 text-left">Validity</th>
                            <th class="px-6 py-4 text-left">Uses</th>
                            <th class="px-6 py-4 text-left">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        <?php foreach ($promos as $p):
                            $expired = $p['end_date'] < $today;
                        ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap font-bold font-mono text-indigo-600"><?= htmlspecialchars($p['code']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900"><?= $p['discount_percent'] ?>%</td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500">
                                <?= date('M j, Y', strtotime($p['start_date'])) ?> &ndash; <?= date('M j, Y', strtotime($p['end_date'])) ?>
                                <?php if ($expired): ?>
                                <span class="ml-2 text-xs text-red-500 font-medium">(expired)</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500"><?= $p['usage_count'] ?> time<?= $p['usage_count'] !== 1 ? 's' : '' ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($p['is_active'] && !$expired): ?>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                <?php elseif ($expired): ?>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">Expired</span>
                                <?php else: ?>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="promo-form.php?id=<?= $p['id'] ?>" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                <?php if (!$expired): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="_action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <input type="hidden" name="is_active" value="<?= $p['is_active'] ?>">
                                    <button type="submit" class="text-gray-500 hover:text-gray-800">
                                        <?= $p['is_active'] ? 'Disable' : 'Enable' ?>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this promo code?')">
                                    <input type="hidden" name="_action" value="delete">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                </form>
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
