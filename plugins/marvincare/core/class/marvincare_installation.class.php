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

require_once __DIR__ . '/marvincare_api.class.php';

class marvincare_installation extends eqLogic {

    public static $_widgetPossibility = [
        'custom' => true,
        'parameters' => [
            'showGraph' => ['name' => 'Afficher les graphiques', 'type' => 'checkbox', 'default' => '1']
        ]
    ];

    /**
     * Post-save: créer les commandes
     */
    public function postSave() {
        $this->createCommands();
    }

    /**
     * Créer les commandes de l'équipement
     */
    public function createCommands() {
        // === TEMPÉRATURES ===
        $this->createInfoCmd('supply_temperature', __('Température départ', __FILE__), 'numeric', '°C', [
            'generic_type' => 'TEMPERATURE',
            'historizeMode' => 'avg'
        ]);
        $this->createInfoCmd('return_temperature', __('Température retour', __FILE__), 'numeric', '°C', [
            'generic_type' => 'TEMPERATURE'
        ]);
        $this->createInfoCmd('outdoor_temperature', __('Température extérieure', __FILE__), 'numeric', '°C', [
            'generic_type' => 'TEMPERATURE'
        ]);
        $this->createInfoCmd('dhw_temperature', __('Température ECS', __FILE__), 'numeric', '°C', [
            'generic_type' => 'TEMPERATURE'
        ]);

        // === CHAUDIÈRE ===
        $this->createInfoCmd('burner_power', __('Puissance brûleur', __FILE__), 'numeric', '%');
        $this->createInfoCmd('heating_curve_slope', __('Pente courbe', __FILE__), 'numeric', '');
        $this->createInfoCmd('heating_curve_shift', __('Parallèle courbe', __FILE__), 'numeric', 'K');
        $this->createInfoCmd('operating_mode', __('Mode actuel', __FILE__), 'string', '', [
            'generic_type' => 'MODE_STATE'
        ]);

        // === STATUTS ===
        $this->createInfoCmd('heating_active', __('Chauffage actif', __FILE__), 'binary', '', [
            'generic_type' => 'HEATING_STATE'
        ]);
        $this->createInfoCmd('dhw_active', __('ECS active', __FILE__), 'binary', '');
        $this->createInfoCmd('connected', __('Connecté', __FILE__), 'binary', '', [
            'generic_type' => 'ONLINE'
        ]);
        $this->createInfoCmd('optimization_pending', __('Optimisation en attente', __FILE__), 'binary', '');
        $this->createInfoCmd('alert_active', __('Alerte active', __FILE__), 'binary', '', [
            'generic_type' => 'ALARM_STATE'
        ]);

        // === CONSOMMATION ===
        $this->createInfoCmd('consumption_today', __('Conso aujourd\'hui', __FILE__), 'numeric', 'kWh', [
            'generic_type' => 'CONSUMPTION',
            'historizeMode' => 'max'
        ]);
        $this->createInfoCmd('consumption_month', __('Conso ce mois', __FILE__), 'numeric', 'kWh');
        $this->createInfoCmd('consumption_year', __('Conso cette année', __FILE__), 'numeric', 'kWh');

        // === ÉCONOMIES ===
        $this->createInfoCmd('savings_euro_month', __('Économies € mois', __FILE__), 'numeric', '€', [
            'historizeMode' => 'max'
        ]);
        $this->createInfoCmd('savings_co2_month', __('CO2 évité mois', __FILE__), 'numeric', 'kg');
        $this->createInfoCmd('savings_percent', __('Économies %', __FILE__), 'numeric', '%');

        // === ACTIONS ===
        $this->createActionCmd('refresh', __('Rafraîchir', __FILE__), 'other');

        // Commandes de mode (Essential+)
        $this->createActionCmd('set_mode_auto', __('Mode Auto', __FILE__), 'other');
        $this->createActionCmd('set_mode_eco', __('Mode Éco', __FILE__), 'other');
        $this->createActionCmd('set_mode_comfort', __('Mode Confort', __FILE__), 'other');
        $this->createActionCmd('set_mode_away', __('Mode Absent', __FILE__), 'other');
        $this->createActionCmd('set_mode_vacation', __('Mode Vacances', __FILE__), 'other');

        // Sélecteur de mode
        $cmdMode = $this->createActionCmd('set_mode', __('Définir le mode', __FILE__), 'select');
        if ($cmdMode) {
            $modes = [
                'auto|' . __('Auto', __FILE__),
                'eco|' . __('Éco', __FILE__),
                'comfort|' . __('Confort', __FILE__),
                'away|' . __('Absent', __FILE__),
                'vacation|' . __('Vacances', __FILE__)
            ];
            $cmdMode->setConfiguration('listValue', implode(';', $modes));
            $cmdMode->save();
        }

        $this->createActionCmd('apply_optimization', __('Appliquer optimisation', __FILE__), 'other');
    }

    /**
     * Créer une commande info
     */
    private function createInfoCmd($logicalId, $name, $subType, $unite = '', $config = []) {
        $cmd = $this->getCmd('info', $logicalId);
        if (!is_object($cmd)) {
            $cmd = new marvincare_installationCmd();
            $cmd->setLogicalId($logicalId);
            $cmd->setEqLogic_id($this->getId());
            $cmd->setType('info');
            $cmd->setSubType($subType);
            $cmd->setName($name);
            $cmd->setUnite($unite);
            $cmd->setIsVisible(1);
            $cmd->setIsHistorized(isset($config['historizeMode']) ? 1 : 0);

            foreach ($config as $key => $value) {
                $cmd->setConfiguration($key, $value);
            }

            $cmd->save();
        }
        return $cmd;
    }

