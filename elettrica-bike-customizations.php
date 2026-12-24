<?php
/**
 * Plugin Name: Elettrica Bike Customizations
 * Description: Personalizzazione sito elettrica-bike.it
 * Version: 1.8.1
 * Author: Julio Cesar Plascencia
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// Aggiungi nel functions.php o in un plugin custom
function redirect_if_logged_in_shortcode($atts) {
    if (is_user_logged_in()) {
        // Invece di redirect diretto, usa JavaScript per il redirect
        $redirect_url = get_permalink(get_option('woocommerce_myaccount_page_id'));
        return '<script type="text/javascript">window.location.href = "' . esc_url($redirect_url) . '";</script>';
    }
    // Se non è loggato, mostra pure il contenuto della pagina
    return '';
}
add_shortcode('redirect_if_logged_in', 'redirect_if_logged_in_shortcode');


// Registrazione: mostra solo "Azienda ( Fattura )" per billing_wcexd_invoice_type
add_filter( 'woocommerce_form_field', function( $field, $key, $args, $value ) {
    if ( $key === 'billing_wcexd_invoice_type'
         && function_exists('is_account_page') && is_account_page()
         && ! is_user_logged_in()
         && ! is_checkout() ) {

        // Rimuovi le option indesiderate
        $field = preg_replace('#<option[^>]*value=("|\')private\1[^>]*>.*?</option>#i', '', $field);
        $field = preg_replace('#<option[^>]*value=("|\')private-invoice\1[^>]*>.*?</option>#i', '', $field);

        // Pre-seleziona company-invoice
        $field = preg_replace('#(<option[^>]*value=("|\')company-invoice\2)([^>]*?)>#i', '$1 selected="selected">', $field, 1);
    }
    return $field;
}, 10, 4);

// Forza il valore di default lato WooCommerce (solo registrazione)
add_filter( 'woocommerce_registration_default_value', function( $default, $key ) {
    if ( $key === 'billing_wcexd_invoice_type' ) {
        return 'company-invoice';
    }
    return $default;
}, 10, 2 );

// Force the checkbox to be checked
add_filter( 'woocommerce_create_account_default_checked', '__return_true' );

// Fallback: force it via jQuery in case the theme overrides WooCommerce behavior
add_action( 'wp_footer', function() {
    if ( is_checkout() ) : ?>
        <script>
            jQuery(function($){
                $('#createaccount').prop('checked', true);
            });
        </script>
    <?php endif;
});


function getProductPrice($product)
{
    if (get_option('woocommerce_tax_display_shop') == 'incl') {
        $price = wc_get_price_including_tax($product);
    } else {
        $price = wc_get_price_excluding_tax($product);
    }
    if (!is_numeric($price)) {
        $price = 0;
    }
    return (int) round($price * 100);
}


function loadProductWidget($html, $product)
{   
	if (get_queried_object_id() != $product->get_id()) {
		return $html;
	}
	
    $importo = (int) getProductPrice($product);

	//<div class="col col-12 price-message d-flex align-items-center justify-content-start"><img width="100" src="https://www.nencinisport.it/upload/landing_pages/finanziamenti/findomestic.png" height="30" class="pe-2"><span class=""><p class="mb-0">Possibilità di Finanziamento </p><p class="mb-0"><a class="findomestic-calcola-rata" href="https://secure.findomestic.it/clienti/pmcrs/nencini/mcommerce/pages/simulatore.html?prf=13936&amp;tvei=1003605011&amp;Importo=59990&amp;versione=L" target="_blank">Calcola rata </a></p></span></div>
     //
     $html .= '<div class="col col-12" style="font-size:14px !important;padding:0px !important"><img width="100" src="https://www.nencinisport.it/upload/landing_pages/finanziamenti/findomestic.png" height="30" class="pe-2"> Possibilità di finanziamento fino a 48 rate. <a href="https://secure.findomestic.it/clienti/pmcrs/elettricabike/mcommerce/pages/simulatore.html?prf=13740&tvei=1004223889&Importo='.$importo.'&versione=L" target="_blank">Calcola rata</a></div>';
 
     return $html;
}

add_filter('woocommerce_get_price_html', 'loadProductWidget', 10, 2);



// Add a message below the price on the single product page
add_action('woocommerce_single_product_summary', 'add_text_below_price', 10.3);
function add_text_below_price() {
    echo do_shortcode('[wcb2brestrictedcontent allowed="121885"]<p style="margin-top: 5px; font-size: 14px;">*Il prezzo visualizzato è escluso IVA</p>[/wcb2brestrictedcontent]');
}


 function custom_featured_label_script() {
    ?>
    <script type="text/javascript">
        document.addEventListener("DOMContentLoaded", function() {
            var socialLoginDivs = document.querySelectorAll('.wd-social-login');
            if (window.location.href.includes('b2b-login')) {
                socialLoginDivs.forEach(function(div) {
                    div.style.display = 'none';
                });
            }

            var dividers = document.querySelectorAll('p.title.wd-login-divider');
            if (window.location.href.includes('b2b-login')) {
                dividers.forEach(function(div) {
                    div.style.display = 'none';
                });
            }

            var element = document.querySelector('.featured.product-label');
            if (element) {
                element.textContent = 'PIU VENDUTO'; 
            }
            var element = document.querySelector('.wd-reset-var');
            if (element) {
                element.style.display = 'none';
            }
            
            var element = document.querySelector('.woocommerce-variation.single_variation.wd-show');
            if (element) {
                element.classList.remove('wd-show');
                element.style.display = 'none';
                element.style.visibility = 'hidden';
                element.style.opacity = '0';
            }

            var label = document.querySelector('label[for="pa_size"]');
            if(label){
                var tr = label.closest('tr');
                if (tr) {
                    tr.style.display = 'none';
                }
            }

            var count = 0;
            function checkAndProcessElement() {
                var stockElement = document.querySelector('p.stock.in-stock.wd-style-default');
                if (stockElement) {
                    

                    var stockText = stockElement.textContent || stockElement.innerText;
                    var matches = stockText.match(/\d+/); // Trova i numeri nel testo

                    if (matches) {
                        count = count + 1;
                        /*
                        if(count == 2){
                            clearInterval(intervalId); // Ferma il controllo periodico
                        }
                        */

                        var stockNumber = parseInt(matches[0], 10); // Converti il testo trovato in un numero

                        if (stockNumber > 2) {
                            console.log('Disponibile');
                            stockElement.textContent = 'Disponibile';
                            stockElement.innerText = 'Disponibile';
                        } else if (stockNumber > 0) {
                            console.log('In esaurimento');
                            stockElement.textContent = 'In esaurimento';
                            stockElement.innerText = 'In esaurimento';
                        }
                    }
                }
            }

            // Imposta un intervallo per controllare l'elemento ogni 0.5 secondi
            var intervalId = setInterval(checkAndProcessElement, 10);
            
        });
    </script>
    <?php
}
add_action('wp_footer', 'custom_featured_label_script');

