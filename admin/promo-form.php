<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo    = getDB();
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $id > 0;
$errors = [];

$promo = ['code' => '', 'discount_percent' => '', 'start_date' => '', 'end_date' => '', 'is_active' => 1];
if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM promotions WHERE id=?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { header('Location: promotions.php'); exit; }
    $promo = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code     = strtoupper(trim($_POST['code'] ?? ''));
    $discount = (int)($_POST['discount_percent'] ?? 0);
    $start    = trim($_POST['start_date'] ?? '');
    $end      = trim($_POST['end_date']   ?? '');
    $active   = isset($_POST['is_active']) ? 1 : 0;

    if (strlen($code) < 3)               $errors[] = 'Code must be at least 3 characters.';
    if (!preg_match('/^[A-Z0-9_\-]+$/', $code)) $errors[] = 'Code must contain only letters, digits, - or _.';
    if ($discount < 1 || $discount > 100) $errors[] = 'Discount must be between 1 and 100.';
    if (!$start)                          $errors[] = 'Start date is required.';
    if (!$end)                            $errors[] = 'End date is required.';
    if ($start && $end && $start > $end)  $errors[] = 'End date must be after start date.';

    // Unique code check
    if (empty($errors)) {
        $check = $pdo->prepare("SELECT id FROM promotions WHERE code=? AND id!=?");
        $check->execute([$code, $id]);
        if ($check->fetch()) $errors[] = 'This promo code already exists.';
    }

    if (empty($errors)) {
        if ($isEdit) {
            $pdo->prepare("UPDATE promotions SET code=?, discount_percent=?, start_date=?, end_date=?, is_active=? WHERE id=?")
                ->execute([$code, $discount, $start, $end, $active, $id]);
        } else {
            $pdo->prepare("INSERT INTO promotions (code, discount_percent, start_date, end_date, is_active) VALUES (?,?,?,?,?)")
                ->execute([$code, $discount, $start, $end, $active]);
        }
        $_SESSION['flash_success'] = $isEdit ? 'Promo code updated.' : 'Promo code created.';
        header('Location: promotions.php');
        exit;
    }
    $promo = compact('code', 'discount_percent', 'start_date', 'end_date', 'active');
    $promo = ['code' => $code, 'discount_percent' => $discount, 'start_date' => $start, 'end_date' => $end, 'is_active' => $active];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?= $isEdit ? 'Edit' : 'Add' ?> Promo Code</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center px-8 sticky top-0 z-20">
        <a href="promotions.php" class="text-indigo-600 mr-4 hover:underline text-sm">&larr; Back</a>
        <h1 class="text-xl font-bold text-gray-800"><?= $isEdit ? 'Edit Promo Code' : 'Add Promo Code' ?></h1>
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
            <form method="POST" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Promo Code <span class="text-red-500">*</span></label>
                        <input type="text" name="code" value="<?= htmlspecialchars($promo['code']) ?>"
                               placeholder="e.g. WELCOME10"
                               class="w-full border border-gray-300 rounded-lg p-3 text-sm uppercase font-mono tracking-wider focus:ring-indigo-500 focus:border-indigo-500"
                               oninput="this.value=this.value.toUpperCase()" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Discount (%) <span class="text-red-500">*</span></label>
                        <input type="number" name="discount_percent" value="<?= htmlspecialchars($promo['discount_percent']) ?>"
                               min="1" max="100" placeholder="10"
                               class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Start Date <span class="text-red-500">*</span></label>
                        <input type="date" name="start_date" value="<?= htmlspecialchars($promo['start_date']) ?>"
                               class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">End Date <span class="text-red-500">*</span></label>
                        <input type="date" name="end_date" value="<?= htmlspecialchars($promo['end_date']) ?>"
                               class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                    </div>
                </div>

                <div class="flex items-center space-x-3 pt-2">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" <?= $promo['is_active'] ? 'checked' : '' ?> class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-indigo-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                        <span class="ml-3 text-sm font-medium text-gray-900">Activate Promotion</span>
                    </label>
                </div>

                <div class="pt-6 border-t border-gray-100 flex justify-between">
                    <a href="promotions.php" class="px-6 py-2 border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 transition">Cancel</a>
                    <button type="submit" class="bg-indigo-600 text-white font-medium py-2 px-6 rounded-lg shadow-sm hover:bg-indigo-700 transition">
                        <?= $isEdit ? 'Update Promo Code' : 'Save Promo Code' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
</body>
</html>
