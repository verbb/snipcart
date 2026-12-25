<?php

$vendor = getenv('VERBB_TEST_VENDOR') ?: dirname(__DIR__, 2) . '/vendor';
require $vendor . '/autoload.php';
require_once $vendor . '/yiisoft/yii2/Yii.php';
require_once $vendor . '/craftcms/cms/src/Craft.php';

// Load this checkout's source ahead of any installed copy of the plugin.
spl_autoload_register(static function(string $class): void {
    $prefix = 'verbb\\snipcart\\';

    if (str_starts_with($class, $prefix)) {
        $file = dirname(__DIR__, 2) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

        if (is_file($file)) {
            require $file;
        }
    }
}, true, true);

use verbb\snipcart\Snipcart;
use verbb\snipcart\models\Settings;
use verbb\snipcart\models\shipstation\Order as ShipStationOrder;
use verbb\snipcart\models\shipstation\OrderItem;
use verbb\snipcart\models\snipcart\Item;
use verbb\snipcart\models\snipcart\Order;
use verbb\snipcart\providers\shipstation\ShipStation;
use verbb\snipcart\records\ShippingQuoteLog;
use verbb\snipcart\services\Orders;
use verbb\snipcart\services\Products;
use verbb\snipcart\services\Shipments;
use verbb\snipcart\services\Webhooks;

use craft\base\Plugin;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

use yii\console\Application;
use yii\db\ActiveRecord;

$checks = 0;
$check = static function(bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $checks++;
};

// Orders are only sent to ShipStation outside of dev mode.
Craft::$app = new class(['id' => 'snipcart-tests', 'basePath' => __DIR__, 'vendorPath' => $vendor]) extends Application {
    public function getConfig(): object
    {
        return (object)['general' => (object)['devMode' => false]];
    }
};

class TestShipments extends Shipments
{
    public function getQuoteLogForOrder($order): ShippingQuoteLog|array|ActiveRecord|null
    {
        return null;
    }
}

class TestProducts extends Products
{
    public array $reduced = [];

    public function reduceInventory(Item $orderItem): void
    {
        $this->reduced[] = [$orderItem->id, $orderItem->quantity];
    }
}

class TestOrders extends Orders
{
    public array $emails = [];

    public function sendOrderEmailNotification(Order $order, array $extra = [], string $type = self::NOTIFICATION_TYPE_ADMIN): bool|array
    {
        $this->emails[] = [$type, $extra['providerOrders']['shipStation']->orderId ?? null];

        return true;
    }
}

$createPlugin = static function(array $settings, array $responses, array &$history): Snipcart {
    $model = new Settings($settings + [
        'shipFromAddress' => ['postalCode' => '90210'],
        'reduceQuantitiesOnOrder' => true,
        'sendOrderNotificationEmail' => true,
        'sendCustomerOrderNotificationEmail' => true,
        'providerSettings' => [
            'shipStation' => [
                'apiKey' => 'key',
                'apiSecret' => 'secret',
                'defaultCarrierCode' => 'stamps_com',
                'defaultPackageCode' => 'package',
                'defaultCountry' => 'US',
                'defaultWarehouseId' => 123456,
                'defaultOrderConfirmation' => 'delivery',
                'sendCompletedOrders' => true,
            ],
        ],
    ]);

    $handler = HandlerStack::create(new MockHandler($responses));
    $handler->push(Middleware::history($history));

    $plugin = (new ReflectionClass(Snipcart::class))->newInstanceWithoutConstructor();
    (new ReflectionProperty(Plugin::class, '_settings'))->setValue($plugin, $model);
    Snipcart::$plugin = $plugin;

    $shipStation = new ShipStation();
    (new ReflectionProperty(ShipStation::class, 'client'))->setValue($shipStation, new Client(['handler' => $handler]));
    $model->addProvider('shipStation', $shipStation);

    $plugin->setComponents([
        'orders' => TestOrders::class,
        'products' => TestProducts::class,
        'shipments' => TestShipments::class,
        'webhooks' => Webhooks::class,
    ]);

    return $plugin;
};

$completeOrder = static function(Snipcart $plugin, array $content = []): array {
    $payload = json_decode(json_encode(['content' => $content + [
        'token' => 'order-token',
        'invoiceNumber' => 'SNIP-1001',
        'email' => 'customer@example.com',
        'creationDate' => '2026-01-01T10:00:00Z',
        'completionDate' => '2026-01-01T10:05:00Z',
        'shippingMethod' => 'USPS Priority Mail',
        'shippingFees' => 10.5,
        'total' => 50,
        'totalWeight' => 500,
        'billingAddressName' => 'Sam Example',
        'shippingAddressName' => 'Sam Example',
        'shippingAddressCity' => 'Austin',
        'shippingAddressProvince' => 'TX',
        'shippingAddressPostalCode' => '78701',
        'shippingAddressCountry' => 'US',
        'customFields' => [['name' => 'Gift Note', 'value' => 'Happy birthday']],
        'items' => [['id' => 'fancy-hat', 'name' => 'Fancy Hat', 'quantity' => 2, 'unitPrice' => 20, 'shippable' => true, 'customFields' => []]],
    ]]));

    (new ReflectionProperty(Webhooks::class, 'webhookData'))->setValue($plugin->getWebhooks(), $payload);

    return $plugin->getWebhooks()->handleOrderCompleted();
};