function custom_product_meta_content() {
    global $product; // Make the $product object available

    // Ensure that the product object is not null
    if ( ! is_a( $product, 'WC_Product' ) ) {
        $product = wc_get_product( get_the_ID() );
    }

    // Get the SKU from the product object
    $sku = $product->get_sku();

    // Output the custom HTML with the SKU
    echo '<p><b>Codice Prodotto:</b> ' . $sku . '</p>';
}

remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);
add_action('woocommerce_single_product_summary', 'custom_product_meta_content', 40);

add_action('woocommerce_cart_calculate_fees', 'apply_bank_transfer_discount');
function apply_bank_transfer_discount() {
    if (is_admin() && !defined('DOING_AJAX')) return;

    // Metodo di pagamento selezionato
    $payment_method = WC()->session->get('chosen_payment_method');

    // Verifica se il metodo selezionato è "bacs" (bonifico bancario in WooCommerce)
    if ($payment_method === 'bacs') {
        $cart_total = WC()->cart->get_cart_contents_total();
        $discount = $cart_total * 0.02; // 2% di sconto
        WC()->cart->add_fee(__('Sconto Bonifico Bancario (2%)', 'woocommerce'), -$discount);
    }
}



add_action('wp_footer', 'refresh_cart_on_payment_method_change');
function refresh_cart_on_payment_method_change() {
    if (is_checkout()) {
        ?>
        <script type="text/javascript">
        jQuery(function($){
            // Aggiorna solo se il metodo cambia davvero: PayPal Fastlane (solo ospiti)
            // riseleziona il proprio gateway a ogni updated_checkout e causerebbe un loop infinito.
            var lastMethod = null;
            $('form.checkout').on('change', 'input[name="payment_method"]', function(){
                if (this.value === lastMethod) return;
                lastMethod = this.value;
                $('body').trigger('update_checkout');
            });
        });
        </script>
        <?php
    }
}

