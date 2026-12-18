<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Comandes d'entrades fetes des de l'oficina i canvi de titular.
 *
 * 1) «Comanda amb enllaç de pagament»: des d'«Entrades i assistents» es crea una comanda
 *    de WooCommerce amb les entrades de l'activitat (com si s'hagués comprat al web),
 *    les places queden retingudes com a «pendent de pagament» fins al termini triat i el
 *    client rep el correu de WooCommerce amb l'enllaç per pagar. Quan paga, el web genera
 *    les entrades (QR, PDF, correu, punts) pel camí normal. Si passa el termini, la comanda
 *    es cancel·la i les places s'alliberen. No cal ampliar l'aforament: les places
 *    s'hi sumen encara que estigui exhaurit, i l'activitat segueix exhaurida per al públic.
 *    Si la persona és de la llista d'espera, queda «Avisada» mentre té la comanda i
 *    «Ha comprat» quan paga.
 *
 * 2) Canvi de titular des de la comanda: a la fitxa de la comanda es pot canviar el nom,
 *    el correu i el DNI de cada entrada. L'entrada canviada rep un codi nou (l'antic QR
 *    deixa de servir) i s'envia al correu nou.
 */
class LGA_Comanda_Manual {

	const PAGE         = 'lga-comanda-manual';
	const META_CADUCA  = '_lga_manual_caduca';   // Timestamp: fins quan es pot pagar.
	const META_ESPERA  = '_lga_manual_espera';   // Id de la llista d'espera.
	const META_DISCULPES = '_lga_manual_disculpes'; // Frase d'inici del correu (p. ex. recuperació d'una cancel·lació).
	const META_AFOR    = '_lga_manual_afor_extra'; // Places afegides a l'aforament per aquesta comanda.
	const TERMINIS     = array( 12 => '12 hores', 24 => '24 hores', 48 => '48 hores', 72 => '3 dies', 168 => '7 dies' );

	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 40 );
		add_action( 'admin_post_lga_comanda_manual', array( __CLASS__, 'crea' ) );
		add_action( 'lga_tk_admin_botons', array( __CLASS__, 'boto' ), 5 );

		// Termini de pagament.
		add_action( 'lga_tk_neteja', array( __CLASS__, 'caduca' ), 5 );
		add_action( 'woocommerce_order_status_failed', array( __CLASS__, 'fallida' ), 20 );
		add_action( 'woocommerce_email_before_order_table', array( __CLASS__, 'text_termini' ), 5, 4 );
		// El correu de «factura / detalls de la comanda» no passa pel filtre d'activació: la marca de l'Ateneu s'hi activa aquí (també en reenviar-lo des de la comanda).
		add_filter( 'woocommerce_email_recipient_customer_invoice', array( __CLASS__, 'marca_factura' ), 5, 3 );

		// Llista d'espera.
		foreach ( array( 'woocommerce_payment_complete', 'woocommerce_order_status_processing', 'woocommerce_order_status_completed' ) as $h ) {
			add_action( $h, array( __CLASS__, 'espera_pagada' ), 40 );
			add_action( $h, array( __CLASS__, 'envia_traspassades' ), 45 );
		}
		add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'espera_cancellada' ), 40 );
		add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'torna_aforament' ), 45 );
		add_action( 'admin_post_lga_cm_prova', array( __CLASS__, 'envia_prova' ) );
		// Comanda de l'oficina enviada a la paperera sense pagar: les places s'alliberen.
		add_action( 'wp_trash_post', array( __CLASS__, 'paperera' ) );
		add_action( 'woocommerce_before_trash_order', array( __CLASS__, 'paperera' ) );

		// Fitxa de la comanda: entrades editables.
		add_action( 'init', array( __CLASS__, 'substitueix_caixa' ), 20 );
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'desa_canvis' ), 50, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'avisos' ) );
	}

	/* ---------------------------------------------------------------
	 * Utilitats
	 * ------------------------------------------------------------- */

	private static function pot() {
		return current_user_can( 'lga_entrades' ) || current_user_can( 'manage_woocommerce' );
	}

	private static function avisa( $tipus, $text ) {
		$k = 'lga_cm_avis_' . get_current_user_id();
		$a = (array) get_transient( $k );
		$a[] = array( $tipus, $text );
		set_transient( $k, $a, 300 );
	}

	public static function avisos() {
		$k = 'lga_cm_avis_' . get_current_user_id();
		$a = get_transient( $k );
		if ( ! $a ) {
			return;
		}
		delete_transient( $k );
		foreach ( (array) $a as $x ) {
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $x[0] ), wp_kses_post( $x[1] ) );
		}
	}

	private static function taula_espera() {
		return function_exists( 'lxr_t' ) ? lxr_t( 'espera' ) : '';
	}

	private static function inici( $ev ) {
		$u = get_post_meta( $ev, '_EventStartDateUTC', true );
		return $u ? strtotime( $u . ' UTC' ) : 0;
	}

	public static function es_manual( $order ) {
		return $order instanceof WC_Order && (int) $order->get_meta( self::META_CADUCA ) > 0;
	}

	public static function url( $ev, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE, 'event' => (int) $ev ), $args ), admin_url( 'admin.php' ) );
	}

	private static function url_entrades( $ev ) {
		return add_query_arg( array( 'post_type' => LGA_POST_TYPE, 'page' => 'lga-entrades', 'event' => (int) $ev ), admin_url( 'edit.php' ) );
	}

	/* ---------------------------------------------------------------
	 * 1. Comanda amb enllaç de pagament
	 * ------------------------------------------------------------- */

	public static function menu() {
		// Pàgina sense entrada al menú: s'hi arriba des d'«Entrades i assistents».
		add_submenu_page( null, 'Comanda amb enllaç de pagament', 'Comanda amb enllaç de pagament', 'lga_entrades', self::PAGE, array( __CLASS__, 'pagina' ) );
	}

	/** Botó a «Entrades i assistents». */
	public static function boto( $ev ) {
		if ( ! LGA_Tickets::es_propia( $ev ) || 'reserva' === LGA_Tickets::venda( $ev ) ) {
			return;
		}
		echo '<a class="button" href="' . esc_url( self::url( $ev ) ) . '">💳 Comanda amb enllaç de pagament</a> ';
	}

	public static function pagina() {
		if ( ! self::pot() ) {
			wp_die( 'No tens permís per gestionar les entrades.' );
		}
		$ev = absint( $_GET['event'] ?? 0 ); // phpcs:ignore
		echo '<div class="wrap">';
		self::avisos();
		if ( ! $ev || LGA_POST_TYPE !== get_post_type( $ev ) ) {
			echo '<h1>Comanda amb enllaç de pagament</h1><p>Obre-la des d’«Entrades i assistents» de l’activitat.</p></div>';
			return;
		}
		$cfg    = LGA_Tickets::config( $ev );
		$tipus  = $cfg['tipus'];
		$afor   = LGA_Tickets::aforament( $ev );
		$ocup   = LGA_Tickets::ocupades( $ev );
		$dsp    = LGA_Tickets::despeses( $ev );
		$espera = array();
		if ( self::taula_espera() ) {
			global $wpdb;
			$espera = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::taula_espera() . " WHERE event_id = %d AND estat IN ('espera','avisat') ORDER BY id", $ev ) ); // phpcs:ignore
		}
		$sel_esp = absint( $_GET['espera'] ?? 0 ); // phpcs:ignore
		?>
		<h1>Comanda amb enllaç de pagament</h1>
		<p><a href="<?php echo esc_url( self::url_entrades( $ev ) ); ?>">← Entrades i assistents</a> · <strong><?php echo esc_html( get_the_title( $ev ) ); ?></strong>
			· Aforament: <?php echo $afor ? (int) $afor : 'sense límit'; ?> · Ocupades (pagades + pendents): <?php echo (int) $ocup; ?></p>
		<div class="notice notice-info inline"><p>Es crea una comanda <strong>pendent de pagament</strong> amb aquestes entrades i el client rep un correu amb l’enllaç per pagar amb targeta. Les places queden <strong>retingudes</strong> fins al termini, encara que l’activitat estigui exhaurida (no cal tocar l’aforament i el web segueix mostrant-la exhaurida). Quan paga, rep les entrades amb el QR com qualsevol compra del web i suma punts si és soci. Si no paga a temps, la comanda es cancel·la i les places s’alliberen.</p></div>
		<?php if ( ! $tipus ) : ?>
			<p><strong>Aquesta activitat no té tipus d’entrada configurats.</strong></p></div>
			<?php
			return;
		endif;
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="lga-cm">
			<?php wp_nonce_field( 'lga_comanda_manual' ); ?>
			<input type="hidden" name="action" value="lga_comanda_manual">
			<input type="hidden" name="event" value="<?php echo (int) $ev; ?>">
			<table class="form-table" role="presentation">
				<?php if ( $espera ) : ?>
				<tr><th><label for="lga-cm-espera">Llista d’espera</label></th><td>
					<select name="espera" id="lga-cm-espera">
						<option value="0">— No és de la llista d’espera —</option>
						<?php
						$i = 0;
						foreach ( $espera as $x ) :
							$i++;
							?>
							<option value="<?php echo (int) $x->id; ?>" data-nom="<?php echo esc_attr( $x->nom ); ?>" data-email="<?php echo esc_attr( $x->email ); ?>" data-mobil="<?php echo esc_attr( $x->mobil ); ?>" data-qty="<?php echo (int) $x->qty; ?>" <?php selected( $sel_esp, (int) $x->id ); ?>><?php echo esc_html( $i . '. ' . $x->nom . ' · ' . $x->email . ' · ' . (int) $x->qty . ' ent.' . ( 'avisat' === $x->estat ? ' (avisada)' : '' ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description">Omple les dades de la persona. Mentre tingui la comanda pendent queda «Avisada» (no rep avisos de revenda) i, quan pagui, «Ha comprat».</p>
				</td></tr>
				<?php endif; ?>
				<tr><th><label for="lga-cm-nom">Nom i cognoms</label></th><td><input type="text" name="nom" id="lga-cm-nom" class="regular-text" required></td></tr>
				<tr><th><label for="lga-cm-email">Correu</label></th><td><input type="email" name="email" id="lga-cm-email" class="regular-text" required></td></tr>
				<tr><th><label for="lga-cm-mobil">Mòbil</label></th><td><input type="tel" name="mobil" id="lga-cm-mobil" class="regular-text"></td></tr>
				<tr><th><label for="lga-cm-tipus">Entrada</label></th><td>
					<select name="tipus" id="lga-cm-tipus">
						<?php foreach ( $tipus as $t ) : ?>
							<option value="<?php echo esc_attr( $t['id'] ); ?>" data-preu="<?php echo esc_attr( number_format( (float) $t['preu'], 2, ',', '' ) ); ?>"><?php echo esc_html( $t['nom'] . ' · ' . wp_strip_all_tags( LGA_Preus::money( $t['preu'] ) ) . ( $t['soci'] ? ' (només socis)' : '' ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<label style="margin-left:12px">Quantitat <input type="number" name="quantitat" id="lga-cm-qty" value="1" min="1" max="20" style="width:5em"></label>
				</td></tr>
				<tr><th><label for="lga-cm-preu">Preu per entrada</label></th><td>
					<input type="text" name="preu" id="lga-cm-preu" size="8" value="<?php echo esc_attr( number_format( (float) $tipus[0]['preu'], 2, ',', '' ) ); ?>"> €
					<?php if ( 'cap' !== $dsp['mode'] ) : ?>
						<label style="margin-left:12px"><input type="checkbox" name="despeses" value="1" checked> Despeses de gestió com al web (<?php echo esc_html( LGA_Tickets::DESPESES_MODES[ $dsp['mode'] ] ?? $dsp['mode'] ); ?>: <?php echo esc_html( LGA_Tickets::text_despeses( $dsp ) ); ?>)</label>
					<?php endif; ?>
				</td></tr>
				<tr><th>Assistents</th><td id="lga-cm-assistents">
					<p class="description">Nom i DNI de cada assistent (opcional si no és nominal; si ho deixes en blanc, surt el nom del comprador). Per a entrades de soci, posa el DNI.</p>
				</td></tr>
				<tr><th><label for="lga-cm-termini">Termini per pagar</label></th><td>
					<select name="termini" id="lga-cm-termini">
						<?php foreach ( self::TERMINIS as $h => $l ) : ?>
							<option value="<?php echo (int) $h; ?>" <?php selected( 48, $h ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description">Mai més enllà de l’inici de l’activitat. Es revisa cada hora.</p>
				</td></tr>
				<tr><th>Correu</th><td><label><input type="checkbox" name="envia" value="1" checked> Envia ara el correu amb l’enllaç de pagament</label></td></tr>
			</table>
			<?php submit_button( 'Crea la comanda' ); ?>
		</form>
		<script>
		(function(){
			var f=document.getElementById('lga-cm'),q=document.getElementById('lga-cm-qty'),box=document.getElementById('lga-cm-assistents'),
				tp=document.getElementById('lga-cm-tipus'),pr=document.getElementById('lga-cm-preu'),es=document.getElementById('lga-cm-espera');
			function pinta(){
				var n=Math.max(1,Math.min(20,parseInt(q.value,10)||1)),fets=box.querySelectorAll('.lga-cm-a').length,i,d;
				for(i=fets;i<n;i++){d=document.createElement('div');d.className='lga-cm-a';d.style.margin='4px 0';
					d.innerHTML=(i+1)+'. <input type="text" name="assistents['+i+'][nom]" placeholder="Nom i cognoms" size="30"> <input type="text" name="assistents['+i+'][dni]" placeholder="DNI (opcional)" size="12">';box.appendChild(d);}
				box.querySelectorAll('.lga-cm-a').forEach(function(x,j){x.style.display=j<n?'':'none';x.querySelectorAll('input').forEach(function(y){y.disabled=j>=n;});});
			}
			q.addEventListener('input',pinta);pinta();
			tp.addEventListener('change',function(){pr.value=tp.options[tp.selectedIndex].getAttribute('data-preu');});
			function omple(){if(!es)return;var o=es.options[es.selectedIndex];if(!o||o.value==='0')return;
				f.nom.value=o.getAttribute('data-nom');f.email.value=o.getAttribute('data-email');f.mobil.value=o.getAttribute('data-mobil');q.value=o.getAttribute('data-qty');pinta();}
			if(es){es.addEventListener('change',omple);omple();}
		})();
		</script>
		</div>
		<?php
	}

	public static function crea() {
		if ( ! self::pot() ) {
			wp_die( 'No tens permís per gestionar les entrades.' );
		}
		check_admin_referer( 'lga_comanda_manual' );
		$in  = wp_unslash( $_POST ); // phpcs:ignore
		$ev  = absint( $in['event'] ?? 0 );
		$tor = self::url( $ev );
		$err = function ( $text ) use ( $tor ) {
			self::avisa( 'error', $text );
			wp_safe_redirect( $tor );
			exit;
		};
		if ( ! $ev || ! LGA_Tickets::es_propia( $ev ) ) {
			$err( 'Aquesta activitat no té venda pròpia d’entrades.' );
		}
		$t = LGA_Tickets::tipus( $ev, sanitize_title( $in['tipus'] ?? '' ) );
		if ( ! $t ) {
			$err( 'Tria un tipus d’entrada.' );
		}
		$nom   = trim( preg_replace( '/\s+/', ' ', sanitize_text_field( $in['nom'] ?? '' ) ) );
		$email = sanitize_email( $in['email'] ?? '' );
		$mobil = sanitize_text_field( $in['mobil'] ?? '' );
		$qty   = min( 20, max( 1, absint( $in['quantitat'] ?? 1 ) ) );
		if ( '' === $nom || ! is_email( $email ) ) {
			$err( 'Falten el nom o un correu vàlid.' );
		}
		$preu = '' !== trim( (string) ( $in['preu'] ?? '' ) ) ? max( 0, round( (float) LGA_Preus::to_float( $in['preu'] ), 2 ) ) : (float) $t['preu'];
		$dsp  = LGA_Tickets::despeses( $ev );
		if ( empty( $in['despeses'] ) ) {
			$dsp['mode'] = 'cap';
		}
		$desp = LGA_Tickets::despesa( $ev, $preu, $dsp );
		$unit = $preu + ( 'apart' === $dsp['mode'] ? $desp : 0 );

		// Assistents.
		$assist = array();
		$cfg    = LGA_Tickets::config( $ev );
		for ( $i = 0; $i < $qty; $i++ ) {
			$a   = (array) ( $in['assistents'][ $i ] ?? array() );
			$an  = trim( preg_replace( '/\s+/', ' ', sanitize_text_field( $a['nom'] ?? '' ) ) );
			$raw = trim( sanitize_text_field( $a['dni'] ?? '' ) );
			$dni = '' === $raw ? '' : LGA_Tickets::normalitza_dni( $raw );
			if ( '' !== $raw && ! $dni ) {
				$err( 'DNI no vàlid: ' . esc_html( $raw ) . '.' );
			}
			if ( '' === $an && ( $cfg['nominal'] || 0 === $i ) ) {
				$an = 0 === $i ? $nom : '';
			}
			$assist[] = array(
				'nom'         => $an,
				'dni_mascara' => $dni ? LGA_Tickets::mascara_dni( $dni ) : '',
				'persona'     => $dni ? LGA_Tickets::clau_dni( $dni ) : '',
			);
		}

		// Termini: com a màxim, l'inici de l'activitat.
		$hores  = absint( $in['termini'] ?? 48 );
		$hores  = isset( self::TERMINIS[ $hores ] ) ? $hores : 48;
		$caduca = time() + $hores * HOUR_IN_SECONDS;
		$inici  = self::inici( $ev );
		if ( $inici && $caduca > $inici ) {
			$caduca = $inici;
		}
		if ( $caduca <= time() + 15 * MINUTE_IN_SECONDS ) {
			$err( 'L’activitat ja ha començat o és a punt de començar.' );
		}

		$prod = LGA_Tickets_Woo::producte( $ev, true );
		if ( ! $prod ) {
			$err( 'No s’ha pogut preparar el producte de l’activitat.' );
		}
		$parts = explode( ' ', $nom, 2 );
		$order = wc_create_order( array( 'status' => 'pending', 'created_via' => 'lga-oficina' ) );
		if ( is_wp_error( $order ) ) {
			$err( 'No s’ha pogut crear la comanda: ' . esc_html( $order->get_error_message() ) );
		}
		$order->set_billing_first_name( $parts[0] );
		$order->set_billing_last_name( $parts[1] ?? '' );
		$order->set_billing_email( $email );
		$order->set_billing_phone( $mobil );
		// Sense client assignat: així l'enllaç de pagament funciona sense haver d'iniciar sessió.

		$item = new WC_Order_Item_Product();
		$item->set_product( wc_get_product( $prod ) );
		$item->set_quantity( $qty );
		$item->set_subtotal( $unit * $qty );
		$item->set_total( $unit * $qty );
		$d = array(
			'event'      => (int) $ev,
			'tipus'      => $t['id'],
			'tipus_nom'  => $t['nom'],
			'preu'       => $preu,
			'despesa'    => $desp,
			'despeses'   => $dsp['mode'],
			'soci'       => (int) $t['soci'],
			'assistents' => $assist,
			'quantitat'  => $qty,
			'persona'    => $t['soci'] ? ( $assist[0]['persona'] ?? '' ) : '',
			'clau'       => wp_generate_password( 8, false ),
			'oficina'    => 1,
		);
		$item->add_meta_data( '_lga_tk', $d, true );
		$item->add_meta_data( 'lga_activitat', get_the_title( $ev ), true );
		$item->add_meta_data( 'lga_tipus', $t['nom'], true );
		$noms = array_filter( wp_list_pluck( $assist, 'nom' ) );
		if ( $noms ) {
			$item->add_meta_data( 'lga_assistents', implode( ', ', $noms ), true );
		}
		if ( $desp > 0 && 'incloses' === $dsp['mode'] ) {
			$item->add_meta_data( 'lga_despeses', 'incloses, ' . wp_strip_all_tags( LGA_Preus::money( $desp ) ) . ' per entrada', true );
		}
		$order->add_item( $item );

		$esp_id = absint( $in['espera'] ?? 0 );
		if ( ! $esp_id && ! empty( $in['espera_per_correu'] ) && self::taula_espera() ) {
			// Persona de la llista (encara que ja figuri com a «No ha comprat a temps»): es busca pel correu.
			global $wpdb;
			$esp_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::taula_espera() . ' WHERE event_id = %d AND LOWER(email) = %s ORDER BY id DESC LIMIT 1', $ev, strtolower( $email ) ) ); // phpcs:ignore
		}
		$order->update_meta_data( self::META_CADUCA, $caduca );
		$disc = trim( sanitize_text_field( $in['disculpes'] ?? '' ) );
		if ( '' !== $disc ) {
			$order->update_meta_data( self::META_DISCULPES, $disc );
		}
		if ( $esp_id ) {
			$order->update_meta_data( self::META_ESPERA, $esp_id );
		}
		$order->calculate_totals( false );
		$order->add_order_note( sprintf( 'Comanda feta des de l’oficina per %s. Places retingudes fins al %s.', wp_get_current_user()->display_name, wp_date( 'j/n/Y H:i', $caduca ) ) );
		$order->save();
		if ( class_exists( 'LGA_Woo_Entitat' ) ) {
			LGA_Woo_Entitat::instance()->marca_comanda( $order );
		}

		// Si passen de l'aforament, aquest puja en la mateixa quantitat (l'activitat segueix exhaurida, sense cap finestra per comprar).
		$afor = (int) LGA_Tickets::aforament( $ev );
		if ( $afor > 0 ) {
			$falta = max( 0, (int) LGA_Tickets::ocupades( $ev ) + $qty - $afor );
			if ( $falta ) {
				update_post_meta( $ev, '_venda_aforament', $afor + $falta );
				$order->update_meta_data( self::META_AFOR, $falta );
				$order->add_order_note( sprintf( 'Aforament de l\'activitat: %d → %d (+%d per aquesta comanda). Torna al valor d\'abans si es cancel·la o caduca.', $afor, $afor + $falta, $falta ) );
				$order->save();
			}
		}

		// Entrades pendents: retenen la plaça.
		LGA_Tickets_Woo::instance()->crea_pendents( $order );

		// Llista d'espera: «Avisada» fins al termini (no rep avisos de revenda).
		if ( $esp_id && self::taula_espera() ) {
			global $wpdb;
			$wpdb->update( self::taula_espera(), array( 'estat' => 'avisat', 'avisat' => current_time( 'mysql' ), 'caduca' => wp_date( 'Y-m-d H:i:s', $caduca + 2 * HOUR_IN_SECONDS ) ), array( 'id' => $esp_id, 'event_id' => $ev ) );
		}

		$enviat = false;
		if ( ! empty( $in['envia'] ) ) {
			$enviat = self::envia_enllac( $order );
		}
		self::avisa( 'success', sprintf(
			'Comanda #%s creada: %d %s, %s. %s Enllaç de pagament: <a href="%s" target="_blank">%s</a>',
			esc_html( $order->get_order_number() ),
			$qty,
			$qty > 1 ? 'entrades' : 'entrada',
			wp_strip_all_tags( wc_price( $order->get_total() ) ),
			$enviat ? 'S’ha enviat el correu a ' . esc_html( $email ) . '.' : 'No s’ha enviat cap correu.',
			esc_url( $order->get_checkout_payment_url() ),
			esc_html( $order->get_checkout_payment_url() )
		) );
		wp_safe_redirect( current_user_can( 'edit_shop_orders' ) ? $order->get_edit_order_url() : self::url_entrades( $ev ) );
		exit;
	}

	/** Correu de WooCommerce «Factura / detalls de la comanda» amb l'enllaç per pagar. */
	public static function envia_enllac( $order, $a = '' ) {
		$emails = WC()->mailer()->get_emails();
		if ( empty( $emails['WC_Email_Customer_Invoice'] ) ) {
			return false;
		}
		$canvia = null;
		if ( $a && is_email( $a ) ) {
			$canvia = function () use ( $a ) {
				return $a;
			};
			add_filter( 'woocommerce_email_recipient_customer_invoice', $canvia, 99 );
		}
		$emails['WC_Email_Customer_Invoice']->trigger( $order->get_id(), $order );
		if ( $canvia ) {
			remove_filter( 'woocommerce_email_recipient_customer_invoice', $canvia, 99 );
		}
		$order->add_order_note( ( $canvia ? 'Prova de l\'enllaç de pagament enviada a ' . $a : 'Enllaç de pagament enviat a ' . $order->get_billing_email() ) . '.' );
		return true;
	}

	/** Prova del correu al correu de l'administrador (no al client). */
	public static function envia_prova() {
		if ( ! self::pot() ) {
			wp_die( 'No tens permís.' );
		}
		check_admin_referer( 'lga_cm_prova' );
		$o = wc_get_order( absint( $_POST['order'] ?? 0 ) ); // phpcs:ignore
		$a = sanitize_email( wp_unslash( $_POST['a'] ?? '' ) ); // phpcs:ignore
		if ( $o && self::es_manual( $o ) && is_email( $a ) && self::envia_enllac( $o, $a ) ) {
			self::avisa( 'success', 'Prova enviada a ' . esc_html( $a ) . ' (el client no ha rebut res).' );
		} else {
			self::avisa( 'error', 'No s\'ha pogut enviar la prova.' );
		}
		wp_safe_redirect( $o ? $o->get_edit_order_url() : admin_url() );
		exit;
	}

	public static function marca_factura( $recipient, $object, $email ) {
		if ( class_exists( 'LGA_Tickets_Woo' ) && $object instanceof WC_Order ) {
			LGA_Tickets_Woo::instance()->correu_woo_activat( true, $object, $email );
		}
		return $recipient;
	}

	/** Al correu amb l'enllaç: fins quan es pot pagar. */
	public static function text_termini( $order, $sent_to_admin, $plain, $email ) {
		if ( $sent_to_admin || ! $email || 'customer_invoice' !== $email->id || ! self::es_manual( $order ) || $order->is_paid() ) {
			return;
		}
		$quan = wp_date( 'j/n/Y \a \l\e\s H:i', (int) $order->get_meta( self::META_CADUCA ) );
		$disc = (string) $order->get_meta( self::META_DISCULPES );
		if ( '' !== $disc ) {
			echo $plain ? "\n" . esc_html( $disc ) . "\n" : '<p style="margin:0 0 12px">' . esc_html( $disc ) . '</p>';
		}
		$text = 'Et guardem les places fins al ' . $quan . '. Si no s’ha pagat abans, la comanda s’anul·larà i les places quedaran lliures. Quan paguis, rebràs les entrades amb el codi QR en un correu a part.';
		if ( $plain ) {
			echo "\n" . esc_html( $text ) . "\n\n";
		} else {
			echo '<p style="margin:0 0 16px"><strong>' . esc_html( $text ) . '</strong></p>';
		}
	}

	/** Cada hora: les comandes de l'oficina no pagades a temps es cancel·len (i les places s'alliberen). */
	public static function caduca() {
		$ids = wc_get_orders( array(
			'status'     => array( 'pending', 'failed' ),
			'limit'      => 200,
			'return'     => 'ids',
			'meta_query' => array( array( 'key' => self::META_CADUCA, 'value' => time(), 'compare' => '<', 'type' => 'NUMERIC' ) ), // phpcs:ignore
		) );
		foreach ( $ids as $id ) {
			$o = wc_get_order( $id );
			// Comprova el termini aquí (wc_get_orders pot ignorar el filtre per meta i tornar totes les pendents).
			if ( $o && ! $o->is_paid() && self::es_manual( $o ) && (int) $o->get_meta( self::META_CADUCA ) < time() ) {
				$o->update_status( 'cancelled', 'Termini de pagament acabat: places alliberades.' );
			}
		}
	}

	/** Pagament fallit dins del termini: les places continuen retingudes perquè pugui tornar-ho a provar. */
	public static function fallida( $order_id ) {
		$o = wc_get_order( $order_id );
		if ( ! $o || ! self::es_manual( $o ) || (int) $o->get_meta( self::META_CADUCA ) < time() ) {
			return;
		}
		foreach ( LGA_Tickets::per_ordre( $order_id ) as $t ) {
			if ( 'anullada' === $t->estat && LGA_Tickets_Woo::anullada_automatica( $t ) ) {
				LGA_Tickets::set_estat( $t->id, 'pendent', array( 'notes' => 'Pagament fallit: plaça retinguda fins al termini.' ) );
			}
		}
	}

	public static function espera_pagada( $order_id ) {
		$o = wc_get_order( $order_id );
		$e = $o ? absint( $o->get_meta( self::META_ESPERA ) ) : 0;
		if ( ! $e || ! $o->is_paid() || ! self::taula_espera() ) {
			return;
		}
		global $wpdb;
		$wpdb->update( self::taula_espera(), array( 'estat' => 'comprat' ), array( 'id' => $e ) );
	}

	/**
	 * Entrades d'una comanda que s'han passat a un altre correu abans de pagar-la:
	 * en pagar-se, cadascú rep les seves (el correu normal només porta les del comprador).
	 */
	public static function envia_traspassades( $order_id ) {
		$o = wc_get_order( $order_id );
		if ( ! $o || ! $o->is_paid() ) {
			return;
		}
		$fets = (array) $o->get_meta( '_lga_cm_grups' );
		$nous = false;
		foreach ( LGA_Tickets::per_ordre( $order_id ) as $t ) {
			if ( $t->grup === $o->get_order_key() || in_array( $t->grup, $fets, true ) || 'valida' !== $t->estat ) {
				continue;
			}
			if ( LGA_Tickets_Front::envia_correu( $t->grup ) ) {
				$fets[] = $t->grup;
				$nous   = true;
			}
		}
		if ( $nous ) {
			$o->update_meta_data( '_lga_cm_grups', array_values( array_unique( $fets ) ) );
			$o->save_meta_data();
		}
	}

	public static function paperera( $order_id ) {
		$o = wc_get_order( $order_id );
		if ( ! $o instanceof WC_Order || ! self::es_manual( $o ) || $o->is_paid() ) {
			return;
		}
		foreach ( LGA_Tickets::per_ordre( $order_id ) as $t ) {
			if ( 'pendent' === $t->estat ) {
				LGA_Tickets::set_estat( $t->id, 'anullada', array( 'notes' => 'Comanda cancel·lada: comanda eliminada.' ) );
			}
		}
		self::espera_cancellada( $order_id );
		self::torna_aforament( $order_id );
	}

	/** Comanda de l'oficina no pagada i cancel·lada: l'aforament torna al valor d'abans. */
	public static function torna_aforament( $order_id ) {
		$o = wc_get_order( $order_id );
		$x = $o ? (int) $o->get_meta( self::META_AFOR ) : 0;
		if ( $x < 1 || $o->is_paid() ) {
			return;
		}
		foreach ( LGA_Tickets::per_ordre( $order_id ) as $t ) {
			if ( in_array( $t->estat, array( 'valida', 'usada' ), true ) ) {
				return;
			}
		}
		$ev = 0;
		foreach ( $o->get_items() as $it ) {
			$d = $it->get_meta( '_lga_tk' );
			if ( $d ) {
				$ev = (int) $d['event'];
			}
		}
		if ( $ev ) {
			update_post_meta( $ev, '_venda_aforament', max( 0, (int) LGA_Tickets::aforament( $ev ) - $x ) );
			$o->add_order_note( sprintf( 'Aforament de l\'activitat: -%d (comanda no pagada).', $x ) );
		}
		$o->update_meta_data( self::META_AFOR, 0 );
		$o->save_meta_data();
	}

	public static function espera_cancellada( $order_id ) {
		$o = wc_get_order( $order_id );
		$e = $o ? absint( $o->get_meta( self::META_ESPERA ) ) : 0;
		if ( ! $e || ! self::taula_espera() ) {
			return;
		}
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::taula_espera() . " SET estat = 'caducat' WHERE id = %d AND estat = 'avisat'", $e ) ); // phpcs:ignore
	}

	/* ---------------------------------------------------------------
	 * 2. Fitxa de la comanda: entrades i canvi de titular
	 * ------------------------------------------------------------- */

	public static function substitueix_caixa() {
		if ( class_exists( 'LGA_Tickets_Woo' ) ) {
			// La caixa antiga era a la columna estreta de la dreta: ara és un quadre a la columna principal.
			remove_action( 'woocommerce_admin_order_data_after_order_details', array( LGA_Tickets_Woo::instance(), 'admin_comanda' ) );
			add_action( 'add_meta_boxes', array( __CLASS__, 'quadre' ), 20, 2 );
		}
	}

	public static function quadre( $tipus = '', $obj = null ) {
		$pantalles = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$pantalles[] = wc_get_page_screen_id( 'shop-order' );
		}
		foreach ( array_unique( array_filter( $pantalles ) ) as $p ) {
			add_meta_box( 'lga-cm-entrades', 'Entrades', array( __CLASS__, 'caixa_quadre' ), $p, 'normal', 'high' );
		}
	}

	public static function caixa_quadre( $obj ) {
		$order = $obj instanceof WC_Order ? $obj : ( isset( $obj->ID ) ? wc_get_order( $obj->ID ) : null );
		if ( $order ) {
			self::caixa( $order );
		}
	}

	public static function caixa( $order ) {
		$tickets = LGA_Tickets::per_ordre( $order->get_id() );
		$sense   = false;
		foreach ( $order->get_items() as $it ) {
			$pid = $it instanceof WC_Order_Item_Product ? $it->get_product_id() : 0;
			if ( $pid && get_post_meta( $pid, '_lga_activitat_id', true ) && ! $it->get_meta( '_lga_tk' ) ) {
				$sense = (int) get_post_meta( $pid, '_lga_activitat_id', true );
			}
		}
		if ( ! $tickets && ! $sense ) {
			return;
		}
		echo '<div class="lga-cm-caixa">';
		if ( $sense ) {
			echo '<p style="color:#b32d2e"><strong>Atenció:</strong> aquesta línia d’entrades s’ha afegit a mà i <strong>no generarà entrades</strong> en pagar-se. Fes la comanda des de <a href="' . esc_url( self::url( $sense ) ) . '">Comanda amb enllaç de pagament</a>.</p>';
		}
		if ( self::es_manual( $order ) && ! $order->is_paid() && $order->has_status( array( 'pending', 'failed' ) ) ) {
			$c = (int) $order->get_meta( self::META_CADUCA );
			echo '<p>Comanda de l’oficina. Places retingudes fins al <strong>' . esc_html( wp_date( 'j/n/Y H:i', $c ) ) . '</strong>' . ( $c < time() ? ' (termini acabat: es cancel·larà en la propera revisió)' : '' ) . '.<br>Enllaç de pagament: <a href="' . esc_url( $order->get_checkout_payment_url() ) . '" target="_blank">' . esc_html( $order->get_checkout_payment_url() ) . '</a><br><small>Per tornar-lo a enviar: «Accions de la comanda» → «Envia els detalls de la comanda al client».</small></p>';
		}
		if ( self::es_manual( $order ) && ! $order->is_paid() && $order->has_status( array( 'pending', 'failed' ) ) ) {
			// Fora del formulari principal (HTML no admet formularis niats): es fa amb un botó que envia una petició pròpia.
			echo '<p><input type="email" id="lga-cm-prova-a" value="' . esc_attr( wp_get_current_user()->user_email ) . '" size="28"> <button type="button" class="button" id="lga-cm-prova" data-nonce="' . esc_attr( wp_create_nonce( 'lga_cm_prova' ) ) . '" data-order="' . (int) $order->get_id() . '" data-url="' . esc_url( admin_url( 'admin-post.php' ) ) . '">Envia’m una prova del correu a aquest correu</button> <span id="lga-cm-prova-r"></span></p>';
			echo '<script>document.getElementById("lga-cm-prova").addEventListener("click",function(){var b=this,f=new FormData();f.append("action","lga_cm_prova");f.append("_wpnonce",b.dataset.nonce);f.append("order",b.dataset.order);f.append("a",document.getElementById("lga-cm-prova-a").value);b.disabled=true;fetch(b.dataset.url,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){document.getElementById("lga-cm-prova-r").textContent=r.ok?"Prova enviada.":"Error.";b.disabled=false;});});</script>';
		}
		if ( ! $tickets ) {
			echo '</div>';
			return;
		}
		wp_nonce_field( 'lga_cm_canvi', 'lga_cm_nonce' );
		echo '<table class="widefat striped" style="margin:6px 0;width:100%"><thead><tr><th>Codi</th><th>Entrada</th><th>Estat</th><th>Assistent</th><th>DNI</th><th>Correu on va</th></tr></thead><tbody>';
		foreach ( $tickets as $t ) {
			$edit = in_array( $t->estat, array( 'pendent', 'valida' ), true );
			echo '<tr><td><code>' . esc_html( $t->codi ) . '</code></td><td>' . esc_html( $t->tipus_nom ) . '</td><td>' . esc_html( LGA_Tickets::ESTATS[ $t->estat ] ?? $t->estat ) . '</td>';
			if ( $edit ) {
				printf(
					'<td><input type="text" name="lga_cm[%1$d][nom]" value="%2$s" style="width:100%%;min-width:140px"></td><td><input type="text" name="lga_cm[%1$d][dni]" value="" placeholder="%3$s" size="10"></td><td><input type="email" name="lga_cm[%1$d][email]" value="%4$s" style="width:100%%;min-width:140px"></td>',
					(int) $t->id,
					esc_attr( $t->nom ),
					esc_attr( $t->dni_mascara ?: 'nou DNI' ),
					esc_attr( $t->comprador_email )
				);
			} else {
				echo '<td>' . esc_html( $t->nom ?: '—' ) . '</td><td>' . esc_html( $t->dni_mascara ) . '</td><td>' . esc_html( $t->comprador_email ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';
		echo '<p style="margin:4px 0"><label style="display:inline"><input type="checkbox" name="lga_cm_envia" value="1" checked style="width:auto;min-width:0"> Envia l’entrada nova per correu</label><br><small>Canvia el nom, el DNI o el correu i desa la comanda («Actualitza»). L’entrada canviada rep un <strong>codi QR nou</strong> (l’antic deixa de servir). Si canvia el correu, la persona nova rep només la seva entrada i la pot gestionar des de l’àrea privada. Els diners de qualsevol devolució tornen a la targeta de qui va pagar la comanda.</small></p>';
		$ev = (int) $tickets[0]->event_id;
		echo '<p><a href="' . esc_url( add_query_arg( 's', $order->get_id(), self::url_entrades( $ev ) ) ) . '">Gestiona aquestes entrades</a></p></div>';
	}

	public static function desa_canvis( $order_id, $order = null ) {
		if ( empty( $_POST['lga_cm'] ) || empty( $_POST['lga_cm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lga_cm_nonce'] ) ), 'lga_cm_canvi' ) || ! self::pot() ) { // phpcs:ignore
			return;
		}
		global $wpdb;
		$order  = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		$envia  = ! empty( $_POST['lga_cm_envia'] ); // phpcs:ignore
		$dades  = (array) wp_unslash( $_POST['lga_cm'] ); // phpcs:ignore
		$grups  = array(); // Correu nou → grup nou (les entrades que van a la mateixa persona, juntes).
		$enviar = array();
		$fets   = array();
		foreach ( $dades as $id => $d ) {
			$t = LGA_Tickets::get( absint( $id ) );
			if ( ! $t || (int) $t->order_id !== (int) $order_id || ! in_array( $t->estat, array( 'pendent', 'valida' ), true ) ) {
				continue;
			}
			$nom   = trim( preg_replace( '/\s+/', ' ', sanitize_text_field( $d['nom'] ?? '' ) ) );
			$email = strtolower( sanitize_email( $d['email'] ?? '' ) );
			$raw   = trim( sanitize_text_field( $d['dni'] ?? '' ) );
			$dni   = '' === $raw ? '' : LGA_Tickets::normalitza_dni( $raw );
			$canvi_nom   = '' !== $nom && $nom !== $t->nom;
			$canvi_email = is_email( $email ) && strtolower( $t->comprador_email ) !== $email;
			if ( '' !== $raw && ! $dni ) {
				self::avisa( 'error', esc_html( $t->codi ) . ': DNI no vàlid (' . esc_html( $raw ) . '). No s’ha canviat.' );
				continue;
			}
			if ( ! $canvi_nom && ! $canvi_email && ! $dni ) {
				continue;
			}
			if ( '' === $nom && ( $canvi_email || $dni ) ) {
				$nom = $t->nom;
			}
			$persona = $dni ? LGA_Tickets::clau_dni( $dni ) : '';
			if ( $persona && $persona !== $t->persona && LGA_Tickets::entrades_persona( $t->event_id, $persona ) ) {
				self::avisa( 'error', esc_html( $t->codi ) . ': aquest DNI ja té entrada per a aquesta activitat. No s’ha canviat.' );
				continue;
			}
			$nou = array(
				'codi'  => LGA_Tickets::nou_codi(),
				'nom'   => $nom,
				'canvi' => current_time( 'mysql' ),
				'notes' => trim( (string) $t->notes . ' Titular canviat per ' . wp_get_current_user()->display_name . ' el ' . current_time( 'd/m/Y H:i' ) . ' (abans: ' . $t->nom . ', ' . $t->comprador_email . ', codi ' . $t->codi . ').' ),
			);
			if ( $dni ) {
				$nou['dni_mascara'] = LGA_Tickets::mascara_dni( $dni );
				$nou['persona']     = $persona;
			} elseif ( $canvi_nom ) {
				// Persona diferent: el DNI anterior ja no és seu.
				$nou['dni_mascara'] = '';
				$nou['persona']     = '';
			}
			if ( $canvi_email ) {
				if ( ! isset( $grups[ $email ] ) ) {
					$grups[ $email ] = LGA_Tickets::nou_grup();
				}
				$nou['grup']            = $grups[ $email ];
				$nou['comprador_email'] = $email;
				$nou['comprador_nom']   = $nom;
			}
			$wpdb->update( LGA_Tickets::table(), $nou, array( 'id' => (int) $t->id ) );
			$fets[] = $t->codi . ' → ' . $nou['codi'] . ' (' . $nom . ( $canvi_email ? ', ' . $email : '' ) . ')';
			if ( 'valida' === $t->estat ) {
				$enviar[ $nou['grup'] ?? $t->grup ] = true;
			}
			if ( (int) $t->soci && ( ! $dni || ( method_exists( 'LGA_Tickets', 'socis_disponible' ) && LGA_Tickets::socis_disponible() && ! LGA_Tickets::es_soci_dni( $dni ) ) ) ) {
				self::avisa( 'warning', esc_html( $nou['codi'] ) . ' és una entrada de soci: comprova que ' . esc_html( $nom ) . ' és soci/a' . ( $dni ? ' (el DNI no surt a la base de socis)' : ' (no s’ha indicat el DNI)' ) . '.' );
			}
		}
		if ( ! $fets ) {
			return;
		}
		$order->add_order_note( 'Canvi de titular d’entrades: ' . implode( '; ', $fets ) . '. L’antic codi QR ja no és vàlid.' );
		$enviats = array();
		$marcats = (array) $order->get_meta( '_lga_cm_grups' );
		foreach ( array_keys( $enviar ) as $g ) {
			$marcats[] = $g; // Ja té la seva entrada (o no la vol rebre ara): no es tornarà a enviar en pagar.
			if ( $envia && LGA_Tickets_Front::envia_correu( $g ) ) {
				$x         = LGA_Tickets::per_grup( $g );
				$enviats[] = $x ? $x[0]->comprador_email : $g;
			}
		}
		$order->update_meta_data( '_lga_cm_grups', array_values( array_unique( $marcats ) ) );
		$order->save_meta_data();
		self::avisa( 'success', 'Entrades canviades: ' . esc_html( implode( '; ', $fets ) ) . '.' . ( $enviats ? ' Correu enviat a ' . esc_html( implode( ', ', array_unique( $enviats ) ) ) . '.' : ( $envia && $enviar ? ' No s’ha pogut enviar el correu.' : '' ) ) );
	}
}
