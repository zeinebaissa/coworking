<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo = getDB();

// Handle status change (approve/reject) and delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['_action'] ?? '';
    $resId  = (int)($_POST['id'] ?? 0);

    if ($action === 'approve' && $resId) {
        $pdo->prepare("UPDATE reservations SET status='approved' WHERE id=?")->execute([$resId]);
        // Notify user
        $res = $pdo->prepare("SELECT user_id, id FROM reservations WHERE id=?");
        $res->execute([$resId]);
        $res = $res->fetch();
        if ($res) {
            $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)")
                ->execute([$res['user_id'], "Your reservation #$resId has been approved."]);
        }
        $_SESSION['flash_success'] = 'Reservation approved.';
    } elseif ($action === 'reject' && $resId) {
        $pdo->prepare("UPDATE reservations SET status='rejected' WHERE id=?")->execute([$resId]);
        $res = $pdo->prepare("SELECT user_id FROM reservations WHERE id=?");
        $res->execute([$resId]);
        $res = $res->fetch();
        if ($res) {
            $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)")
                ->execute([$res['user_id'], "Your reservation #$resId has been rejected."]);
        }
        $_SESSION['flash_success'] = 'Reservation rejected.';
    } elseif ($action === 'delete' && $resId) {
        $pdo->prepare("DELETE FROM reservations WHERE id=?")->execute([$resId]);
        $_SESSION['flash_success'] = 'Reservation deleted.';
    }
    header('Location: reservations.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
    exit;
}

// Filter
$statusFilter = $_GET['status'] ?? '';
$search       = trim($_GET['q'] ?? '');
$validStatuses = ['pending','approved','rejected','cancelled'];

$where  = [];
$params = [];

if (in_array($statusFilter, $validStatuses)) {
    $where[]  = "r.status = ?";
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[]  = "(u.name LIKE ? OR rm.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$reservations = $pdo->prepare(
    "SELECT r.id, r.reservation_date, r.duration, r.status, r.total_amount, r.created_at,
            u.name AS user_name, u.email AS user_email,
            rm.name AS room_name, rm.type AS room_type
     FROM reservations r
     JOIN users u  ON u.id  = r.user_id
     JOIN rooms rm ON rm.id = r.room_id
     $whereSQL
     ORDER BY r.created_at DESC
     LIMIT 200"
);
$reservations->execute($params);
$reservations = $reservations->fetchAll();

$counts = $pdo->query("SELECT status, COUNT(*) AS cnt FROM reservations GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

$highlightId = (int)($_GET['highlight'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Reservations</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center px-8 sticky top-0 z-20">
        <h1 class="text-xl font-bold text-gray-800">Reservation Management</h1>
    </header>

    <div class="p-8 max-w-7xl mx-auto w-full">

        <?php if ($flashSuccess): ?>
        <div class="mb-4 bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>

        <!-- Filter tabs -->
        <div class="flex flex-wrap gap-2 mb-6">
            <?php
            $tabs = ['All' => '', 'Pending' => 'pending', 'Approved' => 'approved', 'Rejected' => 'rejected', 'Cancelled' => 'cancelled'];
            foreach ($tabs as $label => $val):
                $active = ($statusFilter === $val);
                $count  = $val ? ($counts[$val] ?? 0) : array_sum($counts);
                $cls    = $active
                    ? 'px-4 py-2 rounded-lg text-sm font-medium bg-indigo-600 text-white shadow-sm'
                    : 'px-4 py-2 rounded-lg text-sm font-medium bg-white border border-gray-200 text-gray-700 hover:bg-gray-50';
            ?>
            <a href="reservations.php<?= $val ? '?status='.$val : '' ?>" class="<?= $cls ?>">
                <?= $label ?> <span class="ml-1 opacity-75">(<?= $count ?>)</span>
            </a>
            <?php endforeach; ?>

            <form method="GET" class="ml-auto">
                <?php if ($statusFilter): ?><input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>"><?php endif; ?>
                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
                       placeholder="Search user or room..."
                       class="border border-gray-300 rounded-lg px-4 py-2 text-sm w-56 focus:ring-indigo-500 focus:border-indigo-500">
            </form>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <?php if (empty($reservations)): ?>
                <div class="px-6 py-12 text-center text-gray-400 text-sm">No reservations found.</div>
                <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-4 text-left">#</th>
                            <th class="px-6 py-4 text-left">User</th>
                            <th class="px-6 py-4 text-left">Space</th>
                            <th class="px-6 py-4 text-left">Date</th>
                            <th class="px-6 py-4 text-left">Duration</th>
                            <th class="px-6 py-4 text-left">Amount</th>
                            <th class="px-6 py-4 text-left">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        <?php foreach ($reservations as $r):
                            $isHighlighted = ($r['id'] === $highlightId);
                        ?>
                        <tr id="res-<?= $r['id'] ?>" class="hover:bg-gray-50 transition <?= $isHighlighted ? 'bg-yellow-50 ring-1 ring-yellow-300' : '' ?>">
                            <td class="px-6 py-4 whitespace-nowrap text-gray-400 text-xs">#<?= $r['id'] ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="font-medium text-gray-900"><?= htmlspecialchars($r['user_name']) ?></div>
                                <div class="text-xs text-gray-400"><?= htmlspecialchars($r['user_email']) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-gray-700"><?= htmlspecialchars($r['room_name']) ?></div>
                                <div class="text-xs text-gray-400 capitalize"><?= $r['room_type'] ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500"><?= date('M j, Y', strtotime($r['reservation_date'])) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500"><?= $r['duration'] ?> day<?= $r['duration'] > 1 ? 's' : '' ?></td>
                            <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-700">$<?= number_format($r['total_amount'], 2) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php
                                $statusClass = match($r['status']) {
                                    'pending'   => 'bg-yellow-100 text-yellow-800',
                                    'approved'  => 'bg-green-100 text-green-800',
                                    'rejected'  => 'bg-red-100 text-red-800',
                                    'cancelled' => 'bg-gray-100 text-gray-600',
                                    default     => 'bg-gray-100 text-gray-600',
                                };
                                ?>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?= $statusClass ?> capitalize">
                                    <?= $r['status'] ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-1">
                                <?php if ($r['status'] === 'pending'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="_action" value="approve">
                                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                    <?php if ($statusFilter): ?><input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>"><?php endif; ?>
                                    <button type="submit" class="text-green-600 hover:text-green-900 bg-green-50 px-2 py-1 rounded text-xs">Approve</button>
                                </form>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="_action" value="reject">
                                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                    <button type="submit" class="text-red-500 hover:text-red-700 bg-red-50 px-2 py-1 rounded text-xs">Reject</button>
                                </form>
                                <?php else: ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this reservation?')">
                                    <input type="hidden" name="_action" value="delete">
                                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                    <button type="submit" class="text-gray-400 hover:text-red-600 text-xs">Delete</button>
                                </form>
                                <?php endif; ?>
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
<?php if ($highlightId): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('res-<?= $highlightId ?>');
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
});
</script>
<?php endif; ?>
</body>
</html>
