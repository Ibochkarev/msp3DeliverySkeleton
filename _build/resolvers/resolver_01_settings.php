<?php

/**
 * Resolver: create msp3deliveryskeleton namespace.
 *
 * System settings are packaged as vehicles by _build/build.php from
 * _build/elements/settings.php; this resolver does not duplicate them.
 */

use xPDO\Transport\xPDOTransport;

/** @var xPDOTransport $transport */
if (!$transport->xpdo || !($transport instanceof xPDOTransport)) {
    return true;
}

$modx = $transport->xpdo;

if ($options[xPDOTransport::PACKAGE_ACTION] === xPDOTransport::ACTION_UNINSTALL) {
    $modx->removeCollection('modSystemSetting', ['namespace' => 'msp3deliveryskeleton']);

    return true;
}

if (
    $options[xPDOTransport::PACKAGE_ACTION] !== xPDOTransport::ACTION_INSTALL
    && $options[xPDOTransport::PACKAGE_ACTION] !== xPDOTransport::ACTION_UPGRADE
) {
    return true;
}

$ns = $modx->getObject('modNamespace', ['name' => 'msp3deliveryskeleton']);
if (!$ns) {
    $ns = $modx->newObject('modNamespace');
    $ns->set('name', 'msp3deliveryskeleton');
    $ns->set('path', '{core_path}components/msp3deliveryskeleton/');
    $ns->set('assets_path', '{assets_path}components/msp3deliveryskeleton/');
    $ns->save();
}

return true;
