<?php
require_once __DIR__ . '/auth_guard.php';

$pdo    = getDB();
$errors  = [];
$success = '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$currentUserId]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['update_profile'])) {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($name))                       $errors[] = "Name is required.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email address.";

        if (empty($errors)) {
            $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmtCheck->execute([$email, $currentUserId]);
            if ($stmtCheck->fetch()) {
                $errors[] = "That email is already used by another account.";
            }
        }

        if (empty($errors)) {
            $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?")
                ->execute([$name, $email, $currentUserId]);
            $_SESSION['name']  = $name;
            $_SESSION['email'] = $email;
            $user['name']  = $name;
            $user['email'] = $email;
            $success = "Profile updated successfully.";
        }
    }

    if (isset($_POST['change_password'])) {
        $current  = $_POST['current_password'] ?? '';
        $newPass  = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (empty($current))                        $errors[] = "Current password is required.";
        if (strlen($newPass) < 6)                   $errors[] = "New password must be at least 6 characters.";
        if ($newPass !== $confirm)                  $errors[] = "New passwords do not match.";

        if (empty($errors) && !password_verify($current, $user['password'])) {
            $errors[] = "Current password is incorrect.";
        }

        if (empty($errors)) {
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), $currentUserId]);
            $success = "Password changed successfully.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoWork - Profile Settings</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden">

    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="flex-1 overflow-y-auto bg-gray-50 mt-14 md:mt-0">
        <div class="p-8 max-w-3xl mx-auto w-full">

            <div class="mb-8">
                <h1 class="text-3xl font-extrabold text-gray-900">Profile Settings</h1>
                <p class="mt-2 text-sm text-gray-500">Manage your account information and password.</p>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 rounded-lg p-4">
                <ul class="list-disc list-inside space-y-1 text-sm">
                    <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 text-sm">
                <?= htmlspecialchars($success) ?>
            </div>
            <?php endif; ?>

            <!-- Profile Info -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
                <div class="px-6 py-5 border-b border-gray-100 bg-gray-50 flex items-center">
                    <div class="h-12 w-12 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold text-xl mr-4">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                    <div>
                        <p class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($user['name']) ?></p>
                        <p class="text-sm text-gray-500"><?= htmlspecialchars($user['email']) ?></p>
                    </div>
                </div>
                <div class="p-6">
                    <h3 class="text-base font-semibold text-gray-900 mb-4">Update Profile</h3>
                    <form method="POST" class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Full Name</label>
                            <input type="text" name="name"
                                   value="<?= htmlspecialchars($_POST['name'] ?? $user['name']) ?>"
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Email Address</label>
                            <input type="email" name="email"
                                   value="<?= htmlspecialchars($_POST['email'] ?? $user['email']) ?>"
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                        </div>
                        <div class="pt-2">
                            <button type="submit" name="update_profile" value="1"
                                    class="bg-indigo-600 text-white px-6 py-2 rounded-md text-sm font-medium hover:bg-indigo-700 transition">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-100 bg-gray-50">
                    <h3 class="text-base font-semibold text-gray-900">Change Password</h3>
                </div>
                <div class="p-6">
                    <form method="POST" class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Current Password</label>
                            <input type="password" name="current_password"
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">New Password</label>
                            <input type="password" name="new_password" minlength="6"
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Confirm New Password</label>
                            <input type="password" name="confirm_password" minlength="6"
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                        </div>
                        <div class="pt-2">
                            <button type="submit" name="change_password" value="1"
                                    class="bg-gray-800 text-white px-6 py-2 rounded-md text-sm font-medium hover:bg-gray-900 transition">
                                Change Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </main>
</body>
</html>
