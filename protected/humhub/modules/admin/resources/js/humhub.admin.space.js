humhub.module('admin.space', function (module, require, $) {
    var modal = require('ui.modal');
    var i18n = require('i18n');

    module.requiredI18nCategories = ['AdminModule.space'];

    /**
     * A private Space cannot be joined freely and has no public content: with the private default
     * visibility the two dependent fields show their private value and are locked (a disabled field
     * is not sent, the stored settings are kept). The value a field had before is kept in
     * `data-unlocked-value` and shown again when the fields are unlocked.
     */
    var changeDefaultVisibility = function (event) {
        var isPrivate = event.$trigger.val() === '0';

        event.$trigger.closest('form')
            .find('#spacesettingsform-defaultjoinpolicy, #spacesettingsform-defaultcontentvisibility')
            .each(function () {
                var $field = $(this);
                var unlockedValue = $field.attr('data-unlocked-value');

                if (isPrivate) {
                    if (unlockedValue === undefined) {
                        $field.attr('data-unlocked-value', $field.val());
                    }
                    $field.val('0').prop('disabled', true);
                } else {
                    if (unlockedValue !== undefined) {
                        $field.val(unlockedValue).removeAttr('data-unlocked-value');
                    }
                    $field.prop('disabled', false);
                }
            });
    };

    var restrictTopicCreation = function (event) {
        if (!event.$target.is(':checked')) {
            var options = {
                'header': i18n.t('AdminModule.space', 'Convert Space Topics'),
                'body': i18n.t('AdminModule.space', 'All existing Space Topics will be converted to Global Topics.'),
                'confirmText': i18n.t('AdminModule.space', 'Convert')
            };

            modal.confirm(options).then(function (confirmed) {
                if (!confirmed) {
                    event.$target.prop('checked', true);
                }
            })
        }
    };

    module.export({
        changeDefaultVisibility: changeDefaultVisibility,
        restrictTopicCreation: restrictTopicCreation,
    });
});