add_action('woocommerce_before_checkout_process', function() {
    if (WC()->cart->total <= 0) {
        wc_add_notice(__('Error: Order total must be greater than zero.'), 'error');
    }
});

// Pagina prodotto: stessa barra categorie delle pagine categoria, subito sotto l'header.
// Usa la funzione del tema WoodMart, cosi' voci, icone e conteggi restano allineati.
add_action( 'woodmart_after_header', function() {
    if ( ! is_product() || ! function_exists( 'woodmart_product_categories_nav' ) || ! function_exists( 'woodmart_enqueue_inline_style' ) ) {
        return;
    }

    foreach ( array( 'page-title', 'woo-shop-page-title', 'shop-title-categories', 'woo-categories-loop-nav-mobile-accordion', 'woo-categories-loop-nav-mobile-accordion-page-title' ) as $style ) {
        woodmart_enqueue_inline_style( $style );
    }

    $classes = 'page-title-default title-size-' . woodmart_get_opt( 'page-title-size' ) . ' title-design-' . woodmart_get_opt( 'page-title-design' ) . ' color-scheme-' . woodmart_get_opt( 'page-title-color' ) . ' wd-nav-accordion-mb-on';
    ?>
    <div class="wd-page-title page-title <?php echo esc_attr( $classes ); ?>">
        <div class="wd-page-title-bg wd-fill"></div>
        <div class="container">
            <?php woodmart_product_categories_nav(); ?>
        </div>
    </div>
    <?php
}, 20 );

// Immagini: nei tag <img>/<source> punta direttamente al file .webp generato accanto all'originale.
// Cloudflare tiene in cache una sola versione per URL (ignora Accept), quindi la conversione
// trasparente di SiteGround spesso non arriva al browser. Se manca il .webp resta l'originale.
function ebc_webp_rewrite_html( $html ) {
    if ( stripos( $html, '<html' ) === false ) {
        return $html;
    }

    $basedir = wp_get_upload_dir()['basedir'];
    $host    = preg_quote( wp_parse_url( home_url(), PHP_URL_HOST ), '~' );
    $url_re  = '~(?:https?:)?//' . $host . '/wp-content/uploads/([^"\'\s,?#]+\.(?:png|jpe?g))(?=["\'\s,])~i';
    $exists  = array();

    $out = preg_replace_callback( '~<(?:img|source)\b[^>]*>~i', function( $tag ) use ( $basedir, $url_re, &$exists ) {
        // Un <source type="image/png"> non puo' puntare a un webp.
        if ( preg_match( '~\stype=["\']image/~i', $tag[0] ) ) {
            return $tag[0];
        }
        $new = preg_replace_callback( $url_re, function( $m ) use ( $basedir, &$exists ) {
            if ( ! isset( $exists[ $m[1] ] ) ) {
                $exists[ $m[1] ] = strpos( $m[1], '..' ) === false && file_exists( $basedir . '/' . $m[1] . '.webp' );
            }
            return $exists[ $m[1] ] ? $m[0] . '.webp' : $m[0];
        }, $tag[0] );
        return $new === null ? $tag[0] : $new;
    }, $html );

    return $out === null ? $html : $out;
}

