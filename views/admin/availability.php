<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - The admin calendar, refactored from the CrownCare consultation schedule.
 *
 * Independent thought and direction:
 * - The special dates and open times come from the CrownCare schedule. I repurposed that and kept it, but each day has to be set on its own. The first save had written the same times onto every day I picked.
 * - I then found those times missing on the public booking page, and I sent the calendar back when it had become too small.
 */
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/AvailabilityClass.php';
require_once __DIR__ . '/../../classes/ServiceClass.php';
require_once __DIR__ . '/../../classes/SiteClass.php';

require_admin();
$avail = new AvailabilityClass();
$avail->ensureTable();
$services = (new ServiceClass())->getAll();
$tz = (new SiteClass())->getSettings()['owner_timezone'] ?? 'Africa/Accra';
$serviceId = (int) ($_GET['service'] ?? ($services[0]['service_id'] ?? 0));

$today = date('Y-m-d');
$thisMonth = date('Y-m');
$lastMonth = $avail->lastAdminPlanMonth();

$month = (string) ($_GET['month'] ?? $thisMonth);
if (!preg_match('/^\d{4}-\d{2}$/', $month) || $month < $thisMonth || $month > $lastMonth) {
    $month = $thisMonth;
}

$monthStart = $month . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));
$prevMonth = date('Y-m', strtotime($monthStart . ' -1 month'));
$nextMonth = date('Y-m', strtotime($monthStart . ' +1 month'));

$validDate = function ($value) {
    $d = DateTime::createFromFormat('Y-m-d', (string) $value);
    return $d && $d->format('Y-m-d') === $value;
};

$preselect = array_values(array_filter(explode(',', (string) ($_GET['select'] ?? '')), function ($d) use ($validDate, $today) {
    return $validDate($d) && $d >= $today;
}));

$specialDates = $serviceId ? $avail->specialDates($serviceId, $monthStart, $monthEnd) : [];
$bookedTimes = $serviceId ? $avail->bookedLocalSlots($serviceId, $monthStart, $monthEnd, $tz) : [];

$calendarData = [];
for ($d = $monthStart; $d <= $monthEnd; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
    if (isset($specialDates[$d])) {
        $s = $specialDates[$d];
        $calendarData[$d] = [
            'times' => $s['closed'] ? [] : $s['times'],
            'custom' => true,
            'note' => $s['note'],
            'booked' => $bookedTimes[$d] ?? [],
        ];
    } else {
        $calendarData[$d] = [
            'times' => [],
            'custom' => false,
            'note' => '',
            'booked' => $bookedTimes[$d] ?? [],
        ];
    }
}

$gridStart = date('Y-m-d', strtotime($monthStart . ' -' . (date('N', strtotime($monthStart)) - 1) . ' days'));
$gridEnd = date('Y-m-d', strtotime($monthEnd . ' +' . (7 - date('N', strtotime($monthEnd))) . ' days'));

$pageTitle = 'Availability';
$adminActive = 'availability';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="page-title-row">
    <h1>Availability</h1>
</div>
<p class="notice">Tap a date to set times. Tick “Same times on several days” to keep adding dates. Times in <?= e($tz) ?>.</p>
<label class="check"><input type="checkbox" data-keep-selecting> Same times on several days</label>

