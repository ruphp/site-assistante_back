(function () {
    if (!document.body.classList.contains('sw-admin')) return;
    var attached = null;
    var detach = null;
    function prepareMenu(open, signal) {
        var element = document.getElementById('offcanvas');
        if (!element || !window.UIkit) return Promise.resolve();
        var menu = window.UIkit.offcanvas(element);
        if (menu.isToggled() === open) return Promise.resolve();
        return new Promise(function (resolve, reject) {
            var eventName = open ? 'shown' : 'hidden';
            var timer;
            function cleanup() {
                clearTimeout(timer);
                element.removeEventListener(eventName, done);
                signal.removeEventListener('abort', abort);
            }
            function done(event) {
                if (event.target !== element) return;
                cleanup(); resolve();
            }
            function abort() { cleanup(); reject(new Error('Menu preparation cancelled')); }
            if (signal.aborted) { abort(); return; }
            element.addEventListener(eventName, done);
            signal.addEventListener('abort', abort, {once: true});
            timer = setTimeout(function () { cleanup(); reject(new Error('Menu preparation timed out')); }, 3800);
            if (open) menu.show(); else menu.hide();
        });
    }
    function attach() {
        var api = window.SiteWidget && window.SiteWidget.api;
        if (!api || api === attached || !api.capabilities || !api.capabilities.beforeStep) return;
        if (detach) detach();
        attached = api;
        detach = api.on('beforeStep', function (event) {
            var selector = event.selector || '';
            if (!selector) return;
            var navigationStep = selector.indexOf('.sw-admin-sidebar') >= 0;
            var sidebar = document.querySelector('.sw-admin-sidebar');
            var desktop = sidebar && sidebar.getBoundingClientRect().width > 0;
            return prepareMenu(navigationStep && !desktop, event.signal);
        });
    }
    document.addEventListener('smartiusready', attach);
    attach();
})();
