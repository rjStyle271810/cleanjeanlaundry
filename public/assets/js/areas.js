/* Other Areas navigation stays beside the card images at every screen size. */
jQuery(function ($) {
    if (!$.fn.owlCarousel) { return; }
    $('.cj-area-carousel').each(function () {
        var carousel = $(this);
        if (carousel.hasClass('owl-loaded')) { return; }
        var canNavigate = carousel.children('.cj-area-card').length > 1;
        carousel.toggleClass('has-area-navigation', canNavigate);

        function positionNavigation() {
            var photo = carousel.find('.owl-item.active .cj-area-card-photo').get(0);
            if (photo) {
                var bounds = photo.getBoundingClientRect();
                carousel.get(0).style.setProperty('--cj-area-nav-top', (bounds.top - carousel.get(0).getBoundingClientRect().top + bounds.height / 2) + 'px');
            }
        }

        function updateNavigation() {
            var previous = carousel.find('.owl-prev');
            var next = carousel.find('.owl-next');
            previous.attr('aria-label', carousel.attr('data-previous'));
            next.attr('aria-label', carousel.attr('data-next'));
            // Respect Owl's start/end states when looping is disabled.
            previous.add(next).each(function () {
                var button = $(this);
                var disabled = button.hasClass('disabled');
                button.prop('disabled', disabled).attr('aria-disabled', disabled ? 'true' : 'false');
            });
            positionNavigation();
        }

        carousel.addClass('owl-carousel owl-theme').owlCarousel({
            items: 3, margin: 24, loop: false, nav: canNavigate, dots: false,
            autoplay: false, smartSpeed: 350,
            navText: ['<span aria-hidden="true">&#8592;</span>', '<span aria-hidden="true">&#8594;</span>'],
            responsive: {0: {items: 1, margin: 16}, 600: {items: 2, margin: 20}, 992: {items: 3, margin: 24}},
            onInitialized: updateNavigation,
            onRefreshed: updateNavigation,
            onChanged: updateNavigation,
            onTranslated: positionNavigation
        });
        if (window.ResizeObserver) {
            var observer = new ResizeObserver(positionNavigation);
            observer.observe(carousel.get(0));
        } else {
            $(window).on('resize', positionNavigation);
        }
        carousel.find('img').on('load', positionNavigation);
    });
});