// Home: precarica l'immagine LCP, altrimenti il browser la scopre solo dopo circa 200 KB di HTML.
function ebc_preload_lcp_image( $html ) {
    if ( ! preg_match_all( '~<img\b[^>]*\bfetchpriority=["\']high["\'][^>]*>~i', $html, $imgs )
        || ! preg_match( '~<head\b[^>]*>~i', $html, $head, PREG_OFFSET_CAPTURE ) ) {
        return $html;
    }
    $links = '';
    // WordPress marks only the banner as high priority, but the first category image is the page's LCP element.
    $list = array( $imgs[0][0] );
    if ( preg_match( '~wd-cat-image[^>]*>\s*(<img\b[^>]*>)~i', $html, $cat ) ) {
        $list[] = $cat[1];
    }
    foreach ( $list as $img ) {
        $links .= '<link rel="preload" as="image" fetchpriority="high"';
        foreach ( array( 'src' => 'href', 'srcset' => 'imagesrcset', 'sizes' => 'imagesizes' ) as $attr => $name ) {
            if ( preg_match( '~\s' . $attr . '=(["\'])(.*?)\1~i', $img, $m ) ) {
                $links .= ' ' . $name . '="' . $m[2] . '"';
            }
        }
        $links .= '>';
    }
    return substr_replace( $html, $links, $head[0][1] + strlen( $head[0][0] ), 0 );
}

add_action( 'template_redirect', function() {
    if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return;
    }
    if ( is_front_page() ) {
        ob_start( function( $html ) {
            return ebc_preload_lcp_image( ebc_webp_rewrite_html( $html ) );
        } );
        return;
    }
    ob_start( 'ebc_webp_rewrite_html' );
}, 1 );

// Smart Slider: su mobile inizializza subito YouTube anche con la copertina (circa 2 MB di JS).
// Qui su mobile l'iframe viene creato solo al tocco; desktop e video in autoplay restano invariati.
add_action( 'wp_footer', function() {
    ?>
    <script>
    if ( window._N2 ) {
        _N2.r( "smartslider-frontend", function() {
            if ( ! _N2.FrontendItemYouTube ) { return; }
            var proto = _N2.FrontendItemYouTube.prototype, original = proto.whenLoaded;
            proto.whenLoaded = function() {
                var self = this, p = self.parameters, el = self.playerElement, done = false;
                if ( ! n2const.isMobile || parseInt( p.autoplay, 10 ) === 1 || ! self.hasImage ) {
                    return original.call( self );
                }
                function play( e ) {
                    if ( done ) { return; }
                    done = true;
                    e.preventDefault();
                    e.stopPropagation();
                    var frame = document.getElementById( self.playerId + "-frame" ), iframe = document.createElement( "iframe" );
                    iframe.src = "https://www.youtube-" + "nocookie.com/embed/" + encodeURIComponent( p.youtubecode ) + "?autoplay=1&playsinline=1&rel=0&modestbranding=1";
                    iframe.allow = "autoplay; encrypted-media; picture-in-picture; fullscreen";
                    iframe.allowFullscreen = true;
                    iframe.title = "Video";
                    iframe.style.cssText = "position:absolute;top:0;left:0;width:100%;height:100%;border:0";
                    frame.parentNode.replaceChild( iframe, frame );
                    if ( self.cover ) { self.cover.remove(); }
                }
                el.addEventListener( "click", play );
                el.addEventListener( "n2click", play );
            };
        } );
    }
    </script>
    <?php
}, 5 );

// Render-blocking CSS, filtered at print time because these handles are enqueued late.
add_filter( 'style_loader_tag', function( $tag, $handle ) {
    if ( is_admin() ) {
        return $tag;
    }
    // Guests don't need dashicons; Wordfence's login CSS only matters on login forms.
    if ( ! is_user_logged_in() ) {
        if ( 'dashicons' === $handle ) {
            return '';
        }
        if ( 'wordfence-ls-login' === $handle && ! is_account_page() && ! is_checkout() ) {
            return '';
        }
    }
    // animate.css only drives scroll animations, so it can load after first paint.
    // On the home, these stylesheets have no rules needed by the first screen.
    if ( 'vc_animate-css' === $handle || ebc_is_home_deferred_style( $handle ) ) {
        return preg_replace( '/media=([\'"])all\1/', 'media="print" onload="this.media=\'all\'"', $tag, 1 );
    }
    return $tag;
}, 10, 2 );

