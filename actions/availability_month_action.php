<?php
/* JSON: open/closed markers for a service calendar month. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/AvailabilityClass.php';
require_once __DIR__ . '/../classes/ServiceClass.php';
require_once __DIR__ . '/../classes/SiteClass.php';

$serviceId = (int) ($_GET['service_id'] ?? 0);
$month = trim((string) ($_GET['month'] ?? date('Y-m')));
$service = $serviceId ? (new ServiceClass())->getById($serviceId) : false;
if (!$service || !$service['is_active']) {
    ask_json(['ok' => false, 'days' => [], 'message' => 'Service not found.'], 404);
}
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$avail = new AvailabilityClass();
$tz = (new SiteClass())->getSettings()['owner_timezone'] ?? 'Africa/Accra';
$first = $avail->firstBookableDate();
$last = $avail->lastBookableDate();
$monthStart = $month . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));
$from = max($monthStart, $first);
$to = min($monthEnd, $last);

$days = [];
if ($from <= $to) {
    for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
        $times = $avail->openStartsForDate($serviceId, $d, $tz);
        $days[$d] = [
            'open' => count($times) > 0,
            'count' => count($times),
        ];
    }
}

ask_json([
    'ok' => true,
    'month' => $month,
    'first' => $first,
    'last' => $last,
    'timezone' => $tz,
    'has_schedule' => $avail->hasSchedule($serviceId),
    'days' => $days,
]);
