<?php
require_once __DIR__ . '/auth_guard.php';

$pdo    = getDB();
$resaId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT res.*, r.name AS room_name
    FROM reservations res
    JOIN rooms r ON r.id = res.room_id
    WHERE res.id = ? AND res.user_id = ?
");
$stmt->execute([$resaId, $currentUserId]);
$reservation = $stmt->fetch();

if (!$reservation || !in_array($reservation['status'], ['pending', 'approved'])) {
    header('Location: my-reservations.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_cancel'])) {
    $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ? AND user_id = ?")
        ->execute([$resaId, $currentUserId]);

    $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)")
        ->execute([$currentUserId,
            "Your reservation for \"{$reservation['room_name']}\" on "
            . date('d/m/Y', strtotime($reservation['reservation_date'])) . " has been cancelled."
        ]);

    header('Location: my-reservations.php?cancelled=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoWork - Cancel Reservation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden">

    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto bg-gray-50 mt-14 md:mt-0 flex items-center justify-center">
        <div class="p-8 max-w-lg w-full">
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">

                <div class="bg-red-50 py-6 px-8 text-center border-b border-red-100">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                        <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-red-800">Cancel Reservation?</h2>
                    <p class="mt-2 text-sm text-red-600 font-medium">This action cannot be undone.</p>
                </div>

                <div class="p-8">
                    <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-4">Reservation Summary</h3>
                    <div class="bg-gray-50 rounded-lg p-5 border border-gray-100 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Space</span>
                            <span class="font-bold text-gray-900"><?= htmlspecialchars($reservation['room_name']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Date</span>
                            <span class="font-medium text-gray-900"><?= date('d M Y', strtotime($reservation['reservation_date'])) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Duration</span>
                            <span class="font-medium text-gray-900">
                                <?= $reservation['duration'] ?> day<?= $reservation['duration'] > 1 ? 's' : '' ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Amount</span>
                            <span class="font-medium text-gray-900"><?= number_format($reservation['total_amount'], 0) ?> dt</span>
                        </div>
                    </div>

                    <form method="POST" class="mt-8 flex flex-col gap-3">
                        <button type="submit" name="confirm_cancel" value="1"
                            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-bold text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition">
                            Confirm Cancellation
                        </button>
                        <a href="my-reservations.php"
                           class="w-full flex justify-center py-3 px-4 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition text-center">
                            Go Back
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
