<?php
/**
 * Plugin Name:       L'Aliança - Gestió d'Activitats
 * Description:       Amplia el CPT d'esdeveniments de The Events Calendar amb venda d'entrades pròpia (WooCommerce + Stripe, QR, escàner a la porta), pestanyes de gestió interna (venda d'entrades, comunicació interna, pressupost, logística i valoració), editor endreçat, banner de capçalera, preus amb format fix, duplicar i plantilles, calendari intern, avisos de tasques i importació des d'Excel.
 * Version:           0.9.53
 * Author:            Ateneu L'Aliança de Lliçà d'Amunt
 * Text Domain:       lga
 * Requires Plugins:  the-events-calendar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Accés directe no permès.
}

define( 'LGA_VERSION', '0.9.53' );
define( 'LGA_PATH', plugin_dir_path( __FILE__ ) );
define( 'LGA_URL', plugin_dir_url( __FILE__ ) );
define( 'LGA_POST_TYPE', 'tribe_events' ); // CPT natiu de The Events Calendar.

/**
 * Comprovació de dependència: cal que The Events Calendar estigui actiu.
 * Si no ho està, el plugin no s'inicialitza i s'avisa a l'admin.
 */
function lga_check_dependencies() {
	// Nota: a 'plugins_loaded' el tipus d'entrada encara no està registrat
	// (The Events Calendar ho fa a 'init'), per això comprovem la classe.
	if ( ! class_exists( 'Tribe__Events__Main' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p><strong>L\'Aliança - Gestió d\'Activitats:</strong> aquest plugin requereix que "The Events Calendar" estigui instal·lat i actiu.</p></div>';
		} );
		return false;
	}
	return true;
}

require_once LGA_PATH . 'includes/class-roles.php';
require_once LGA_PATH . 'includes/class-meta-boxes.php';
require_once LGA_PATH . 'includes/class-imatges.php';
require_once LGA_PATH . 'includes/class-editor-ux.php';
require_once LGA_PATH . 'includes/class-banner.php';
require_once LGA_PATH . 'includes/class-settings.php';
require_once LGA_PATH . 'includes/class-defaults.php';
require_once LGA_PATH . 'includes/class-preus.php';
require_once LGA_PATH . 'includes/class-snapshot.php';
require_once LGA_PATH . 'includes/class-duplicar.php';
require_once LGA_PATH . 'includes/class-plantilles.php';
require_once LGA_PATH . 'includes/class-llistat.php';
require_once LGA_PATH . 'includes/class-avisos.php';
require_once LGA_PATH . 'includes/class-calendari.php';
require_once LGA_PATH . 'includes/class-xlsx-reader.php';
require_once LGA_PATH . 'includes/class-importador.php';
require_once LGA_PATH . 'includes/class-entrades.php';
require_once LGA_PATH . 'includes/class-galeria.php';
require_once LGA_PATH . 'includes/class-fitxa.php';
require_once LGA_PATH . 'includes/class-qr.php';
require_once LGA_PATH . 'includes/class-pdf.php';
require_once LGA_PATH . 'includes/class-tickets-docs.php';
require_once LGA_PATH . 'includes/class-tickets.php';
require_once LGA_PATH . 'includes/class-tickets-config.php';
require_once LGA_PATH . 'includes/class-avis-venda.php';
require_once LGA_PATH . 'includes/class-preu-entrades.php';
require_once LGA_PATH . 'includes/class-tickets-woo.php';
require_once LGA_PATH . 'includes/class-woo-entitat.php';
require_once LGA_PATH . 'includes/class-tickets-front.php';
require_once LGA_PATH . 'includes/class-tickets-admin.php';
require_once LGA_PATH . 'includes/class-tickets-porta.php';
require_once LGA_PATH . 'includes/class-socis-punts.php';
require_once LGA_PATH . 'includes/class-resums.php';
require_once LGA_PATH . 'includes/class-comanda-manual.php';

function lga_init() {
	if ( ! lga_check_dependencies() ) {
		return;
	}
	add_action( 'admin_init', array( 'LGA_Roles', 'maybe_upgrade' ) );
	add_action( 'init', array( 'LGA_Tickets', 'maybe_install' ), 5 );
	LGA_Meta_Boxes::instance();
	LGA_Imatges::instance();
	LGA_Banner::instance();
	LGA_Settings::instance();
	LGA_Defaults::instance();
	LGA_Preus::instance();
	LGA_Preu_Entrades::instance();
	LGA_Plantilles::instance();
	LGA_Avisos::instance();
	LGA_Entrades::instance();
	LGA_Galeria::instance();
	LGA_Fitxa::instance();
	// Venda d'entrades pròpia (la part de WooCommerce només si WooCommerce és actiu).
	add_action( 'woocommerce_loaded', array( 'LGA_Tickets_Woo', 'instance' ) );
	add_action( 'woocommerce_loaded', array( 'LGA_Woo_Entitat', 'instance' ) );
	add_action( 'woocommerce_loaded', array( 'LGA_Comanda_Manual', 'init' ), 20 );
	if ( did_action( 'woocommerce_loaded' ) ) {
		LGA_Tickets_Woo::instance();
		LGA_Woo_Entitat::instance();
		LGA_Comanda_Manual::init();
	}
	LGA_Tickets_Front::instance();
	// Revenda amb llista d'espera (abans fragment de codi 33). Si el fragment encara és actiu, mana el fragment.
	if ( ! function_exists( 'lxr_t' ) ) {
		require_once LGA_PATH . 'includes/revenda.php';
	}
	LGA_Tickets_Porta::instance();
	LGA_Resums::instance();
	if ( is_admin() ) {
		LGA_Tickets_Admin::instance();
		LGA_Editor_UX::instance();
		LGA_Duplicar::instance();
		LGA_Llistat::instance();
		LGA_Calendari::instance();
		LGA_Importador::instance();
		add_action( 'admin_enqueue_scripts', 'lga_admin_assets' );
	}
}

/**
 * Estils i JS comuns a totes les pantalles d'activitats i al tauler.
 */
function lga_admin_assets() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen ) {
		return;
	}
	if ( LGA_POST_TYPE === $screen->post_type || 'dashboard' === $screen->base ) {
		wp_enqueue_style( 'lga-admin', LGA_URL . 'assets/admin.css', array(), LGA_VERSION );
		wp_enqueue_script( 'lga-comu', LGA_URL . 'assets/admin-lga.js', array( 'jquery' ), LGA_VERSION, true );
	}
}
add_action( 'plugins_loaded', 'lga_init' );

/**
 * Activació: crea el rol gestor_activitats amb les seves capabilities.
 */
function lga_activate() {
	LGA_Roles::register_role();
	LGA_Tickets::maybe_install();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'lga_activate' );

/**
 * Desactivació: NO eliminem el rol ni les dades per no perdre feina feta.
 * Si mai cal una desinstal·lació neta, es fa des d'un uninstall.php a part.
 */
function lga_deactivate() {
	if ( class_exists( 'LGA_Avisos' ) ) {
		LGA_Avisos::unschedule();
	}
	if ( class_exists( 'LGA_Resums' ) ) {
		LGA_Resums::unschedule();
	}
	wp_clear_scheduled_hook( 'lga_tk_neteja' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'lga_deactivate' );
