<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/auth_check.php';
requireAdmin();

$pdo   = getDB();
$id    = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $id > 0;
$errors = [];

// Load all equipment options
$allEquipment = $pdo->query("SELECT id, name FROM equipment ORDER BY name")->fetchAll();

// Load room for edit
$room = ['name' => '', 'type' => 'shared', 'capacity' => '', 'status' => 'active', 'images' => '[]'];
$roomEquipment = [];
if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { header('Location: rooms.php'); exit; }
    $room = $row;
    $eq = $pdo->prepare("SELECT equipment_id FROM room_equipment WHERE room_id = ?");
    $eq->execute([$id]);
    $roomEquipment = array_column($eq->fetchAll(), 'equipment_id');
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $type     = in_array($_POST['type'] ?? '', ['shared','private','meeting']) ? $_POST['type'] : 'shared';
    $capacity = (int)($_POST['capacity'] ?? 0);
    $status   = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';
    $equip    = array_map('intval', $_POST['equipment'] ?? []);

    if (strlen($name) < 2)   $errors[] = 'Room name must be at least 2 characters.';
    if ($capacity < 1)        $errors[] = 'Capacity must be at least 1.';

    // Handle image uploads
    $images = $isEdit ? (json_decode($room['images'], true) ?? []) : [];
    if (!empty($_FILES['images']['name'][0])) {
        $uploadDir = __DIR__ . '/../uploads/rooms/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
            $ext  = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','webp'])) continue;
            $fname = 'room_' . time() . '_' . $i . '.' . $ext;
            if (move_uploaded_file($tmp, $uploadDir . $fname)) {
                $images[] = 'uploads/rooms/' . $fname;
            }
        }
    }

    if (empty($errors)) {
        if ($isEdit) {
            $pdo->prepare("UPDATE rooms SET name=?, type=?, capacity=?, status=?, images=?, updated_at=NOW() WHERE id=?")
                ->execute([$name, $type, $capacity, $status, json_encode($images), $id]);
        } else {
            $pdo->prepare("INSERT INTO rooms (name, type, capacity, status, images) VALUES (?,?,?,?,?)")
                ->execute([$name, $type, $capacity, $status, json_encode($images)]);
            $id = (int)$pdo->lastInsertId();
        }
        // Sync equipment
        $pdo->prepare("DELETE FROM room_equipment WHERE room_id = ?")->execute([$id]);
        if (!empty($equip)) {
            $ins = $pdo->prepare("INSERT IGNORE INTO room_equipment (room_id, equipment_id) VALUES (?,?)");
            foreach ($equip as $eqId) $ins->execute([$id, $eqId]);
        }
        $_SESSION['flash_success'] = $isEdit ? 'Room updated successfully.' : 'Room created successfully.';
        header('Location: rooms.php');
        exit;
    }

    // Repopulate on error
    $room = compact('name', 'type', 'capacity', 'status') + ['images' => json_encode($images)];
    $roomEquipment = $equip;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?= $isEdit ? 'Edit' : 'Add' ?> Room</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-800">

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="flex-1 overflow-y-auto bg-slate-50 relative">
    <header class="h-16 bg-white border-b border-gray-200 flex items-center px-8 sticky top-0 z-20">
        <a href="rooms.php" class="text-indigo-600 mr-4 hover:underline text-sm">&larr; Back</a>
        <h1 class="text-xl font-bold text-gray-800"><?= $isEdit ? 'Edit Room' : 'Add New Room' ?></h1>
    </header>

    <div class="p-8 max-w-3xl mx-auto w-full">

        <?php if (!empty($errors)): ?>
        <div class="mb-6 bg-red-50 border border-red-200 rounded-lg px-4 py-3">
            <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Room Name</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($room['name']) ?>"
                               placeholder="e.g. Executive Suite"
                               class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Room Type</label>
                        <select name="type" class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="shared"  <?= $room['type']==='shared'  ? 'selected':'' ?>>Shared Space</option>
                            <option value="private" <?= $room['type']==='private' ? 'selected':'' ?>>Private Room</option>
                            <option value="meeting" <?= $room['type']==='meeting' ? 'selected':'' ?>>Meeting Room</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Capacity (people)</label>
                        <input type="number" name="capacity" value="<?= (int)$room['capacity'] ?>" min="1"
                               class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="status" class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="active"   <?= $room['status']==='active'   ? 'selected':'' ?>>Active</option>
                            <option value="inactive" <?= $room['status']==='inactive' ? 'selected':'' ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <?php if (!empty($allEquipment)): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Equipment</label>
                    <div class="grid grid-cols-2 gap-3 bg-gray-50 border border-gray-200 p-4 rounded-lg">
                        <?php foreach ($allEquipment as $eq): ?>
                        <label class="flex items-center space-x-2">
                            <input type="checkbox" name="equipment[]" value="<?= $eq['id'] ?>"
                                   class="rounded text-indigo-600 focus:ring-indigo-500"
                                   <?= in_array($eq['id'], $roomEquipment) ? 'checked' : '' ?>>
                            <span class="text-sm text-gray-700"><?= htmlspecialchars($eq['name']) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Upload Images</label>
                    <?php
                    $existingImages = json_decode($room['images'] ?? '[]', true) ?? [];
                    if (!empty($existingImages)): ?>
                    <div class="flex flex-wrap gap-2 mb-3">
                        <?php foreach ($existingImages as $img): ?>
                        <img src="../<?= htmlspecialchars($img) ?>" class="h-16 w-24 object-cover rounded border border-gray-200" alt="">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <label for="imageUpload" class="border-2 border-dashed border-gray-300 rounded-lg p-8 flex flex-col items-center justify-center text-gray-500 bg-gray-50 hover:bg-gray-100 transition cursor-pointer">
                        <span class="text-3xl mb-2">&#128444;</span>
                        <span class="text-sm font-medium">Click to upload or drag files here</span>
                        <span class="text-xs text-gray-400 mt-1">JPG, PNG, WebP supported</span>
                    </label>
                    <input id="imageUpload" type="file" name="images[]" class="hidden" multiple accept="image/*">
                </div>

                <div class="pt-4 border-t border-gray-100 flex justify-between">
                    <a href="rooms.php" class="px-6 py-2 border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 transition">Cancel</a>
                    <button type="submit" class="bg-indigo-600 text-white font-medium py-2 px-6 rounded-lg shadow-sm hover:bg-indigo-700 transition">
                        <?= $isEdit ? 'Update Room' : 'Create Room' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
</body>
</html>
