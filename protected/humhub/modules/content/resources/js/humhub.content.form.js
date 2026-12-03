/**
 * Core module for managing Streams and StreamItems
 * @type Function
 */
humhub.module('content.form', function (module, require, $) {

    var CREATE_FORM_ROOT_SELECTOR = '#contentFormBody';
    var CREATE_FORM_ROOT_SELECTOR_MODAL = CREATE_FORM_ROOT_SELECTOR + 'Modal';

    var object = require('util').object;
    var client = require('client');
    var event = require('event');
    var Widget = require('ui.widget').Widget;
    var loader = require('ui.loader');
    var modal = require('ui.modal');
    var additions = require('ui.additions');
    var i18n = require('i18n');

    var instance;

    module.requiredI18nCategories = ['ContentModule.base'];

    var CreateForm = function (node) {
        Widget.call(this, node);
    };

    object.inherits(CreateForm, Widget);

    CreateForm.prototype.init = function () {
        this.isModal = this.$.is(CREATE_FORM_ROOT_SELECTOR_MODAL)

        if (!this.isModal) {
            this.$.hide();
            this.menu = this.$.parent().prev('#contentFormMenu'); // #contentFormMenuModal doesn't exist
            // Hide options by default
            this.$.find('.contentForm_options').hide();
        }

        this.setDefaultVisibility();
        this.$.fadeIn('fast');
        if (!this.isModal) {
            this.showMenu();
        }

        if (!module.config['disabled']) {
            // The form expands on a click and when the keyboard focus enters it (Tab into the editor)
            this.$.on('click.humhub:content:form dragover.humhub:content:form focusin.humhub:content:form', function (evt) {
                // Prevent fading in for topic remove button clicks
                if ($(evt.target).closest('.topic-remove-label').length) {
                    return;
                }

                if (!this.isModal) {
                    this.$.find('.contentForm_options').fadeIn();
                    // The keyboard focus stays where the user put it (docs/ui/keyboard.md, "Moving the focus")
                    this.expandFields(evt.type !== 'focusin');
                }
            }.bind(this));
        } else {
            this.$.find('.humhub-ui-richtext').trigger('disable');
        }

        this.initFileUpload();
    };

    // A post can't be sent while its files are still uploading: the submit button waits for the uploads of the
    // attachments and of the richtext
    CreateForm.prototype.initFileUpload = function () {
        require('file').lockFormWhileUploading(this.$, this.getSubmitButton());
    };

    CreateForm.prototype.getSubmitButton = function () {
        return $('#post_submit_button' + (this.isModal ? '_modal' : ''));
    };

    CreateForm.prototype.showMenu = function () {
        this.menu.find('li,a').removeClass('active');
        const firstMenuWithForm = this.menu.find('a[data-action-click=loadForm]:eq(0)');
        if (firstMenuWithForm.length) {
            firstMenuWithForm.addClass('active')
                .parent().addClass('active');
        }
        this.menu.show();
    }

    /**
     * Expands the create form: marks it as expanded (which reveals the fixed
     * editor toolbar, see `.content-form-body` in _stream.scss) and reveals
     * additional fields hidden until the user starts interacting with the form
     * (e.g. the post title).
     *
     * @param {boolean} [focusFirst=true] whether the first revealed text field takes the focus
     */
    CreateForm.prototype.expandFields = function (focusFirst) {
        this.$.addClass('contentForm-expanded');

        var $fields = this.$.find('[data-content-form-expand]:hidden');
        if (!$fields.length) {
            return;
        }

        $fields.fadeIn();
        if (focusFirst !== false) {
            this.$.find('input[type=text], textarea').first().trigger('focus');
        }
    };

    CreateForm.prototype.submit = function (evt) {
        // An image without the description the administration requires: its file list says which
        if (!require('file').checkAltTexts(this.$)) {
            evt.finish();
            return;
        }

        this.$.find('.nav-pills, .fileinput-button').hide();
        this.$.find('.invalid-feedback').html('');
        this.$.find('.is-invalid').removeClass('is-invalid');

        var that = this;
        evt.block = 'manual';
        event.trigger('humhub:content:beforeSubmit', this);
        client.submit(evt).then(function (response) {
            that.$.find(".nav-pills, .fileinput-button").show();
            that.$.find('.contentForm_options .nav-pills, .fileinput-button').show();
            if (!response.errors) {
                event.trigger('humhub:content:newEntry', response.output, this);
                event.trigger('humhub:content:afterSubmit', response.output, this);
                if ($('#share-intend-modal').length) {
                    // The form is not reset, so its sent text must not come back as a draft
                    that.$.find('.humhub-ui-richtext').trigger('discardBackup');
                    modal.global.close();
                    // If the dashboard stream is not displayed on the current page, redirect to the content container, to make sure the user sees the new content
                    if (response.url && !$('.dashboard-wall-stream').length) {
                        client.pjax.redirect(module.config.redirectToContentContainerUrl.replace('the-content-id', response.data.id));
                    }
                } else {
                    that.resetForm();
                }
            } else {
                that.handleError(response);
            }
        }).catch(function (e) {
            module.log.error(e, true);
        }).finally(function () {
            evt.finish();
        });
    };

    /**
     * Todo: this is post form only, this needs to be added to post module perhaps by calling $form.trigger('humhub:form:clear');
     *
     * As the form for share intend is in a modal, we don't need to reset it
     *
     * @returns {undefined}
     */
    CreateForm.prototype.resetForm = function () {
        // Reset Form (Empty State)
        this.$.removeClass('contentForm-expanded');
        this.$.find('.contentForm_options').hide();
        this.$.find('[data-content-form-expand]').hide();
        var $contentForm = this.$.find('.contentForm');
        $contentForm.filter(':text').val('');
        $contentForm.filter('textarea').val('').trigger('autosize.resize');
        $contentForm.attr('checked', false);

        this.$.find('form').trigger('reset');

        this.resetSettingInputs();
        this.setDefaultVisibility();
        this.resetFilePreview();
        this.resetFileUpload();
        this.resetState();

        this.$.find('.humhub-ui-richtext').trigger('clear');
    };

    CreateForm.prototype.resetSettingInputs = function () {
        // The pickers follow the form's reset (see resetForm()).
        this.$.find('.notifyUserContainer').hide();
        $('#postTopicContainer' + (this.isModal ? 'Modal' : '')).hide();
    };

    // Focuses the input of the picker on the given `<select>`.
    var focusPicker = function (selector) {
        $(selector).next('.picker-host').find('.picker-input').trigger('focus');
    };

    CreateForm.prototype.resetFilePreview = function () {
        var preview = Widget.instance($('#contentFormFiles_preview' + (this.isModal ? 'Modal' : '')));
        if (preview) {
            preview.reset();
        }
    };

    CreateForm.prototype.resetFileUpload = function () {
        // Must target the file.Upload widget itself ('#contentFormFiles'), not the progress
        // bar widget - only Upload.reset() removes the stale hidden fileList[] inputs.
        var upload = Widget.instance($('#contentFormFiles' + (this.isModal ? 'Modal' : '')));
        if (upload) {
            upload.reset();
        }
        this.getSubmitButton().prop('disabled', false);
        require('file').unlockSubmit(this.getSubmitButton());
    };

    CreateForm.prototype.handleError = function (response) {
        const that = this;
        const modelField = that.$.find('[class]').filter(function() {
            return this.className.split(/\s+/).some(c => c.startsWith('field-'));
        }).first();

        const model = modelField.length ? modelField.attr('class').replace(/^.+field-([^-]+).+$/, '$1') : null;
        if (model) {
            $.each(response.errors, function (fieldName, errorMessages) {
                var fieldSelector = '.field-' + model + '-' + fieldName;
                var inputSelector = '.field-contentForm_' + fieldName;
                var multiInputSelector = '[name="' + fieldName + '[]"]';
                that.$.find(fieldSelector + ' .form-control,' + inputSelector + '_input, ' + inputSelector + ' .picker-field, ' + multiInputSelector)
                    .addClass('is-invalid');
                that.$.find(fieldSelector + ', ' + inputSelector + ', ' + inputSelector + '_input, ' + multiInputSelector)
                    .find('.invalid-feedback:first').html(errorMessages.join('<br>'));
            });
        }
    };

    CreateForm.prototype.getForm = function () {
        return this.$.find('form:visible');
    };

    CreateForm.prototype.changeVisibility = function () {
        // The badge shows it next to the menu, a screen reader is told (WCAG 4.1.3)
        if (!this.$.find('.contentForm_visibility').prop('checked')) {
            this.setPublicVisibility();
            require('ui.status').announce(i18n.t('ContentModule.base', 'The content will be public.'));
        } else {
            this.setPrivateVisibility();
            require('ui.status').announce(i18n.t('ContentModule.base', 'The content will be private.'));
        }
    };

    CreateForm.prototype.setDefaultVisibility = function () {
        if (module.config['defaultVisibility']) {
            this.setPublicVisibility();
        } else {
            this.setPrivateVisibility();
        }
    };

    CreateForm.prototype.setPublicVisibility = function () {
        this.$.find('.contentForm_visibility').prop("checked", true);
        this.$.find('.contentForm_visibility_entry').html('<i class="ti ti-lock"></i>' + i18n.t('ContentModule.base', 'Change to "Private"'));
        this.$.find('.badge-public').removeClass('d-none');
    };

    CreateForm.prototype.setPrivateVisibility = function () {
        this.$.find('.contentForm_visibility').prop("checked", false);
        this.$.find('.contentForm_visibility_entry').html('<i class="ti ti-lock-open"></i>' + i18n.t('ContentModule.base', 'Change to "Public"'));
        this.$.find('.badge-public').addClass('d-none');
    };

    CreateForm.prototype.notifyUser = function () {
        this.$.find('.notifyUserContainer').show();
        focusPicker('#notifyUserInput' + (this.isModal ? 'Modal' : ''));
    };

    CreateForm.prototype.setTopics = function () {
        $('#postTopicContainer' + (this.isModal ? 'Modal' : '')).show();
        focusPicker('#postTopicInput' + (this.isModal ? 'Modal' : ''));
    };

    CreateForm.prototype.changeState = function (state, title, buttonTitle) {
        const stateInput = this.$.find('input[name=state]');
        let stateLabel = this.$.find('.badge-content-state');
        const button = $('#post_submit_button' + (this.isModal ? '_modal' : ''));

        if (!stateLabel.length) {
            stateLabel = $('<span>').addClass('badge text-bg-warning badge-content-state');
            this.$.find('.badge-container').append(stateLabel);
        }

        if (stateInput.data('initial') === undefined) {
            stateInput.data('initial', {
                state: stateInput.val(),
                buttonTitle: button.html()
            });
        }

        if (typeof (state) === 'object') {
            buttonTitle = state.$target.data('button-title');
            title = state.$target.data('state-title');
            state = state.$target.data('state');
            if (stateInput.val() == state) {
                return this.resetState();
            }
        }

        stateInput.val(state);
        stateLabel.show().html(title);
        button.html(buttonTitle);
        this.$.find('.nav-pills [data-action-click=notifyUser]').parent().hide();
        this.$.find('.notifyUserContainer').hide();
    }

    CreateForm.prototype.resetState = function () {
        const stateInput = this.$.find('input[name=state]');
        const button = $('#post_submit_button' + (this.isModal ? '_modal' : ''));
        const initial = stateInput.data('initial');
        if (initial !== undefined) {
            stateInput.val(initial.state);
            if (loader.is(button)) {
                button.data('htmlOld', initial.buttonTitle).removeAttr('style');
                loader.reset(button);
            } else {
                button.html(initial.buttonTitle);
            }
        }
        this.$.find('input[name^=scheduled]').remove();
        this.$.find('.badge-content-state').hide();
        this.$.find('.nav-pills [data-action-click=notifyUser]').parent().show();
        const notifyUserContainer = this.$.find('.notifyUserContainer');
        if (notifyUserContainer.find('select option:checked').length) {
            notifyUserContainer.show();
        }
    }

    /**
     * Schedule is not available for share intend because it is already in a modal
     */
    CreateForm.prototype.scheduleOptions = function (evt) {
        const that = this;
        const modalGlobal = modal.global.$;
        const scheduledDate = that.$.find('input[name=scheduledDate]');
        const data = {};

        if (scheduledDate.length) {
            data.ScheduleOptionsForm = {
                enabled: 1,
                date: scheduledDate.val()
            };
        }

        modal.post(evt, {data}).then(function () {
            modalGlobal.one('submitted', function () {
                if (modalGlobal.find('.is-invalid').length) {
                    return;
                }

                if (modalGlobal.find('#scheduleoptionsform-enabled').is(':checked')) {
                    that.changeState(
                        modalGlobal.find('input[name=state]').val(),
                        modalGlobal.find('input[name=stateTitle]').val(),
                        modalGlobal.find('input[name=buttonTitle]').val());
                    that.setScheduleOption('scheduledDate', modalGlobal.find('input[name=scheduledDate]').val());
                } else {
                    that.resetState();
                    that.resetScheduleOption('scheduledDate');
                }

                modal.global.close(true);
            });
        }).catch(function (e) {
            module.log.error(e, true);
        });
    }

    /**
     * Schedule is not available for share intend because it is already in a modal
     */
    CreateForm.prototype.setScheduleOption = function (name, value) {
        let input = this.$.find('input[name=' + name + ']');

        if (value === undefined) {
            input.remove();
            return;
        }

        if (!input.length) {
            input = $('<input name="' + name + '" type="hidden">');
            this.$.find('input[name=state]').after(input);
        }
        input.val(value);
    }

    /**
     * Schedule is not available for share intend because it is already in a modal
     */
    CreateForm.prototype.resetScheduleOption = function (name) {
        this.setScheduleOption(name);
    }

    /**
     * CreateFormMenu is not available for share intend
     */
    const CreateFormMenu = Widget.extend();

    CreateFormMenu.prototype.init = function () {
        this.topMenu = this.$.find('ul.nav');
        this.subMenu = this.$.find('li.content-create-menu-more');
        this.formPanel = this.$.parent().find('.content-card, .panel').first();
        if (!this.formPanel.find('form').length) {
            this.$.fadeIn();
            this.$.addClass('menu-without-form');
        }
    }

    CreateFormMenu.prototype.activateMenu = function (evt) {
        this.topMenu.find('li,a').removeClass('active');
        evt.$trigger.addClass('active').find('a').addClass('active');

        if (evt.$trigger.closest('ul.dropdown-menu').length) {
            // Move item from sub menu to top menu
            this.subMenu.find('ul').prepend(this.subMenu.prev());
            this.subMenu.before(evt.$trigger.parent());
        }
    }

    CreateFormMenu.prototype.loadForm = function (evt) {
        const that = this;

        loader.set(that.formPanel);
        that.activateMenu(evt);

        client.get(evt).then(function (response) {
            that.formPanel.replaceWith(response.html);
            that.formPanel = that.$.parent().find('.content-card, .panel').first();
            // The loaded form is not part of the page ready sweep: mount its pickers and other additions
            additions.applyTo(that.formPanel);
            that.formPanel.find('[data-action-component], [data-ui-widget]').each(function () {
                Widget.instance($(this));
            });
            that.formPanel.find('input[type=text], textarea, .ProseMirror').eq(0).trigger('click').focus();
        }).catch(function (e) {
            module.log.error(e, true);
            loader.reset(that.formPanel);
        });
    }

    var init = function () {
        var $root = $(CREATE_FORM_ROOT_SELECTOR);
        if ($root.length) {
            instance = Widget.instance($root);
        }
    };

    var initModal = function () {
        var $rootModal = $(CREATE_FORM_ROOT_SELECTOR_MODAL);
        if ($rootModal.length) {
            instance = Widget.instance($rootModal);
        }
    };

    var unload = function () {
        instance = undefined;
    }

    module.export({
        CreateForm: CreateForm,
        CreateFormMenu: CreateFormMenu,
        instance: instance,
        init: init,
        initModal: initModal,
        initOnPjaxLoad: true,
        unload: unload
    });
});
