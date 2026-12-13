<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Service cards, the details panel, and the centred enquiry form.
 *
 * Independent thought and direction:
 * - I wrote the service text, then found Details still showed nothing. The card stays short. The rest opens under Details.
 * - The enquiry form is centred. I asked for that on its own.
 * - A fixed price can be paid now. Other work is an enquiry. I set that split at the start.
 * - I removed a services label the studio does not use.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/ServiceClass.php';
require_once __DIR__ . '/../classes/AvailabilityClass.php';
require_once __DIR__ . '/../classes/SiteClass.php';
require_once __DIR__ . '/../classes/AwardClass.php';

$services = (new ServiceClass())->getActive();
$paymentCurrency = paystack_checkout_currency();
$fixed = array_values(array_filter($services, function ($s) { return $s['price_type'] === 'fixed'; }));
$custom = array_values(array_filter($services, function ($s) { return $s['price_type'] === 'enquiry'; }));
$selected = (int) ask_old('service_id', $_GET['service'] ?? 0);
$avail = new AvailabilityClass();
$avail->ensureTable();
$settings = (new SiteClass())->getSettings();
$ownerTz = $settings['owner_timezone'] ?? 'Africa/Accra';
$clientTz = $_GET['tz'] ?? (ask_old('client_tz') ?: 'Africa/Accra');
$awardResolver = new AwardClass();

$relatedHref = function ($s) use ($awardResolver) {
    if (($s['related_type'] ?? '') === 'url' && !empty($s['related_url'])) {
        return $s['related_url'];
    }
    if (!empty($s['related_url']) && empty($s['related_type'])) {
        return $s['related_url'];
    }
    return $awardResolver->resolveRelatedHref($s['related_type'] ?? '', $s['related_id'] ?? 0) ?: ($s['related_url'] ?? null);
};

$detailBody = function ($s) {
    $parts = [];
    $detail = trim((string) ($s['detail_text'] ?? ''));
    $desc = trim((string) ($s['description'] ?? ''));
    $includes = trim((string) ($s['includes'] ?? ''));
    if ($detail !== '') {
        $parts[] = $detail;
    }
    if ($desc !== '' && $desc !== $detail && strpos($detail, $desc) === false) {
        $parts[] = $desc;
    }
    if ($includes !== '' && strpos($detail, $includes) === false) {
        $parts[] = $includes;
    }
    if (!$parts && !empty($s['summary'])) {
        $parts[] = trim((string) $s['summary']);
    }
    return implode("\n\n", $parts);
};

$slotsByService = [];
$scheduleByService = [];
foreach ($services as $s) {
    $sid = (int) $s['service_id'];
    $slotsByService[$sid] = $avail->getForService($sid);
    $scheduleByService[$sid] = $avail->hasSchedule($sid);
}
$bookFirst = $avail->firstBookableDate();
$bookLast = $avail->lastBookableDate();

$pageTitle = 'Services';
$navActive = 'services';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Services', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <nav class="chip-row shop-tabs" data-section-tabs aria-label="Jump to">
        <a class="chip active" href="#packages" data-section-tab>Packages</a>
        <a class="chip" href="#custom" data-section-tab>Custom work</a>
        <a class="chip" href="#enquire" data-section-tab>Enquire / book</a>
    </nav>
</section>

