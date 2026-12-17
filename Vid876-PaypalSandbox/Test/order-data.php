<?php
declare(strict_types=1);

use Vid876\PaypalSandbox\Gateway\OrderData;

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    return;
}
require_once dirname(__DIR__) . '/Gateway/OrderData.php';

$reject = static function (callable $test): void {
    try {
        $test();
    } catch (DomainException $expected) {
        return;
    }
    throw new RuntimeException('Unsafe payment data accepted.');
};

$data = new OrderData('000000125', 'USD', 'USD', 25.50);
$remote = $data->payload('https://example.test/return', 'https://example.test/cancel');
$id = '6A123456AB1234567';
$remote['id'] = $id;
$remote['status'] = 'COMPLETED';
$remote['purchase_units'][0]['payments']['captures'] = [[
    'id' => '5B123456AB1234567',
    'status' => 'COMPLETED',
    'amount' => ['value' => '25.5', 'currency_code' => 'USD']
]];
if ($data->captureId($remote, $id) !== '5B123456AB1234567') {
    throw new RuntimeException('Unable to verify the valid capture.');
}
$reject(fn() => new OrderData('123', 'USD', 'CAD', 10));
$reject(fn() => new OrderData('123', 'USD', 'USD', 0));
$reject(fn() => new OrderData('123', 'USD', 'USD', 1.001));
$reject(fn() => $data->captureId($remote, '6A111111AB1234567'));
$reject(fn() => $data->captureId(['status' => 'APPROVED'] + $remote, $id));

foreach ([
    ['reference_id' => '000000999'],
    ['custom_id' => '000000999'],
    ['amount' => ['value' => '25.50', 'currency_code' => 'EUR']],
    ['amount' => ['value' => '25.49', 'currency_code' => 'USD']],
    ['amount' => ['value' => '25.501', 'currency_code' => 'USD']],
    ['amount' => ['value' => '2.55e1', 'currency_code' => 'USD']],
    ['payments' => ['captures' => []]]
] as $invalid) {
    $test = $remote;
    $test['purchase_units'][0] = $invalid + $test['purchase_units'][0];
    $reject(fn() => $data->captureId($test, $id));
}
foreach ([
    ['status' => 'PENDING'],
    ['status' => 'DECLINED'],
    ['id' => ''],
    ['amount' => ['value' => '10.00', 'currency_code' => 'USD']],
    ['amount' => ['value' => '25.50', 'currency_code' => 'CAD']]
] as $invalid) {
    $test = $remote;
    $test['purchase_units'][0]['payments']['captures'][0] = $invalid + $remote['purchase_units'][0]['payments']['captures'][0];
    $reject(fn() => $data->captureId($test, $id));
}
$link = static fn(string $url): string => OrderData::approvalUrl([
    'id' => $id,
    'links' => [['rel' => 'payer-action', 'href' => $url]]
]);
$valid = 'https://www.sandbox.paypal.com/checkoutnow?token=' . $id;
if ($link($valid) !== $valid) {
    throw new RuntimeException('Unable to approve valid sandbox URL.');
}
foreach ([
    'http://www.sandbox.paypal.com',
    'https://www.paypal.com',
    'https://www.sandbox.paypal.com.example.test',
    'https://www.sandbox.paypal.com@example.test'
] as $host) {
    $reject(fn() => $link($host . '/checkoutnow?token=' . $id));
}
$reject(fn() => $link($valid . 'X'));
echo "PASS  Order identity, monetary precision, currency, capture status and sandbox redirects.\n";
