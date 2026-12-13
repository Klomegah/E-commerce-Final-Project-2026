<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - JSON list of open start times for one service on one date.
 *
 * Independent thought and direction:
 * - One day, one list of times. I asked for that after a multi-day save wrote the same times onto every selected date.
 * - A time that was just booked must disappear. I checked that against a real booking, not only the admin screen.
 */
/* JSON: open start times for a service + date (weekly hours). */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/AvailabilityClass.php';
require_once __DIR__ . '/../classes/ServiceClass.php';
require_once __DIR__ . '/../classes/SiteClass.php';

$serviceId = (int) ($_GET['service_id'] ?? 0);
$date = trim((string) ($_GET['date'] ?? ''));
$service = $serviceId ? (new ServiceClass())->getById($serviceId) : false;
if (!$service || !$service['is_active']) {
    ask_json(['ok' => false, 'times' => [], 'message' => 'Service not found.'], 404);
}

$tz = (new SiteClass())->getSettings()['owner_timezone'] ?? 'Africa/Accra';
$duration = 60;
if (!empty($service['duration']) && preg_match('/(\d+)/', $service['duration'], $m)) {
    $duration = max(30, (int) $m[1] * (stripos($service['duration'], 'hour') !== false ? 60 : 1));
}

$avail = new AvailabilityClass();
$times = $avail->openStartsForDate($serviceId, $date, $tz, $duration);
$labels = [];
foreach ($times as $t) {
    $labels[] = ['value' => $t, 'label' => $avail->formatClock($t)];
}
$weekdays = $avail->openWeekdays($serviceId);
$dayNames = [];
foreach ($weekdays as $n) {
    $dayNames[] = AvailabilityClass::WEEKDAYS[$n] ?? '';
}
ask_json([
    'ok' => true,
    'times' => $times,
    'options' => $labels,
    'timezone' => $tz,
    'has_weekly' => $avail->hasWeeklyHours($serviceId),
    'weekdays' => $weekdays,
    'weekday_labels' => array_values(array_filter($dayNames)),
]);
