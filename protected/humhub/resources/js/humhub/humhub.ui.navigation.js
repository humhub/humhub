humhub.module('ui.navigation', function (module, require, $) {

    var event = require('event');

    var init = function () {
        module.initTopNav();
    };

    var initTopNav = function () {
        // Default implementation for topbar. Activate li on click.
        $('#top-menu-nav a.nav-link:not(#space-menu):not([data-action-click="ui.modal.load').on('click', function () {
            module.setActiveItem($(this));
        });

        event.on('humhub:ready', function () {
            // Activate by config
            $.each(module.config['active'], function (id, url) {
                module.setActive(id, url);
            });
            // Reset active config.
            module.config['active'] = undefined;
        });
    };

    var setActive = function (id, item) {
        if (!id) {
            return;
        }

        if (!item) {
            module.setActiveItem(null);
            return;
        }

        var $menu = $('#' + id);
        var $item = null;

        if (item.id) {
            $item = $menu.find('[data-menu-id="' + item.id + '"]');
        }

        if ((!$item || !$item.length) && item.url) {
            $item = $menu.find('[href="' + item.url + '"]');
        }

        module.setActiveItem($item);
    };

    // An entry of the list, or one its "more" menu holds (`ui.navOverflow`)
    var ENTRY = 'a.nav-link, .nav-overflow-more a.dropdown-item';

    var setActiveItem = function ($item) {
        // aria-current follows the active class (docs/ui/keyboard.md, "Landmarks and names")
        $('#top-menu-nav').find(ENTRY).removeClass('active').removeAttr('aria-current');

        if (!$item || !$item.length) {
            return;
        }

        $item.each(function () {
            var $this = $(this);
            var $list = $this.closest('.nav-overflow');
            ($list.length ? $list : $this.closest('ul')).find(ENTRY).removeClass('active').removeAttr('aria-current');
            $this.closest(ENTRY).addClass('active').attr('aria-current', 'page');
            $this.trigger('blur');
            // The active entry stays in the list: back from the menu, without a change of size
            $list.each(function () {
                require('ui.navOverflow').layout(this);
            });
        });
    };

    module.export({
        init: init,
        sortOrder: 100,
        setActive: setActive,
        initTopNav: initTopNav,
        setActiveItem: setActiveItem
    });
});
