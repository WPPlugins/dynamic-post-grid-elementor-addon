( function( $ ) { 

let dynamicpgPosts = function($scope, $){


    function postSlider(){
        const slider = $('.depg-post-slider:not(.slick-initialized)');


        if( ! slider ){
            return false;
        }

        slider.each(function() {
            
            let $this = $(this);

            $this.slick({
                
                slidesToShow: $this.attr('data-column') ?? 2,
                dots: $this.attr('data-dots') ? true : false,
                dotsClass: 'dpg-slider-dots',
                autoplaySpeed: $this.attr('data-speed') ?? 4000,
                autoplay: Boolean( $this.attr('data-autoplay') ),
                arrows: $this.attr('data-arrows') ? true : false,
                responsive: [
                    {
                        breakpoint: 991,
                        settings: {
                            slidesToShow: $this.attr('data-tablet-column') ?? 1,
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