$createdOrders = static fn(array $history): array => array_values(array_map(
    static fn(array $transaction): array => json_decode((string)$transaction['request']->getBody(), true),
    array_filter($history, static fn(array $transaction): bool => str_ends_with($transaction['request']->getUri()->getPath(), 'createorder')),
));

// The shape of a ShipStation order, including nulls and properties the plugin's models don't have.
$orderData = [
    'orderId' => 140335319,
    'orderNumber' => 'SNIP-1001',
    'orderKey' => 'order-token',
    'orderDate' => '2026-01-01T02:00:00.0000000',
    'customerId' => null,
    'billTo' => ['name' => 'Sam Example', 'street1' => null, 'residential' => null],
    'shipTo' => ['name' => 'Sam Example', 'city' => 'Austin', 'residential' => false, 'addressVerified' => 'Address validated successfully'],
    'items' => [
        ['orderItemId' => 1, 'name' => 'Fancy Hat', 'weight' => ['value' => 24, 'units' => 'grams', 'WeightUnits' => 2], 'options' => [['name' => 'Size', 'value' => 'Large']], 'upc' => null],
        ['orderItemId' => 2, 'name' => 'Discount', 'weight' => null, 'options' => null, 'adjustment' => true],
    ],
    'weight' => ['value' => 500, 'units' => 'grams', 'WeightUnits' => 2],
    'dimensions' => null,
    'insuranceOptions' => ['provider' => null, 'insureShipment' => false, 'insuredValue' => 0],
    'internationalOptions' => ['contents' => null, 'customsItems' => null, 'nonDelivery' => null],
    'advancedOptions' => ['warehouseId' => 123456, 'mergedIds' => [], 'parentId' => null, 'unknownOption' => true],
    'tagIds' => null,
    'externallyFulfilledByName' => null,
];

$rates = static fn(): Response => new Response(200, [], json_encode([['serviceName' => 'USPS Priority Mail', 'serviceCode' => 'usps_priority_mail', 'shipmentCost' => 10.5, 'otherCost' => 0]]));
$created = static fn(): Response => new Response(200, [], json_encode($orderData));

// A completed order without either note setting, and with an item that has no custom fields.
$history = [];
$plugin = $createPlugin([], [$rates(), $created()], $history);
$response = $completeOrder($plugin);
$sent = $createdOrders($history);

$check($response === ['success' => true, 'shipstation_order_id' => 140335319], 'The webhook response must include the ShipStation order ID.');
$check(count($sent) === 1 && $sent[0]['orderKey'] === 'order-token', 'A completed order must be sent to ShipStation once.');
$check($sent[0]['gift'] === false && $sent[0]['customerNotes'] === null, 'Orders must be sent without notes when the note settings are empty.');
$check($plugin->getProducts()->reduced === [['fancy-hat', 2]], 'Stock must be reduced once after the order is sent.');
$check($plugin->getOrders()->emails === [[Orders::NOTIFICATION_TYPE_ADMIN, 140335319], [Orders::NOTIFICATION_TYPE_CUSTOMER, 140335319]], 'Both notifications must follow with the ShipStation order.');

// The same webhook again must identify the same ShipStation order, which ShipStation updates.
$history = [];
$plugin = $createPlugin(['orderGiftNoteFieldName' => 'Gift Note'], [$rates(), $created(), $rates(), $created()], $history);
$completeOrder($plugin);
$completeOrder($plugin);
$sent = $createdOrders($history);

$check(count($sent) === 2 && $sent[0] === $sent[1], 'A repeated webhook must send the same order with the same key.');
$check($sent[0]['gift'] === true && $sent[0]['giftMessage'] === 'Happy birthday', 'The gift note must be sent when its setting is used.');

// An order that ShipStation rejects.
$history = [];
$plugin = $createPlugin([], [$rates(), new Response(400, [], '{"Message":"Invalid order"}')], $history);
$response = $completeOrder($plugin);

$check($response['shipstation_order_id'] === '', 'A rejected order must not report a ShipStation order ID.');
$check(count($plugin->getProducts()->reduced) === 1 && count($plugin->getOrders()->emails) === 2, 'Stock and notifications must not depend on ShipStation accepting the order.');

// Looking up existing orders.
$history = [];
$plugin = $createPlugin([], [new Response(200, [], json_encode(['orders' => [$orderData], 'total' => 1])), new Response(200, [], '{"orders":[],"total":0}')], $history);
$shipStation = $plugin->getShipments()->getShipStation();
$order = $shipStation->getOrderBySnipcartInvoice('SNIP-1001');

$check($order instanceof ShipStationOrder && $order->orderId === 140335319, 'An existing ShipStation order must be found by its invoice number.');
$check($order->shipTo->city === 'Austin' && $order->weight->value === 500, 'Nested response data must populate its models.');
$check($order->items[0] instanceof OrderItem && $order->items[0]->options[0]->value === 'Large' && $order->items[1]->weight === null, 'Response items must populate their models.');
$check($shipStation->getOrderBySnipcartInvoice('SNIP-1002') === null, 'An order missing from ShipStation must return null.');

echo "Passed $checks ShipStation order regression checks on PHP " . PHP_VERSION . ".\n";
