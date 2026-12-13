<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare order controller: build the order from the cart, start Paystack, verify the reference, and change status.
 * - The receipt mail and the country on the delivery address were added for this shop.
 *
 * Independent thought and direction:
 * - An order is not marked paid until Paystack checks the reference. I repurposed that from the CrownCare order controller and kept it for live payments.
 * - If payment fails, the cart stays. I wanted the customer to try again without rebuilding the order.
 * - Country is stored because the price follows the destination. I decided a paid print does not need a separate delivered email. The Paystack receipt is the mail.
 */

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

        /* Charge in the shop currency the buyer already saw (account / country picker). */
        $currency = ask_active_currency();
        $subtotalGhs = array_sum(array_column($items, 'line_total'));
        $subtotal = ask_convert_from_ghs($subtotalGhs, $currency);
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
                'currency' => $currency,
                'total_ghs' => $subtotalGhs,
                'access_token' => bin2hex(random_bytes(32)),
            ]);
            ask_log_activity('Order placed', 'Orders', order_number($orderId));
            foreach ($items as $i) {
                $this->orders->addItem($orderId, [
                    'print_id' => $i['print_id'],
                    'variant_id' => $i['variant_id'],
                    'title' => $i['title'],
                    'code' => $i['code'],
                    'variant_label' => $i['variant_label'],
                    'frame' => $i['frame'],
                    'unit_price' => ask_convert_from_ghs($i['unit_price'], $currency),
                    'qty' => $i['qty'],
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

        $currency = strtoupper((string) ($order['currency'] ?? ask_active_currency()));
        $res = paystack_initialize(
            $order['customer_email'],
            paystack_amount($order['total'], $currency),
            $reference,
            absolute_url('actions/verify_payment_action.php'),
            ['order_id' => (int) $orderId, 'type' => 'order', 'currency' => $currency],
            $currency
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

            $currency = strtoupper((string) ($order['currency'] ?? (defined('PAYSTACK_CURRENCY') ? PAYSTACK_CURRENCY : 'GHS')));
            $amountOk = (int) ($paystackData['amount'] ?? 0) === paystack_amount($order['total'], $currency);
            $currencyOk = strtoupper($paystackData['currency'] ?? '') === $currency;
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
        if (mb_strlen($note) > 500) {
            return 'Keep this note under 500 characters.';
        }
        if ($to === 'shipped') {
            $issue = ask_courier_note_issue($note);
            if ($issue !== '') {
                return $issue;
            }
        }
        $this->orders->setStatus($orderId, $order['status'], $to, $note !== '' ? $note : null, $adminId);

        if (in_array($to, ['cancelled', 'refunded', 'shipped'], true)) {
            $this->sendStatusEmail($this->orders->getById($orderId), $note);
        }
        return '';
    }

    private function sendReceipt($order)
    {
        $currency = strtoupper((string) ($order['currency'] ?? ASK_BASE_CURRENCY));
        $number = order_number($order['order_id']);
        $rows = [];
        foreach ($this->orders->getItems($order['order_id']) as $i) {
            $rows[] = [
                $i['print_title'] . ' · ' . $i['variant_label'] . ' × ' . $i['qty'],
                money_fmt($i['unit_price'] * $i['qty'], $currency),
            ];
        }
        $rows[] = ['Total paid', money_fmt($order['total'], $currency)];
        ask_send_card($order['customer_email'], 'Your order ' . $number, [
            'eyebrow' => $number,
            'title' => 'Thank you, ' . $order['customer_name'] . '.',
            'preheader' => 'We have your order ' . $number . '. Follow it any time from the link inside.',
            'paragraphs' => [
                'Your order is in. Physical prints are made to order.',
            ],
            'rows' => $rows,
            'note' => 'When they are ready we will call you on ' . $order['customer_phone'] . ' to arrange a courier (Yango or Bolt). You pay the courier directly.',
            'button' => ['Follow your order', $this->trackingUrl($order)],
        ], ASK_CONTACT_EMAIL);
    }

    private function sendStatusEmail($order, $note = '')
    {
        $number = order_number($order['order_id']);
        $note = trim((string) $note);
        $page = $this->trackingUrl($order);
        if ($order['status'] === 'shipped') {
            ask_send_card($order['customer_email'], 'Courier for order ' . $number, [
                'eyebrow' => $number,
                'title' => 'Your prints are on the way.',
                'preheader' => 'Order ' . $number . ' is with the courier. Their name and number are inside.',
                'paragraphs' => [
                    'Hi ' . $order['customer_name'] . ',',
                    'Your order is with the courier. They will call you. You pay the courier directly.',
                ],
                'note' => $note,
                'button' => ['Your order page', $page],
            ], ASK_CONTACT_EMAIL);
            return;
        }

        $label = order_status_label($order['status']);
        ask_send_card($order['customer_email'], 'Order ' . $number . ' update', [
            'eyebrow' => $number,
            'title' => 'Your order is now ' . $label . '.',
            'preheader' => 'Order ' . $number . ' is now ' . $label . '.',
            'paragraphs' => [
                'Hi ' . $order['customer_name'] . ',',
                'This is a short note about your order.',
            ],
            'note' => $note,
            'button' => ['Your order page', $page],
        ], ASK_CONTACT_EMAIL);
    }
}
