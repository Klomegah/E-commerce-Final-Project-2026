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

    public function getById($id)
    {
        return $this->fetchOne('SELECT * FROM askphotos_customers WHERE customer_id = ?', 'i', [(int) $id]);
    }

    public function create($name, $email, $password, $phone = null, $location = null, $country = null)
    {
        require_once __DIR__ . '/SchemaClass.php';
        (new SchemaClass())->ensureAll();
        $this->execute(
            'INSERT INTO askphotos_customers (customer_name, customer_email, customer_pass, customer_phone, customer_location, customer_country, user_role)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'ssssssi',
            [trim($name), strtolower(trim($email)), password_hash($password, PASSWORD_DEFAULT), $phone, $location, $country, ROLE_CUSTOMER]
        );
        return $this->lastId();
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