<section class="wrap section-tight">
    <h2 class="h3 label-head" id="packages">Packages</h2>
    <div class="service-grid">
        <?php foreach ($fixed as $s): ?>
            <?php $href = $relatedHref($s); ?>
            <article class="panel service-card" id="service-<?= (int) $s['service_id'] ?>">
                <div class="service-copy">
                    <h3><?= e($s['name']) ?></h3>
                    <p class="muted"><?= e($s['summary']) ?></p>
                    <?php if ((int) ($s['consult_free_minutes'] ?? 0) > 0): ?>
                        <p class="hint">First <?= (int) $s['consult_free_minutes'] ?> minutes free · then <span data-money-ghs="<?= money_ghs($s['price']) ?>"><?= money($s['price']) ?></span></p>
                    <?php endif; ?>
                </div>
                <div class="service-foot">
                    <span class="price" data-money-ghs="<?= money_ghs($s['price']) ?>"><?= money($s['price']) ?></span>
                    <span class="label"><?= e($s['duration']) ?></span>
                </div>
                <p class="hint">Paystack charge: <?= e(money_fmt(ask_convert_from_ghs((float) $s['price'], $paymentCurrency), $paymentCurrency)) ?> (<?= e($paymentCurrency) ?>).</p>
                <div class="cta-pair">
                    <button type="button" class="btn btn-outline btn-sm" data-service-detail
                            data-name="<?= e($s['name']) ?>"
                            data-detail="<?= e($detailBody($s)) ?>"
                            data-link="<?= e($href ?: '') ?>"
                            data-consult="<?= (int) ($s['consult_free_minutes'] ?? 0) > 0 ? '1' : '0' ?>"
                            data-free="<?= (int) ($s['consult_free_minutes'] ?? 0) ?>"
                            data-price-ghs="<?= money_ghs($s['price']) ?>"
                            data-price="<?= e(money($s['price'])) ?>">Details</button>
                    <a class="btn btn-primary btn-sm" href="?service=<?= (int) $s['service_id'] ?>#enquire">Book</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <h2 class="h3 label-head" id="custom">Custom work</h2>
    <div class="ruled-list">
        <?php foreach ($custom as $i => $s): ?>
            <?php $href = $relatedHref($s); ?>
            <div class="ruled-row ruled-row-service" id="service-<?= (int) $s['service_id'] ?>">
                <span class="label"><?= sprintf('%03d', $i + 1) ?></span>
                <div class="ruled-copy">
                    <span class="ruled-title"><?= e($s['name']) ?></span>
                    <p class="muted"><?= e($s['summary']) ?></p>
                </div>
                <div class="ruled-actions">
                    <button type="button" class="btn btn-outline btn-sm" data-service-detail
                            data-name="<?= e($s['name']) ?>"
                            data-detail="<?= e($detailBody($s)) ?>"
                            data-link="<?= e($href ?: '') ?>">Details</button>
                    <a class="btn btn-outline btn-sm" href="?service=<?= (int) $s['service_id'] ?>#enquire">Enquire</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="band band-sand" id="enquire">
    <div class="wrap">
        <div class="enquire-center">
            <h2>Book or enquire</h2>
        <?php if (is_admin()): ?>
        <div class="panel">
            <p class="notice">Enquiries are off · <a class="text-link" href="<?= BASE_URL ?>views/admin/bookings.php">Open bookings</a></p>
        </div>
        <?php else: ?>
        <form class="panel form-stack enquire-form" action="<?= BASE_URL ?>actions/booking_action.php" method="post" data-ajax-form>
            <?= ask_csrf_field() ?>
            <input type="hidden" name="client_tz" data-client-tz value="<?= e($clientTz) ?>">
            <div class="enquire-fields">
            <label>Service
                <select name="service_id" data-service-select>
                    <option value="0">General enquiry</option>
                    <?php foreach ($services as $s): ?>
                        <?php $sid = (int) $s['service_id']; ?>
                        <option value="<?= $sid ?>" data-fixed="<?= $s['price_type'] === 'fixed' ? '1' : '0' ?>"
                                data-price-ghs="<?= $s['price_type'] === 'fixed' ? money_ghs($s['price']) : '' ?>"
                                data-price="<?= $s['price_type'] === 'fixed' ? e(money($s['price'])) : '' ?>"
                                data-has-slots="<?= !empty($slotsByService[$sid]) ? '1' : '0' ?>"
                                data-has-schedule="<?= !empty($scheduleByService[$sid]) ? '1' : '0' ?>"
                                <?= $selected === $sid ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="form-2">
                <label>Name<input name="name" required value="<?= e(ask_old('name', $_SESSION['customer_name'] ?? '')) ?>"></label>
                <label>Email<input type="email" name="email" required value="<?= e(ask_old('email', $_SESSION['customer_email'] ?? '')) ?>"></label>
            </div>
            <label>Phone<input type="tel" name="phone" required value="<?= e(ask_old('phone')) ?>"></label>
            <label data-slot-field hidden>Available time
                <select name="slot_id" data-slot-select>
                    <option value="0">Choose a slot</option>
                </select>
            </label>
            <label><span data-message-label>Tell us about the project</span><textarea name="message" rows="4"><?= e(ask_old('message')) ?></textarea></label>
            <button class="btn btn-primary btn-block" type="submit" data-booking-submit>Send enquiry</button>
            </div>

            <div class="ask-calendar-layout book-availability" data-book-cal <?= $selected > 0 ? '' : 'hidden' ?>
                 data-first="<?= e($bookFirst) ?>"
                 data-last="<?= e($bookLast) ?>"
                 data-tz="<?= e($ownerTz) ?>">
                <section class="ask-calendar-card">
                    <div class="ask-calendar-head">
                        <button type="button" class="ask-month-btn" data-book-cal-prev aria-label="Previous month">
                            <span class="ask-arrow ask-arrow-left" aria-hidden="true"></span>
                        </button>
                        <h3 data-book-cal-title></h3>
                        <button type="button" class="ask-month-btn" data-book-cal-next aria-label="Next month">
                            <span class="ask-arrow ask-arrow-right" aria-hidden="true"></span>
                        </button>
                    </div>
                    <div class="ask-calendar" data-book-cal-grid role="grid"></div>
                    <div class="ask-calendar-key">
                        <span><i class="ask-key ask-key-custom"></i>Open</span>
                        <span><i class="ask-key ask-key-closed"></i>Unavailable</span>
                        <span><i class="ask-key ask-key-selected"></i>Selected</span>
                    </div>
                    <input type="hidden" name="booking_date" data-booking-date value="<?= e(ask_old('booking_date', ask_old('preferred_date'))) ?>">
                </section>

                <section class="ask-day-panel" data-weekly-time-field>
                    <div class="ask-panel-head">
                        <h3 data-book-panel-title>Choose a date</h3>
                        <p class="hint" data-book-panel-text hidden></p>
                    </div>
                    <div data-book-panel-body hidden>
                        <span class="ask-fieldset-legend" id="book-time-label">Available times</span>
                        <div class="ask-chips ask-panel-chips" role="radiogroup" aria-labelledby="book-time-label" data-booking-slots></div>
                        <input type="hidden" name="booking_time" data-booking-time value="<?= e(ask_old('booking_time')) ?>">
                    </div>
                </section>
            </div>
        </form>
        <?php endif; ?>
        </div>
    </div>
</section>

<div class="ask-modal" data-service-modal hidden role="dialog" aria-modal="true" aria-labelledby="service-modal-title">
    <div class="ask-modal-panel service-detail-panel">
        <button type="button" class="lightbox-close" data-service-modal-close aria-label="Close">×</button>
        <h2 class="h3" id="service-modal-title" data-service-modal-title></h2>
        <p data-service-modal-consult class="hint" hidden></p>
        <div class="service-detail-prose" data-service-modal-body></div>
        <p><a class="text-link" data-service-modal-link hidden target="_blank" rel="noopener">Related work</a></p>
    </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
