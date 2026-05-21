<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$nav = [
    'dashboard.php'       => ['label' => 'Dashboard',          'href' => 'dashboard.php',        'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
    'reserve.php'         => ['label' => 'Make a Reservation', 'href' => 'reserve.php',          'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
    'my-reservations.php' => ['label' => 'My Reservations',    'href' => 'my-reservations.php',  'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01'],
    'profile.php'         => ['label' => 'Profile Settings',   'href' => 'profile.php',          'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
];
?>
<aside class="w-64 bg-white border-r border-gray-200 hidden md:flex flex-col justify-between z-10">
    <div>
        <div class="h-16 flex items-center px-8 border-b border-gray-100">
            <span class="font-bold text-2xl text-indigo-600">CoWork</span>
        </div>
        <nav class="p-4 space-y-2">
            <?php foreach ($nav as $page => $item):
                $isActive = ($currentPage === $page);
                $cls = $isActive ? 'text-indigo-700 bg-indigo-50' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900';
            ?>
            <a href="<?= $item['href'] ?>" class="flex items-center px-4 py-3 <?= $cls ?> rounded-lg font-medium transition">
                <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $item['icon'] ?>"/>
                </svg>
                <?= $item['label'] ?>
            </a>
            <?php endforeach; ?>
        </nav>
    </div>
    <div class="p-4 border-t border-gray-100">
        <a href="logout.php" class="flex items-center px-4 py-3 text-red-600 hover:bg-red-50 rounded-lg font-medium transition">
            <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            Logout
        </a>
    </div>
</aside>