function ebc_is_home_deferred_style( $handle ) {
    if ( ! is_front_page() ) {
        return false;
    }
    $handles = array(
        'js_composer_front', 'wc-ppcp-mini-cart-buttons', 'acoplw-style', 'wcb2b_livesearch', 'wcb2b_frontend',
        'cmplz-general', 'scalapay_custom_style', 'extensive-vc-main-style', 'extensive-vc-button', 'extensive-vc-fonts',
    );
    return in_array( $handle, $handles, true ) || 0 === strpos( $handle, 'trustindex-widget-css-' );
}

// The js_composer rules used by the home's first screen, since the full file is deferred above.
add_action( 'wp_head', function() {
    if ( is_front_page() ) {
        echo '<style id="ebc-critical-vc">.vc_row::after,.vc_row::before{content:" ";display:table}.vc_row::after{clear:both}@media (max-width:767px){.vc_hidden-xs{display:none !important}}.vc_column_container{width:100%}.vc_row{margin-left:-15px;margin-right:-15px}.vc_col-lg-1,.vc_col-lg-10,.vc_col-lg-11,.vc_col-lg-12,.vc_col-lg-2,.vc_col-lg-3,.vc_col-lg-4,.vc_col-lg-5,.vc_col-lg-6,.vc_col-lg-7,.vc_col-lg-8,.vc_col-lg-9,.vc_col-md-1,.vc_col-md-10,.vc_col-md-11,.vc_col-md-12,.vc_col-md-2,.vc_col-md-3,.vc_col-md-4,.vc_col-md-5,.vc_col-md-6,.vc_col-md-7,.vc_col-md-8,.vc_col-md-9,.vc_col-sm-1,.vc_col-sm-10,.vc_col-sm-11,.vc_col-sm-12,.vc_col-sm-2,.vc_col-sm-3,.vc_col-sm-4,.vc_col-sm-5,.vc_col-sm-6,.vc_col-sm-7,.vc_col-sm-8,.vc_col-sm-9,.vc_col-xl-1,.vc_col-xl-10,.vc_col-xl-11,.vc_col-xl-12,.vc_col-xl-2,.vc_col-xl-3,.vc_col-xl-4,.vc_col-xl-5,.vc_col-xl-6,.vc_col-xl-7,.vc_col-xl-8,.vc_col-xl-9,.vc_col-xs-1,.vc_col-xs-10,.vc_col-xs-11,.vc_col-xs-12,.vc_col-xs-2,.vc_col-xs-3,.vc_col-xs-4,.vc_col-xs-5,.vc_col-xs-6,.vc_col-xs-7,.vc_col-xs-8,.vc_col-xs-9{box-sizing:border-box;min-height:1px;padding-left:15px;padding-right:15px;position:relative}.wpb-content-wrapper{border-width:medium;border-style:none;border-color:currentcolor;border-image:none;display:block;margin:0px;overflow:unset;padding:0px}.vc_row.vc_row-flex::after,.vc_row.vc_row-flex::before{display:none}.vc_column-inner::after,.vc_column-inner::before{content:" ";display:table}.vc_column-inner::after{clear:both}.vc_column_container{padding-left:0px;padding-right:0px}.vc_column_container > .vc_column-inner{box-sizing:border-box;padding-left:15px;padding-right:15px;width:100%}.vc_separator.vc_separator_no_text:not(.vc_sep_shadow) .vc_sep_holder_r{display:none}@media (min-width:768px) and (max-width:991px){.vc_hidden-sm{display:none !important}}@media (min-width:768px){.vc_col-sm-1,.vc_col-sm-10,.vc_col-sm-11,.vc_col-sm-12,.vc_col-sm-2,.vc_col-sm-3,.vc_col-sm-4,.vc_col-sm-5,.vc_col-sm-6,.vc_col-sm-7,.vc_col-sm-8,.vc_col-sm-9{float:left}}@media (min-width:768px){.vc_col-sm-12{width:100%}}@media (min-width:1200px) and (max-width:1399px){.vc_hidden-lg{display:none !important}}</style>';
    }
}, 1 );

