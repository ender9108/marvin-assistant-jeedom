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

if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}

$plugin = plugin::byId('marvincare');
sendVarToJS('eqType', $plugin->getId());
?>

<form class="form-horizontal">
    <fieldset>
        <legend><i class="fas fa-key"></i> {{Authentification}}</legend>

        <div class="form-group">
            <label class="col-sm-3 control-label">
                {{Clé API Licence}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Trouvez votre clé API dans Marvin Care > Paramètres > Intégrations}}"></i></sup>
            </label>
            <div class="col-sm-5">
                <input type="password" class="configKey form-control" data-l1key="apiKey" placeholder="mc_live_xxxxxxxxxxxx">
            </div>
            <div class="col-sm-2">
                <a class="btn btn-default" id="bt_testApi"><i class="fas fa-plug"></i> {{Tester}}</a>
            </div>
        </div>

        <div class="form-group">
            <label class="col-sm-3 control-label">{{Statut}}</label>
            <div class="col-sm-5">
                <span id="api_status" class="label label-default">{{Non testé}}</span>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend><i class="fas fa-sync"></i> {{Synchronisation}}</legend>

        <div class="form-group">
            <label class="col-sm-3 control-label">{{Intervalle de rafraîchissement}}</label>
            <div class="col-sm-3">
                <select class="configKey form-control" data-l1key="refresh_interval">
                    <option value="5">5 {{minutes}}</option>
                    <option value="10">10 {{minutes}}</option>
                    <option value="15" selected>15 {{minutes}}</option>
                    <option value="30">30 {{minutes}}</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="col-sm-3 control-label">{{Remontée capteurs}}</label>
            <div class="col-sm-5">
                <input type="checkbox" class="configKey" data-l1key="enable_sensors" checked>
                {{Activer la synchronisation des capteurs de température}}
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend><i class="fas fa-bell"></i> {{Notifications}}</legend>

        <div class="form-group">
            <label class="col-sm-3 control-label">{{Commande de notification}}</label>
            <div class="col-sm-5">
                <div class="input-group">
                    <input type="text" class="configKey form-control roundedLeft" data-l1key="notification_cmd">
                    <span class="input-group-btn">
                        <a class="btn btn-default bt_selectCmd roundedRight" data-type="action"><i class="fas fa-list-alt"></i></a>
                    </span>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label class="col-sm-3 control-label">{{Types de notifications}}</label>
            <div class="col-sm-5">
                <label><input type="checkbox" class="configKey" data-l1key="notify_optimization" checked> {{Optimisations appliquées}}</label><br>
                <label><input type="checkbox" class="configKey" data-l1key="notify_alerts" checked> {{Alertes critiques}}</label><br>
                <label><input type="checkbox" class="configKey" data-l1key="notify_recommendations"> {{Recommandations (Community)}}</label>
            </div>
        </div>
    </fieldset>
</form>

<script>
$('#bt_testApi').on('click', function() {
    $.ajax({
        type: 'POST',
        url: 'plugins/marvincare/core/ajax/marvincare.ajax.php',
        data: {
            action: 'testApi',
            apiKey: $('.configKey[data-l1key="apiKey"]').val()
        },
        dataType: 'json',
        success: function(data) {
            if (data.state === 'ok') {
                $('#api_status').removeClass().addClass('label label-success').text('Connecté - ' + data.result.plan);
                $('#div_alert').showAlert({message: '{{Connexion réussie !}}', level: 'success'});
            } else {
                $('#api_status').removeClass().addClass('label label-danger').text('Erreur');
                $('#div_alert').showAlert({message: data.result, level: 'danger'});
            }
        },
        error: function(request, status, error) {
            $('#api_status').removeClass().addClass('label label-danger').text('Erreur');
            $('#div_alert').showAlert({message: '{{Erreur de connexion}}', level: 'danger'});
        }
    });
});

$('.bt_selectCmd').on('click', function() {
    var el = $(this).closest('.input-group').find('input');
    jeedom.cmd.getSelectModal({cmd: {type: 'action'}}, function(result) {
        el.val(result.human);
    });
});
</script>
