<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Saves or clears special dates and times for one service, and returns the updated days to the admin calendar.
 *
 * Independent thought and direction:
 * - I wanted each day to be set on its own. The first save applied one time range to every selected date, and I sent that back.
 * - I then checked the public calendar, found the saved times missing, and had this save path tied to the customer month and time actions.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/AvailabilityClass.php';
require_once __DIR__ . '/../classes/SiteClass.php';

require_admin();

$model = new AvailabilityClass();
$op = $_POST['op'] ?? '';
$serviceId = (int) ($_POST['service_id'] ?? 0);
$month = preg_match('/^\d{4}-\d{2}$/', (string) ($_POST['month'] ?? '')) ? $_POST['month'] : date('Y-m');
$tz = (new SiteClass())->getSettings()['owner_timezone'] ?? 'Africa/Accra';

$backBase = BASE_URL . 'views/admin/availability.php'
    . ($serviceId ? '?service=' . $serviceId : '')
    . ($serviceId ? '&month=' . urlencode($month) : '');

$collectDates = function () {
    $today = date('Y-m-d');
    $dates = [];
    foreach ((array) ($_POST['dates'] ?? []) as $date) {
        $date = (string) $date;
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if ($d && $d->format('Y-m-d') === $date && $date >= $today) {
            $dates[$date] = true;
        }
    }
    $dates = array_keys($dates);
    sort($dates);
    return $dates;
};

$dayPayload = function (array $dates) use ($model, $serviceId, $tz) {
    $out = [];
    foreach ($dates as $date) {
        $special = $model->specialDates($serviceId, $date, $date)[$date] ?? null;
        $booked = $model->bookedLocalSlots($serviceId, $date, $date, $tz)[$date] ?? [];
        if ($special) {
            $out[$date] = [
                'times' => $special['closed'] ? [] : $special['times'],
                'custom' => true,
                'note' => $special['note'],
                'booked' => $booked,
            ];
        } else {
            $out[$date] = [
                'times' => [],
                'custom' => false,
                'note' => '',
                'booked' => $booked,
            ];
        }
    }
    return $out;
};

$respond = function ($message, array $dates) use ($backBase, $dayPayload) {
    $back = $backBase . ($dates ? '&select=' . urlencode(implode(',', $dates)) : '');
    if (ask_is_ajax()) {
        if (is_admin()) {
            ask_log_activity($message !== '' ? $message : 'Saved availability');
        }
        ask_json([
            'ok' => true,
            'message' => $message,
            'days' => $dayPayload($dates),
            'select' => $dates,
            'redirect' => $back,
        ]);
    }
    ask_form_success($back, $message);
};

if ($op === 'save_dates') {
    $dates = $collectDates();
    if (!$serviceId) {
        ask_form_error('Pick a service.', [], $backBase);
    }
    if (!$dates) {
        ask_form_error('Choose at least one date on the calendar.', [], $backBase . ($dates ? '' : ''));
    }
    $closed = ($_POST['mode'] ?? 'open') === 'closed';
    $times = array_values(array_intersect(AvailabilityClass::TIME_OPTIONS, (array) ($_POST['times'] ?? [])));
    if (!$closed && !$times) {
        ask_form_error('Choose at least one time, or choose Closed all day.', [], $backBase);
    }
    foreach ($dates as $date) {
        $model->saveSpecialDate($serviceId, $date, $closed, $times, '');
    }
    $what = count($dates) === 1
        ? date('l j F', strtotime($dates[0]))
        : count($dates) . ' dates';
    $msg = $closed
        ? $what . ' set to closed.'
        : $what . ' set to ' . implode(', ', array_map([$model, 'formatClock'], $times)) . '.';
    $respond($msg, $dates);
}

if ($op === 'reset_dates') {
    $dates = $collectDates();
    if (!$serviceId) {
        ask_form_error('Pick a service.', [], $backBase);
    }
    if (!$dates) {
        ask_form_error('Choose at least one date on the calendar.', [], $backBase);
    }
    foreach ($dates as $date) {
        $model->deleteSpecialDate($serviceId, $date);
    }
    $what = count($dates) === 1
        ? date('l j F', strtotime($dates[0]))
        : count($dates) . ' dates';
    $verb = count($dates) === 1 ? 'is' : 'are';
    $respond($what . ' ' . $verb . ' cleared.', $dates);
}

ask_form_error('Unknown action.', [], $backBase);
