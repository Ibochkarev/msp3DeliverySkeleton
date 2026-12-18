<?php

/**
 * Encryption Resolver for MODX Revolution 3.x
 *
 * @var xPDO\Transport\xPDOTransport $transport
 * @var array $options
 */

use xPDO\Transport\xPDOTransport;
use xPDO\xPDO;

if (!defined('COMPONENT_NAME')) {
    define('COMPONENT_NAME', 'msp3deliveryskeleton');
}

$success = true;

if ($transport->xpdo) {
    $action = $options[xPDOTransport::PACKAGE_ACTION];
    $handled = [
        xPDOTransport::ACTION_INSTALL,
        xPDOTransport::ACTION_UPGRADE,
        xPDOTransport::ACTION_UNINSTALL,
    ];
    if (in_array($action, $handled, true)) {
        $vehiclePath = MODX_CORE_PATH . 'components/' . COMPONENT_NAME . '/Transport/EncryptedVehicle.php';
        if (!file_exists($vehiclePath)) {
            $vehiclePath = MODX_CORE_PATH . 'components/' . COMPONENT_NAME . '/src/Transport/EncryptedVehicle.php';
        }
        if (file_exists($vehiclePath)) {
            require_once $vehiclePath;
            $transport->xpdo->log(
                xPDO::LOG_LEVEL_INFO,
                '[' . COMPONENT_NAME . '] EncryptedVehicle loaded for ' . $action
            );
        } elseif ($action !== xPDOTransport::ACTION_UNINSTALL) {
            $transport->xpdo->log(
                xPDO::LOG_LEVEL_ERROR,
                '[' . COMPONENT_NAME . '] EncryptedVehicle class not found: ' . $vehiclePath
            );
            $success = false;
        }
    }
}

return $success;
