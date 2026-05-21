<?php
require_once __DIR__ . '/auth_guard.php';

$pdo = getDB();

$stmtUp = $pdo->prepare("
    SELECT res.*, r.name AS room_name, r.type AS room_type, r.images
    FROM reservations res
    JOIN rooms r ON r.id = res.room_id
    WHERE res.user_id = ?
    AND res.status IN ('pending','approved')
    AND res.reservation_date >= CURDATE()
    ORDER BY res.reservation_date ASC
");
$stmtUp->execute([$currentUserId]);
$upcoming = $stmtUp->fetchAll();

$stmtPast = $pdo->prepare("
    SELECT res.*, r.name AS room_name, r.type AS room_type, r.images
    FROM reservations res
    JOIN rooms r ON r.id = res.room_id
    WHERE res.user_id = ?
    AND (res.status = 'cancelled' OR res.status = 'rejected' OR res.reservation_date < CURDATE())
    ORDER BY res.reservation_date DESC
    LIMIT 20
");
$stmtPast->execute([$currentUserId]);
$past = $stmtPast->fetchAll();

$statusLabels = [
    'pending'   => ['Pending',    'bg-yellow-100 text-yellow-800 border-yellow-200'],
    'approved'  => ['Confirmed',  'bg-green-100 text-green-800 border-green-200'],
    'rejected'  => ['Rejected',   'bg-red-100 text-red-800 border-red-200'],
    'cancelled' => ['Cancelled',  'bg-red-50 text-red-700 border-red-100'],
];

function roomImg(string $imagesJson): string {
    $images = json_decode($imagesJson ?: '[]', true);
    return !empty($images[0]) ? htmlspecialchars($images[0])
        : 'https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&q=80&w=400';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoWork - My Reservations</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden">

    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto bg-gray-50 mt-14 md:mt-0">
        <div class="p-8 max-w-6xl mx-auto w-full">

            <?php if (isset($_GET['cancelled'])): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 text-sm">
                Reservation cancelled successfully.
            </div>
            <?php endif; ?>
            <?php if (isset($_GET['paid'])): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 text-sm">
                Payment received. Your reservation is being processed.
            </div>
            <?php endif; ?>

            <div class="mb-10 flex flex-col sm:flex-row justify-between sm:items-center">
                <div>
                    <h1 class="text-3xl font-extrabold text-gray-900">My Reservations</h1>
                    <p class="mt-2 text-sm text-gray-500">Manage your active bookings and view history.</p>
                </div>
                <a href="reserve.php"
                   class="mt-4 sm:mt-0 inline-flex justify-center px-6 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 transition">
                    New Reservation
                </a>
            </div>

            <!-- Upcoming -->
            <div class="mb-12">
                <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                    <span class="w-3 h-3 rounded-full bg-green-500 mr-3"></span>
                    Upcoming Reservations
                </h2>

                <?php if (empty($upcoming)): ?>
                <div class="bg-white rounded-xl border border-gray-100 p-10 text-center text-gray-400">
                    <svg class="w-10 h-10 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <p class="text-sm">No upcoming reservations.</p>
                    <a href="reserve.php" class="mt-3 inline-block text-sm text-indigo-600 font-medium hover:underline">
                        Reserve a space →
                    </a>
                </div>
                <?php else: ?>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <?php foreach ($upcoming as $res):
                        [$label, $badgeClass] = $statusLabels[$res['status']] ?? ['Unknown', 'bg-gray-100 text-gray-700'];
                        $isPaid = ($res['status'] === 'approved');
                    ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 flex flex-col md:flex-row overflow-hidden hover:shadow-md transition">
                        <div class="w-full md:w-40 h-36 md:h-auto flex-shrink-0">
                            <img class="w-full h-full object-cover"
                                 src="<?= roomImg($res['images'] ?? '') ?>"
                                 alt="<?= htmlspecialchars($res['room_name']) ?>">
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex justify-between items-start mb-2">
                                    <h3 class="text-base font-bold text-gray-900"><?= htmlspecialchars($res['room_name']) ?></h3>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border <?= $badgeClass ?>">
                                        <?= $label ?>
                                    </span>
                                </div>
                                <div class="text-sm text-gray-600 space-y-1">
                                    <p>Start: <?= date('d M Y', strtotime($res['reservation_date'])) ?></p>
                                    <p>Duration: <?= $res['duration'] ?> day<?= $res['duration'] > 1 ? 's' : '' ?></p>
                                    <p><?= $isPaid ? 'Paid' : 'Unpaid' ?> — <?= number_format($res['total_amount'], 0) ?> dt</p>
                                </div>
                            </div>
                            <div class="mt-4 pt-3 border-t border-gray-100 flex justify-between items-center">
                                <a href="cancel.php?id=<?= $res['id'] ?>"
                                   class="text-sm font-medium text-red-600 hover:text-red-800 transition">Cancel</a>
                                <?php if (!$isPaid && $res['total_amount'] > 0): ?>
                                <a href="payment.php?reservation_id=<?= $res['id'] ?>"
                                   class="text-sm font-medium text-white bg-indigo-600 px-4 py-1.5 rounded hover:bg-indigo-700 transition">
                                    Pay Now
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- History -->
            <div>
                <h2 class="text-xl font-bold text-gray-700 mb-6 flex items-center">
                    <span class="w-3 h-3 rounded-full bg-gray-400 mr-3"></span>
                    History
                </h2>
                <div class="bg-white shadow-sm border border-gray-100 rounded-xl overflow-hidden">
                    <?php if (empty($past)): ?>
                    <div class="p-8 text-center text-gray-400 text-sm">No history available.</div>
                    <?php else: ?>
                    <ul class="divide-y divide-gray-100">
                        <?php foreach ($past as $res):
                            [$label, $badgeClass] = $statusLabels[$res['status']] ?? ['Completed', 'bg-gray-100 text-gray-800'];
                        ?>
                        <li class="p-5 hover:bg-gray-50 transition">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-14 w-14 rounded-md overflow-hidden">
                                        <img class="h-full w-full object-cover grayscale opacity-60"
                                             src="<?= roomImg($res['images'] ?? '') ?>">
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($res['room_name']) ?></p>
                                        <p class="text-sm text-gray-500 mt-0.5">
                                            <?= date('d M Y', strtotime($res['reservation_date'])) ?>
                                            &middot; <?= $res['duration'] ?> day<?= $res['duration'] > 1 ? 's' : '' ?>
                                            &middot; <?= number_format($res['total_amount'], 0) ?> dt
                                        </p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= $badgeClass ?>">
                                    <?= $label ?>
                                </span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>
</body>
</html>
