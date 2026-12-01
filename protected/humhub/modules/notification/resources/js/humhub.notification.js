/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */
humhub.module('notification', function (module, require, $) {
    var util = require('util');
    var object = util.object;
    var string = util.string;
    var Widget = require('ui.widget').Widget;
    var event = require('event');
    var client = require('client');
    var view = require('ui.view');
    var user = require('user');
    var i18n = require('i18n');

    var notificationIds = [];
    var notificationGroups = [];

    module.initOnPjaxLoad = true;
    module.requiredI18nCategories = ['NotificationModule.base'];

    var NotificationDropDown = function (node, options) {
        Widget.call(this, node, options);
    };

    object.inherits(NotificationDropDown, Widget);


    var OverviewWidget = function (node, options) {
        Widget.call(this, node, options);
    };

    object.inherits(OverviewWidget, Widget);

    OverviewWidget.prototype.init = function () {
        var that = this;
        event.on('humhub:notification:filterApplied', function (evt, form) {
            evt.preventDefault();
            that.reload({data: $(form).serializeArray()});
        });
        this.on('afterReload', function () {
            updateOverviewMarkSeenButton();
        });
    };

    var updateOverviewMarkSeenButton = function () {
        $('#notification_overview_markseen').toggle($('#notification_overview_list .new').length > 0);
    };

    NotificationDropDown.prototype.init = function (update) {
        this.isOpen = false;
        this.lastEntryLoaded = false;
        this.lastEntryId = 0;
        this.loadId = 0;
        this.originalTitle = document.title;
        this.initDropdown();
        this.handleResult(update);

        var that = this;
        event.on('humhub:modules:notification:live:NewNotification', function (evt, events, update) {
            var filteredEvents = that.filterEvents(events);
            var count = (that.$.data('notification-count')) ? parseInt(that.$.data('notification-count')) + filteredEvents.length : filteredEvents.length;
            that.updateCount(count);
        });

        // e.g. Mail module can fire this to `updateTitle`.
        event.on('humhub:modules:notification:UpdateTitleNotificationCount', function (evt, events, update) {
            var count = (that.$.data('notification-count')) ? parseInt(that.$.data('notification-count')) : 0;
            updateTitle(count);
        });
    };

    NotificationDropDown.prototype.filterEvents = function (events) {
        if (!events || !events.length) {
            return;
        }

        var result = [];
        events.forEach(function (event) {
            if (notificationIds.indexOf(event.data.notificationId) < 0) {
                var groupId = event.data.notificationGroup;

                // We filter out group ids which were already handled
                if (!groupId || !groupId.length || notificationGroups.indexOf(groupId) < 0) {
                    result.push(event);
                    notificationGroups.push(groupId);
                }
            }
        });

        return result;
    };

    NotificationDropDown.prototype.initDropdown = function () {
        this.$entryList = this.$.find('div.hh-list');
        this.$dropdown = this.$.find('#dropdown-notifications');

        var that = this;
        this.$entryList.scroll(function () {
            var containerHeight = that.$entryList.height();
            var scrollHeight = that.$entryList.prop("scrollHeight");
            var currentScrollPosition = that.$entryList.scrollTop();

            // load more activites if current scroll position is near scroll height
            if (currentScrollPosition >= (scrollHeight - containerHeight - 1)) {
                if (!that.lastEntryLoaded) {
                    that.loadEntries();
                }
            }
        });
    };

    NotificationDropDown.prototype.toggle = function () {
        // Always reset the loading settings so we reload the whole dropdown.
        this.lastEntryLoaded = false;
        this.lastEntryId = 0;
        // Responses of requests sent before are ignored
        this.loadId++;

        // Since the handler will be called before the bootstrap trigger, isOpen is true if the dropdown is shown
        this.isOpen = this.$dropdown.hasClass('show');
        if (this.isOpen) {
            this.$entryList.empty().hide();
            this.loadEntries();
        }
    };

    NotificationDropDown.prototype.loadEntries = function () {
        if (this.loading) {
            return;
        }

        var that = this;
        var loadId = this.loadId;
        var from = this.lastEntryId;
        var loadNext = false;
        this.loader();
        client.get(module.config.loadEntriesUrl, {data: {from: from}})
            .then(function (response) {
                if (loadId !== that.loadId) {
                    // The dropdown was opened again meanwhile
                    return;
                }

                that.handleResult(response);

                // Notifications the user cannot view were skipped and the page is not filled yet
                loadNext = response.incomplete && that.lastEntryId !== from && that.$dropdown.hasClass('show');
            })
            .catch(_errorHandler)
            .finally(function () {
                that.loader(false);
                that.loading = false;

                if (loadNext) {
                    that.loadEntries();
                }
            });
    };

    NotificationDropDown.prototype.handleResult = function (response) {
        if (!response.counter) {
            // A further page may contain no entries the user can view
            if (!this.$entryList.children().length) {
                this.$entryList.append(string.template(module.templates.info, {'text': i18n.t('NotificationModule.base', 'There are no notifications yet.')}));
            }
        } else {
            this.lastEntryId = response.lastEntryId;
            this.$entryList.append(response.output);

            $('span.time').timeago();
        }

        this.parseNotifications();
        this.updateCount(parseInt(response.newNotifications));
        this.lastEntryLoaded = (response.counter < 6);
        this.$entryList.fadeIn('fast');
    };

    NotificationDropDown.prototype.parseNotifications = function () {
        this.$entryList.find('[data-notification-id]').each(function () {
            var $this = $(this);
            var id = $this.data('notificationId');

            if (id && notificationIds.indexOf(id) < 0) {
                notificationIds.push(id);
            }

            var groupId = $this.data('notificationGroup');

            if (notificationGroups.indexOf(groupId) < 0) {
                notificationGroups.push($this.data('notificationGroup'));
            }
        });
    };

    NotificationDropDown.prototype.updateCount = function ($count) {
        if (this.$.data('notification-count') === $count) {
            if (!$count) {
                $('#badge-notifications').addClass('d-none');
            }
            return;
        }

        event.trigger('humhub:notification:updateCount', [$count]);

        if (!$count) {
            updateTitle(false);
            $('#badge-notifications').html('0');
            $('#badge-notifications, #mark-seen-link').addClass('d-none');
            $('#icon-notifications .fa').removeClass("animated swing");
        } else {
            updateTitle($count);
            $('#badge-notifications').html($count);
            $('#badge-notifications, #mark-seen-link').removeClass('d-none');

            // Clone icon to retrigger animation
            var $icon = $('#icon-notifications .fa');
            var $clone = $icon.clone();
            $clone.addClass("animated swing");
            $icon.replaceWith($clone);
        }

        this.$.data('notification-count', $count);
    };

    var getNotificationCount = function () {
        var widget = NotificationDropDown.instance('#notification_widget');
        return widget.$.data('notification-count');
    };

    var _errorHandler = function (e) {
        module.log.error(e, true);
    };

    NotificationDropDown.prototype.loader = function (show) {
        if (show !== false) {
            this.$.find('#loader_notifications').show();
        } else {
            this.$.find('#loader_notifications').hide();
        }

    };

    NotificationDropDown.prototype.markAsSeen = function (evt) {
        var that = this;
        return client.post(evt).then(function (response) {
            $('#badge-notifications').addClass('d-none');
            $('#mark-seen-link').addClass('d-none');
            that.updateCount(0);
            notificationIds = [];
            notificationGroups = [];
        }).catch(function (e) {
            module.log.error(e, true);
        });
    };

    /**
     * Global action handler (used in overview page).
     *
     * @param {type} evt
     * @returns {undefined}
     */
    var markAsSeen = function (evt) {
        var $filterForm = $('#notification_overview_filter');
        if (!$filterForm.length) {
            var widget = NotificationDropDown.instance('#notification_widget');
            widget.markAsSeen(evt).then(function () {
                location.reload();
            });
            return;
        }

        // Overview page: mark only the currently filtered notifications as seen
        client.post(evt, {data: $filterForm.serializeArray()}).then(function (response) {
            NotificationDropDown.instance('#notification_widget').updateCount(parseInt(response.unseenCount));
            event.trigger('humhub:notification:filterApplied', $filterForm);
        }).catch(_errorHandler);
    };

    var updateTitle = function ($count) {
        // Workaround to include Mail Notification into Title
        // Mail Module triggers also `humhub:modules:notification:UpdateTitleNotificationCount` on New Messages
        if (humhub.modules.mail && humhub.modules.mail.notification && humhub.modules.mail.notification.getNewMessageCount) {
            $count += humhub.modules.mail.notification.getNewMessageCount() * 1;
        }

        if ($count) {
            document.title = '(' + $count + ') ' + view.getState().title;
        } else if ($count === false || $count === 0) {
            document.title = view.getState().title;
        }
    };

    module.templates = {
        info: '<div class="info">{text}</div>'
    };

    var init = function ($pjax) {
        if (user.isGuest()) {
            return;
        }

        if (!$('#notification_widget').length) {
            return;
        }

        updateTitle($('#notification_widget').data('notification-count'));
        initOverviewPage();

        if (!$pjax && view.isLarge()) {
            $("#dropdown-notifications div.hh-list").niceScroll({
                cursorwidth: "7",
                cursorborder: "",
                cursorcolor: "#555",
                cursoropacitymax: "0.2",
                nativeparentscrolling: false,
                railpadding: {top: 0, right: 3, left: 0, bottom: 0}
            });

            $("#dropdown-notifications div.hh-list").on('touchmove', function (evt) {
                evt.preventDefault();
            });
        }

        module.menu = NotificationDropDown.instance('#notification_widget');
    };

    var handleFilterChanges = function () {
        const filterForm = $('#notification_overview_filter');
        filterForm.on('click', '.field-filterform-categoryfilter input[type=checkbox]', function (evt) {
            const allSelected = filterForm.find('.field-filterform-categoryfilter input[type=checkbox]:not(:checked)').length === 0;
            filterForm.find('.field-filterform-allfilter input[type=checkbox]').prop('checked', allSelected);
            event.trigger('humhub:notification:filterApplied', filterForm);
        }).on('click', '.field-filterform-allfilter input[type=checkbox]', function () {
            filterForm.find('#filterform-categoryfilter input[type=checkbox]').prop('checked', $(this).prop('checked'));
            event.trigger('humhub:notification:filterApplied', filterForm);
        }).on('change', 'input[name="FilterForm[seenFilter]"]', function () {
            event.trigger('humhub:notification:filterApplied', filterForm);
        });
    };

    var initOverviewPage = function () {
        handleFilterChanges();
        if ($('#notification_overview_list').length) {
            OverviewWidget.instance('#notification_overview_list');
            updateOverviewMarkSeenButton();
        }
    };

    module.export({
        init: init,
        markAsSeen: markAsSeen,
        getNotificationCount: getNotificationCount,
        NotificationDropDown: NotificationDropDown,
        OverviewWidget: OverviewWidget
    });
});
