<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Editable services plus the booking row: private token, Paystack reference, quote amount, and status. The booking shape follows CrownCare consultations.
 *
 * Independent thought and direction:
 * - CrownCare consultations were a fixed service list. I made services content the studio can edit, with a fixed price or an enquiry.
 * - A fixed booking pays immediately. A quoted job gets an amount and a Paystack link, which I decided after I was unsure which of the two the studio uses.
 * - An admin cannot book. I set that with the same rule as the cart.
 */

require_once __DIR__ . '/../core/db_class.php';
require_once __DIR__ . '/AvailabilityClass.php';

class ServiceClass extends Database
{
    public function getActive()
    {
        (new AvailabilityClass())->ensureServiceColumns();
        return $this->fetchAll('SELECT * FROM askphotos_services WHERE is_active = 1 ORDER BY sort_order, name');
    }

    public function getAll()
    {
        (new AvailabilityClass())->ensureServiceColumns();
        return $this->fetchAll('SELECT * FROM askphotos_services ORDER BY sort_order, name');
    }

    public function getById($id)
    {
        (new AvailabilityClass())->ensureServiceColumns();
        return $this->fetchOne('SELECT * FROM askphotos_services WHERE service_id = ?', 'i', [(int) $id]);
    }

    public function getBySlug($slug)
    {
        (new AvailabilityClass())->ensureServiceColumns();
        return $this->fetchOne('SELECT * FROM askphotos_services WHERE slug = ? AND is_active = 1', 's', [$slug]);
    }

    public function delete($id)
    {
        return $this->execute('DELETE FROM askphotos_services WHERE service_id = ?', 'i', [(int) $id]);
    }

    public function save($id, array $d)
    {
        (new AvailabilityClass())->ensureServiceColumns();
        $price = $d['price_type'] === 'fixed' ? (float) $d['price'] : null;
        $fields = [
            $d['name'], $d['summary'], $d['description'], $d['detail_text'] ?: null,
            $d['price_type'], $price, $d['duration'], $d['includes'],
            $d['related_type'] ?: null, $d['related_id'] ?: null, $d['related_url'] ?: null,
            (int) !empty($d['is_consultation']), (int) ($d['consult_free_minutes'] ?? 20),
            (int) $d['is_active'], (int) $d['sort_order'],
        ];
        if ($id > 0) {
            $fields[] = (int) $id;
            return $this->execute(
                'UPDATE askphotos_services SET name = ?, summary = ?, description = ?, detail_text = ?, price_type = ?, price = ?,
                    duration = ?, includes = ?, related_type = ?, related_id = ?, related_url = ?, is_consultation = ?,
                    consult_free_minutes = ?, is_active = ?, sort_order = ? WHERE service_id = ?',
                'sssssdsssisiisii',
                $fields
            );
        }
        $this->execute(
            'INSERT INTO askphotos_services (name, slug, summary, description, detail_text, price_type, price, duration, includes,
                related_type, related_id, related_url, is_consultation, consult_free_minutes, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'ssssssdsssisiisi',
            [
                $d['name'], slugify($d['name']) . '-' . substr(bin2hex(random_bytes(2)), 0, 4), $d['summary'], $d['description'],
                $d['detail_text'] ?: null, $d['price_type'], $price, $d['duration'], $d['includes'],
                $d['related_type'] ?: null, $d['related_id'] ?: null, $d['related_url'] ?: null,
                (int) !empty($d['is_consultation']), (int) ($d['consult_free_minutes'] ?? 20),
                (int) $d['is_active'], (int) $d['sort_order'],
            ]
        );
        return $this->lastId();
    }

