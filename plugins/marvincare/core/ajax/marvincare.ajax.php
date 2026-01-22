<?php
/* This file is part of Jeedom.
 *
 * Jeedom is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Jeedom is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
 */

try {
    require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
    include_file('core', 'authentification', 'php');

    if (!isConnect('admin')) {
        throw new Exception(__('401 - Accès non autorisé', __FILE__));
    }

    ajax::init();

    if (init('action') === 'testApi') {
        $apiKey = init('apiKey');
        $api = new marvincare_api($apiKey);

        try {
            $license = $api->validateLicense();
            ajax::success([
                'valid' => true,
                'plan' => $license['subscription']['plan'],
                'installations' => count($license['installations'])
            ]);
        } catch (Exception $e) {
            ajax::error($e->getMessage());
        }
    }

    if (init('action') === 'getInstallations') {
        $api = new marvincare_api();
        ajax::success($api->getInstallations());
    }

    if (init('action') === 'syncInstallation') {
        $eqLogicId = init('eqLogic_id');
        $eqLogic = eqLogic::byId($eqLogicId);
        if (!is_object($eqLogic) || $eqLogic->getEqType_name() !== 'marvincare_installation') {
            throw new Exception(__('Équipement introuvable', __FILE__));
        }
        $eqLogic->syncData();
        ajax::success();
    }

    if (init('action') === 'getAvailableSensors') {
        ajax::success(marvincare::getAvailableTemperatureSensors());
    }

    if (init('action') === 'saveSensorMapping') {
        $mapping = json_decode(init('mapping'), true);
        config::save('sensor_mapping', $mapping, 'marvincare');
        ajax::success();
    }

    if (init('action') === 'getSensorMapping') {
        $mapping = config::byKey('sensor_mapping', 'marvincare', []);
        ajax::success($mapping);
    }

    if (init('action') === 'getConsumptionHistory') {
        $installationId = init('installation_id');
        $days = init('days', 30);
        $api = new marvincare_api();

        $data = $api->getMetrics($installationId, 'custom', ['days' => $days]);
        ajax::success($data);
    }

    if (init('action') === 'getRecommendations') {
        $installationId = init('installation_id');
        $api = new marvincare_api();

        $data = $api->getRecommendations($installationId);
        ajax::success($data);
    }

    if (init('action') === 'acknowledgeRecommendation') {
        $recommendationId = init('recommendation_id');
        $action = init('recommendation_action');
        $api = new marvincare_api();

        $result = $api->acknowledgeRecommendation($recommendationId, $action);
        ajax::success($result);
    }

    throw new Exception(__('Aucune méthode correspondante', __FILE__));

} catch (Exception $e) {
    ajax::error(displayException($e), $e->getCode());
}
