<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare consultation calendar for one service at a time: special dates, open slots, claim a slot, Accra timezone.
 *
 * Independent thought and direction:
 * - Special dates, open times, and a first and last day you can book come from the CrownCare consultation calendar. I repurposed that and kept it.
 * - I wanted each day to be saved on its own. The first version wrote one set of times onto every selected date.
 * - I then found admin saves missing on the public form, and this class is what the customer calendar reads.
 */

require_once __DIR__ . '/../core/db_class.php';

class AvailabilityClass extends Database
{
    public const WEEKDAYS = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ];

    /** Start times offered on the CrownCare-style calendar chips. */
    public const TIME_OPTIONS = [
        '07:00', '08:00', '09:00', '10:00', '11:00', '12:00', '13:00',
        '14:00', '15:00', '16:00', '17:00', '18:00', '19:00',
    ];

    /** How far ahead a date can be opened and booked. The studio sets each day; customers see those days. */
    public const DAYS_AHEAD = 365;

    /** How far ahead the admin calendar can navigate to set open/closed days. */
    public const ADMIN_CALENDAR_MONTHS = 24;

    public function ensureTable()
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_service_slots (
                slot_id INT AUTO_INCREMENT PRIMARY KEY,
                service_id INT NOT NULL,
                starts_at DATETIME NOT NULL,
                ends_at DATETIME NOT NULL,
                capacity INT NOT NULL DEFAULT 1,
                booked_count INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_slots_service (service_id, starts_at)
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_service_hours (
                hour_id INT AUTO_INCREMENT PRIMARY KEY,
                service_id INT NOT NULL DEFAULT 0,
                weekday TINYINT NOT NULL,
                start_time TIME NOT NULL,
                end_time TIME NOT NULL,
                KEY idx_hours (service_id, weekday)
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_service_blocks (
                block_id INT AUTO_INCREMENT PRIMARY KEY,
                service_id INT NOT NULL DEFAULT 0,
                block_date DATE NOT NULL,
                note VARCHAR(200) DEFAULT NULL,
                UNIQUE KEY uq_block (service_id, block_date)
            ) ENGINE=InnoDB"
        );
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_service_special_dates (
                special_id INT AUTO_INCREMENT PRIMARY KEY,
                service_id INT NOT NULL,
                special_date DATE NOT NULL,
                is_closed TINYINT(1) NOT NULL DEFAULT 0,
                start_times VARCHAR(255) NOT NULL DEFAULT '',
                note VARCHAR(150) DEFAULT NULL,
                UNIQUE KEY uq_special (service_id, special_date),
                KEY idx_special_range (service_id, special_date)
            ) ENGINE=InnoDB"
        );
        $this->ensureServiceColumns();
    }

    public function ensureServiceColumns()
    {
        $cols = [
            'detail_text' => "ALTER TABLE askphotos_services ADD COLUMN detail_text TEXT DEFAULT NULL",
            'related_type' => "ALTER TABLE askphotos_services ADD COLUMN related_type VARCHAR(40) DEFAULT NULL",
            'related_id' => "ALTER TABLE askphotos_services ADD COLUMN related_id INT DEFAULT NULL",
            'related_url' => "ALTER TABLE askphotos_services ADD COLUMN related_url VARCHAR(500) DEFAULT NULL",
            'is_consultation' => "ALTER TABLE askphotos_services ADD COLUMN is_consultation TINYINT(1) NOT NULL DEFAULT 0",
            'consult_free_minutes' => "ALTER TABLE askphotos_services ADD COLUMN consult_free_minutes INT NOT NULL DEFAULT 20",
        ];
        foreach ($cols as $name => $sql) {
            $exists = $this->fetchOne(
                "SELECT COUNT(*) AS n FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'askphotos_services' AND COLUMN_NAME = ?",
                's',
                [$name]
            );
            if ($exists && (int) $exists['n'] === 0) {
                $this->conn->query($sql);
            }
        }
        $detailCol = $this->fetchOne(
            "SELECT DATA_TYPE, CHARACTER_MAXIMUM_LENGTH AS max_len FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'askphotos_services' AND COLUMN_NAME = 'detail_text'"
        );
        if ($detailCol && strtolower((string) $detailCol['DATA_TYPE']) === 'varchar') {
            $this->conn->query('ALTER TABLE askphotos_services MODIFY COLUMN detail_text TEXT DEFAULT NULL');
        }
        $bcols = [
            'slot_id' => "ALTER TABLE askphotos_bookings ADD COLUMN slot_id INT DEFAULT NULL",
            'slot_starts_at' => "ALTER TABLE askphotos_bookings ADD COLUMN slot_starts_at DATETIME DEFAULT NULL",
        ];
        foreach ($bcols as $name => $sql) {
            $exists = $this->fetchOne(
                "SELECT COUNT(*) AS n FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'askphotos_bookings' AND COLUMN_NAME = ?",
                's',
                [$name]
            );
            if ($exists && (int) $exists['n'] === 0) {
                $this->conn->query($sql);
            }
        }
    }

    public function getForService($serviceId, $futureOnly = true)
    {
        $this->ensureTable();
        $sql = 'SELECT * FROM askphotos_service_slots WHERE service_id = ? AND is_active = 1';
        $types = 'i';
        $params = [(int) $serviceId];
        if ($futureOnly) {
            $sql .= ' AND starts_at >= ?';
            $types .= 's';
            $params[] = gmdate('Y-m-d H:i:s');
        }
        return $this->fetchAll($sql . ' AND booked_count < capacity ORDER BY starts_at ASC', $types, $params);
    }

    public function getAllForAdmin($serviceId = 0)
    {
        $this->ensureTable();
        if ($serviceId > 0) {
            return $this->fetchAll(
                'SELECT * FROM askphotos_service_slots WHERE service_id = ? ORDER BY starts_at DESC',
                'i',
                [(int) $serviceId]
            );
        }
        return $this->fetchAll('SELECT * FROM askphotos_service_slots ORDER BY starts_at DESC LIMIT 200');
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->fetchOne('SELECT * FROM askphotos_service_slots WHERE slot_id = ?', 'i', [(int) $id]);
    }

    /** $startsLocal / $endsLocal are in owner timezone; stored as UTC. */
    public function add($serviceId, $startsLocal, $endsLocal, $capacity = 1, $ownerTz = 'Africa/Accra')
    {
        $this->ensureTable();
        $start = $this->localToUtc($startsLocal, $ownerTz);
        $end = $this->localToUtc($endsLocal, $ownerTz);
        if (!$start || !$end || $end <= $start) {
            return [0, 'Pick a valid start and end time.'];
        }
        $this->execute(
            'INSERT INTO askphotos_service_slots (service_id, starts_at, ends_at, capacity) VALUES (?, ?, ?, ?)',
            'issi',
            [(int) $serviceId, $start, $end, max(1, (int) $capacity)]
        );
        return [$this->lastId(), ''];
    }

    public function delete($id)
    {
        $this->ensureTable();
        return $this->execute('DELETE FROM askphotos_service_slots WHERE slot_id = ?', 'i', [(int) $id]);
    }

    public function claim($slotId)
    {
        $this->ensureTable();
        $slot = $this->fetchOne(
            'SELECT * FROM askphotos_service_slots WHERE slot_id = ? AND is_active = 1 FOR UPDATE',
            'i',
            [(int) $slotId]
        );
        if (!$slot || (int) $slot['booked_count'] >= (int) $slot['capacity']) {
            return false;
        }
        $this->execute(
            'UPDATE askphotos_service_slots SET booked_count = booked_count + 1 WHERE slot_id = ?',
            'i',
            [(int) $slotId]
        );
        return $slot;
    }

    public function localToUtc($local, $tz)
    {
        try {
            $dt = new DateTimeImmutable(trim($local), new DateTimeZone($tz));
            return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            return null;
        }
    }

    public function utcToLocal($utc, $tz, $format = 'D j M Y, g:ia')
    {
        try {
            $dt = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
            return $dt->setTimezone(new DateTimeZone($tz))->format($format);
        } catch (Throwable $e) {
            return $utc;
        }
    }

    public function zoneLabel($tz)
    {
        try {
            $dt = new DateTimeImmutable('now', new DateTimeZone($tz));
            return $dt->format('T');
        } catch (Throwable $e) {
            return 'UTC';
        }
    }

    /* ---------- Schedule: specific weekdays + start times ---------- */

    public function getScheduleRows($serviceId)
    {
        $this->ensureTable();
        return $this->fetchAll(
            "SELECT hour_id, weekday, TIME_FORMAT(start_time, '%H:%i') AS start_time
             FROM askphotos_service_hours WHERE service_id = ?
             ORDER BY weekday, start_time",
            'i',
            [(int) $serviceId]
        );
    }

    public function addScheduleTime($serviceId, $weekday, $startTime)
    {
        $this->ensureTable();
        $serviceId = (int) $serviceId;
        $weekday = (int) $weekday;
        if ($serviceId < 1 || !isset(self::WEEKDAYS[$weekday])) {
            return [0, 'Pick a day.'];
        }
        $startTime = $this->normalizeClock($startTime);
        if ($startTime === '') {
            return [0, 'Pick a time.'];
        }
        $exists = $this->fetchOne(
            'SELECT hour_id FROM askphotos_service_hours WHERE service_id = ? AND weekday = ? AND start_time = ?',
            'iis',
            [$serviceId, $weekday, $startTime . ':00']
        );
        if ($exists) {
            return [0, 'That time is already on the schedule.'];
        }
        /* end_time kept for schema compatibility; booking duration comes from the service. */
        $end = DateTimeImmutable::createFromFormat('H:i', $startTime);
        $endStr = $end ? $end->modify('+1 hour')->format('H:i:s') : ($startTime . ':00');
        $this->execute(
            'INSERT INTO askphotos_service_hours (service_id, weekday, start_time, end_time) VALUES (?, ?, ?, ?)',
            'iiss',
            [$serviceId, $weekday, $startTime . ':00', $endStr]
        );
        return [$this->lastId(), ''];
    }

    /** Accept HH:MM or HH:MM:SS from browsers; return HH:MM or ''. */
    public function normalizeClock($time)
    {
        $time = trim((string) $time);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $time, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                return sprintf('%02d:%02d', $h, $min);
            }
        }
        return '';
    }

    /** ISO weekdays (1=Mon…7=Sun) that have at least one open time. */
    public function openWeekdays($serviceId)
    {
        $this->ensureTable();
        $rows = $this->fetchAll(
            'SELECT DISTINCT weekday FROM askphotos_service_hours WHERE service_id = ? ORDER BY weekday',
            'i',
            [(int) $serviceId]
        );
        return array_map(function ($r) {
            return (int) $r['weekday'];
        }, $rows);
    }

    public function formatClock($hhmm, $twelveHour = true)
    {
        $hhmm = $this->normalizeClock($hhmm);
        if ($hhmm === '') {
            return '';
        }
        if (!$twelveHour) {
            return $hhmm;
        }
        $dt = DateTimeImmutable::createFromFormat('H:i', $hhmm);
        return $dt ? $dt->format('g:ia') : $hhmm;
    }

    public function removeScheduleTime($hourId)
    {
        $this->ensureTable();
        return $this->execute('DELETE FROM askphotos_service_hours WHERE hour_id = ?', 'i', [(int) $hourId]);
    }

    public function hasWeeklyHours($serviceId)
    {
        $this->ensureTable();
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS n FROM askphotos_service_hours WHERE service_id = ?',
            'i',
            [(int) $serviceId]
        );
        return $row && (int) $row['n'] > 0;
    }

    /** Special dates in range: ['Y-m-d' => ['closed'=>bool,'times'=>[],'note'=>'']]. */
    public function specialDates($serviceId, $from, $to)
    {
        $this->ensureTable();
        $rows = $this->fetchAll(
            'SELECT special_date, is_closed, start_times, note
             FROM askphotos_service_special_dates
             WHERE service_id = ? AND special_date BETWEEN ? AND ?
             ORDER BY special_date',
            'iss',
            [(int) $serviceId, $from, $to]
        );
        $dates = [];
        foreach ($rows as $row) {
            $dates[$row['special_date']] = [
                'closed' => (int) $row['is_closed'] === 1,
                'times' => $row['start_times'] === '' ? [] : explode(',', $row['start_times']),
                'note' => (string) ($row['note'] ?? ''),
            ];
        }
        return $dates;
    }

    public function saveSpecialDate($serviceId, $date, $closed, array $times, $note = '')
    {
        $this->ensureTable();
        $closed = $closed ? 1 : 0;
        $list = $closed ? '' : implode(',', array_values(array_intersect(self::TIME_OPTIONS, $times)));
        $note = mb_substr(trim(strip_tags((string) $note)), 0, 150);
        return $this->execute(
            'INSERT INTO askphotos_service_special_dates (service_id, special_date, is_closed, start_times, note)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE is_closed = VALUES(is_closed), start_times = VALUES(start_times), note = VALUES(note)',
            'isiss',
            [(int) $serviceId, $date, $closed, $list, $note]
        );
    }

    public function deleteSpecialDate($serviceId, $date)
    {
        $this->ensureTable();
        return $this->execute(
            'DELETE FROM askphotos_service_special_dates WHERE service_id = ? AND special_date = ?',
            'is',
            [(int) $serviceId, $date]
        );
    }

    /** Weekly defaults keyed by weekday. */
    public function weeklyHoursMap($serviceId)
    {
        $this->ensureTable();
        $hours = array_fill_keys(array_keys(self::WEEKDAYS), []);
        $rows = $this->fetchAll(
            "SELECT weekday, TIME_FORMAT(start_time, '%H:%i') AS start_time
             FROM askphotos_service_hours WHERE service_id = ? ORDER BY weekday, start_time",
            'i',
            [(int) $serviceId]
        );
        foreach ($rows as $row) {
            $hours[(int) $row['weekday']][] = $row['start_time'];
        }
        return $hours;
    }

    /**
     * Times for a date from the calendar only (no weekly defaults).
     * Returns ['times'=>[], 'custom'=>bool, 'note'=>''].
     */
    public function hoursOnDate($serviceId, $date)
    {
        $special = $this->specialDates($serviceId, $date, $date)[$date] ?? null;
        if ($special) {
            return [
                'times' => $special['closed'] ? [] : $special['times'],
                'custom' => true,
                'note' => $special['note'],
            ];
        }
        return ['times' => [], 'custom' => false, 'note' => ''];
    }

    /** Booked HH:MM starts between two local dates (owner TZ), keyed by date. */
    public function bookedLocalSlots($serviceId, $from, $to, $ownerTz = 'Africa/Accra')
    {
        $this->ensureTable();
        $fromUtc = $this->localToUtc($from . ' 00:00', $ownerTz);
        $toUtc = $this->localToUtc($to . ' 23:59:59', $ownerTz);
        if (!$fromUtc || !$toUtc) {
            return [];
        }
        $rows = $this->fetchAll(
            'SELECT starts_at FROM askphotos_service_slots
             WHERE service_id = ? AND is_active = 1 AND booked_count >= capacity
               AND starts_at >= ? AND starts_at <= ?',
            'iss',
            [(int) $serviceId, $fromUtc, $toUtc]
        );
        $out = [];
        foreach ($rows as $row) {
            try {
                $local = (new DateTimeImmutable($row['starts_at'], new DateTimeZone('UTC')))
                    ->setTimezone(new DateTimeZone($ownerTz));
                $day = $local->format('Y-m-d');
                $out[$day][] = $local->format('H:i');
            } catch (Throwable $e) {
                continue;
            }
        }
        return $out;
    }

    /** Same day the admin calendar can open. Times already past are dropped in openStartsForDate(). */
    public function firstBookableDate()
    {
        return date('Y-m-d');
    }

    public function lastBookableDate()
    {
        return date('Y-m-d', strtotime('+' . self::DAYS_AHEAD . ' days'));
    }

    /** Last month (Y-m) the admin availability screen may open. */
    public function lastAdminPlanMonth()
    {
        return date('Y-m', strtotime('first day of this month +' . self::ADMIN_CALENDAR_MONTHS . ' months'));
    }

    /** Open start times for a calendar date (owner TZ), excluding past/taken. */
    public function openStartsForDate($serviceId, $date, $ownerTz = 'Africa/Accra', $durationMinutes = 60)
    {
        $this->ensureTable();
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [];
        }
        if ($date < $this->firstBookableDate() || $date > $this->lastBookableDate()) {
            return [];
        }
        $offered = $this->hoursOnDate($serviceId, $date)['times'];
        if (!$offered) {
            return [];
        }

        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $taken = $this->bookedLocalSlots($serviceId, $date, $date, $ownerTz)[$date] ?? [];

        $starts = [];
        foreach ($offered as $startTime) {
            $startTime = $this->normalizeClock($startTime);
            if ($startTime === '') {
                continue;
            }
            $local = DateTimeImmutable::createFromFormat(
                'Y-m-d H:i',
                $date . ' ' . $startTime,
                new DateTimeZone($ownerTz)
            );
            if (!$local) {
                continue;
            }
            if ($local->setTimezone(new DateTimeZone('UTC')) > $nowUtc && !in_array($startTime, $taken, true)) {
                $starts[] = $startTime;
            }
        }
        return $starts;
    }

    public function hasSchedule($serviceId)
    {
        $this->ensureTable();
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS n FROM askphotos_service_special_dates
             WHERE service_id = ? AND is_closed = 0 AND start_times <> \'\'
               AND special_date >= ?',
            'is',
            [(int) $serviceId, $this->firstBookableDate()]
        );
        return $row && (int) $row['n'] > 0;
    }

    /** Create (or reuse) a bookable slot for a weekly-hours pick. */
    public function ensureSlotForLocal($serviceId, $date, $startLocal, $durationMinutes, $ownerTz)
    {
        $start = $this->localToUtc($date . ' ' . $startLocal, $ownerTz);
        if (!$start) {
            return [0, 'Invalid time.'];
        }
        try {
            $endDt = new DateTimeImmutable($start, new DateTimeZone('UTC'));
            $end = $endDt->modify('+' . max(15, (int) $durationMinutes) . ' minutes')->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            return [0, 'Invalid time.'];
        }
        $existing = $this->fetchOne(
            'SELECT * FROM askphotos_service_slots WHERE service_id = ? AND starts_at = ? AND is_active = 1',
            'is',
            [(int) $serviceId, $start]
        );
        if ($existing) {
            if ((int) $existing['booked_count'] >= (int) $existing['capacity']) {
                return [0, 'That time was just taken.'];
            }
            return [(int) $existing['slot_id'], ''];
        }
        $this->execute(
            'INSERT INTO askphotos_service_slots (service_id, starts_at, ends_at, capacity) VALUES (?, ?, ?, 1)',
            'iss',
            [(int) $serviceId, $start, $end]
        );
        return [$this->lastId(), ''];
    }
}
