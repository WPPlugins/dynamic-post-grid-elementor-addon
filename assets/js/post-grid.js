( function( $ ) { 

let dynamicpgPosts = function($scope, $){


    function postSlider(){
        const slider = $('.depg-post-slider:not(.slick-initialized)');

        if( ! slider ){
            return false;
        }

        slider.each(function() {

            $(this).slick({
                slidesToShow: slider.attr('data-column') ?? 2,
                dots: slider.attr('data-dots') ? true : false,
                dotsClass: 'dpg-slider-dots',
                autoplaySpeed: slider.attr('data-speed') ?? 4000,
                autoplay: Boolean( slider.attr('data-autoplay') ),
                arrows: slider.attr('data-arrows') ? true : false,
                responsive: [
                    {
                        breakpoint: 991,
                        settings: {
                            slidesToShow: slider.attr('data-tablet-column') ?? 1,
                        }
                    },
                    {
                        breakpoint: 767,
                        settings: {
                            slidesToShow: 1,
                            arrows: false
                        }
                    },
                ]
            })

        });
        
    }

    function postIsotope(){
        // init Isotope
        let IsotopeWrap = $('.depg-term-filter').imagesLoaded(function(){
            IsotopeWrap.isotope({
                itemSelector: '.depg-filter-item',
                layoutMode: 'fitRows',
            });

            setTimeout(function(){
                IsotopeWrap.isotope();
            }, 100)
    
            $('.depg-isotope-filter-btn').on('click', function(){
                const filterValue = $( this ).attr('data-filter');
                $('.depg-isotope-filter-btn').removeClass('active-filter');
                $( this ).addClass('active-filter');
                IsotopeWrap.isotope({ filter: filterValue });
            });
        })
        
    }

    postSlider();
   // postIsotope();

}

	// Make sure you run this code under Elementor.
	$( window ).on( 'elementor/frontend/init', function() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/depg-blog-posts.default', dynamicpgPosts );
	} );
} )( jQuery );