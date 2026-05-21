<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo = getDB();

$year  = (int)($_GET['year']  ?? date('Y'));
$month = (int)($_GET['month'] ?? date('n'));
if ($month < 1)  { $month = 12; $year--; }
if ($month > 12) { $month = 1;  $year++; }

$firstDay   = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = (int)date('t', $firstDay);
$startDow    = (int)date('N', $firstDay); // 1=Mon … 7=Sun

$prevMonth = $month - 1;
$prevYear  = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }
$nextMonth = $month + 1;
$nextYear  = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

// Fetch all reservations for this month (approved & pending)
$from = sprintf('%04d-%02d-01', $year, $month);
$to   = sprintf('%04d-%02d-%02d', $year, $month, $daysInMonth);
$stmt = $pdo->prepare(
    "SELECT r.id, r.reservation_date, r.duration, r.status,
            u.name AS user_name, rm.name AS room_name
     FROM reservations r
     JOIN users u  ON u.id  = r.user_id
     JOIN rooms rm ON rm.id = r.room_id
     WHERE r.reservation_date BETWEEN ? AND ?
       AND r.status IN ('pending','approved')
     ORDER BY r.reservation_date, rm.name"
);
$stmt->execute([$from, $to]);
$reservations = $stmt->fetchAll();

// Index by day
$byDay = [];
foreach ($reservations as $r) {
    $day = (int)date('j', strtotime($r['reservation_date']));
    $byDay[$day][] = $r;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Calendar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-20">
        <h1 class="text-xl font-bold text-gray-800">Reservations Calendar</h1>
        <div class="flex items-center space-x-2">
            <a href="?year=<?= $prevYear ?>&month=<?= $prevMonth ?>"
               class="px-3 py-1 border border-gray-300 rounded-lg text-sm hover:bg-gray-50 transition">&larr;</a>
            <span class="text-sm font-semibold text-gray-700 min-w-36 text-center">
                <?= date('F Y', mktime(0,0,0,$month,1,$year)) ?>
            </span>
            <a href="?year=<?= $nextYear ?>&month=<?= $nextMonth ?>"
               class="px-3 py-1 border border-gray-300 rounded-lg text-sm hover:bg-gray-50 transition">&rarr;</a>
            <a href="?year=<?= date('Y') ?>&month=<?= date('n') ?>"
               class="px-3 py-1 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700 transition">Today</a>
        </div>
    </header>

    <div class="p-6 max-w-7xl mx-auto w-full">

        <!-- Legend -->
        <div class="flex items-center gap-4 mb-4 text-xs font-medium">
            <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-green-400 inline-block"></span> Approved</span>
            <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-yellow-400 inline-block"></span> Pending</span>
        </div>

        <!-- Calendar grid -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <!-- Day headers -->
            <div class="grid grid-cols-7 border-b border-gray-100">
                <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?>
                <div class="p-3 text-center text-xs font-semibold text-gray-500 uppercase"><?= $d ?></div>
                <?php endforeach; ?>
            </div>

            <!-- Calendar days -->
            <div class="grid grid-cols-7">
                <?php
                // Leading blank cells (Mon=1, so offset = startDow - 1)
                for ($i = 1; $i < $startDow; $i++):
                ?>
                <div class="min-h-28 border-r border-b border-gray-100 bg-gray-50/50"></div>
                <?php endfor;

                $today = date('Y-m-d');
                for ($day = 1; $day <= $daysInMonth; $day++):
                    $dateStr  = sprintf('%04d-%02d-%02d', $year, $month, $day);
                    $isToday  = ($dateStr === $today);
                    $dow      = (int)date('N', mktime(0,0,0,$month,$day,$year));
                    $isWeekend = $dow >= 6;
                    $dayRes   = $byDay[$day] ?? [];
                ?>
                <div class="min-h-28 border-r border-b border-gray-100 p-2 <?= $isWeekend ? 'bg-gray-50/60' : '' ?> relative">
                    <div class="flex justify-between items-start mb-1">
                        <span class="<?= $isToday ? 'bg-indigo-600 text-white rounded-full w-7 h-7 flex items-center justify-center text-sm font-bold' : 'text-sm font-medium text-gray-600' ?>">
                            <?= $day ?>
                        </span>
                        <?php if (!empty($dayRes)): ?>
                        <span class="text-xs text-gray-400"><?= count($dayRes) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php foreach (array_slice($dayRes, 0, 3) as $r):
                        $cls = $r['status'] === 'approved'
                            ? 'bg-green-100 text-green-800 border-green-200'
                            : 'bg-yellow-100 text-yellow-800 border-yellow-200';
                    ?>
                    <div class="mb-1 px-1.5 py-0.5 rounded text-xs border truncate <?= $cls ?>"
                         title="<?= htmlspecialchars($r['user_name'] . ' – ' . $r['room_name']) ?>">
                        <?= htmlspecialchars(mb_strimwidth($r['room_name'], 0, 14, '…')) ?>
                    </div>
                    <?php endforeach;
                    if (count($dayRes) > 3): ?>
                    <a href="reservations.php?q=<?= urlencode(date('Y-m-d', mktime(0,0,0,$month,$day,$year))) ?>"
                       class="text-xs text-indigo-500 hover:underline">+<?= count($dayRes) - 3 ?> more</a>
                    <?php endif; ?>
                </div>
                <?php endfor;

                // Trailing blank cells
                $lastDow = (int)date('N', mktime(0,0,0,$month,$daysInMonth,$year));
                for ($i = $lastDow + 1; $i <= 7; $i++):
                ?>
                <div class="min-h-28 border-r border-b border-gray-100 bg-gray-50/50"></div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Reservations list for this month -->
        <?php if (!empty($reservations)): ?>
        <div class="mt-8 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="font-bold text-gray-900">All Reservations – <?= date('F Y', $firstDay) ?></h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3 text-left">Date</th>
                            <th class="px-6 py-3 text-left">User</th>
                            <th class="px-6 py-3 text-left">Room</th>
                            <th class="px-6 py-3 text-left">Duration</th>
                            <th class="px-6 py-3 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($reservations as $r): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-3 whitespace-nowrap text-gray-500"><?= date('D, M j', strtotime($r['reservation_date'])) ?></td>
                            <td class="px-6 py-3 whitespace-nowrap font-medium text-gray-900"><?= htmlspecialchars($r['user_name']) ?></td>
                            <td class="px-6 py-3 whitespace-nowrap text-gray-500"><?= htmlspecialchars($r['room_name']) ?></td>
                            <td class="px-6 py-3 whitespace-nowrap text-gray-500"><?= $r['duration'] ?> day<?= $r['duration'] > 1 ? 's' : '' ?></td>
                            <td class="px-6 py-3 whitespace-nowrap">
                                <?php $cls = $r['status']==='approved' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?= $cls ?> capitalize"><?= $r['status'] ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