// Home: the top slider is replaced by a static image of its first slide, so the banner needs no Smart Slider code.
add_filter( 'pre_do_shortcode_tag', function( $output, $tag, $attr ) {
    if ( ! is_front_page() || false === strpos( $tag, 'smartslider' ) || ! is_array( $attr ) || '470' !== (string) ( $attr['slider'] ?? '' ) ) {
        return $output;
    }
    $base = content_url( 'uploads/2026/09/Offerta-ultime-quantita-Vulcano-X-type' );
    return '<a class="ebc-hero" href="https://elettrica-bike.it/prodotto/bici-elettrica-fat-bike-vulcano-x-type-250w-48v-v2-4/" style="display:block;width:100vw;margin-left:calc(50% - 50vw);margin-bottom:37px">'
        . '<img src="' . $base . '.png" width="1774" height="887" fetchpriority="high" decoding="async" alt="Offerta ultime quantita Vulcano X-Type" style="display:block;width:100%;height:min(50vw,600px);object-fit:cover">'
        . '</a>';
}, 10, 3 );

// Home: WoodMart product blocks are cached for 10 minutes for guests with an empty cart (about 0.5 s of PHP).
// The theme adds scripts and styles while rendering, so the block stores them and restores them on a hit.
function ebc_prod_cache_key( $attr ) {
    return 'ebc_wp4_' . md5( serialize( $attr ) );
}

function ebc_prod_cache_allowed( $tag ) {
    return 'woodmart_products' === $tag && is_front_page() && ! is_user_logged_in() && empty( $_COOKIE['woocommerce_items_in_cart'] );
}

add_filter( 'pre_do_shortcode_tag', function( $output, $tag, $attr ) {
    if ( ! ebc_prod_cache_allowed( $tag ) ) {
        return $output;
    }
    $cached = get_transient( ebc_prod_cache_key( $attr ) );
    if ( is_array( $cached ) ) {
        array_map( 'wp_enqueue_script', $cached['scripts'] );
        array_map( 'wp_enqueue_style', $cached['styles'] );
        add_action( 'wp_footer', function() {
            if ( function_exists( 'woodmart_enqueue_inline_style' ) ) {
                // Printed by the theme in the footer only when products were rendered in this request.
                array_map( 'woodmart_enqueue_inline_style', array( 'woo-mod-loop-prod-hover-fade', 'woo-mod-loop-prod-hover-fade-predefined', 'mfp-popup', 'sticky-loader' ) );
            }
        }, 1 );
        return $cached['html'];
    }
    $GLOBALS['ebc_prod_before'] = array( wp_scripts()->queue, wp_styles()->queue );
    ob_start(); // The theme echoes some <link> tags while rendering.
    return $output;
}, 10, 3 );

add_filter( 'do_shortcode_tag', function( $output, $tag, $attr ) {
    if ( ebc_prod_cache_allowed( $tag ) && isset( $GLOBALS['ebc_prod_before'] ) ) {
        $output = ob_get_clean() . $output;
        set_transient( ebc_prod_cache_key( $attr ), array(
            'html'    => $output,
            'scripts' => array_values( array_diff( wp_scripts()->queue, $GLOBALS['ebc_prod_before'][0] ) ),
            'styles'  => array_values( array_diff( wp_styles()->queue, $GLOBALS['ebc_prod_before'][1] ) ),
        ), 10 * MINUTE_IN_SECONDS );
        unset( $GLOBALS['ebc_prod_before'] );
    }
    return $output;
}, 10, 3 );

// PixelYourSite opens a PHP session on every page, and its cookie stops the SiteGround page cache.
// Keep the session only where a visitor is already in the purchase or account flow.
add_filter( 'pys_skip_session', function( $skip ) {
    if ( $skip || ! function_exists( 'is_cart' ) ) {
        return $skip;
    }
    return ! ( is_cart() || is_checkout() || is_account_page() );
} );

// Action Scheduler: run queued actions only from WP-Cron (SiteGround real cron every 5 minutes).
// Its "async request" runner (a loopback HTTP call to admin-ajax) gets cut off on this host, which left
// actions such as cartflows_ca_update_order_status_action in progress until they were marked failed.
add_filter( 'action_scheduler_allow_async_request_runner', '__return_false' );

