<?php
require_once __DIR__ . '/auth_guard.php';

$pdo     = getDB();
$errors  = [];
$resaId  = isset($_GET['reservation_id']) ? (int) $_GET['reservation_id'] : 0;

$stmt = $pdo->prepare("
    SELECT res.*, r.name AS room_name, r.type AS room_type
    FROM reservations res
    JOIN rooms r ON r.id = res.room_id
    WHERE res.id = ? AND res.user_id = ?
    AND res.status IN ('pending','approved')
");
$stmt->execute([$resaId, $currentUserId]);
$reservation = $stmt->fetch();

if (!$reservation) {
    header('Location: my-reservations.php');
    exit;
}

if ($reservation['status'] === 'approved') {
    header('Location: my-reservations.php?paid=1');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameOnCard = trim($_POST['name_on_card'] ?? '');
    $cardNumber = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    $expiry     = trim($_POST['expiration_date'] ?? '');
    $cvc        = trim($_POST['cvc'] ?? '');

    if (empty($nameOnCard))                              $errors[] = "Name on card is required.";
    if (strlen($cardNumber) !== 16)                      $errors[] = "Card number must be 16 digits.";
    if (!preg_match('/^\d{2}\/\d{2}$/', $expiry))        $errors[] = "Invalid expiration date (MM/YY).";
    if (!preg_match('/^\d{3,4}$/', $cvc))                $errors[] = "Invalid CVC.";

    if (empty($errors)) {
        [$mm, $yy] = explode('/', $expiry);
        $expTs = mktime(0, 0, 0, (int)$mm + 1, 1, 2000 + (int)$yy);
        if ($expTs < time()) $errors[] = "Card is expired.";
    }

    if (empty($errors)) {
        try {
            $pdo->prepare("
                INSERT INTO payments (reservation_id, user_id, amount, method, status, paid_at)
                VALUES (?, ?, ?, 'card', 'paid', NOW())
            ")->execute([$resaId, $currentUserId, $reservation['total_amount']]);
        } catch (\PDOException $e) {
            // payments table optional
        }

        $pdo->prepare("UPDATE reservations SET status = 'approved' WHERE id = ?")
            ->execute([$resaId]);

        $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)")
            ->execute([$currentUserId,
                "Payment of " . number_format($reservation['total_amount'], 0) . " dt received for \"{$reservation['room_name']}\". Reservation confirmed!"
            ]);

        header('Location: my-reservations.php?paid=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoWork - Payment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden">

    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto bg-gray-50 mt-14 md:mt-0">
        <div class="p-8 max-w-5xl mx-auto w-full">
            <div class="mb-8">
                <h1 class="text-3xl font-extrabold text-gray-900">Secure Payment</h1>
                <p class="mt-2 text-sm text-gray-500">Complete your reservation by providing payment details.</p>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 rounded-lg p-4">
                <ul class="list-disc list-inside space-y-1 text-sm">
                    <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <div class="lg:col-span-2">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-6 py-5 border-b border-gray-100 bg-gray-50">
                            <h3 class="text-lg font-semibold text-gray-900">Payment Method</h3>
                        </div>
                        <div class="p-6">
                            <div class="flex space-x-4 mb-8">
                                <div class="border-2 border-indigo-600 rounded-lg p-4 flex-1 flex items-center justify-center bg-indigo-50">
                                    <svg class="w-6 h-6 text-indigo-600 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                    </svg>
                                    <span class="font-bold text-indigo-900">Credit Card</span>
                                </div>
                            </div>

                            <form method="POST" action="payment.php?reservation_id=<?= $resaId ?>" class="space-y-6">
                                <div>
                                    <label for="name_on_card" class="block text-sm font-medium text-gray-700">Name on Card</label>
                                    <input type="text" id="name_on_card" name="name_on_card"
                                        value="<?= htmlspecialchars($_POST['name_on_card'] ?? $currentUserName) ?>"
                                        placeholder="John Doe"
                                        class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                                </div>
                                <div>
                                    <label for="card_number" class="block text-sm font-medium text-gray-700">Card Number</label>
                                    <input type="text" id="card_number" name="card_number"
                                        value="<?= htmlspecialchars($_POST['card_number'] ?? '') ?>"
                                        placeholder="0000 0000 0000 0000" maxlength="19"
                                        class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label for="expiration_date" class="block text-sm font-medium text-gray-700">Expiration Date</label>
                                        <input type="text" id="expiration_date" name="expiration_date"
                                            value="<?= htmlspecialchars($_POST['expiration_date'] ?? '') ?>"
                                            placeholder="MM/YY" maxlength="5"
                                            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                                    </div>
                                    <div>
                                        <label for="cvc" class="block text-sm font-medium text-gray-700">CVC</label>
                                        <input type="text" id="cvc" name="cvc"
                                            value="<?= htmlspecialchars($_POST['cvc'] ?? '') ?>"
                                            placeholder="123" maxlength="4"
                                            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                                    </div>
                                </div>
                                <div class="pt-4 border-t border-gray-100 flex justify-between items-center">
                                    <button type="submit"
                                        class="bg-green-600 border border-transparent rounded-md shadow-sm py-3 px-8 text-base font-bold text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition">
                                        Pay <?= number_format($reservation['total_amount'], 0) ?> dt
                                    </button>
                                    <span class="text-xs text-gray-400 font-medium ml-4 hidden sm:block">Encrypted and securely processed.</span>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-1">
                    <div class="bg-gray-900 rounded-xl shadow-md text-white sticky top-8">
                        <div class="p-6 border-b border-gray-800">
                            <h3 class="text-lg font-bold">Order Summary</h3>
                        </div>
                        <div class="p-6 space-y-4">
                            <div class="flex justify-between items-start">
                                <div>
                                    <span class="block font-semibold"><?= htmlspecialchars($reservation['room_name']) ?></span>
                                    <span class="block text-sm text-gray-400">
                                        <?= $reservation['duration'] ?> day<?= $reservation['duration'] > 1 ? 's' : '' ?>
                                    </span>
                                </div>
                                <span class="font-semibold text-gray-300"><?= number_format($reservation['total_amount'], 0) ?> dt</span>
                            </div>
                            <div class="text-sm text-gray-400 pt-4 border-t border-gray-800 space-y-2">
                                <div class="flex justify-between">
                                    <span>Start Date</span>
                                    <span><?= date('d M Y', strtotime($reservation['reservation_date'])) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Subtotal</span>
                                    <span><?= number_format($reservation['total_amount'], 0) ?> dt</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Taxes</span>
                                    <span>0 dt</span>
                                </div>
                            </div>
                            <div class="pt-4 border-t border-gray-800 flex justify-between items-center">
                                <span class="text-xl font-bold">Total</span>
                                <span class="text-3xl font-extrabold text-green-400">
                                    <?= number_format($reservation['total_amount'], 0) ?> dt
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>

<script>
document.getElementById('card_number').addEventListener('input', function(e) {
    let val = e.target.value.replace(/\D/g, '').substring(0, 16);
    e.target.value = val.match(/.{1,4}/g)?.join(' ') || val;
});
document.getElementById('expiration_date').addEventListener('input', function(e) {
    let val = e.target.value.replace(/\D/g, '').substring(0, 4);
    if (val.length >= 3) val = val.substring(0,2) + '/' + val.substring(2);
    e.target.value = val;
});
</script>
</body>
</html>
