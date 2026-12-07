<?php

require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/PrintClass.php';
require_once __DIR__ . '/CartController.php';

class OrderController
{
    private $orders;
    private $prints;

    public function __construct()
    {
        $this->orders = new OrderClass();
        $this->prints = new PrintClass();
    }

    /**
     * Turns the cart into a pending order and returns [orderId, error].
     */
    public function createFromCart(array $details, $customerId)
    {
        $cart = new CartController();
        $items = $cart->getItems($customerId);
        if (!$items) {
            return [0, 'Your cart is empty.'];
        }

        $this->orders->cancelStalePending(ASK_PENDING_ORDER_HOURS);

        $subtotal = array_sum(array_column($items, 'line_total'));
        $this->orders->begin();
        try {
            $orderId = $this->orders->create([
                'customer_id' => $customerId,
                'name' => $details['name'],
                'email' => $details['email'],
                'phone' => $details['phone'],
                'address' => $details['address'],
                'city' => $details['city'],
                'country' => $details['country'],
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'access_token' => bin2hex(random_bytes(32)),
            ]);
            ask_log_activity('Order placed', 'Orders', order_number($orderId));
            foreach ($items as $i) {
                $isSoft = ($i['medium'] ?? '') === 'softcopy';
                $this->orders->addItem($orderId, [
                    'print_id' => $i['print_id'],
                    'variant_id' => $i['variant_id'],
                    'title' => $i['title'],
                    'code' => $i['code'],
                    'variant_label' => $i['variant_label'],
                    'frame' => $i['frame'],
                    'unit_price' => $i['unit_price'],
                    'qty' => $i['qty'],
                    'is_softcopy' => $isSoft,
                    'download_token' => $isSoft ? bin2hex(random_bytes(32)) : null,
                    'softcopy_file' => $isSoft ? ($i['softcopy_file'] ?? null) : null,
                ]);
            }
            $this->orders->commit();
        } catch (Throwable $e) {
            $this->orders->rollback();
            throw $e;
        }
        return [$orderId, ''];
    }

    /** Starts Paystack checkout. Returns [authorizationUrl, error]. */
    public function startPayment($orderId)
    {
        $order = $this->orders->getById($orderId);
        $reference = paystack_reference('ASK', $orderId);
        $this->orders->setReference($orderId, $reference);

        $res = paystack_initialize(
            $order['customer_email'],
            paystack_amount($order['total']),
            $reference,
            absolute_url('actions/verify_payment_action.php'),
            ['order_id' => (int) $orderId, 'type' => 'order']
        );
        if (empty($res['status']) || empty($res['data']['authorization_url'])) {
            $this->markFailed($reference);
            return ['', $res['message'] ?? 'Could not start payment.'];
        }
        return [$res['data']['authorization_url'], ''];
    }

    /**
     * Confirms a payment from the callback or the webhook. Safe to call twice.
     * Returns the order, or false if the payment doesn't match.
     */
    public function confirmPayment($reference, array $paystackData)
    {
        $this->orders->begin();
        try {
            $order = $this->orders->lockByReference($reference);
            if (!$order) {
                $this->orders->rollback();
                return false;
            }
            if ($order['status'] !== 'pending' && $order['status'] !== 'failed') {
                $this->orders->commit();
                return $order;
            }

            $amountOk = (int) ($paystackData['amount'] ?? 0) === paystack_amount($order['total']);
            $currencyOk = strtoupper($paystackData['currency'] ?? '') === PAYSTACK_CURRENCY;
            if (($paystackData['status'] ?? '') !== 'success' || !$amountOk || !$currencyOk) {
                $this->orders->rollback();
                return false;
            }

            $soldOut = [];
            foreach ($this->orders->getItems($order['order_id']) as $item) {
                if (!$item['print_id']) {
                    continue;
                }
                $numbers = $this->prints->claimEditions($item['print_id'], (int) $item['qty']);
                if ($numbers === false) {
                    $soldOut[] = $item['print_title'];
                } elseif ($numbers !== null) {
                    $this->orders->setEditionNumbers($item['item_id'], $numbers);
                }
            }

            $note = 'Paystack payment confirmed';
            if ($soldOut) {
                $note .= '. Edition sold out: ' . implode(', ', $soldOut);
            }
            $this->orders->setStatus($order['order_id'], $order['status'], 'paid', $note);
            $this->orders->commit();
        } catch (Throwable $e) {
            $this->orders->rollback();
            throw $e;
        }

        $order = $this->orders->getById($order['order_id']);
        $this->sendReceipt($order);
        return $order;
    }

    public function markFailed($reference)
    {
        $order = $this->orders->getByReference($reference);
        if ($order && $order['status'] === 'pending') {
            $this->orders->setStatus($order['order_id'], 'pending', 'failed', 'Payment not completed');
        }
    }