// Speed Optimizer strips ?ver from scripts and styles, and Cloudflare and browsers keep them for a year,
// so visitors kept running old code after plugin updates (e.g. PayPal's PAYER_CANNOT_PAY bug).
// Add the file's modification time back, after Speed Optimizer's own filter (priority 10).
function ebc_version_asset_url( $src ) {
    if ( is_admin() || ! is_string( $src ) || false !== strpos( $src, '?' ) ) {
        return $src;
    }
    $base = preg_replace( '~^https?:~', '', content_url( '/' ) );
    $url  = preg_replace( '~^https?:~', '', $src );
    if ( 0 !== strpos( $url, $base ) ) {
        return $src;
    }
    $file = WP_CONTENT_DIR . '/' . rawurldecode( substr( $url, strlen( $base ) ) );
    $time = is_file( $file ) ? filemtime( $file ) : false;
    return $time ? $src . '?ver=' . $time : $src;
}
add_filter( 'style_loader_src', 'ebc_version_asset_url', PHP_INT_MAX );
// Scripts carry Speed Optimizer's temporary "siteground-async" argument until its script_loader_tag filter
// (priority 10) removes it, so version them in the finished tag.
add_filter( 'script_loader_tag', function( $tag ) {
    return preg_replace_callback( '~(<script\b[^>]*?\ssrc=)(["\'])([^"\']+)\2~', function( $m ) {
        return $m[1] . $m[2] . ebc_version_asset_url( $m[3] ) . $m[2];
    }, $tag ) ?? $tag;
}, 100 );

// Cloudflare Turnstile on the customer login, registration and lost password forms, and on wp-login.php.
// It uses the keys saved in Contatto > Integrazione > Turnstile (Contact Form 7) and does nothing without them.
// The checkout is left out on purpose, apart from its "already a customer" login form.
// Locked out? Add define( 'EBC_TURNSTILE_OFF', true ); to wp-config.php.
function ebc_turnstile_keys() {
    if ( ! class_exists( 'WPCF7_Turnstile' ) || ( defined( 'EBC_TURNSTILE_OFF' ) && EBC_TURNSTILE_OFF ) ) {
        return null;
    }
    $service = WPCF7_Turnstile::get_instance();
    if ( ! $service->is_active() ) {
        return null;
    }
    $sitekey = $service->get_sitekey();
    return array( $sitekey, $service->get_secret( $sitekey ) );
}

// Returns an error message, or '' when the visitor may continue. Tokens work once, so check once per request.
function ebc_turnstile_error() {
    static $result = null;
    if ( null !== $result ) {
        return $result;
    }
    $result = '';
    $keys   = ebc_turnstile_keys();
    if ( ! $keys ) {
        return $result;
    }
    $message = 'Verifica di sicurezza non riuscita. Ricarica la pagina e riprova.';
    $token   = isset( $_POST['ebc_turnstile'] ) && is_string( $_POST['ebc_turnstile'] ) ? wp_unslash( $_POST['ebc_turnstile'] ) : '';
    if ( '' === $token || strlen( $token ) > 2048 ) {
        return $result = $message;
    }
    $response = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
        'timeout' => 8,
        'body'    => array( 'secret' => $keys[1], 'response' => $token ),
    ) );
    $data = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
    if ( ! empty( $data['success'] ) ) {
        return $result;
    }
    // A Cloudflare outage or a wrong secret must not lock customers out.
    $codes = isset( $data['error-codes'] ) ? (array) $data['error-codes'] : array( 'no-answer' );
    if ( array_intersect( $codes, array( 'no-answer', 'internal-error', 'missing-input-secret', 'invalid-input-secret' ) ) ) {
        error_log( 'ebc turnstile skipped: ' . implode( ',', $codes ) );
        return $result;
    }
    return $result = $message;
}

function ebc_turnstile_check( $errors ) {
    $message = ebc_turnstile_error();
    if ( $message && is_wp_error( $errors ) ) {
        $errors->add( 'ebc_turnstile', $message );
    }
    return $errors;
}
add_filter( 'woocommerce_process_login_errors', 'ebc_turnstile_check' );
add_filter( 'woocommerce_process_registration_errors', 'ebc_turnstile_check' );
add_action( 'lostpassword_post', function( $errors ) {
    // Not for resets sent by an administrator from the users screen.
    if ( isset( $_POST['wc_reset_password'] ) || 'wp-login.php' === $GLOBALS['pagenow'] ) {
        ebc_turnstile_check( $errors );
    }
} );
// wp-login.php only: XML-RPC, REST and the WooCommerce form go through other checks.
add_filter( 'authenticate', function( $user ) {
    if ( 'wp-login.php' !== $GLOBALS['pagenow'] || ! isset( $_POST['log'], $_POST['pwd'] ) ) {
        return $user;
    }
    $message = ebc_turnstile_error();
    return $message ? new WP_Error( 'ebc_turnstile', $message ) : $user;
}, 99 );

