<?php

require_once __DIR__ . '/../core/db_class.php';

class CustomerClass extends Database
{
    public function getByEmail($email)
    {
        return $this->fetchOne(
            'SELECT * FROM askphotos_customers WHERE customer_email = ?',
            's', [strtolower(trim($email))]
        );
    }

    public function getByGoogleId($googleId)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $googleId = trim((string) $googleId);
        if ($googleId === '') {
            return false;
        }
        return $this->fetchOne(
            'SELECT * FROM askphotos_customers WHERE google_id = ?',
            's',
            [$googleId]
        );
    }

    public function getById($id)
    {
        return $this->fetchOne('SELECT * FROM askphotos_customers WHERE customer_id = ?', 'i', [(int) $id]);
    }

    public function create($name, $email, $password, $phone = null, $location = null, $country = null, $marketingOptIn = false, $googleId = null)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $this->execute(
            'INSERT INTO askphotos_customers
             (customer_name, customer_email, customer_pass, customer_phone, customer_location, customer_country, user_role, marketing_opt_in, google_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'ssssssiis',
            [
                trim($name),
                strtolower(trim($email)),
                password_hash($password, PASSWORD_DEFAULT),
                $phone,
                $location,
                $country,
                ROLE_CUSTOMER,
                $marketingOptIn ? 1 : 0,
                $googleId !== null && $googleId !== '' ? (string) $googleId : null,
            ]
        );
        return $this->lastId();
    }

    /** Links a Google account id to an existing customer row. */
    public function linkGoogleId($id, $googleId)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        return $this->execute(
            'UPDATE askphotos_customers SET google_id = ? WHERE customer_id = ? AND (google_id IS NULL OR google_id = ?)',
            'sis',
            [(string) $googleId, (int) $id, (string) $googleId]
        );
    }

    public function setMarketingOptIn($id, $optIn)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        return $this->execute(
            'UPDATE askphotos_customers SET marketing_opt_in = ? WHERE customer_id = ? AND user_role = ?',
            'iii',
            [$optIn ? 1 : 0, (int) $id, ROLE_CUSTOMER]
        );
    }

    public function updateProfile($id, $name, $phone, $country)
    {
        return $this->execute(
            'UPDATE askphotos_customers
             SET customer_name = ?, customer_phone = ?, customer_country = ?
             WHERE customer_id = ? AND user_role = ?',
            'sssii',
            [trim($name), trim($phone), trim($country), (int) $id, ROLE_CUSTOMER]
        );
    }

    public function emailTakenByOther($email, $exceptId)
    {
        $row = $this->fetchOne(
            'SELECT customer_id FROM askphotos_customers WHERE customer_email = ? AND customer_id <> ?',
            'si',
            [strtolower(trim($email)), (int) $exceptId]
        );
        return (bool) $row;
    }

    public function updateEmail($id, $email)
    {
        return $this->execute(
            'UPDATE askphotos_customers SET customer_email = ? WHERE customer_id = ? AND user_role = ?',
            'sii',
            [strtolower(trim($email)), (int) $id, ROLE_CUSTOMER]
        );
    }

    public function deleteAccount($id)
    {
        return $this->execute(
            'DELETE FROM askphotos_customers WHERE customer_id = ? AND user_role = ?',
            'ii',
            [(int) $id, ROLE_CUSTOMER]
        );
    }

    public function verifyPassword($id, $password)
    {
        $row = $this->getById($id);
        return $row && password_verify((string) $password, $row['customer_pass']);
    }

    /** Creates a one-time reset token. Returns raw token for the email link. */
    public function createPasswordReset($customerId, $ttlMinutes = 60)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $customerId = (int) $customerId;
        $raw = bin2hex(random_bytes(32));
        $hash = hash('sha256', $raw);
        $this->execute(
            'UPDATE askphotos_password_resets SET used_at = NOW()
             WHERE customer_id = ? AND used_at IS NULL',
            'i',
            [$customerId]
        );
        $this->execute(
            'INSERT INTO askphotos_password_resets (customer_id, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))',
            'isi',
            [$customerId, $hash, max(15, (int) $ttlMinutes)]
        );
        return $raw;
    }

    /** Valid unused reset row for token, or false. */
    public function findValidPasswordReset($rawToken)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $rawToken = trim((string) $rawToken);
        if ($rawToken === '' || strlen($rawToken) < 32) {
            return false;
        }
        $hash = hash('sha256', $rawToken);
        return $this->fetchOne(
            'SELECT r.*, c.customer_email, c.customer_name, c.user_role
             FROM askphotos_password_resets r
             INNER JOIN askphotos_customers c ON c.customer_id = r.customer_id
             WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW()',
            's',
            [$hash]
        );
    }

    public function consumePasswordReset($resetId, $customerId, $newPassword)
    {
        $this->begin();
        try {
            $ok = $this->execute(
                'UPDATE askphotos_password_resets SET used_at = NOW()
                 WHERE reset_id = ? AND customer_id = ? AND used_at IS NULL AND expires_at > NOW()',
                'ii',
                [(int) $resetId, (int) $customerId]
            );
            if (!$ok) {
                $this->rollback();
                return false;
            }
            $this->updatePasswordHash($customerId, password_hash($newPassword, PASSWORD_DEFAULT));
            $this->execute(
                'UPDATE askphotos_password_resets SET used_at = NOW()
                 WHERE customer_id = ? AND used_at IS NULL',
                'i',
                [(int) $customerId]
            );
            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            return false;
        }
    }

    public function updatePasswordHash($id, $hash)
    {
        return $this->execute('UPDATE askphotos_customers SET customer_pass = ? WHERE customer_id = ?', 'si', [$hash, (int) $id]);
    }

    public function recentFailedAttempts($email, $minutes = 15)
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS n FROM askphotos_login_attempts
             WHERE email = ? AND attempted_at > (NOW() - INTERVAL ? MINUTE)',
            'si', [strtolower(trim($email)), (int) $minutes]
        );
        return (int) ($row['n'] ?? 0);
    }

    public function recordFailedAttempt($email, $ip)
    {
        $this->execute('INSERT INTO askphotos_login_attempts (email, ip) VALUES (?, ?)', 'ss', [strtolower(trim($email)), $ip]);
    }

    public function clearFailedAttempts($email)
    {
        $this->execute('DELETE FROM askphotos_login_attempts WHERE email = ?', 's', [strtolower(trim($email))]);
    }

    public function countCustomers()
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS n FROM askphotos_customers WHERE user_role = ?', 'i', [ROLE_CUSTOMER]);
        return (int) $row['n'];
    }

    public function listCustomers()
    {
        return $this->fetchAll(
            'SELECT c.*, (SELECT COUNT(*) FROM askphotos_orders o WHERE o.customer_id = c.customer_id) AS order_count
             FROM askphotos_customers c WHERE user_role = ? ORDER BY created_at DESC',
            'i', [ROLE_CUSTOMER]
        );
    }
}