<form class="filter-bar" method="get">
    <?php if ($month !== $thisMonth): ?>
        <input type="hidden" name="month" value="<?= e($month) ?>">
    <?php endif; ?>
    <select name="service" onchange="this.form.submit()">
        <?php foreach ($services as $s): ?>
            <option value="<?= (int) $s['service_id'] ?>" <?= $serviceId === (int) $s['service_id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($serviceId): ?>
<div class="ask-calendar-layout" data-availability-cal
     data-service="<?= $serviceId ?>"
     data-month="<?= e($month) ?>"
     data-today="<?= e($today) ?>"
     data-this-month="<?= e($thisMonth) ?>"
     data-last-month="<?= e($lastMonth) ?>">
    <section class="card ask-calendar-card">
        <div class="ask-calendar-head">
            <?php if ($month > $thisMonth): ?>
                <a class="ask-month-btn" href="?service=<?= $serviceId ?>&month=<?= e($prevMonth) ?>" aria-label="Previous month">
                    <span class="ask-arrow ask-arrow-left" aria-hidden="true"></span>
                </a>
            <?php else: ?>
                <span class="ask-month-btn is-disabled" aria-hidden="true"><span class="ask-arrow ask-arrow-left"></span></span>
            <?php endif; ?>

            <h2><?= e(date('F Y', strtotime($monthStart))) ?></h2>

            <?php if ($month < $lastMonth): ?>
                <a class="ask-month-btn" href="?service=<?= $serviceId ?>&month=<?= e($nextMonth) ?>" aria-label="Next month">
                    <span class="ask-arrow ask-arrow-right" aria-hidden="true"></span>
                </a>
            <?php else: ?>
                <span class="ask-month-btn is-disabled" aria-hidden="true"><span class="ask-arrow ask-arrow-right"></span></span>
            <?php endif; ?>
        </div>

        <div class="ask-calendar" role="grid" aria-label="<?= e(date('F Y', strtotime($monthStart))) ?>" data-cal-grid>
            <?php foreach (AvailabilityClass::WEEKDAYS as $dayName): ?>
                <div class="ask-calendar-weekday" role="columnheader"><?= e(substr($dayName, 0, 3)) ?></div>
            <?php endforeach; ?>

            <?php for ($d = $gridStart; $d <= $gridEnd; $d = date('Y-m-d', strtotime($d . ' +1 day'))): ?>
                <?php
                $inMonth = $d >= $monthStart && $d <= $monthEnd;
                if (!$inMonth) {
                    echo '<div class="ask-day is-outside" aria-hidden="true"></div>';
                    continue;
                }
                $info = $calendarData[$d];
                $isPast = $d < $today;
                $count = count($info['times']);
                $isClosed = $info['custom'] && !$count;
                $isUnset = !$info['custom'];
                $classes = ['ask-day'];
                if ($isPast) {
                    $classes[] = 'is-past';
                }
                if ($d === $today) {
                    $classes[] = 'is-today';
                }
                if ($info['custom'] && $count) {
                    $classes[] = 'is-custom';
                }
                if ($isClosed) {
                    $classes[] = 'is-closed';
                }
                if ($isUnset) {
                    $classes[] = 'is-unset';
                }
                $status = $isUnset ? 'not set' : ($count ? $count . ' times' : 'closed');
                ?>
                <button
                    type="button"
                    class="<?= implode(' ', $classes) ?>"
                    data-date="<?= e($d) ?>"
                    <?= $isPast ? 'disabled' : '' ?>
                    aria-pressed="false"
                    aria-label="<?= e(date('l j F', strtotime($d)) . ', ' . $status) ?>"
                >
                    <span class="ask-day-number"><?= (int) date('j', strtotime($d)) ?></span>
                    <span class="ask-day-hours" data-day-hours>
                        <?php if ($isUnset): ?>
                            Set
                        <?php elseif ($count): ?>
                            <?= $count ?><span class="ask-day-word"><?= $count === 1 ? ' time' : ' times' ?></span>
                        <?php else: ?>
                            Closed
                        <?php endif; ?>
                    </span>
                    <?php if ($info['booked']): ?>
                        <span class="ask-day-booked" data-day-booked><?= count($info['booked']) ?><span class="ask-day-word"> booked</span></span>
                    <?php else: ?>
                        <span class="ask-day-booked" data-day-booked hidden></span>
                    <?php endif; ?>
                </button>
            <?php endfor; ?>
        </div>

        <div class="ask-calendar-key">
            <span><i class="ask-key ask-key-custom"></i>Open</span>
            <span><i class="ask-key ask-key-closed"></i>Closed</span>
            <span><i class="ask-key ask-key-unset"></i>Not set</span>
            <span><i class="ask-key ask-key-selected"></i>Selected</span>
        </div>
    </section>

    <section class="card ask-day-panel">
        <form class="form-stack" method="post" novalidate action="<?= BASE_URL ?>actions/admin_availability_action.php" data-date-form data-calendar-save>
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="save_dates" data-op-field>
            <input type="hidden" name="service_id" value="<?= $serviceId ?>">
            <input type="hidden" name="month" value="<?= e($month) ?>">
            <div data-date-inputs></div>

            <div class="ask-panel-head">
                <h2 data-panel-title>Choose a date</h2>
                <p class="hint" data-panel-text hidden></p>
            </div>

            <div data-panel-body hidden>
                <fieldset class="ask-fieldset">
                    <legend>Hours</legend>
                    <label class="ask-radio">
                        <input type="radio" name="mode" value="open" checked>
                        <span>Open at these times</span>
                    </label>
                    <label class="ask-radio">
                        <input type="radio" name="mode" value="closed">
                        <span>Closed all day</span>
                    </label>
                </fieldset>

                <div class="ask-chips ask-panel-chips" data-times>
                    <?php foreach (AvailabilityClass::TIME_OPTIONS as $time): ?>
                        <label class="ask-chip">
                            <input type="checkbox" name="times[]" value="<?= e($time) ?>">
                            <span><?= e($avail->formatClock($time)) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <p class="ask-panel-booked" data-panel-booked hidden></p>
                <p class="ask-panel-flash" data-panel-flash hidden></p>

                <div class="ask-panel-actions">
                    <button type="submit" class="btn btn-primary btn-sm" data-save-btn>Save times</button>
                    <button
                        type="submit"
                        class="btn btn-outline btn-sm"
                        data-reset-button
                        hidden
                    >Clear date</button>
                    <button type="button" class="btn btn-outline btn-sm" data-clear-selection>Clear selection</button>
                </div>
            </div>
        </form>
    </section>
</div>

<script type="application/json" id="calendar-data"><?= json_encode((object) $calendarData, JSON_HEX_TAG) ?></script>
<script type="application/json" id="calendar-preselect"><?= json_encode($preselect) ?></script>
<?php endif; ?>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
