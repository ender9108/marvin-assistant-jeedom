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
require_once __DIR__ . '/marvincare_installation.class.php';

class marvincare extends eqLogic {

    /*     * ***********************Methode static************************* */

    /**
     * Fonction exécutée toutes les 5 minutes
     */
    public static function cron5() {
        $refreshInterval = config::byKey('refresh_interval', 'marvincare', 15);
        $minute = intval(date('i'));

        if ($minute % $refreshInterval !== 0) {
            return;
        }

        log::add('marvincare', 'debug', 'Démarrage synchronisation périodique');

        foreach (eqLogic::byType('marvincare_installation', true) as $eqLogic) {
            try {
                $eqLogic->syncData();
            } catch (Exception $e) {
                log::add('marvincare', 'error', 'Erreur sync ' . $eqLogic->getName() . ': ' . $e->getMessage());
            }
        }

        // Sync capteurs si activé
        if (config::byKey('enable_sensors', 'marvincare', true)) {
            self::syncAllSensors();
        }
    }

    /**
     * Fonction exécutée toutes les heures
     */
    public static function cronHourly() {
        foreach (eqLogic::byType('marvincare_installation', true) as $eqLogic) {
            $eqLogic->syncMetrics();
        }
    }

    /**
     * Fonction exécutée tous les jours
     */
    public static function cronDaily() {
        $api = new marvincare_api();
        try {
            $license = $api->validateLicense();
            config::save('subscription_plan', $license['subscription']['plan'], 'marvincare');
            config::save('subscription_expires', $license['subscription']['expires_at'] ?? null, 'marvincare');
            log::add('marvincare', 'info', 'Licence vérifiée: ' . $license['subscription']['plan']);
        } catch (Exception $e) {
            log::add('marvincare', 'error', 'Erreur vérification licence: ' . $e->getMessage());
        }
    }

    /**
     * Synchroniser tous les capteurs configurés
     */
    public static function syncAllSensors() {
        $mapping = config::byKey('sensor_mapping', 'marvincare', []);
        if (empty($mapping)) {
            return;
        }

        $api = new marvincare_api();

        foreach (eqLogic::byType('marvincare_installation', true) as $installation) {
            $installationId = $installation->getConfiguration('installation_id');
            $readings = [];

            foreach ($mapping as $sensor) {
                if (!isset($sensor['enabled']) || !$sensor['enabled']) {
                    continue;
                }

                $cmd = cmd::byId($sensor['cmd_id']);
                if (!is_object($cmd)) {
                    continue;
                }

                $value = $cmd->execCmd();
                if ($value === null || $value === '') {
                    continue;
                }

                $readings[] = [
                    'sensor_id' => $sensor['marvin_sensor_id'],
                    'value' => floatval($value)
                ];
            }

            if (!empty($readings)) {
                try {
                    $api->sendSensorData($installationId, $readings);
                    log::add('marvincare', 'debug', 'Sync capteurs: ' . count($readings) . ' envoyés');
                } catch (Exception $e) {
                    log::add('marvincare', 'error', 'Erreur sync capteurs: ' . $e->getMessage());
                }
            }
        }
    }

    /**
     * Récupérer tous les capteurs de température disponibles
     */
    public static function getAvailableTemperatureSensors(): array {
        $sensors = [];

        // Par generic_type
        $cmds = cmd::byGenericType('TEMPERATURE');
        foreach ($cmds as $cmd) {
            if ($cmd->getType() === 'info' && $cmd->getSubType() === 'numeric') {
                $eqLogic = $cmd->getEqLogic();
                $sensors[] = [
                    'cmd_id' => $cmd->getId(),
                    'cmd_name' => $cmd->getName(),
                    'eqLogic_name' => $eqLogic->getName(),
                    'object_name' => $eqLogic->getObject() ? $eqLogic->getObject()->getName() : '',
                    'humanName' => $cmd->getHumanName(),
                    'value' => $cmd->execCmd()
                ];
            }
        }

        // Par unité °C
        $allCmds = cmd::searchConfiguration('unite":"°C');
        foreach ($allCmds as $cmd) {
            $exists = array_filter($sensors, fn($s) => $s['cmd_id'] === $cmd->getId());
            if (empty($exists) && $cmd->getType() === 'info' && $cmd->getSubType() === 'numeric') {
                $eqLogic = $cmd->getEqLogic();
                $sensors[] = [
                    'cmd_id' => $cmd->getId(),
                    'cmd_name' => $cmd->getName(),
                    'eqLogic_name' => $eqLogic->getName(),
                    'object_name' => $eqLogic->getObject() ? $eqLogic->getObject()->getName() : '',
                    'humanName' => $cmd->getHumanName(),
                    'value' => $cmd->execCmd()
                ];
            }
        }

        return $sensors;
    }

    /**
     * Envoyer une notification
     */
    public static function sendNotification(string $type, string $title, string $message, array $data = []): void {
        $notifyTypes = [
            'optimization_applied' => 'notify_optimization',
            'recommendation' => 'notify_recommendations',
            'alert_critical' => 'notify_alerts',
        ];

        $configKey = $notifyTypes[$type] ?? null;
        if ($configKey && !config::byKey($configKey, 'marvincare', true)) {
            return;
        }

        $cmdId = config::byKey('notification_cmd', 'marvincare');
        if (!$cmdId) {
            return;
        }

        $cmd = cmd::byId($cmdId);
        if (!is_object($cmd)) {
            return;
        }

        try {
            $cmd->execCmd(['title' => $title, 'message' => $message]);
            log::add('marvincare', 'info', "Notification: {$title}");
        } catch (Exception $e) {
            log::add('marvincare', 'error', 'Erreur notification: ' . $e->getMessage());
        }

        event::add('marvincare::notification', [
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data
        ]);
    }
}
