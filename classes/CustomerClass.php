<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare customer class for this shop: activation tokens, a Google id, country, and the marketing flag.
 *
 * Independent thought and direction:
 * - Register, look up by email, track failed sign-ins, reset a password with a token, update details, and close an account. Those are the CrownCare customer methods. I repurposed them and kept them.
 * - Activation before login is the order from the lecturer's brief. I tested it when the email did not arrive.
 * - Country is stored because I wanted prices to follow the country chosen at sign-up.
 */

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

    /**
     * Creates a customer. Password sign-ups stay inactive until the email link is used.
     * Pass $activateNow = true for Google (email already verified) or seeded admins.
     */
    public function create($name, $email, $password, $phone = null, $country = null, $marketingOptIn = false, $googleId = null, $activateNow = false)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $this->execute(
            'INSERT INTO askphotos_customers
             (customer_name, customer_email, customer_pass, customer_phone, customer_country, user_role, marketing_opt_in, google_id, activated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ' . ($activateNow ? 'NOW()' : 'NULL') . ')',
            'sssssiis',
            [
                trim($name),
                strtolower(trim($email)),
                password_hash($password, PASSWORD_DEFAULT),
                $phone,
                $country,
                ROLE_CUSTOMER,
                $marketingOptIn ? 1 : 0,
                $googleId !== null && $googleId !== '' ? (string) $googleId : null,
            ]
        );
        return $this->lastId();
    }

    public function isActivated(array $customer)
    {
        return !empty($customer['activated_at']);
    }

    public function markActivated($id)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        return $this->execute(
            'UPDATE askphotos_customers SET activated_at = NOW()
             WHERE customer_id = ? AND activated_at IS NULL',
            'i',
            [(int) $id]
        );
    }

    /** Creates a one-time activation token. Returns the raw token for the email link. */
    public function createActivation($customerId, $ttlHours = 48)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $customerId = (int) $customerId;
        $raw = bin2hex(random_bytes(32));
        $hash = hash('sha256', $raw);
        $this->execute(
            'UPDATE askphotos_account_activations SET used_at = NOW()
             WHERE customer_id = ? AND used_at IS NULL',
            'i',
            [$customerId]
        );
        $this->execute(
            'INSERT INTO askphotos_account_activations (customer_id, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR))',
            'isi',
            [$customerId, $hash, max(1, (int) $ttlHours)]
        );
        return $raw;
    }

    /** Valid unused activation row for token, or false. */
    public function findValidActivation($rawToken)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $rawToken = trim((string) $rawToken);
        if ($rawToken === '' || strlen($rawToken) < 32) {
            return false;
        }
        $hash = hash('sha256', $rawToken);
        return $this->fetchOne(
            'SELECT a.*, c.customer_email, c.customer_name, c.activated_at, c.user_role
             FROM askphotos_account_activations a
             INNER JOIN askphotos_customers c ON c.customer_id = a.customer_id
             WHERE a.token_hash = ? AND a.used_at IS NULL AND a.expires_at > NOW()',
            's',
            [$hash]
        );
    }

    /** Marks the token used and sets activated_at. Returns true on success. */
    public function consumeActivation($activationId, $customerId)
    {
        $this->begin();
        try {
            $ok = $this->execute(
                'UPDATE askphotos_account_activations SET used_at = NOW()
                 WHERE activation_id = ? AND customer_id = ? AND used_at IS NULL AND expires_at > NOW()',
                'ii',
                [(int) $activationId, (int) $customerId]
            );
            if (!$ok) {
                $this->rollback();
                return false;
            }
            $this->execute(
                'UPDATE askphotos_customers SET activated_at = NOW()
                 WHERE customer_id = ? AND activated_at IS NULL',
                'i',
                [(int) $customerId]
            );
            $this->execute(
                'UPDATE askphotos_account_activations SET used_at = NOW()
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
