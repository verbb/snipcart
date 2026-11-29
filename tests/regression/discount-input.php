<?php

$vendor = getenv('VERBB_TEST_VENDOR') ?: dirname(__DIR__, 2) . '/vendor';
require $vendor . '/autoload.php';
require_once $vendor . '/yiisoft/yii2/Yii.php';
require_once $vendor . '/craftcms/cms/src/Craft.php';

// Load the controllers from this checkout, in case the vendor folder holds an installed copy of the plugin.
foreach (['BaseCpController', 'DiscountsController'] as $controller) {
    if (!class_exists('verbb\\snipcart\\controllers\\' . $controller, false)) {
        require dirname(__DIR__, 2) . '/src/controllers/' . $controller . '.php';
    }
}

use verbb\snipcart\controllers\DiscountsController;
use verbb\snipcart\models\snipcart\Discount;

use yii\base\Behavior;

class DiscountInputTestBehavior extends Behavior
{
}

$checks = 0;
$check = static function(bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $checks++;
};

$attributes = (new ReflectionClassConstant(DiscountsController::class, 'CREATE_ATTRIBUTES'))->getValue();

$post = [
    'CRAFT_CSRF_TOKEN' => 'token',
    'action' => 'snipcart/discounts/save',
    'name' => 'Spring sale',
    'trigger' => Discount::TRIGGER_CODE,
    'code' => 'SPRING',
    'type' => Discount::TYPE_RATE,
    'rate' => 10,
    'as extra' => ['class' => DiscountInputTestBehavior::class],
    'on beforeValidate' => 'trim',
    'discountId' => 'existing',
];

$params = array_intersect_key($post, array_flip($attributes));
$check(array_keys($params) === ['name', 'trigger', 'code', 'type', 'rate'], 'Only control panel form fields may reach the discount model.');

$discount = new Discount($params);
$check($discount->getBehavior('extra') === null, 'Request input must not attach behaviors to a discount.');
$check($discount->discountId === null, 'Request input must not set read-only API properties.');
$check($discount->name === 'Spring sale' && $discount->rate === 10.0, 'Form fields must still populate the discount.');
$check($discount->validate(), 'A discount built from form fields must still validate.');

echo "Passed $checks discount input regression checks on PHP " . PHP_VERSION . ".\n";