    public function createBooking(array $b)
    {
        (new AvailabilityClass())->ensureServiceColumns();
        $this->execute(
            'INSERT INTO askphotos_bookings (service_id, service_name, customer_id, name, email, phone, message, preferred_date,
                slot_id, slot_starts_at, status, amount, access_token)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'isisssssissds',
            [
                $b['service_id'], $b['service_name'], $b['customer_id'] ?: null, $b['name'], $b['email'], $b['phone'],
                $b['message'], $b['preferred_date'] ?: null,
                !empty($b['slot_id']) ? (int) $b['slot_id'] : null,
                $b['slot_starts_at'] ?: null,
                $b['status'], $b['amount'], $b['access_token'],
            ]
        );
        return $this->lastId();
    }

    public function getBooking($id)
    {
        return $this->fetchOne('SELECT * FROM askphotos_bookings WHERE booking_id = ?', 'i', [(int) $id]);
    }

    public function getBookingByToken($id, $token)
    {
        $b = $this->getBooking($id);
        return ($b && hash_equals($b['access_token'], (string) $token)) ? $b : false;
    }

    public function lockBookingByReference($reference)
    {
        return $this->fetchOne('SELECT * FROM askphotos_bookings WHERE payment_reference = ? FOR UPDATE', 's', [$reference]);
    }

    public function listBookings($status = '')
    {
        if ($status !== '') {
            return $this->fetchAll('SELECT * FROM askphotos_bookings WHERE status = ? ORDER BY created_at DESC', 's', [$status]);
        }
        return $this->fetchAll('SELECT * FROM askphotos_bookings ORDER BY created_at DESC LIMIT 200');
    }

    public function getForCustomer($customerId)
    {
        return $this->fetchAll(
            'SELECT * FROM askphotos_bookings WHERE customer_id = ? ORDER BY created_at DESC',
            'i',
            [(int) $customerId]
        );
    }

    /** Customer or token holder can view; admin uses admin screens. */
    public function getForViewer($bookingId, $token, $customerId)
    {
        $b = $this->getBooking($bookingId);
        if (!$b) {
            return false;
        }
        if ($token !== '' && hash_equals($b['access_token'], (string) $token)) {
            return $b;
        }
        if ($customerId > 0 && (int) $b['customer_id'] === (int) $customerId) {
            return $b;
        }
        return false;
    }

    public function countByStatus()
    {
        $rows = $this->fetchAll('SELECT status, COUNT(*) AS n FROM askphotos_bookings GROUP BY status');
        return array_column($rows, 'n', 'status');
    }

    public function setStatus($id, $status)
    {
        $extra = $status === 'paid' ? ', paid_at = UTC_TIMESTAMP()' : '';
        return $this->execute("UPDATE askphotos_bookings SET status = ? $extra WHERE booking_id = ?", 'si', [$status, (int) $id]);
    }

    public function setCurrency($id, $currency)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        return $this->execute(
            'UPDATE askphotos_bookings SET currency = ? WHERE booking_id = ?',
            'si',
            [strtoupper((string) $currency), (int) $id]
        );
    }

    public function setQuote($id, $amount, $note)
    {
        return $this->execute(
            "UPDATE askphotos_bookings SET amount = ?, amount_note = ?, status = 'awaiting_payment', payment_link_sent_at = UTC_TIMESTAMP()
             WHERE booking_id = ?",
            'dsi', [(float) $amount, $note, (int) $id]
        );
    }

    public function setReference($id, $reference)
    {
        return $this->execute('UPDATE askphotos_bookings SET payment_reference = ? WHERE booking_id = ?', 'si', [$reference, (int) $id]);
    }

    public function setNotes($id, $notes)
    {
        return $this->execute('UPDATE askphotos_bookings SET admin_notes = ? WHERE booking_id = ?', 'si', [$notes, (int) $id]);
    }

    public function addBookingReply($bookingId, $subject, $body, $delivered)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        return $this->execute(
            'INSERT INTO askphotos_booking_replies (booking_id, subject, body, delivered) VALUES (?, ?, ?, ?)',
            'issi',
            [(int) $bookingId, $subject, $body, $delivered ? 1 : 0]
        );
    }

    public function listBookingReplies($bookingId)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        return $this->fetchAll(
            'SELECT * FROM askphotos_booking_replies WHERE booking_id = ? ORDER BY sent_at DESC, reply_id DESC',
            'i',
            [(int) $bookingId]
        );
    }

    public function paidRevenue()
    {
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(amount), 0) AS t FROM askphotos_bookings
             WHERE paid_at IS NOT NULL AND status NOT IN ('cancelled', 'declined')"
        );
        return (float) $row['t'];
    }
}