    public function trackingUrl($order)
    {
        return absolute_url('views/order.php?id=' . (int) $order['order_id'] . '&token=' . $order['access_token']);
    }

    /** Order for the tracking page: by token for guests, by owner for customers. */
    public function getForViewer($orderId, $token, $customerId)
    {
        $order = $this->orders->getById($orderId);
        if (!$order) {
            return false;
        }
        if ($token !== '' && hash_equals($order['access_token'], $token)) {
            return $order;
        }
        if ($customerId > 0 && (int) $order['customer_id'] === (int) $customerId) {
            return $order;
        }
        return false;
    }

    public function getItems($orderId)
    {
        return $this->orders->getItems($orderId);
    }

    public function getLog($orderId)
    {
        return $this->orders->getLog($orderId);
    }

    /** Admin status change, limited to the allowed transitions. */
    public function changeStatus($orderId, $to, $note, $adminId)
    {
        $order = $this->orders->getById($orderId);
        if (!$order) {
            return 'Order not found.';
        }
        if (!in_array($to, ORDER_TRANSITIONS[$order['status']] ?? [], true)) {
            return 'An order that is "' . order_status_label($order['status']) . '" can\'t be moved to "' . order_status_label($to) . '".';
        }
        $note = trim((string) $note);
        $physical = $this->hasPhysicalItem($orderId);
        if ($to === 'shipped' && $physical && $note === '') {
            return 'Add the courier’s name and phone number. It is emailed to the buyer.';
        }
        $this->orders->setStatus($orderId, $order['status'], $to, $note !== '' ? $note : null, $adminId);

        $mailed = ['cancelled', 'refunded'];
        if ($to === 'shipped' && $physical) {
            $mailed[] = 'shipped';
        }
        if (in_array($to, $mailed, true)) {
            $this->sendStatusEmail($this->orders->getById($orderId), $note);
        }
        return '';
    }

    private function hasPhysicalItem($orderId)
    {
        foreach ($this->orders->getItems($orderId) as $item) {
            if (empty($item['is_softcopy'])) {
                return true;
            }
        }
        return false;
    }

    public function softcopyDownloadUrl(array $item)
    {
        return absolute_url(
            'views/softcopy_download.php?id=' . (int) $item['item_id'] . '&token=' . $item['download_token']
        );
    }

    private function sendReceipt($order)
    {
        $items = $this->orders->getItems($order['order_id']);
        $lines = [];
        $softLines = [];
        $hasPhysical = false;
        foreach ($items as $i) {
            $lines[] = '- ' . $i['print_title'] . ' (' . $i['variant_label'] . ') x' . $i['qty']
                . ' — ' . money($i['unit_price'] * $i['qty']);
            if (!empty($i['is_softcopy']) && !empty($i['download_token'])) {
                $softLines[] = '- ' . $i['print_title'] . "\n  " . $this->softcopyDownloadUrl($i);
            } else {
                $hasPhysical = true;
            }
        }
        $body = "Hi {$order['customer_name']},\n\nThank you for your order " . order_number($order['order_id']) . ".\n\n"
            . implode("\n", $lines) . "\n\nTotal paid: " . money($order['total']);
        if ($softLines) {
            $body .= "\n\nYour softcopy download" . (count($softLines) > 1 ? 's' : '') . " (keep these links):\n"
                . implode("\n", $softLines)
                . "\n\nLicence:\n" . ask_softcopy_license_text();
        }
        if ($hasPhysical) {
            $body .= "\n\nPhysical prints are made to order. When ready we'll call you on {$order['customer_phone']} to arrange a courier (e.g. Yango or Bolt); you pay the courier directly.";
        }
        $body .= "\n\nFollow your order here:\n" . $this->trackingUrl($order)
            . "\n\n" . ASK_SITE_NAME;
        ask_send_mail($order['customer_email'], 'Your order ' . order_number($order['order_id']), $body);
    }

    private function sendStatusEmail($order, $note = '')
    {
        $number = order_number($order['order_id']);
        $note = trim((string) $note);
        $page = $this->trackingUrl($order);
        if ($order['status'] === 'shipped') {
            $body = "Hi {$order['customer_name']},\n\n"
                . "Your order {$number} is with the courier.\n\n"
                . $note . "\n\n"
                . "They will call you. You pay the courier directly.\n\n"
                . "Your order page:\n{$page}\n\n"
                . ASK_SITE_NAME;
            ask_send_mail($order['customer_email'], 'Courier for order ' . $number, $body);
            return;
        }

        $body = "Hi {$order['customer_name']},\n\nYour order {$number} is now: "
            . order_status_label($order['status']) . ".\n";
        if ($note !== '') {
            $body .= "\n{$note}\n";
        }
        $body .= "\nYour order page:\n{$page}\n\n" . ASK_SITE_NAME;
        ask_send_mail($order['customer_email'], 'Order ' . $number . ' update', $body);
    }
}
