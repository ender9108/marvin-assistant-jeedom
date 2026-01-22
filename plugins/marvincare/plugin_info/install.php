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

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

/**
 * Installation du plugin
 */
function marvincare_install() {
    $cron = cron::byClassAndFunction('marvincare', 'cron5');
    if (!is_object($cron)) {
        $cron = new cron();
        $cron->setClass('marvincare');
        $cron->setFunction('cron5');
        $cron->setEnable(1);
        $cron->setDeamon(0);
        $cron->setSchedule('*/5 * * * *');
        $cron->save();
    }

    $cron = cron::byClassAndFunction('marvincare', 'cronHourly');
    if (!is_object($cron)) {
        $cron = new cron();
        $cron->setClass('marvincare');
        $cron->setFunction('cronHourly');
        $cron->setEnable(1);
        $cron->setDeamon(0);
        $cron->setSchedule('0 * * * *');
        $cron->save();
    }

    $cron = cron::byClassAndFunction('marvincare', 'cronDaily');
    if (!is_object($cron)) {
        $cron = new cron();
        $cron->setClass('marvincare');
        $cron->setFunction('cronDaily');
        $cron->setEnable(1);
        $cron->setDeamon(0);
        $cron->setSchedule('0 3 * * *');
        $cron->save();
    }

    // Configuration par défaut
    config::save('refresh_interval', 15, 'marvincare');
    config::save('enable_sensors', 1, 'marvincare');
    config::save('notify_optimization', 1, 'marvincare');
    config::save('notify_alerts', 1, 'marvincare');
    config::save('notify_recommendations', 0, 'marvincare');

    log::add('marvincare', 'info', 'Installation du plugin Marvin Care Smart Heat');
}

/**
 * Mise à jour du plugin
 */
function marvincare_update() {
    log::add('marvincare', 'info', 'Mise à jour du plugin Marvin Care Smart Heat');

    // Recréer les crons si nécessaire
    marvincare_install();

    // Rafraîchir les commandes de tous les équipements
    foreach (eqLogic::byType('marvincare_installation', true) as $eqLogic) {
        $eqLogic->save();
    }
}

/**
 * Désinstallation du plugin
 */
function marvincare_remove() {
    // Supprimer les crons
    $cron = cron::byClassAndFunction('marvincare', 'cron5');
    if (is_object($cron)) {
        $cron->remove();
    }

    $cron = cron::byClassAndFunction('marvincare', 'cronHourly');
    if (is_object($cron)) {
        $cron->remove();
    }

    $cron = cron::byClassAndFunction('marvincare', 'cronDaily');
    if (is_object($cron)) {
        $cron->remove();
    }

    log::add('marvincare', 'info', 'Désinstallation du plugin Marvin Care Smart Heat');
}