    /**
     * Créer une commande action
     */
    private function createActionCmd($logicalId, $name, $subType, $config = []) {
        $cmd = $this->getCmd('action', $logicalId);
        if (!is_object($cmd)) {
            $cmd = new marvincare_installationCmd();
            $cmd->setLogicalId($logicalId);
            $cmd->setEqLogic_id($this->getId());
            $cmd->setType('action');
            $cmd->setSubType($subType);
            $cmd->setName($name);
            $cmd->setIsVisible(1);

            foreach ($config as $key => $value) {
                $cmd->setConfiguration($key, $value);
            }

            $cmd->save();
        }
        return $cmd;
    }

    /**
     * Synchroniser les données depuis l'API
     */
    public function syncData() {
        $api = new marvincare_api();
        $installationId = $this->getConfiguration('installation_id');

        try {
            $data = $api->getInstallationData($installationId);

            // Températures
            $this->checkAndUpdateCmd('supply_temperature', $data['heating']['supply_temperature'] ?? null);
            $this->checkAndUpdateCmd('return_temperature', $data['heating']['return_temperature'] ?? null);
            $this->checkAndUpdateCmd('outdoor_temperature', $data['heating']['outdoor_temperature'] ?? null);
            $this->checkAndUpdateCmd('dhw_temperature', $data['dhw']['temperature'] ?? null);

            // Chaudière
            $this->checkAndUpdateCmd('burner_power', $data['heating']['burner_power'] ?? null);
            $this->checkAndUpdateCmd('heating_curve_slope', $data['heating']['heating_curve']['slope'] ?? null);
            $this->checkAndUpdateCmd('heating_curve_shift', $data['heating']['heating_curve']['shift'] ?? null);

            // Mode
            $this->checkAndUpdateCmd('operating_mode', $data['operating_mode'] ?? null);

            // Statuts
            $this->checkAndUpdateCmd('heating_active', ($data['heating']['active'] ?? false) ? 1 : 0);
            $this->checkAndUpdateCmd('dhw_active', ($data['dhw']['active'] ?? false) ? 1 : 0);
            $this->checkAndUpdateCmd('connected', ($data['device']['connected'] ?? false) ? 1 : 0);

            // Consommation
            $this->checkAndUpdateCmd('consumption_today', $data['consumption']['today']['heating_kwh'] ?? null);
            $this->checkAndUpdateCmd('consumption_month', $data['consumption']['month']['heating_kwh'] ?? null);
            $this->checkAndUpdateCmd('consumption_year', $data['consumption']['year']['heating_kwh'] ?? null);

            // Alertes
            $this->checkAndUpdateCmd('alert_active', !empty($data['alerts']) ? 1 : 0);

            // Recommandations
            $recommendations = $api->getRecommendations($installationId);
            $hasPending = !empty($recommendations['pending']);
            $this->checkAndUpdateCmd('optimization_pending', $hasPending ? 1 : 0);

            if ($hasPending) {
                $this->setConfiguration('pending_recommendations', json_encode($recommendations['pending']));
                $this->save();
            }

            log::add('marvincare', 'debug', 'Sync OK: ' . $this->getName());

        } catch (Exception $e) {
            log::add('marvincare', 'error', 'Erreur sync ' . $this->getName() . ': ' . $e->getMessage());
        }
    }

    /**
     * Synchroniser les métriques d'économies
     */
    public function syncMetrics() {
        $api = new marvincare_api();
        $installationId = $this->getConfiguration('installation_id');

        try {
            $metrics = $api->getMetrics($installationId, 'month');

            if (isset($metrics['savings'])) {
                $this->checkAndUpdateCmd('savings_euro_month', $metrics['savings']['euro'] ?? null);
                $this->checkAndUpdateCmd('savings_co2_month', $metrics['savings']['co2_kg'] ?? null);
            }

            if (isset($metrics['consumption'])) {
                $this->checkAndUpdateCmd('savings_percent', $metrics['consumption']['saved_percent'] ?? null);
            }

        } catch (Exception $e) {
            log::add('marvincare', 'error', 'Erreur metrics: ' . $e->getMessage());
        }
    }
}


class marvincare_installationCmd extends cmd {

    public function execute($_options = []) {
        $eqLogic = $this->getEqLogic();
        $api = new marvincare_api();
        $installationId = $eqLogic->getConfiguration('installation_id');

        switch ($this->getLogicalId()) {
            case 'refresh':
                $eqLogic->syncData();
                break;

            case 'set_mode':
                $mode = $_options['select'];
                $api->setOperatingMode($installationId, $mode);
                $eqLogic->checkAndUpdateCmd('operating_mode', $mode);
                break;

            case 'set_mode_auto':
            case 'set_mode_eco':
            case 'set_mode_comfort':
            case 'set_mode_away':
            case 'set_mode_vacation':
                $mode = str_replace('set_mode_', '', $this->getLogicalId());
                $api->setOperatingMode($installationId, $mode);
                $eqLogic->checkAndUpdateCmd('operating_mode', $mode);
                break;

            case 'apply_optimization':
                $recommendations = json_decode($eqLogic->getConfiguration('pending_recommendations'), true);
                if (!empty($recommendations[0])) {
                    $api->acknowledgeRecommendation($recommendations[0]['id'], 'applied');
                    $eqLogic->syncData();
                }
                break;
        }
    }
}
