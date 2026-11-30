humhub.module('tour', function (module, requrie, $) {

    var client = requrie('client');
    var tourId;
    var nextUrl;

    var start = function (options) {
        tourId = options.tourId;
        nextUrl = options.nextUrl;

        // Load driver.js
        const driver = window.driver.js.driver;
        const driverObj = driver({
            ...module.config.driverJsOptions,
            ...options.driverJs,
            // "Next" button and right arrow key, on the last step this is the "Done" button
            onNextClick: () => {
                if (driverObj.hasNextStep()) {
                    driverObj.moveNext();
                } else {
                    driverObj.destroy();
                    tourCompleted(true);
                }
            },
            // Close button, Escape key or click on the overlay: end the tour without starting the next one
            onDestroyStarted: () => {
                if (!driverObj.hasNextStep()) {
                    setTourSeen();
                }
                driverObj.destroy();
            },
        });
        driverObj.drive();
    };

    /**
     * Set tour as seen
     */
    function setTourSeen() {
        return client.post(module.config.completedUrl, {data: {tour_id: tourId}}).then(function () {
            // cross out welcome tour entry
            $('#tour-panel-' + module.config.dashboardTourId).addClass('completed');
        });
    }

    /**
     * Set tour as seen and go to the next tour, or to the dashboard if there is none
     */
    function tourCompleted(next) {
        setTourSeen().then(function () {
            if (next === true && nextUrl) {
                window.location.href = nextUrl;
            } else {
                window.location.href = module.config.dashboardUrl;
            }
        });
    }

    var next = function () {
        tourCompleted(true);
    };

    var hidePanel = function (event) {
        $(".panel-tour").slideToggle("slow");
        client.post(event)
    }

    module.export({
        start: start,
        next: next,
        hidePanel: hidePanel,
    });
});
