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

class marvincare_api {

    private static $baseUrl = 'https://api.marvin-care.com/api/v1';
    private $apiKey;
    private $timeout = 30;

    public function __construct($apiKey = null) {
        $this->apiKey = $apiKey ?: config::byKey('apiKey', 'marvincare');
    }

    /**
     * Valider la clé API
     */
    public function validateLicense(): array {
        $response = $this->request('POST', '/license/validate');

        if (!$response['valid']) {
            throw new Exception(__('Clé API invalide', __FILE__));
        }

        return $response;
    }

    /**
     * Récupérer les installations
     */
    public function getInstallations(): array {
        $license = $this->validateLicense();
        return $license['installations'] ?? [];
    }

    /**
     * Récupérer les données d'une installation
     */
    public function getInstallationData(string $installationId): array {
        return $this->request('GET', "/installations/{$installationId}/data");
    }

    /**
     * Récupérer les métriques
     */
    public function getMetrics(string $installationId, string $period = 'month', array $params = []): array {
        $queryParams = array_merge(['period' => $period], $params);
        return $this->request('GET', "/installations/{$installationId}/metrics", $queryParams);
    }

    /**
     * Récupérer les recommandations
     */
    public function getRecommendations(string $installationId): array {
        return $this->request('GET', "/installations/{$installationId}/recommendations");
    }

    /**
     * Changer le mode de fonctionnement
     */
    public function setOperatingMode(string $installationId, string $mode): array {
        return $this->request('POST', "/installations/{$installationId}/mode", ['mode' => $mode]);
    }

    /**
     * Envoyer les données des capteurs
     */
    public function sendSensorData(string $installationId, array $readings): array {
        return $this->request('POST', '/sensors/batch-update', [
            'installation_id' => $installationId,
            'timestamp' => date('c'),
            'readings' => $readings
        ]);
    }

    /**
     * Valider une recommandation
     */
    public function acknowledgeRecommendation(string $recommendationId, string $action): array {
        return $this->request('POST', "/recommendations/{$recommendationId}/acknowledge", ['action' => $action]);
    }

    /**
     * Exécuter une requête API
     */
    private function request(string $method, string $endpoint, array $data = []): array {
        $url = self::$baseUrl . $endpoint;

        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: Jeedom-MarvinCare/1.0'
            ]
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception(__('Erreur de connexion: ', __FILE__) . $error);
        }

        $decoded = json_decode($response, true);

        if ($httpCode === 401) {
            throw new Exception(__('Clé API invalide ou révoquée', __FILE__));
        }

        if ($httpCode === 403) {
            $errorCode = $decoded['error'] ?? 'unknown';
            if ($errorCode === 'subscription_expired') {
                throw new Exception(__('Abonnement expiré', __FILE__));
            }
            throw new Exception(__('Accès refusé: ', __FILE__) . $errorCode);
        }

        if ($httpCode === 429) {
            throw new Exception(__('Limite d\'appels API atteinte', __FILE__));
        }

        if ($httpCode >= 400) {
            throw new Exception(__('Erreur API: ', __FILE__) . ($decoded['message'] ?? $httpCode));
        }

        return $decoded;
    }
}
