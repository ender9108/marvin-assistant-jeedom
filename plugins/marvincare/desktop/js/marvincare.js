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

/* Plugin Marvin Care Smart Heat - JavaScript */

/**
 * Rafraîchir la liste des installations depuis l'API
 */
$('#bt_refreshInstallations').on('click', function() {
    $.ajax({
        type: 'POST',
        url: 'plugins/marvincare/core/ajax/marvincare.ajax.php',
        data: { action: 'getInstallations' },
        dataType: 'json',
        success: function(data) {
            if (data.state === 'ok') {
                var $select = $('.eqLogicAttr[data-l2key="installation_id"]');
                $select.empty().append('<option value="">{{Sélectionner...}}</option>');

                data.result.forEach(function(inst) {
                    $select.append(
                        $('<option>')
                            .val(inst.id)
                            .text(inst.name + ' - ' + inst.device.manufacturer + ' ' + inst.device.model)
                            .data('manufacturer', inst.device.manufacturer)
                            .data('model', inst.device.model)
                    );
                });

                $('#div_alert').showAlert({message: '{{Installations rafraîchies}}', level: 'success'});
            } else {
                $('#div_alert').showAlert({message: data.result, level: 'danger'});
            }
        },
        error: function(request, status, error) {
            $('#div_alert').showAlert({message: '{{Erreur de connexion à l\'API}}', level: 'danger'});
        }
    });
});

/**
 * Mettre à jour les infos fabricant/modèle lors de la sélection
 */
$('.eqLogicAttr[data-l2key="installation_id"]').on('change', function() {
    var $selected = $(this).find('option:selected');
    $('.eqLogicAttr[data-l2key="manufacturer"]').text($selected.data('manufacturer') || '');
    $('.eqLogicAttr[data-l2key="model"]').text($selected.data('model') || '');
});

/**
 * Synchroniser maintenant
 */
$('#bt_syncNow').on('click', function() {
    var eqLogicId = $('.eqLogicAttr[data-l1key="id"]').value();
    if (!eqLogicId) {
        $('#div_alert').showAlert({message: '{{Veuillez d\'abord sauvegarder l\'équipement}}', level: 'warning'});
        return;
    }

    $.ajax({
        type: 'POST',
        url: 'plugins/marvincare/core/ajax/marvincare.ajax.php',
        data: {
            action: 'syncInstallation',
            eqLogic_id: eqLogicId
        },
        dataType: 'json',
        success: function(data) {
            if (data.state === 'ok') {
                $('#div_alert').showAlert({message: '{{Synchronisation effectuée}}', level: 'success'});
                // Rafraîchir l'affichage
                $('.eqLogicDisplayCard[data-eqLogic_id="' + eqLogicId + '"]').click();
            } else {
                $('#div_alert').showAlert({message: data.result, level: 'danger'});
            }
        },
        error: function(request, status, error) {
            $('#div_alert').showAlert({message: '{{Erreur lors de la synchronisation}}', level: 'danger'});
        }
    });
});

/**
 * Ajouter une commande au tableau
 */
function addCmdToTable(_cmd) {
    if (!isset(_cmd)) {
        var _cmd = {configuration: {}};
    }
    if (!isset(_cmd.configuration)) {
        _cmd.configuration = {};
    }

    var tr = '<tr class="cmd" data-cmd_id="' + init(_cmd.id) + '">';
    tr += '<td class="hidden-xs">';
    tr += '<span class="cmdAttr" data-l1key="id"></span>';
    tr += '</td>';
    tr += '<td>';
    tr += '<input class="cmdAttr form-control input-sm" data-l1key="name" placeholder="{{Nom}}">';
    tr += '</td>';
    tr += '<td>';
    tr += '<span class="cmdAttr" data-l1key="type"></span> / ';
    tr += '<span class="cmdAttr" data-l1key="subType"></span>';
    tr += '</td>';
    tr += '<td>';
    tr += '<span class="cmdAttr" data-l1key="htmlstate"></span>';
    tr += '</td>';
    tr += '<td>';
    tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible" checked> {{Afficher}}</label> ';
    tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized"> {{Historiser}}</label>';
    tr += '</td>';
    tr += '<td>';
    if (is_numeric(_cmd.id)) {
        tr += '<a class="btn btn-default btn-xs cmdAction" data-action="configure"><i class="fas fa-cogs"></i></a> ';
        tr += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fas fa-rss"></i> {{Tester}}</a> ';
    }
    tr += '<i class="fas fa-minus-circle pull-right cmdAction cursor" data-action="remove" title="{{Supprimer}}"></i>';
    tr += '</td>';
    tr += '</tr>';

    $('#table_cmd tbody').append(tr);
    var $tr = $('#table_cmd tbody tr').last();
    jeedom.eqLogic.buildSelectCmd({
        id: $('.eqLogicAttr[data-l1key="id"]').value(),
        filter: {type: 'info'},
        error: function(error) {
            $('#div_alert').showAlert({message: error.message, level: 'danger'});
        },
        success: function(result) {
            $tr.setValues(_cmd, '.cmdAttr');
        }
    });
}

/**
 * Callback lors du chargement d'un équipement
 */
function printEqLogic(_eqLogic) {
    // Charger la liste des installations si vide
    var $select = $('.eqLogicAttr[data-l2key="installation_id"]');
    if ($select.find('option').length <= 1) {
        $('#bt_refreshInstallations').click();
    }
}
