<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare customer controller: sign-in, register, profile, password, and delete.
 * - Added activation mail, Google sign-in, the marketing flag, and country on the profile.
 *
 * Independent thought and direction:
 * - The CrownCare customer controller was repurposed and kept: sign in, register, a password reset that does not say whether the email exists, change password, and delete with the current password.
 * - A new account stays signed out until the activation link is opened. That order is from the lecturer's brief. I tested it when the email never arrived.
 * - Google sign-in uses the client I created. Country on the profile switches the currency, which I wanted after the client asked for prices by country.
 */

require_once __DIR__ . '/../classes/CustomerClass.php';

class CustomerController
{
    private const MAX_ATTEMPTS = 5;

    private $customers;

    public function __construct()
    {
        $this->customers = new CustomerClass();
    }

    /** Returns [customer, error]. */
    public function login($email, $password)
    {
        require_once __DIR__ . '/../classes/SchemaClass.php';
        (new SchemaClass())->ensureAll();

        if ($this->customers->recentFailedAttempts($email) >= self::MAX_ATTEMPTS) {
            return [false, 'Too many attempts. Please wait 15 minutes and try again.'];
        }

        $customer = $this->customers->getByEmail($email);
        if (!$customer || !password_verify($password, $customer['customer_pass'])) {
            $this->customers->recordFailedAttempt($email, $_SERVER['REMOTE_ADDR'] ?? '');
            return [false, 'Email or password is incorrect.'];
        }

        if (!$this->customers->isActivated($customer)) {
            return [false, 'Activate your account first. Check your email for the link.'];
        }

        if (password_needs_rehash($customer['customer_pass'], PASSWORD_DEFAULT)) {
            $this->customers->updatePasswordHash($customer['customer_id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $this->customers->clearFailedAttempts($email);
        return [$customer, ''];
    }

    /**
     * Signs in an existing Google-linked user, links Google to a matching email,
     * or creates a new customer. Returns [customer|false, error].
     */
    public function loginOrRegisterWithGoogle(array $profile)
    {
        $googleId = trim((string) ($profile['google_id'] ?? ''));
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $name = trim((string) ($profile['name'] ?? ''));
        if ($googleId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [false, 'Google did not return a usable account.'];
        }
        if ($name === '' || !preg_match("/^[\p{L}][\p{L} .'-]{0,99}$/u", $name)) {
            $name = 'Guest';
        }
        if (strlen($name) > 100) {
            $name = substr($name, 0, 100);
        }

        $byGoogle = $this->customers->getByGoogleId($googleId);
        if ($byGoogle) {
            if (!$this->customers->isActivated($byGoogle)) {
                $this->customers->markActivated((int) $byGoogle['customer_id']);
                $byGoogle = $this->customers->getById((int) $byGoogle['customer_id']) ?: $byGoogle;
            }
            $this->customers->clearFailedAttempts($byGoogle['customer_email']);
            return [$byGoogle, ''];
        }

        $byEmail = $this->customers->getByEmail($email);
        if ($byEmail) {
            if (!empty($byEmail['google_id']) && $byEmail['google_id'] !== $googleId) {
                return [false, 'This email is already linked to a different Google account.'];
            }
            $this->customers->linkGoogleId((int) $byEmail['customer_id'], $googleId);
            // Google already verified the inbox, so the account can enter without the email link.
            if (!$this->customers->isActivated($byEmail)) {
                $this->customers->markActivated((int) $byEmail['customer_id']);
            }
            $fresh = $this->customers->getById((int) $byEmail['customer_id']);
            $this->customers->clearFailedAttempts($email);
            return [$fresh ?: $byEmail, ''];
        }

        $randomPass = bin2hex(random_bytes(32));
        $id = $this->customers->create($name, $email, $randomPass, null, null, false, $googleId, true);
        $customer = $this->customers->getById($id);
        if (!$customer) {
            return [false, 'Could not create your account. Please try again.'];
        }
        return [$customer, ''];
    }

    /** Returns [customerId, fieldErrors]. Account stays inactive until the activation email is used. */
    public function register(array $d)
    {
        $errors = [];
        if (!preg_match("/^[\p{L}][\p{L} .'-]{1,99}$/u", $d['name'])) {
            $errors['name'] = 'Please enter your name using letters only.';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($this->customers->getByEmail($d['email'])) {
            $errors['email'] = 'An account with this email already exists. Try signing in.';
        }
        if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $d['phone'])) {
            $errors['phone'] = 'Please enter a phone number.';
        }
        if (empty($d['country']) || !in_array($d['country'], ask_countries(), true)) {
            $errors['country'] = 'Please select your country.';
        }
        if (strlen($d['password']) < 8 || !preg_match('/[A-Za-z]/', $d['password']) || !preg_match('/[0-9]/', $d['password'])) {
            $errors['password'] = 'Use at least 8 characters, with a letter and a number.';
        } elseif (strlen($d['password']) > 72) {
            $errors['password'] = 'Please keep your password under 72 characters.';
        }
        if ($d['password'] !== $d['password_confirm']) {
            $errors['password_confirm'] = 'The two passwords don\'t match.';
        }
        if (empty($d['agree_terms'])) {
            $errors['agree_terms'] = 'Please accept the terms to create an account.';
        }
        if ($errors) {
            return [0, $errors];
        }
        $id = $this->customers->create(
            $d['name'],
            $d['email'],
            $d['password'],
            $d['phone'],
            $d['country'],
            !empty($d['marketing_opt_in']),
            null,
            false
        );
        if ($id) {
            $this->sendActivationEmail((int) $id);
        }
        return [$id, []];
    }

    /** Sends (or re-sends) the activation link. Returns [ok, error]. */
    public function requestActivationEmail($email)
    {
        $email = strtolower(trim((string) $email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [false, 'Please enter a valid email address.'];
        }
        $customer = $this->customers->getByEmail($email);
        if ($customer && !$this->customers->isActivated($customer) && (int) $customer['user_role'] === ROLE_CUSTOMER) {
            $this->sendActivationEmail((int) $customer['customer_id']);
        }
        return [true, ''];
    }

    /** Activates from the email link. Returns [ok, message]. Does not sign the person in. */
    public function activateWithToken($token)
    {
        $row = $this->customers->findValidActivation($token);
        if (!$row) {
            return [false, 'This activation link is invalid or has already been used.'];
        }
        if ($this->customers->isActivated($row)) {
            $this->customers->consumeActivation((int) $row['activation_id'], (int) $row['customer_id']);
            return [true, 'Your account is already active. You can sign in.'];
        }
        if (!$this->customers->consumeActivation((int) $row['activation_id'], (int) $row['customer_id'])) {
            return [false, 'This activation link is invalid or has already been used.'];
        }
        return [true, 'Account activated. You can sign in now.'];
    }

    private function sendActivationEmail($customerId)
    {
        $customer = $this->customers->getById($customerId);
        if (!$customer || $this->customers->isActivated($customer)) {
            return;
        }
        $token = $this->customers->createActivation((int) $customer['customer_id'], 48);
        $link = absolute_url('views/activate.php?token=' . urlencode($token));
        ask_send_card($customer['customer_email'], 'Activate your AskPhotos account', [
            'eyebrow' => 'One little step',
            'title' => 'Hi ' . $customer['customer_name'] . ',',
            'preheader' => 'Open this to activate your AskPhotos account. The link lasts 48 hours.',
            'paragraphs' => [
                'Thanks for creating an AskPhotos account. It stays closed until you open the link below.',
                'The link lasts 48 hours. After that, sign in with your email and password.',
            ],
            'button' => ['Activate my account', $link],
            'footnote' => 'If you did not create this account, you can ignore this email.',
        ]);
    }

    public function getById($id)
    {
        return $this->customers->getById($id);
    }

    public function setMarketingOptIn($id, $optIn)
    {
        return $this->customers->setMarketingOptIn($id, $optIn);
    }

    /** Returns [ok, fieldErrors]. */
    public function updateProfile($id, array $d)
    {
        $errors = [];
        if (!preg_match("/^[\p{L}][\p{L} .'-]{1,99}$/u", $d['name'] ?? '')) {
            $errors['name'] = 'Please enter your name using letters only.';
        }
        if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $d['phone'] ?? '')) {
            $errors['phone'] = 'Please enter a phone number.';
        }
        if (empty($d['country']) || !in_array($d['country'], ask_countries(), true)) {
            $errors['country'] = 'Please select your country.';
        }
        $email = strtolower(trim((string) ($d['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($this->customers->emailTakenByOther($email, $id)) {
            $errors['email'] = 'That email is already used by another account.';
        }
        if ($errors) {
            return [false, $errors];
        }
        $this->customers->updateProfile($id, $d['name'], $d['phone'], $d['country']);
        $this->customers->updateEmail($id, $email);
        return [true, []];
    }

    /** Returns [ok, fieldErrors]. Requires current password. */
    public function changePassword($id, $current, $password, $passwordConfirm)
    {
        $errors = [];
        if (!$this->customers->verifyPassword($id, $current)) {
            $errors['current_password'] = 'Current password is incorrect.';
        }
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Use at least 8 characters, with a letter and a number.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Please keep your password under 72 characters.';
        }
        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'The two passwords don\'t match.';
        }
        if ($errors) {
            return [false, $errors];
        }
        $this->customers->updatePasswordHash($id, password_hash($password, PASSWORD_DEFAULT));
        return [true, []];
    }

    /** Returns [ok, error]. */
    public function deleteWithPassword($id, $password)
    {
        if (!$this->customers->verifyPassword($id, $password)) {
            return [false, 'That password is incorrect.'];
        }
        if (!$this->customers->deleteAccount($id)) {
            return [false, 'Could not delete the account. Please try again.'];
        }
        return [true, ''];
    }

    /**
     * Always returns success-style outcome to the caller; email is only sent if the account exists.
     * Returns [sentToEmailOrEmpty, error].
     */
    public function requestPasswordReset($email)
    {
        $email = strtolower(trim((string) $email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['', 'Please enter a valid email address.'];
        }
        $customer = $this->customers->getByEmail($email);
        if ($customer) {
            $token = $this->customers->createPasswordReset((int) $customer['customer_id'], 60);
            $link = absolute_url('views/reset_password.php?token=' . urlencode($token));
            ask_send_card($customer['customer_email'], 'Reset your password', [
                'eyebrow' => 'Password',
                'title' => 'Hi ' . $customer['customer_name'] . ',',
                'preheader' => 'A link to choose a new AskPhotos password. It lasts 60 minutes.',
                'paragraphs' => [
                    'We received a request to reset your AskPhotos password.',
                    'Open the link within 60 minutes and choose a new one.',
                ],
                'button' => ['Choose a new password', $link],
                'footnote' => 'If you did not ask for this, you can ignore this email. Your password stays as it is.',
            ]);
        }
        return [$email, ''];
    }

    /** Returns [ok, fieldErrors]. */
    public function resetPasswordWithToken($token, $password, $passwordConfirm)
    {
        $errors = [];
        $row = $this->customers->findValidPasswordReset($token);
        if (!$row) {
            return [false, ['_' => 'This reset link is invalid or has expired. Request a new one.']];
        }
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Use at least 8 characters, with a letter and a number.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Please keep your password under 72 characters.';
        }
        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'The two passwords don\'t match.';
        }
        if ($errors) {
            return [false, $errors];
        }
        if (!$this->customers->consumePasswordReset((int) $row['reset_id'], (int) $row['customer_id'], $password)) {
            return [false, ['_' => 'This reset link is invalid or has expired. Request a new one.']];
        }
        $this->customers->clearFailedAttempts($row['customer_email']);
        return [true, []];
    }
}
