<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo = getDB();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'delete') {
    $id = (int)$_POST['id'];
    // Check for active/pending reservations
    $hasActive = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE room_id = ? AND status IN ('pending','approved')");
    $hasActive->execute([$id]);
    if ($hasActive->fetchColumn() > 0) {
        $_SESSION['flash_error'] = 'Cannot delete: this room has active or pending reservations.';
    } else {
        $pdo->prepare("DELETE FROM rooms WHERE id = ?")->execute([$id]);
        $_SESSION['flash_success'] = 'Room deleted successfully.';
    }
    header('Location: rooms.php');
    exit;
}

// Handle toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'toggle_status') {
    $id     = (int)$_POST['id'];
    $status = $_POST['status'] === 'active' ? 'inactive' : 'active';
    $pdo->prepare("UPDATE rooms SET status = ? WHERE id = ?")->execute([$status, $id]);
    $_SESSION['flash_success'] = 'Room status updated.';
    header('Location: rooms.php');
    exit;
}

$rooms = $pdo->query(
    "SELECT r.*, p.daily_rate
     FROM rooms r
     LEFT JOIN pricing p ON p.room_id = r.id
     ORDER BY r.created_at DESC"
)->fetchAll();

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error']   ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Rooms</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center px-8 sticky top-0 z-20">
        <h1 class="text-xl font-bold text-gray-800">Manage Rooms</h1>
    </header>

    <div class="p-8 max-w-7xl mx-auto w-full">

        <?php if ($flashSuccess): ?>
        <div class="mb-4 bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
        <div class="mb-4 bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-gray-900">All Rooms (<?= count($rooms) ?>)</h2>
            <a href="room-form.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-sm hover:bg-indigo-700 transition">
                + Add New Room
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <?php if (empty($rooms)): ?>
                <div class="px-6 py-12 text-center text-gray-400 text-sm">No rooms found. <a href="room-form.php" class="text-indigo-600 hover:underline">Add the first room</a>.</div>
                <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-4 text-left">Room Name</th>
                            <th class="px-6 py-4 text-left">Type</th>
                            <th class="px-6 py-4 text-left">Capacity</th>
                            <th class="px-6 py-4 text-left">Daily Rate</th>
                            <th class="px-6 py-4 text-left">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        <?php foreach ($rooms as $room): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap font-bold text-gray-900"><?= htmlspecialchars($room['name']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500 capitalize"><?= $room['type'] ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500"><?= $room['capacity'] ?> people</td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500">
                                <?= $room['daily_rate'] ? '$' . number_format($room['daily_rate'], 2) : '<span class="text-gray-300">—</span>' ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($room['status'] === 'active'): ?>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                <?php else: ?>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="room-form.php?id=<?= $room['id'] ?>" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                <form method="POST" class="inline" onsubmit="return confirm('Toggle status for this room?')">
                                    <input type="hidden" name="_action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $room['id'] ?>">
                                    <input type="hidden" name="status" value="<?= $room['status'] ?>">
                                    <button type="submit" class="text-gray-500 hover:text-gray-800">
                                        <?= $room['status'] === 'active' ? 'Disable' : 'Enable' ?>
                                    </button>
                                </form>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this room? This cannot be undone.')">
                                    <input type="hidden" name="_action" value="delete">
                                    <input type="hidden" name="id" value="<?= $room['id'] ?>">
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
