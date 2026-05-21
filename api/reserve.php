<?php
require_once __DIR__ . '/auth_guard.php';

$pdo = getDB();
$errors  = [];
$success = false;
$roomId  = isset($_GET['room_id']) ? (int) $_GET['room_id'] : 0;

$rooms = $pdo->query("
    SELECT r.*, p.daily_rate, p.half_month_rate, p.monthly_rate
    FROM rooms r
    LEFT JOIN pricing p ON p.room_id = r.id
    WHERE r.status = 'active'
    ORDER BY r.name
")->fetchAll();

$promos = $pdo->query("
    SELECT * FROM promotions
    WHERE is_active = 1
    AND start_date <= CURDATE()
    AND end_date >= CURDATE()
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postRoomId = (int) ($_POST['room_id'] ?? 0);
    $startDate  = trim($_POST['start_date'] ?? '');
    $duration   = (int) ($_POST['duration'] ?? 1);
    $promoCode  = trim($_POST['promo_code'] ?? '');

    if ($postRoomId <= 0)  $errors[] = "Please select a space.";
    if (empty($startDate)) $errors[] = "Please choose a start date.";
    if ($duration < 1)     $errors[] = "Duration must be at least 1 day.";

    if (empty($errors) && strtotime($startDate) < strtotime('today')) {
        $errors[] = "Start date cannot be in the past.";
    }

    if (empty($errors)) {
        $endDate = date('Y-m-d', strtotime($startDate . " + " . ($duration - 1) . " days"));
        $stmtConflict = $pdo->prepare("
            SELECT COUNT(*) FROM reservations
            WHERE room_id = ?
            AND status IN ('pending','approved')
            AND reservation_date <= ?
            AND DATE_ADD(reservation_date, INTERVAL duration - 1 DAY) >= ?
        ");
        $stmtConflict->execute([$postRoomId, $endDate, $startDate]);
        if ($stmtConflict->fetchColumn() > 0) {
            $errors[] = "This space is not available for the selected dates.";
        }
    }

    $totalAmount = 0;
    $promoId     = null;
    if (empty($errors)) {
        $stmtPricing = $pdo->prepare("SELECT * FROM pricing WHERE room_id = ?");
        $stmtPricing->execute([$postRoomId]);
        $pricing = $stmtPricing->fetch();

        if ($pricing) {
            if ($duration >= 30 && $pricing['monthly_rate']) {
                $totalAmount = $pricing['monthly_rate'] * ceil($duration / 30);
            } elseif ($duration >= 15 && $pricing['half_month_rate']) {
                $totalAmount = $pricing['half_month_rate'] * ceil($duration / 15);
            } else {
                $totalAmount = $pricing['daily_rate'] * $duration;
            }
        }

        if (!empty($promoCode)) {
            $stmtPromo = $pdo->prepare("
                SELECT * FROM promotions
                WHERE code = ? AND is_active = 1
                AND start_date <= CURDATE() AND end_date >= CURDATE()
            ");
            $stmtPromo->execute([$promoCode]);
            $promo = $stmtPromo->fetch();
            if ($promo) {
                $promoId      = $promo['id'];
                $totalAmount -= $totalAmount * ($promo['discount_percent'] / 100);
            } else {
                $errors[] = "Invalid or expired promo code.";
            }
        }
    }

    if (empty($errors)) {
        $stmtInsert = $pdo->prepare("
            INSERT INTO reservations (user_id, room_id, reservation_date, duration, status, total_amount, promo_code_id)
            VALUES (?, ?, ?, ?, 'pending', ?, ?)
        ");
        $stmtInsert->execute([$currentUserId, $postRoomId, $startDate, $duration, $totalAmount, $promoId]);
        $newResaId = $pdo->lastInsertId();

        $roomName = '';
        foreach ($rooms as $r) { if ($r['id'] == $postRoomId) { $roomName = $r['name']; break; } }
        $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)")
            ->execute([$currentUserId, "Your reservation for \"$roomName\" on $startDate has been submitted and is pending approval."]);

        if ($totalAmount > 0) {
            header("Location: payment.php?reservation_id=$newResaId");
            exit;
        }
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoWork - Make a Reservation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden">

    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto bg-gray-50 mt-14 md:mt-0">
        <div class="p-8 max-w-3xl mx-auto w-full">
            <div class="mb-8">
                <h1 class="text-3xl font-extrabold text-gray-900">Make a Reservation</h1>
                <p class="mt-2 text-sm text-gray-500">Choose a space and your dates.</p>
            </div>

            <?php if ($success): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 flex items-center">
                <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                Reservation submitted successfully!
                <a href="my-reservations.php" class="ml-2 underline font-medium">View my reservations →</a>
            </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 rounded-lg p-4">
                <ul class="list-disc list-inside space-y-1 text-sm">
                    <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-100 bg-gray-50">
                    <h3 class="text-lg font-semibold text-gray-900">Reservation Details</h3>
                </div>
                <div class="p-6">
                    <form method="POST" action="reserve.php" class="space-y-6">

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-3">Select a Space</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <?php foreach ($rooms as $room):
                                    $images  = json_decode($room['images'] ?? '[]', true);
                                    $imgSrc  = !empty($images[0]) ? htmlspecialchars($images[0])
                                        : 'https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&q=80&w=400';
                                    $checked = ($roomId == $room['id'] || (isset($_POST['room_id']) && (int)$_POST['room_id'] === $room['id']));
                                ?>
                                <label class="relative cursor-pointer">
                                    <input type="radio" name="room_id" value="<?= $room['id'] ?>"
                                           <?= $checked ? 'checked' : '' ?> class="peer hidden" required>
                                    <div class="border-2 border-gray-200 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 rounded-xl overflow-hidden transition">
                                        <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($room['name']) ?>" class="w-full h-28 object-cover">
                                        <div class="p-3">
                                            <p class="font-semibold text-gray-900 text-sm"><?= htmlspecialchars($room['name']) ?></p>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                Capacity: <?= $room['capacity'] ?> &middot; <?= number_format($room['daily_rate'], 0) ?> dt/day
                                            </p>
                                        </div>
                                    </div>
                                    <div class="absolute top-2 right-2 hidden peer-checked:flex h-5 w-5 bg-indigo-600 rounded-full items-center justify-center">
                                        <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
                                <input type="date" id="start_date" name="start_date"
                                    min="<?= date('Y-m-d') ?>"
                                    value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>"
                                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                            </div>
                            <div>
                                <label for="duration" class="block text-sm font-medium text-gray-700">Duration (days)</label>
                                <input type="number" id="duration" name="duration" min="1" max="365"
                                    value="<?= (int)($_POST['duration'] ?? 1) ?>"
                                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                            </div>
                        </div>

                        <div>
                            <label for="promo_code" class="block text-sm font-medium text-gray-700">
                                Promo Code <span class="text-gray-400 font-normal">(optional)</span>
                            </label>
                            <input type="text" id="promo_code" name="promo_code"
                                value="<?= htmlspecialchars($_POST['promo_code'] ?? '') ?>"
                                placeholder="e.g. SUMMER20"
                                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm uppercase">
                        </div>

                        <div id="priceSummary" class="bg-indigo-50 rounded-lg p-4 border border-indigo-100 hidden">
                            <p class="text-sm text-indigo-700 font-medium">
                                Estimate: <span id="priceEstimate" class="font-bold text-indigo-900"></span>
                            </p>
                            <p class="text-xs text-indigo-500 mt-1">Final amount will be calculated at confirmation.</p>
                        </div>

                        <div class="pt-4 border-t border-gray-100">
                            <button type="submit"
                                class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition">
                                Confirm Reservation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

<script>
const pricing = <?= json_encode(array_column($rooms, null, 'id')) ?>;

function updatePrice() {
    const selectedRoom = document.querySelector('input[name="room_id"]:checked');
    const duration = parseInt(document.getElementById('duration').value) || 0;
    const summary  = document.getElementById('priceSummary');
    const priceEl  = document.getElementById('priceEstimate');

    if (!selectedRoom || duration < 1) { summary.classList.add('hidden'); return; }

    const room = pricing[selectedRoom.value];
    if (!room) { summary.classList.add('hidden'); return; }

    let total = 0;
    if (duration >= 30 && room.monthly_rate)        total = room.monthly_rate * Math.ceil(duration / 30);
    else if (duration >= 15 && room.half_month_rate) total = room.half_month_rate * Math.ceil(duration / 15);
    else                                              total = room.daily_rate * duration;

    priceEl.textContent = total.toFixed(0) + ' dt';
    summary.classList.remove('hidden');
}

document.querySelectorAll('input[name="room_id"]').forEach(el => el.addEventListener('change', updatePrice));
document.getElementById('duration').addEventListener('input', updatePrice);
updatePrice();
</script>
</body>
</html>
