<?php
namespace verbb\snipcart\controllers;

use craft\web\Controller;

abstract class BaseCpController extends Controller
{
    // Public Methods
    // =========================================================================

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // These controllers use the store's secret Snipcart API key, so only control panel users with access to the plugin can reach them.
        $this->requireCpRequest();
        $this->requirePermission('accessPlugin-snipcart');

        return true;
    }
}