// Contact Form 7 loads Turnstile on every page: the script below loads it when a form is first used.
add_action( 'wp_enqueue_scripts', function() {
    wp_dequeue_script( 'cloudflare-turnstile' );
}, 20 );

add_action( 'wp_footer', 'ebc_turnstile_script', 20 );
add_action( 'login_footer', 'ebc_turnstile_script', 20 );
function ebc_turnstile_script() {
    $keys = ebc_turnstile_keys();
    if ( ! $keys ) {
        return;
    }
    ?>
    <script id="ebc-turnstile">
    (function() {
        var key = <?php echo wp_json_encode( $keys[0] ); ?>, loading;
        var OWN = 'form.woocommerce-form-login, form.woocommerce-form-register, form.woocommerce-ResetPassword, #loginform, #lostpasswordform';

        function load() {
            return loading || (loading = new Promise(function(resolve, reject) {
                window.ebcTurnstileReady = function() { resolve(window.turnstile); };
                var s = document.createElement('script');
                s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?onload=ebcTurnstileReady';
                s.onerror = function() { loading = null; reject(); };
                document.head.appendChild(s);
            }));
        }
        function ownForm(el) {
            var form = el && el.closest ? el.closest(OWN) : null;
            // The "choose a new password" form is already protected by the emailed link.
            return form && !form.querySelector('[name="password_1"]') ? form : null;
        }
        function widget(form) {
            var box = form.querySelector('.ebc-turnstile');
            if (box) { return; }
            box = document.createElement('div');
            box.className = 'ebc-turnstile';
            // The widget needs 300px and wp-login.php forms are 272px wide inside.
            box.style.margin = form.id === 'loginform' || form.id === 'lostpasswordform' ? '0 -14px 15px' : '0 0 15px';
            var button = form.querySelector('[type="submit"]');
            var row = button && button.closest('p, .form-row');
            if (row && row !== form) { row.parentNode.insertBefore(box, row); } else { form.appendChild(box); }
            load().then(function(t) {
                t.render(box, {
                    sitekey: key,
                    size: 'flexible',
                    'response-field-name': 'ebc_turnstile',
                    callback: function() {
                        if (form.ebcWaiting) {
                            var b = form.ebcWaiting;
                            form.ebcWaiting = null;
                            form.requestSubmit(b);
                        }
                    },
                    'error-callback': function() { release(form); }
                });
            }).catch(function() { box.remove(); });
        }
        // The check can't be completed in this browser: submit anyway so the server shows its message.
        function release(form) {
            var b = form.ebcWaiting;
            form.ebcWaiting = null;
            if (b) { form.ebcBlocked = true; form.requestSubmit(b); }
        }
        function start(e) {
            var form = ownForm(e.target);
            if (form) { widget(form); }
            else if (e.target.closest && e.target.closest('.wpcf7')) { load().catch(function() {}); }
        }
        document.addEventListener('focusin', start);
        document.addEventListener('pointerdown', start);

        // Submitted before the check finished (e.g. saved password): wait for it, then submit.
        document.addEventListener('submit', function(e) {
            var form = ownForm(e.target);
            if (!form || !form.requestSubmit) { return; }
            var token = form.querySelector('[name="ebc_turnstile"]');
            if (token && token.value) { return; }
            if (form.ebcBlocked) { return; }
            e.preventDefault();
            e.stopImmediatePropagation();
            form.ebcWaiting = e.submitter || form.querySelector('[type="submit"]');
            widget(form);
            load().catch(function() { release(form); });
        }, true);

        document.addEventListener('wpcf7submit', function(e) {
            var box = e.target.querySelector('.cf-turnstile');
            if (box && window.turnstile) { turnstile.reset(box); }
        });
    })();
    </script>
    <?php
}
