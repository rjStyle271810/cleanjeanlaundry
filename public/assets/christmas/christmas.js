jQuery(function($){
    $('.site').prepend('<div id="particles-js" class="snow"></div>');
    // Partcle Snow Js Start
    particlesJS("particles-js", {
        particles: {
          number: {
            value: 310,
            density: {
              enable: true,
              value_area: 800,
            },
          },
          color: {
            value: "#fff",
          },
          shape: {
            type: "circle",
            stroke: {
              width: 0,
              color: "#000000",
            },
            polygon: {
              nb_sides: 5,
            },
          },
          opacity: {
            value: 1,
            random: false,
            anim: {
              enable: false,
              speed: 1,
              opacity_min: 0.1,
              sync: false,
            },
          },
          size: {
            value: 3,
            random: true,
            anim: {
              enable: false,
            },
          },
          line_linked: {
            enable: false,
          },
          move: {
            enable: true,
            speed: 2,
            direction: "bottom",
            random: false,
            straight: false,
            out_mode: "out",
            bounce: false,
            attract: {
              enable: false,
              rotateX: 600,
              rotateY: 1200,
            },
          },
        },
        interactivity: {
            detect_on: 'canvas',
            events: {
              onhover: {
                enable: false,
                mode: 'grab'
              },
            },
        },
        retina_detect: false,
    });
    // Partcle Snow Js Ends
    $('.main-header').prepend('<div class="wrapperElement webtop-ch-elemt"><img src="'+christObj.siteUrl+'/christmas_images/top-left-shape.png" alt="Top Shape" class="ch-top-hang-left" /><img src="'+christObj.siteUrl+'/christmas_images/top-right-shape.png" alt="Right Shape" class="ch-top-hang-right" /></div>');
    $('.logo a').prepend('<img src="'+christObj.siteUrl+'/christmas_images/hat.png" alt="hat" class="ch-elemet-hat" />');
    $('.site-main, .testimonial, .home .price').prepend('<div class="wrapperElement top-ch-elemt"><img src="'+christObj.siteUrl+'/christmas_images/hang-left.png" alt="Left Shape" class="ch-top-hang-left" /><img src="'+christObj.siteUrl+'/christmas_images/hang-right.png" alt="Right Shape" class="ch-top-hang-right" /></div>');
    $('.site-main').append('<marquee direction="right"><img class="christmas_run_santa" src="'+christObj.siteUrl+'/christmas_images/santa_raindeer.gif" alt="Running Santa" /></marquee>');
    $('.home .pickup ').after('<div class="price-marquee"><marquee direction="right"><img class="christmas_run_santa" src="'+christObj.siteUrl+'/christmas_images/santa_raindeer.gif" alt="Running Santa" /></marquee></div>');
    $('.main-footer').prepend('<img class="footerch-elem" src="'+christObj.siteUrl+'/christmas_images/santa-claus-right.png" alt="Footer Shape" />');
    $('.workprocess').prepend('<img class="santa-elem" src="'+christObj.siteUrl+'/christmas_images/santa.png" alt="santa" />');
    $('.pickup').prepend('<div class="wrapperElement pickup-ch-elemt"><img src="'+christObj.siteUrl+'/christmas_images/christmas-bell.png" alt="Christmas Bell" class="christmas-bell-left" /><img src="'+christObj.siteUrl+'/christmas_images/christmas-bell.png" alt="Christmas Bell" class="christmas-bell-right" /></div>');
    $('.discount.discover').prepend('<div class="wrapperElement pickup-ch-elemt"><img src="'+christObj.siteUrl+'/christmas_images/christmas-decoration-bell.png" alt="Christmas Bell" class="christmas-bell-left" /><img src="'+christObj.siteUrl+'/christmas_images/christmas-decoration-bell.png" alt="Christmas Bell" class="christmas-bell-right" /></div>');
    $('.home .faq').append('<img class="christmas-gift" src="'+christObj.siteUrl+'/christmas_images/christmas-gift.png" alt="Christmas Gift" />');
});