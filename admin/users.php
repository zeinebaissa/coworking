<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo = getDB();
$myId = (int)$_SESSION['user_id'];

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['_action'] ?? '';
    $uid    = (int)($_POST['id'] ?? 0);

    if ($uid === $myId) {
        $_SESSION['flash_error'] = 'You cannot modify your own account from here.';
        header('Location: users.php'); exit;
    }

    if ($action === 'toggle_status' && $uid) {
        $newStatus = $_POST['status'] === 'active' ? 'disabled' : 'active';
        $pdo->prepare("UPDATE users SET status=? WHERE id=?")->execute([$newStatus, $uid]);
        $_SESSION['flash_success'] = 'User status updated.';
    } elseif ($action === 'delete' && $uid) {
        $isAdmin = $pdo->prepare("SELECT role FROM users WHERE id=?");
        $isAdmin->execute([$uid]);
        $row = $isAdmin->fetch();
        if ($row && $row['role'] === 'admin') {
            $_SESSION['flash_error'] = 'Cannot delete an admin account.';
        } else {
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
            $_SESSION['flash_success'] = 'User deleted.';
        }
    }
    header('Location: users.php');
    exit;
}

$search = trim($_GET['q'] ?? '');
$params = [];
$where  = "WHERE u.role = 'user'";
if ($search !== '') {
    $where   .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare(
    "SELECT u.id, u.name, u.email, u.role, u.status, u.created_at,
            COUNT(r.id) AS reservation_count
     FROM users u
     LEFT JOIN reservations r ON r.user_id = u.id
     $where
     GROUP BY u.id
     ORDER BY u.created_at DESC"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error']   ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - User Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center px-8 sticky top-0 z-20">
        <h1 class="text-xl font-bold text-gray-800">User Management</h1>
    </header>

    <div class="p-8 max-w-7xl mx-auto w-full">

        <?php if ($flashSuccess): ?>
        <div class="mb-4 bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
        <div class="mb-4 bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <h2 class="text-lg font-bold text-gray-900">Registered Users (<?= count($users) ?>)</h2>
                <form method="GET" class="flex gap-2">
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search by name or email..."
                           class="border border-gray-300 rounded-lg px-4 py-2 text-sm w-64 focus:ring-indigo-500 focus:border-indigo-500">
                    <button type="submit" class="px-3 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700 transition">Search</button>
                    <?php if ($search): ?>
                    <a href="users.php" class="px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50 transition">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="overflow-x-auto">
                <?php if (empty($users)): ?>
                <div class="px-6 py-12 text-center text-gray-400 text-sm">No users found.</div>
                <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-white text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-4 text-left">Full Name</th>
                            <th class="px-6 py-4 text-left">Email Address</th>
                            <th class="px-6 py-4 text-left">Role</th>
                            <th class="px-6 py-4 text-left">Status</th>
                            <th class="px-6 py-4 text-center">Reservations</th>
                            <th class="px-6 py-4 text-left">Joined</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm bg-white">
                        <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center space-x-3">
                                    <div class="h-8 w-8 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-sm font-bold flex-shrink-0">
                                        <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                    </div>
                                    <span class="font-medium text-gray-900"><?= htmlspecialchars($u['name']) ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500"><?= htmlspecialchars($u['email']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-500 capitalize"><?= $u['role'] ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($u['status'] === 'active'): ?>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                <?php else: ?>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Disabled</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <a href="reservations.php?q=<?= urlencode($u['name']) ?>" class="text-indigo-600 hover:underline font-semibold">
                                    <?= $u['reservation_count'] ?>
                                </a>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-400 text-xs"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <form method="POST" class="inline">
                                    <input type="hidden" name="_action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <input type="hidden" name="status" value="<?= $u['status'] ?>">
                                    <button type="submit"
                                            class="<?= $u['status'] === 'active' ? 'text-orange-500 hover:text-orange-700' : 'text-green-600 hover:text-green-800' ?>">
                                        <?= $u['status'] === 'active' ? 'Disable' : 'Enable' ?>
                                    </button>
                                </form>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete user <?= htmlspecialchars(addslashes($u['name'])) ?>? This will also delete their reservations.')">
                                    <input type="hidden" name="_action" value="delete">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="text-red-500 hover:text-red-700">Delete</button>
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
