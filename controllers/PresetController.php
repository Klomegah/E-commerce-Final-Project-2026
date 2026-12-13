<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Starts a preset sale, verifies the Paystack reference, and opens the download only when that sale is paid. The verify step follows the CrownCare order controller.
 *
 * Independent thought and direction:
 * - Presets stay under the shop. I removed softcopy prints and kept this as the only downloadable file.
 * - Nothing is marked paid, and the download is not offered, until Paystack checks the reference. I kept that from CrownCare.
 * - The link goes to the email they type. I wanted a receipt, and I wanted the file to still be there after a reload, because files had gone missing on the live site.
 */

require_once __DIR__ . '/../classes/PresetClass.php';

/*
 * Digital presets and recipes: bought one at a time, paid on Paystack
 * (references start ASKD_), then downloaded from a private link.
 */
class PresetController
{
    private $presets;

    public function __construct()
    {
        $this->presets = new PresetClass();
    }

    /** Creates a pending sale and starts Paystack. Returns [authorizationUrl, error]. */
    public function buy($preset, $name, $email, $customerId)
    {
        if (!$preset['file_name']) {
            return ['', 'This preset isn\'t ready for download yet. Please check back soon.'];
        }
        $currency = paystack_checkout_currency();
        $amount = ask_convert_from_ghs((float) $preset['price'], $currency);
        $saleId = $this->presets->createSale([
            'preset_id' => (int) $preset['preset_id'],
            'title' => $preset['title'],
            'customer_id' => $customerId,
            'name' => $name,
            'email' => $email,
            'amount' => $amount,
            'currency' => $currency,
            'token' => bin2hex(random_bytes(32)),
        ]);
        $reference = paystack_reference('ASKD', $saleId);
        $this->presets->setReference($saleId, $reference);

        $res = paystack_initialize(
            $email,
            paystack_amount($amount, $currency),
            $reference,
            absolute_url('actions/verify_preset_payment_action.php'),
            ['sale_id' => $saleId, 'type' => 'preset', 'currency' => $currency],
            $currency
        );
        if (empty($res['status']) || empty($res['data']['authorization_url'])) {
            $this->presets->markFailed($reference);
            return ['', $res['message'] ?? 'Could not start payment.'];
        }
        return [$res['data']['authorization_url'], ''];
    }

    /** Safe to call twice (callback and webhook). Returns the sale, or false. */
    public function confirmPayment($reference, array $paystackData)
    {
        $this->presets->begin();
        try {
            $sale = $this->presets->lockByReference($reference);
            if (!$sale) {
                $this->presets->rollback();
                return false;
            }
            if ($sale['status'] === 'paid') {
                $this->presets->commit();
                return $this->presets->getSale($sale['sale_id']);
            }
            $currency = strtoupper((string) ($sale['currency'] ?? (defined('PAYSTACK_CURRENCY') ? PAYSTACK_CURRENCY : 'GHS')));
            $ok = ($paystackData['status'] ?? '') === 'success'
                && (int) ($paystackData['amount'] ?? 0) === paystack_amount($sale['amount'], $currency)
                && strtoupper($paystackData['currency'] ?? '') === $currency;
            if (!$ok) {
                $this->presets->rollback();
                return false;
            }
            $this->presets->markPaid($sale['sale_id']);
            $this->presets->commit();
        } catch (Throwable $e) {
            $this->presets->rollback();
            throw $e;
        }

        $sale = $this->presets->getSale($sale['sale_id']);
        ask_send_card(
            $sale['customer_email'],
            'Your preset: ' . $sale['preset_title'],
            [
                'eyebrow' => 'Your download',
                'title' => 'Hi ' . $sale['customer_name'] . ',',
                'preheader' => 'Your ' . $sale['preset_title'] . ' preset is ready to download.',
                'paragraphs' => [
                    'Thank you for buying ' . $sale['preset_title'] . '. Keep the link — it works again later.',
                ],
                'rows' => [
                    [$sale['preset_title'], money_fmt($sale['amount'], $sale['currency'] ?? ASK_BASE_CURRENCY)],
                ],
                'button' => ['Download preset', $this->downloadPageUrl($sale)],
            ]
        );
        return $sale;
    }

    public function downloadPageUrl($sale)
    {
        return absolute_url('views/download.php?id=' . (int) $sale['sale_id'] . '&token=' . $sale['access_token']);
    }

    /** Paid sale matching the private link, or false. */
    public function getPaidSale($saleId, $token)
    {
        $sale = $this->presets->getSale($saleId);
        if (!$sale || $sale['status'] !== 'paid' || $token === '' || !hash_equals($sale['access_token'], $token)) {
            return false;
        }
        return $sale;
    }

    public function countDownload($saleId)
    {
        $this->presets->countDownload($saleId);
    }
}
