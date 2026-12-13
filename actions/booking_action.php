<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Validates the enquiry or the fixed booking, checks the chosen time against the open slots, and claims the slot before Paystack.
 *
 * Independent thought and direction:
 * - I split services in two: a fixed price goes to payment, anything else is an enquiry and needs a short note about the job.
 * - The customer picks one date and one time. I rejected the first version, which applied one set of times to every selected day.
 * - I tested this after admin availability was not showing on the public booking form, and again when the calendar had become too small.
 */
/* Services form: enquiry or pay now for a fixed package, optionally with a slot. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BookingController.php';
require_once __DIR__ . '/../classes/AvailabilityClass.php';

$services = new ServiceClass();
$serviceId = (int) ($_POST['service_id'] ?? 0);
$service = $serviceId > 0 ? $services->getById($serviceId) : false;
if ($serviceId > 0 && (!$service || !$service['is_active'])) {
    ask_form_error('That service is no longer available.');
}

$d = [
    'name' => trim($_POST['name'] ?? ''),
    'email' => trim($_POST['email'] ?? ''),
    'phone' => trim($_POST['phone'] ?? ''),
    'message' => trim($_POST['message'] ?? ''),
    'preferred_date' => trim($_POST['preferred_date'] ?? ''),
    'slot_id' => (int) ($_POST['slot_id'] ?? 0),
    'slot_starts_at' => null,
];

$errors = [];
if (mb_strlen($d['name']) < 2) {
    $errors['name'] = 'Please enter your name.';
}
if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}
if (mb_strlen($d['phone']) < 7) {
    $errors['phone'] = 'Please enter a phone number.';
}

require_once __DIR__ . '/../classes/SiteClass.php';
$ownerTz = (new SiteClass())->getSettings()['owner_timezone'] ?? 'Africa/Accra';
$avail = new AvailabilityClass();
$avail->ensureTable();

$bookingDate = trim($_POST['booking_date'] ?? '');
$bookingTime = trim($_POST['booking_time'] ?? '');
$isFixed = $service && $service['price_type'] === 'fixed';

/* Selected services use the calendar (date + time chips), not preferred-date / slot lists. */
if ($serviceId > 0) {
    $needsSlot = $isFixed || $avail->hasSchedule($serviceId) || ($bookingDate !== '' || $bookingTime !== '');
    if ($needsSlot && ($bookingDate === '' || $bookingTime === '')) {
        $errors['booking_time'] = 'Please choose a date and an available time on the calendar.';
    } elseif ($bookingDate !== '' && $bookingTime !== '') {
        $duration = 60;
        if ($service && !empty($service['duration']) && preg_match('/(\d+)/', $service['duration'], $m)) {
            $duration = max(30, (int) $m[1] * (stripos($service['duration'], 'hour') !== false ? 60 : 1));
        }
        $open = $avail->openStartsForDate($serviceId, $bookingDate, $ownerTz, $duration);
        if (!in_array($bookingTime, $open, true)) {
            $errors['booking_time'] = 'That time is no longer available.';
        } else {
            [$slotId, $slotErr] = $avail->ensureSlotForLocal($serviceId, $bookingDate, $bookingTime, $duration, $ownerTz);
            if (!$slotId) {
                $errors['booking_time'] = $slotErr ?: 'That time is no longer available.';
            } else {
                $d['slot_id'] = $slotId;
                $slot = $avail->getById($slotId);
                $d['slot_starts_at'] = $slot['starts_at'] ?? null;
                $d['preferred_date'] = $bookingDate;
            }
        }
    }
} elseif ($d['preferred_date'] !== '' && (!strtotime($d['preferred_date']) || $d['preferred_date'] < date('Y-m-d'))) {
    $errors['preferred_date'] = 'Please choose a date from today onwards.';
}
if (!$isFixed && mb_strlen($d['message']) < 10) {
    $errors['message'] = 'Tell us a little about the project. At least 10 characters.';
}
if ($errors) {
    ask_form_error('', $errors);
}

$bookings = new BookingController();

if ($isFixed) {
    if (is_admin()) {
        ask_form_error('Admin accounts cannot book services.');
    }
    if ($d['slot_id'] > 0) {
        $services->begin();
        try {
            $claimed = $avail->claim($d['slot_id']);
            if (!$claimed) {
                $services->rollback();
                ask_form_error('That time was just taken. Pick another slot.');
            }
            [$url, $error] = $bookings->bookFixed($service, $d, get_customer_id());
            if ($url === '') {
                $services->rollback();
                ask_form_error($error);
            }
            $services->commit();
            ask_log_activity('Booking made', 'Bookings', $service['name']);
            ask_form_success($url);
        } catch (Throwable $e) {
            $services->rollback();
            throw $e;
        }
    }
    [$url, $error] = $bookings->bookFixed($service, $d, get_customer_id());
    if ($url === '') {
        ask_form_error($error);
    }
    ask_log_activity('Booking made', 'Bookings', $service['name']);
    ask_form_success($url);
}

$id = $bookings->createEnquiry($service, $d, get_customer_id());
if ($d['slot_id'] > 0) {
    $avail->claim($d['slot_id']);
}
ask_log_activity('Enquiry sent', 'Bookings', $service ? $service['name'] : 'General');
ask_form_success(
    BASE_URL . 'views/services.php?sent=' . $id,
    'Thank you. Your enquiry (' . booking_number($id) . ') has been sent. ' . ASK_OWNER_NAME . ' will reply by email.'
);
