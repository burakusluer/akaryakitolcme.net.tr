<?php
/*
Plugin Name: QTS E-ticaret
Description: E-ticaret sitesi işlevlerini kaldırır. Bir takım eklemeler yapar. Güncel
Version: 2.0
Author: QTS
*/


// Fiyatları gizler
add_filter( 'woocommerce_get_price_html', '__return_empty_string' );
add_filter( 'woocommerce_cart_item_price', '__return_empty_string' );
add_filter( 'woocommerce_cart_item_subtotal', '__return_empty_string' );
add_filter( 'woocommerce_cart_subtotal', '__return_empty_string' );
add_filter( 'woocommerce_cart_totals_order_total_html', '__return_empty_string' );
add_filter( 'woocommerce_cart_totals_shipping_html', '__return_empty_string' );
add_filter( 'woocommerce_cart_totals_coupon_html', '__return_empty_string' );
// bitiş

// // sepet ve ödeme sayfalarını engeller
function sepet_ve_odeme_engelle() {
	if ( is_cart() || is_checkout() ) {
		wp_redirect( home_url() );
		exit;
	}
}

add_action( 'template_redirect', 'sepet_ve_odeme_engelle' );
// bitiş

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QTS_Offer_Button {
	public function __construct() {
		add_action( 'init', array( $this, 'QTS_init' ) );
		add_action( 'wp_footer', array( $this, 'QTS_add_popup_and_scripts' ) );
		add_action( 'wp_ajax_qts_teklif_form', array( $this, 'QTS_handle_ajax_form' ) );
		add_action( 'wp_ajax_nopriv_qts_teklif_form', array( $this, 'QTS_handle_ajax_form' ) );
	}

	public function QTS_init(): void {
		$this->QTS_add_custom_buttons();

        add_action( "wp_enqueue_scripts", function () {
			wp_enqueue_style( 'QTS_style', plugin_dir_url( __FILE__ ) . "assets/css/qts.css" );
			wp_enqueue_script( 'QTS_script', plugin_dir_url( __FILE__ ) . "assets/js/qts.js" );

            wp_localize_script( 'QTS_script', 'qts_data', array('admin_url' => admin_url( 'admin-ajax.php' )));
		} );
	}

	private function QTS_add_custom_buttons(): void {
		add_action( 'woocommerce_single_product_summary', array( $this, 'QTS_display_custom_button_single' ), 31 );
		add_action( 'woocommerce_override_wc_loop_item', array( $this, 'QTS_display_custom_button' ), 10, 1 );
	}

	/**
	 * Özel teklif al butonunu göster
	 */
	public function QTS_display_custom_button( $product = null ): void {
//        echo "test";
		if ( ! isset( $product ) ) {
			global $product;
		}

		if ( ! $product || ! $product->exists() ) {
			return;
		}

		$product_id   = $product->get_id();
		$product_name = $product->get_name();
		$product_sku  = $product->get_sku() ? $product->get_sku() : 'SKU-' . $product_id;

		echo '<button class="qts-teklif-btn"
                     data-product-id="' . esc_attr( $product_id ) . '"
                     data-product-name="' . esc_attr( $product_name ) . '"
                     data-product-sku="' . esc_attr( $product_sku ) . '">
                Teklif Al
              </button>';
	}

	public function QTS_display_custom_button_single(): void {
//        echo "test";
		global $product;

		if ( ! $product || ! $product->exists() ) {
			return;
		}

		$product_id   = $product->get_id();
		$product_name = $product->get_name();
		$product_sku  = $product->get_sku() ? $product->get_sku() : 'SKU-' . $product_id;

		echo '<button class="qts-teklif-btn"
                     data-product-id="' . esc_attr( $product_id ) . '"
                     data-product-name="' . esc_attr( $product_name ) . '"
                     data-product-sku="' . esc_attr( $product_sku ) . '">
                Teklif Al
              </button>';
	}

	/**
	 * İstanbul saat diliminde tarih döndür
	 * @throws Exception hata fırlatabiir
	 */
	private function QTS_get_istanbul_date(): string {
		$istanbul_timezone = new DateTimeZone( 'Europe/Istanbul' );
		$date              = new DateTime( 'now', $istanbul_timezone );

		return $date->format( 'd.m.Y H:i:s' );
	}

	/**
	 * Popup ve JS/CSS kodlarını ekle
	 */
	public function QTS_add_popup_and_scripts(): void {
		$nonce = wp_create_nonce( 'qts_teklif_nonce' );

		?>

        <!-- Popup HTML -->
        <div id="qts-teklif-popup" class="qts-popup-overlay" style="display: none;">
            <div class="qts-popup-content">
                <div class="qts-popup-header">
                    <h3>Teklif Talebi</h3>
                    <span class="qts-popup-close">&times;</span>
                </div>

                <form id="qts-teklif-form" method="post">
					<?php wp_nonce_field( 'qts_teklif_nonce', 'qts_nonce' ); ?>

                    <div class="qts-form-row">
                        <div class="qts-form-group">
                            <label for="qts-product-name">Ürün Adı</label>
                            <input type="text" id="qts-product-name" name="product_name" readonly>
                        </div>

                        <div class="qts-form-group">
                            <label for="qts-product-sku">Stok Kodu</label>
                            <input type="text" id="qts-product-sku" name="product_sku" readonly>
                        </div>
                    </div>

                    <div class="qts-form-row">
                        <div class="qts-form-group">
                            <label for="qts-customer-name">Ad Soyad <span class="required">*</span></label>
                            <input type="text" id="qts-customer-name" name="customer_name" required>
                            <div class="qts-error-message" id="qts-customer-name-error"></div>
                        </div>

                        <div class="qts-form-group">
                            <label for="qts-customer-phone">Telefon <span class="required">*</span></label>
                            <input type="tel" id="qts-customer-phone" name="customer_phone" required>
                            <div class="qts-error-message" id="qts-customer-phone-error"></div>
                        </div>
                    </div>

                    <div class="qts-form-row">
                        <div class="qts-form-group">
                            <label for="qts-customer-email">E-posta</label>
                            <input type="email" id="qts-customer-email" name="customer_email">
                            <div class="qts-error-message" id="qts-customer-email-error"></div>
                        </div>

                        <div class="qts-form-group">
                            <label for="qts-customer-company">Şirket Adı</label>
                            <input type="text" id="qts-customer-company" name="customer_company">
                        </div>
                    </div>

                    <div class="qts-form-group">
                        <label for="qts-customer-message">Mesaj (İsteğe Bağlı)</label>
                        <textarea id="qts-customer-message" name="customer_message" rows="4"
                                  placeholder="Teklifinizi daha iyi hazırlayabilmemiz için adet bilgisini ve varsa diğer notlarınızı buraya yazabilirsiniz."></textarea>
                    </div>

                    <input type="hidden" name="product_id" id="qts-product-id">
                    <input type="hidden" name="action" value="qts_teklif_form">

                    <div class="qts-form-buttons">
                        <button type="button" class="qts-cancel-btn">İptal</button>
                        <button type="submit" class="qts-submit-btn">Teklif Gönder</button>
                    </div>
                </form>

                <div id="qts-loading" style="display: none;">
                    <div class="qts-loading-spinner"></div>
                    <p>Talebiniz gönderiliyor...</p>
                </div>

                <div id="qts-success-message" style="display: none;">
                    <div class="qts-success-icon">✓</div>
                    <p>Teklif talebiniz alınmıştır. En kısa sürede ilgili ekibimiz sizinle irtibata geçecektir.</p>
                </div>
            </div>
        </div>
		<?php

	}

	/**
	 * AJAX form işleme
	 */
	public function QTS_handle_ajax_form(): void {
		// Nonce kontrolü
		if ( ! isset( $_POST['qts_nonce'] ) || ! wp_verify_nonce( $_POST['qts_nonce'], 'qts_teklif_nonce' ) ) {
			wp_send_json_error( 'Güvenlik hatası' );

			return;
		}

		// Form verilerini al ve temizle
		$product_id       = intval( $_POST['product_id'] );
		$product_name     = sanitize_text_field( $_POST['product_name'] );
		$product_sku      = sanitize_text_field( $_POST['product_sku'] );
		$customer_name    = sanitize_text_field( $_POST['customer_name'] );
		$customer_phone   = sanitize_text_field( $_POST['customer_phone'] );
		$customer_email   = sanitize_email( $_POST['customer_email'] );
		$customer_company = sanitize_text_field( $_POST['customer_company'] );
		$customer_message = sanitize_textarea_field( $_POST['customer_message'] );

		// Gerekli alanları kontrol et
		if ( empty( $product_name ) || empty( $customer_name ) || empty( $customer_phone ) ) {
			wp_send_json_error( 'Gerekli alanları doldurun' );

			return;
		}

		// Ad Soyad minimum karakter kontrolü
		if ( strlen( $customer_name ) < 2 ) {
			wp_send_json_error( 'Ad Soyad en az 2 karakter olmalıdır' );

			return;
		}

		// Telefon minimum karakter kontrolü
		if ( strlen( $customer_phone ) < 10 ) {
			wp_send_json_error( 'Geçerli bir telefon numarası girin' );

			return;
		}

		// E-posta formatı kontrolü (eğer girilmişse)
		if ( ! empty( $customer_email ) && ! is_email( $customer_email ) ) {
			wp_send_json_error( 'Geçerli bir e-posta adresi girin' );

			return;
		}

		// E-posta gönder
		$email_sent = $this->QTS_send_email( $product_id, $product_name, $product_sku, $customer_name, $customer_phone, $customer_email, $customer_company, $customer_message );

		if ( $email_sent ) {
			wp_send_json_success( 'Teklif başarıyla gönderildi' );
		} else {
			wp_send_json_error( 'E-posta gönderiminde hata oluştu' );
		}
	}

	/**
	 * E-posta gönderimi
	 */
	private function QTS_send_email( $product_id, $product_name, $product_sku, $customer_name, $customer_phone, $customer_email, $customer_company, $customer_message ) {
		$admin_email = get_option( 'admin_email' );

		// E-posta konusu
		$subject = 'Yeni Teklif Talebi: ' . $product_name;

		$message = "Yeni bir teklif talebi aldınız:\n\n";
		$message .= "ÜRÜN BİLGİLERİ:\n";
		$message .= "• Ürün Adı: " . $product_name . "\n";
		$message .= "• Stok Kodu: " . $product_sku . "\n\n";

		$message .= "MÜŞTERİ BİLGİLERİ:\n";
		$message .= "• Ad Soyad: " . $customer_name . "\n";
		$message .= "• Telefon: " . $customer_phone . "\n";

		if ( ! empty( $customer_email ) ) {
			$message .= "• E-posta: " . $customer_email . "\n";
		}

		if ( ! empty( $customer_company ) ) {
			$message .= "• Şirket: " . $customer_company . "\n";
		}

		if ( ! empty( $customer_message ) ) {
			$message .= "• Mesaj: " . $customer_message . "\n";
		}

		// İstanbul saat diliminde tarih ekle
		$message .= "\nTARİH: " . $this->QTS_get_istanbul_date() . "\n";

		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>',
		);

		// E-posta gönder
		return wp_mail( $admin_email, $subject, $message, $headers );
	}
}

new QTS_Offer_Button();