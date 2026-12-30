$(function(){

    $('.bannerslider').owlCarousel({
    loop:true,
    margin:0,
    nav:false,
    autoplay:true,
    dots:true,
    responsive:{
        0:{
            items:1,
            
        },
        600:{
            items:1,

        },
        1000:{
            items:1,
        }
    }
  });

  var firstOpen = true;
  var time;
  var dtIcons = {
      time: 'fa-regular fa-clock',
      date: 'fa-regular fa-calendar',
      up: 'fa-solid fa-angle-up',
      down: 'fa-solid fa-angle-down',
      previous: 'fa-solid fa-angle-left',
      next: 'fa-solid fa-angle-right',
      today: 'fa-solid fa-circle-dot',
      clear: 'fa-solid fa-trash',
      close: 'fa-solid fa-xmark'
  };
  $('#time_picker').datetimepicker({
      useCurrent: false,
      format: "hh:mm A",
      enabledHours: [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22],
      stepping: 30,
      icons: dtIcons
  }).on('dp.show', function() {
    time = "08:00 AM";
      /*if(firstOpen) {
          time = "08:00 AM";
          firstOpen = false;
      } else {
          time = "08:00 AM"
      } */       
      $(this).data('DateTimePicker').date(time);
  });

  $('#popup_time_picker').datetimepicker({
    useCurrent: false,
    format: "hh:mm A",
    enabledHours: [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22],
    stepping: 30,
    icons: dtIcons
}).on('dp.show', function() {
  time = "08:00 AM";
    /*if(firstOpen) {
        time = "08:00 AM";
        firstOpen = false;
    } else {
        time = "08:00 AM"
    } */       
    $(this).data('DateTimePicker').date(time);
});

  //RESPONSIVE_MENU_STARTS//
  var nav = $(".menu").html();
  $(".responsive_nav").append('<ul>'+nav+'</ul>');
  $('.responsive_btn').on('click', function () {
      $('html').addClass('responsive');
  });

  $('.bodyOverlay').on('click', function () {
    if ($('html.responsive').length)
      $('html').removeClass('responsive');
  });

  $('.responsive_nav .menu-item-has-children').append('<span class="fa-solid fa-angle-down subarrow">');

  $(document).on('click', '.subarrow', function () {
  $(this).parent().siblings().find('.sub-menu').slideUp();
  $(this).parent().siblings().removeClass('opened');

  $(this).siblings('.sub-menu').slideToggle();
  $(this).parent().toggleClass('opened');
  });
  //RESPONSIVE_MENU_ENDS//

  $('.tnp-submit, .search-submit').replaceWith("<button class='cj-btn-discover' aria-label='button'>" + $('input').html() + 'Subscribe' + "</button>");
  /* =================Sticky Header Start=================*/
		var previousScroll = 0;

		$(window).scroll(function () {
			var currentScroll = $(this).scrollTop();

			if (currentScroll > 20) {
				$('body').addClass('sticky fixed');
			}
			else
				$('body').removeClass('sticky fixed');

			previousScroll = currentScroll;

			if ($(this).scrollTop() > 200)
				$('.scrollup').fadeIn();
			else
				$('.scrollup').fadeOut();
		});
		$('.scrollup').click(function (e) {
			e.preventDefault();
			$("html, body").animate({ scrollTop: 0 }, 300);
			return false;
		});
    /* =================Sticky Header Ends=================*/
/**
* Bootstrap validation & disable double submit
*/
$(document).on('submit', '.needs-validation', function (event) {
    var form = this;
    if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
        form.classList.add('was-validated');
        return false;
    }
    form.classList.add('was-validated');
    var submitBtn = form.querySelector('[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = true;
    }
});




  $('.team-member').owlCarousel({
      loop:true,
      margin:10,
      nav:false,
      autoplay:true,
      dots:false,
      responsive:{
          0:{
              items:1,
              
          },
          600:{
              items:1,
    
          },
          1000:{
              items:4,
          }
      }
    });

    $('.client_slider').owlCarousel({
      items: 2,
      loop: true,
      autoplay: true,
      slideTransition: 'linear',
      autoplaySpeed: 8000,
      autoplayTimeout: 8000,
      smartSpeed: 5000,
      margin: 20,
      nav: false,
      dots: false,
      navElement: 'div',
      lazyLoad: true,
      responsive: {
        0: {items: 1},
        360: {items: 2,
        },
        480: {items: 2},
        600: {items: 2},
        768: {items: 3},
        992: {items: 3},
        1200: {items: 4},
        1400:{items: 5},
        1600:{items: 5}
      },
      
      });

      $('.testimonial_slider').owlCarousel({
        loop:true,
        margin:10,
        nav:false,
        autoplay:true,
        dots:false,
        responsive:{
            0:{
                items:1,
                
            },
            600:{
                items:1,
      
            },
            1000:{
                items:3,
            }
        }
      });

      $('.service_slider').owlCarousel({
        loop:true,
        margin:10,
        nav:false,
        autoplay:true,
        dots:true,
        responsive:{
            0:{
                items:1,
                
            },
            600:{
                items:1,
      
            },
            1000:{
                items:3,
            }
        }
      });

  /* =================Faq Toggle================= */
  $(".sk_toggle.1").find(".sk_box:nth-child(1)").addClass('opened').find('.sk_ans').css("display", "inherit");
  $(".sk_toggle .sk_box > .sk_ques").bind("click", function () {
    if ($(this).parent().hasClass('opened')) {
    $(this).parent().siblings().removeClass('opened');
    $(this).parent().siblings().children(".sk_ans").slideUp(500);
    $(this).parent().removeClass('opened');
    $(this).next('.sk_ans').slideUp(500);
    return false;
    } else {
    $(this).parent().siblings().removeClass('opened');
    $(this).parent().siblings().children(".sk_ans").slideUp(500);
    $(this).parent().addClass('opened');
    $(this).next('.sk_ans').slideDown(500);
    return false;
    }
  });


  //For Firefox we have to handle it in JavaScript 
  var vids = $(".leftpart video"); 
  $.each(vids, function(){
    this.controls = false; 
  }); 
  //Loop though all Video tags and set Controls as false

  $(".leftpart video").click(function() {
    //console.log(this); 
    if (this.paused) {
      this.play();
      $('.playIcon').addClass('fade');
    } else {
      this.pause();
      $('.playIcon').removeClass('fade');
    }
  });
  // $('.date-time').attr('type').replace('time','text');  

/* =================rj Popup Form Start===================== */
	$(document).on('click', '.close-button', function(event){
		$('.rj_popupForm').fadeOut('slow');
    $("html").removeClass("popupFormOpen");
		event.stopPropagation();
    var $popupForm = $('.rj_popupForm form');
    if ($popupForm.length) {
      $popupForm[0].reset();
      $popupForm.removeClass('was-validated');
      $popupForm.find('.is-invalid').removeClass('is-invalid');
    }
	});
	$(document).on("click",".popupFormClick",function(event) {
		$('.rj_popupForm').fadeIn('slow');
    $("html").addClass("popupFormOpen");
		event.stopPropagation();
	});
	// $(document).on('click', function(event){
	// 	$('.rj_popupForm').fadeOut('500');
	// 	$('body').removeClass('showPopup');
	// 	event.stopPropagation();
	// });
  
	$(".form_wrap").click(function(event){
		event.stopPropagation();
	});

/* =================rj Popup Form Ends===================== */
// $('input.date-time').timepicker({});

  // $('input.date-time').timepicker({
  //   timeFormat: 'h:mm p',
  //   interval: 30,
  //   minTime: '8',
  //   maxTime: '10:00pm',
  //   startTime: '8:00'
  // });


  // Initialize datepicker for trip date
  $(".datePicker").datepicker({
    minDate: 0, // Prevent backdated trips
    altFormat: "dd/mm/yy",
    dateFormat: "dd/mm/yy",
    yearRange: "c-0:c+20",
    changeMonth: true,
    changeYear: true,
  });

  /*var defaults = {
    calendarWeeks: true,
    showClear: true,
    showClose: true,
    allowInputToggle: true,
    useCurrent: false,
    ignoreReadonly: true,
    minDate: new Date(),
    toolbarPlacement: 'top',
    locale: 'nl',
    icons: {
      time: 'fa fa-clock-o',
      date: 'fa fa-calendar',
      up: 'fa fa-angle-up',
      down: 'fa fa-angle-down',
      previous: 'fa fa-angle-left',
      next: 'fa fa-angle-right',
      today: 'fa fa-dot-circle-o',
      clear: 'fa fa-trash',
      close: 'fa fa-times'
    }
  };*/
  $(function() {
    // var optionsDatetime = $.extend({}, defaults, {format:'DD-MM-YYYY HH:mm'});
    // var optionsDate = $.extend({}, defaults, {format:'DD-MM-YYYY'});
    // var optionsTime = $.extend({}, defaults, {format:'HH:mm', enabledHours: [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22]});
    
    // $('.datepicker').datetimepicker(optionsDate);
    /*$('#con_time').datetimepicker({
      format:'HH:mm',
      enabledHours: [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22]
    });

    $('#con_timepick_dummy').datetimepicker({
      format: 'HH:mm',
    });*/
    // $('.datetimepicker').datetimepicker(optionsDatetime);
  });

if($('.counter').length){
  var counted = 0;
	$(window).scroll(function() {

	var oTop = $('.counter').offset().top - window.innerHeight;
	if (counted == 0 && $(window).scrollTop() > oTop) {
		$('.count').each(function() {
		var $this = $(this),
			countTo = $this.attr('data-count');
		$({
			countNum: $this.text()
		}).animate({
			countNum: countTo
			},

			{

			duration: 2000,
			easing: 'swing',
			step: function() {
				$this.text(Math.floor(this.countNum));
			},
			complete: function() {
				$this.text(this.countNum);
				//alert('finished');
			}

			});
		});
		counted = 1;
	}

	});
  
}
});
