<?php

// Require libraries needed for gateway module functions.
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';

use WHMCS\Database\Capsule;

// Detect module name from filename.
$gatewayModuleName = basename(__FILE__, '.php');

// Fetch gateway configuration parameters.
$gatewayParams = getGatewayVariables($gatewayModuleName);

// Die if module is not active.
if (! $gatewayParams['type']) {
    die('Module not activated.');
}

/**
 * Reject the callback: log it to the Gateway Log, answer HTTP 400 and stop.
 *
 * @param string $gatewayName Display label
 * @param string $reason      Why the callback was rejected
 */
function coingate_reject_callback($gatewayName, $reason)
{
    logTransaction($gatewayName, ['reason' => $reason] + $_POST, 'Rejected');
    http_response_code(400);
    die($reason);
}

$transactionId = (string) ($_POST['id'] ?? '');

// Canonical ids only: checkCbTransID compares the id as a string, so "0123" or "123\n" would pass it for a paid "123" (\z: $ also matches before a final newline).
if (!preg_match('/^[1-9][0-9]*\z/', $transactionId)) {
    coingate_reject_callback($gatewayParams['name'], 'Invalid order id.');
}

/**
 * Check Callback Transaction ID.
 *
 * Performs a check for any existing transactions with the same given
 * transaction number.
 *
 * Performs a die upon encountering a duplicate.
 *
 * @param string $transactionId Unique Transaction ID
 */
checkCbTransID($transactionId);

// Accept only orders this install created (coingate_link records them with the token it sent).
$recordedOrder = Capsule::schema()->hasTable('mod_coingate_orders')
    ? Capsule::table('mod_coingate_orders')->where('cg_order_id', $transactionId)->first()
    : null;

if (!$recordedOrder) {
    coingate_reject_callback(
        $gatewayParams['name'],
        'CoinGate order ' . $transactionId . ' was not created by this install. If it was created before v2.1.0, '
            . 'check it in CoinGate and mark the invoice paid manually.'
    );
}

if (!hash_equals($recordedOrder->token, (string) ($_POST['token'] ?? ''))) {
    coingate_reject_callback($gatewayParams['name'], 'Invalid token.');
}

// One callback per order at a time: checkCbTransID and addInvoicePayment are not atomic, and a repeat would
// credit the recorded amount again. MySQL releases the lock when this request's connection closes.
// Wait at most 10 s: CoinGate drops a callback after 20 s, so a busy answer must reach it before then.
$lock = Capsule::connection()->selectOne('SELECT GET_LOCK(?, 10) AS locked', ['coingate_' . sha1($recordedOrder->token)]);
if (!$lock || !$lock->locked) {
    coingate_reject_callback($gatewayParams['name'], 'Order is being processed by another callback. CoinGate will retry.');
}
checkCbTransID($transactionId);

// ------------------------------------------------------------------
// ------------------------------------------------------------------

require_once __DIR__ . '/../coingate/client.php';

$client = new CoinGate\Client(
    $gatewayParams['apiAuthToken'],
    $gatewayParams['useSandboxEnv']
);

$order = $client->order->get($transactionId);

if ((string) $order->order_id !== (string) $recordedOrder->invoice_id
    || $order->price_currency !== $recordedOrder->price_currency
    || number_format($order->price_amount, 8, '.', '') !== number_format($recordedOrder->price_amount, 8, '.', '')
) {
    coingate_reject_callback($gatewayParams['name'], 'CoinGate order does not match the recorded order.');
}

/**
 * Validate Callback Invoice ID.
 *
 * Checks invoice ID is a valid invoice number. Note it will count an
 * invoice in any status as valid.
 *
 * Performs a die upon encountering an invalid Invoice ID.
 *
 * Returns a normalised invoice ID.
 *
 * @param int $invoiceId Invoice ID
 * @param string $gatewayName Gateway Name
 */
$invoiceId = checkCbInvoiceID($recordedOrder->invoice_id, $gatewayParams['name']);

/**
 * Log Transaction.
 *
 * Add an entry to the Gateway Log for debugging purposes.
 *
 * The debug data can be a string or an array. In the case of an
 * array it will be
 *
 * @param string $gatewayName        Display label
 * @param string|array $debugData    Data to log
 * @param string $transactionStatus  Status
 */

$transactionStatusMessage = [
    'paid' => 'Payment is confirmed by the network, and has been credited to the merchant. Purchased goods/services can be securely delivered to the buyer.',
    'pending' => 'Buyer selected payment currency. Awaiting payment.',
    'confirming' => 'Buyer transferred the payment for the invoice. Awaiting blockchain network confirmation.',
    'canceled' => 'Buyer canceled the invoice.',
    'expired' => 'Buyer did not pay within the required time and the invoice expired.',
    'invalid' => 'Payment rejected by the network or did not confirm.',
    'refunded' => 'Payment was refunded to the buyer.',
];

logTransaction($gatewayParams['name'], $_POST, $transactionStatusMessage[$order->status]);


if (in_array($order->status, ['canceled', 'expired', 'invalid'])) {

    $action = $gatewayParams['action_on_' . $order->status];

    if ($action == 'canceled') {
        localAPI('CancelOrder', [
            'orderid' => Capsule::table('tblorders')
                ->where('paymentmethod', $gatewayModuleName)
                ->where('invoiceid', $invoiceId)
                ->value('id')
        ]);
    }

}

elseif ($order->status == 'paid') {

    /**
     * Add Invoice Payment.
     *
     * Applies a payment transaction entry to the given invoice ID.
     *
     * @param int $invoiceId         Invoice ID
     * @param string $transactionId  Transaction ID
     * @param float $paymentAmount   Amount paid (the invoice balance when the order was created)
     * @param float $paymentFee      Payment fee (optional)
     * @param string $gatewayModule  Gateway module name
     */
    addInvoicePayment(
        $invoiceId,
        $transactionId,
        $recordedOrder->invoice_amount,
        0,
        $gatewayModuleName
    );

}
