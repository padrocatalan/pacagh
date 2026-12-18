<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entrades pròpies: dades, configuració per activitat, disponibilitat i socis.
 *
 * Taula {prefix}lga_entrades: una fila per entrada (per persona).
 * Estats: pendent (comanda sense pagar, reté la plaça) · valida · usada ·
 *         retornada (diners retornats) · anullada (cancel·lada sense cobrar).
 *
 * Configuració de l'activitat (meta _lga_tickets):
 *   nominal      1 = nom i DNI de cada assistent
 *   max_comanda  entrades màximes per compra
 *   tipus[]      id, nom, preu, soci (només socis), inici, fi (Y-m-d H:i), quota, max_persona
 * Tipus de venda (meta _venda_tipus): entrapolis | propia | reserva | gratuit.
 * Aforament (meta _venda_aforament).
 */
class LGA_Tickets {

	const DB_VERSION = '2';
	const META       = '_lga_tickets';
	const ACTIUS     = array( 'pendent', 'valida', 'usada' ); // Ocupen plaça.

	const ESTATS = array(
		'pendent'  => 'Pendent de pagament',
		'valida'   => 'Vàlida',
		'usada'    => 'Ha entrat',
		'retornada' => 'Retornada',
		'anullada' => 'Anul·lada',
	);

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'lga_entrades';
	}

	/* ---------------------------------------------------------------
	 * Instal·lació
	 * ------------------------------------------------------------- */

	public static function maybe_install() {
		if ( get_option( 'lga_tickets_db' ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		$c = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE $t (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			codi varchar(16) NOT NULL,
			grup varchar(64) NOT NULL DEFAULT '',
			event_id bigint(20) unsigned NOT NULL,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			item_id bigint(20) unsigned NOT NULL DEFAULT 0,
			tipus varchar(40) NOT NULL DEFAULT '',
			tipus_nom varchar(100) NOT NULL DEFAULT '',
			soci tinyint(1) NOT NULL DEFAULT 0,
			preu decimal(10,2) NOT NULL DEFAULT 0,
			despesa decimal(10,2) NOT NULL DEFAULT 0,
			despesa_mode varchar(10) NOT NULL DEFAULT '',
			nom varchar(190) NOT NULL DEFAULT '',
			dni_mascara varchar(20) NOT NULL DEFAULT '',
			persona char(64) NOT NULL DEFAULT '',
			comprador_nom varchar(190) NOT NULL DEFAULT '',
			comprador_email varchar(190) NOT NULL DEFAULT '',
			estat varchar(20) NOT NULL DEFAULT 'pendent',
			origen varchar(20) NOT NULL DEFAULT 'web',
			creat datetime NOT NULL,
			usada datetime NULL,
			usada_per bigint(20) unsigned NOT NULL DEFAULT 0,
			canvi datetime NULL,
			notes text NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY codi (codi),
			KEY event_estat (event_id, estat),
			KEY grup (grup),
			KEY order_item (order_id, item_id),
			KEY persona (event_id, persona)
		) $c;" );
		// Per si dbDelta no ha afegit alguna columna nova a una taula existent.
		$cols = array_map( 'strtolower', (array) $wpdb->get_col( "SHOW COLUMNS FROM $t" ) ); // phpcs:ignore
		$noves = array(
			'despesa'      => "ALTER TABLE $t ADD COLUMN despesa decimal(10,2) NOT NULL DEFAULT 0",
			'despesa_mode' => "ALTER TABLE $t ADD COLUMN despesa_mode varchar(10) NOT NULL DEFAULT ''",
		);
		foreach ( $noves as $col => $sql ) {
			if ( $cols && ! in_array( $col, $cols, true ) ) {
				$wpdb->query( $sql ); // phpcs:ignore
			}
		}
		update_option( 'lga_tickets_db', self::DB_VERSION, false );
	}

	/* ---------------------------------------------------------------
	 * Configuració de l'activitat
	 * ------------------------------------------------------------- */

	public static function venda( $event_id ) {
		return get_post_meta( $event_id, '_venda_tipus', true ) ?: 'entrapolis';
	}

	/** Venda gestionada pel web (pagament o reserva). */
	public static function es_propia( $event_id ) {
		return in_array( self::venda( $event_id ), array( 'propia', 'reserva' ), true );
	}

	public static function aforament( $event_id ) {
		return max( 0, (int) get_post_meta( $event_id, '_venda_aforament', true ) );
	}

	public static function config( $event_id ) {
		$c = get_post_meta( $event_id, self::META, true );
		return self::normalize( is_array( $c ) ? $c : array(), 'reserva' === self::venda( $event_id ) );
	}

	public static function normalize( $c, $gratuit = false ) {
		$d   = (array) ( $c['despeses'] ?? array() );
		$out = array(
			'nominal'     => isset( $c['nominal'] ) ? ( empty( $c['nominal'] ) ? 0 : 1 ) : 1,
			'max_comanda' => min( 50, max( 1, (int) ( $c['max_comanda'] ?? 10 ) ) ),
			'despeses'    => array(
				'mode' => in_array( $d['mode'] ?? '', array( 'defecte', 'cap', 'incloses', 'apart' ), true ) ? $d['mode'] : 'defecte',
				'fix'  => self::import_positiu( $d['fix'] ?? '' ),
				'pct'  => min( 50, self::import_positiu( $d['pct'] ?? '' ) ),
			),
			'tipus'       => array(),
		);
		$vistos = array();
		foreach ( (array) ( $c['tipus'] ?? array() ) as $t ) {
			$nom = trim( sanitize_text_field( $t['nom'] ?? '' ) );
			if ( '' === $nom ) {
				continue;
			}
			$id = sanitize_title( $t['id'] ?? '' ) ?: sanitize_title( $nom );
			while ( isset( $vistos[ $id ] ) ) {
				$id .= '-2';
			}
			$vistos[ $id ] = true;
			$preu = $gratuit ? 0 : ( class_exists( 'LGA_Preus' ) ? LGA_Preus::to_float( $t['preu'] ?? '' ) : (float) ( $t['preu'] ?? 0 ) );
			$out['tipus'][] = array(
				'id'          => $id,
				'nom'         => $nom,
				'preu'        => max( 0, (float) $preu ),
				'soci'        => empty( $t['soci'] ) ? 0 : 1,
				'inici'       => self::data_valida( $t['inici'] ?? '' ),
				'fi'          => self::data_valida( $t['fi'] ?? '' ),
				'quota'       => max( 0, (int) ( $t['quota'] ?? 0 ) ),
				'max_persona' => max( 1, (int) ( $t['max_persona'] ?? 1 ) ),
			);
		}
		return $out;
	}

	private static function import_positiu( $v ) {
		$v = class_exists( 'LGA_Preus' ) ? LGA_Preus::to_float( $v ) : (float) $v;
		return max( 0, round( (float) $v, 2 ) );
	}

	const DESPESES_MODES = array(
		'cap'      => 'Sense despeses de gestió',
		'incloses' => 'Incloses al preu',
		'apart'    => 'A part (se sumen al preu)',
	);

	/** Despeses de gestió efectives d'una activitat: [mode cap|incloses|apart, fix, pct]. */
	public static function despeses( $event_id ) {
		if ( 'reserva' === self::venda( $event_id ) ) {
			return array( 'mode' => 'cap', 'fix' => 0.0, 'pct' => 0.0 );
		}
		$d = self::config( $event_id )['despeses'];
		if ( 'defecte' === $d['mode'] ) {
			$s = class_exists( 'LGA_Settings' ) ? LGA_Settings::get() : array();
			$d = array(
				'mode' => in_array( $s['tk_despeses_mode'] ?? 'cap', array( 'cap', 'incloses', 'apart' ), true ) ? $s['tk_despeses_mode'] : 'cap',
				'fix'  => (float) ( $s['tk_despeses_fix'] ?? 0 ),
				'pct'  => (float) ( $s['tk_despeses_pct'] ?? 0 ),
			);
		}
		if ( $d['fix'] <= 0 && $d['pct'] <= 0 ) {
			$d['mode'] = 'cap';
		}
		return $d;
	}

	/**
	 * Despeses de gestió d'una entrada d'un preu donat (0 si és gratuïta o no n'hi ha).
	 * Incloses: és la part del preu que correspon a despeses (mai més que el preu).
	 * A part: és l'import que s'hi suma.
	 */
	public static function despesa( $event_id, $preu, $d = null ) {
		$d    = $d ?: self::despeses( $event_id );
		$preu = (float) $preu;
		if ( 'cap' === $d['mode'] || $preu <= 0 ) {
			return 0.0;
		}
		return min( 'incloses' === $d['mode'] ? $preu : PHP_FLOAT_MAX, round( (float) $d['fix'] + $preu * (float) $d['pct'] / 100, 2 ) );
	}

	/** Text curt per al públic, p. ex. «0,50 € + 2 %». */
	public static function text_despeses( $d ) {
		$p = array();
		if ( $d['fix'] > 0 ) {
			$p[] = LGA_Preus::money( $d['fix'] );
		}
		if ( $d['pct'] > 0 ) {
			$p[] = rtrim( rtrim( number_format( $d['pct'], 2, ',', '' ), '0' ), ',' ) . ' %';
		}
		return implode( ' + ', $p );
	}

	public static function data_valida( $v ) {
		$v = str_replace( 'T', ' ', trim( (string) $v ) );
		return preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $v ) ? $v : '';
	}

	public static function tipus( $event_id, $id ) {
		foreach ( self::config( $event_id )['tipus'] as $t ) {
			if ( $t['id'] === $id ) {
				return $t;
			}
		}
		return null;
	}

	/** Proposta de tipus a partir dels preus de la fitxa (Socis / No socis…). */
	public static function tipus_des_de_preus( $event_id ) {
		$preus = class_exists( 'LGA_Preus' ) ? LGA_Preus::get( $event_id ) : array( 'mode' => 'cap', 'linies' => array() );
		$out   = array();
		foreach ( $preus['linies'] as $l ) {
			$c    = trim( $l['concepte'] ) ?: 'Entrada';
			$low  = remove_accents( mb_strtolower( $c ) );
			$soci = false !== strpos( $low, 'soci' ) && false === strpos( $low, 'no soci' );
			$out[] = array( 'nom' => 'Preu únic' === $c ? 'Entrada' : $c, 'preu' => $l['import'], 'soci' => $soci ? 1 : 0 );
		}
		return $out ?: array( array( 'nom' => 'Entrada', 'preu' => '', 'soci' => 0 ) );
	}

	/* ---------------------------------------------------------------
	 * Disponibilitat
	 * ------------------------------------------------------------- */

	public static function ara() {
		return new DateTimeImmutable( 'now', wp_timezone() );
	}

	public static function dt( $ymdhi ) {
		return $ymdhi ? DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $ymdhi, wp_timezone() ) : null;
	}

	/** Places ocupades (pendents de pagar + vàlides + usades). */
	public static function ocupades( $event_id, $tipus = null ) {
		global $wpdb;
		$in  = "'" . implode( "','", self::ACTIUS ) . "'";
		$sql = "SELECT COUNT(*) FROM " . self::table() . " WHERE event_id = %d AND estat IN ($in)";
		$arg = array( $event_id );
		if ( null !== $tipus ) {
			$sql  .= ' AND tipus = %s';
			$arg[] = $tipus;
		}
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $arg ) ); // phpcs:ignore
	}

	/**
	 * Estat de cada tipus per al públic.
	 * estat: obert | abans | tancat | exhaurit · lliures: places que es poden comprar ara.
	 */
	public static function estat_tipus( $event_id ) {
		$cfg   = self::config( $event_id );
		$ara   = self::ara();
		$afor  = self::aforament( $event_id );
		$total = $afor ? max( 0, $afor - self::ocupades( $event_id ) ) : PHP_INT_MAX;
		$passada = class_exists( 'LGA_Entrades' ) && LGA_Entrades::is_past( $event_id );
		$out   = array();
		foreach ( $cfg['tipus'] as $t ) {
			$ini    = self::dt( $t['inici'] );
			$fi     = self::dt( $t['fi'] );
			$lliure = $total;
			if ( $t['quota'] ) {
				$lliure = min( $lliure, max( 0, $t['quota'] - self::ocupades( $event_id, $t['id'] ) ) );
			}
			if ( $passada || ( $fi && $ara > $fi ) ) {
				$estat = 'tancat';
			} elseif ( $ini && $ara < $ini ) {
				$estat = 'abans';
			} elseif ( $lliure <= 0 ) {
				$estat = 'exhaurit';
			} else {
				$estat = 'obert';
			}
			$out[ $t['id'] ] = $t + array(
				'estat'  => $estat,
				'lliures' => PHP_INT_MAX === $lliure ? null : $lliure,
				'obre'   => $ini ? self::data_curta( $ini ) : '',
			);
		}
		return $out;
	}

	/** Resum per al botó: obert | abans (amb data) | exhaurit | tancat | cap. */
	public static function estat_venda( $event_id ) {
		if ( ! self::es_propia( $event_id ) ) {
			return array( 'estat' => 'cap' );
		}
		$tipus = self::estat_tipus( $event_id );
		if ( ! $tipus ) {
			return array( 'estat' => 'cap' );
		}
		$estats = wp_list_pluck( $tipus, 'estat' );
		if ( in_array( 'obert', $estats, true ) ) {
			return array( 'estat' => 'obert' );
		}
		if ( in_array( 'abans', $estats, true ) ) {
			$obres = array_filter( wp_list_pluck( $tipus, 'inici' ) );
			sort( $obres );
			return array( 'estat' => 'abans', 'obre' => self::data_curta( self::dt( $obres[0] ) ) );
		}
		if ( in_array( 'exhaurit', $estats, true ) ) {
			return array( 'estat' => 'exhaurit' );
		}
		return array( 'estat' => 'tancat' );
	}

	public static function data_curta( $d ) {
		if ( ! $d ) {
			return '';
		}
		$dia = $d->format( 'j' );
		$txt = $dia . '/' . $d->format( 'n' );
		$hora = '00:00' === $d->format( 'H:i' ) ? '' : ' a les ' . $d->format( 'G:i' );
		return ( in_array( $dia, array( '1', '11' ), true ) ? "l'" : 'el ' ) . $txt . $hora;
	}

	/* ---------------------------------------------------------------
	 * Persones: DNI i socis
	 * Punt únic per saber si algú és soci. Ara llegeix la llista del connector
	 * «L'Aliança – Validació de socis»; en el futur, la base de dades de socis.
	 * ------------------------------------------------------------- */

	public static function normalitza_dni( $v ) {
		if ( function_exists( 'lvs_normalitza' ) ) {
			return lvs_normalitza( $v );
		}
		$v = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $v ) );
		$l = 'TRWAGMYFPDXBNJZSQVHLCKE';
		if ( preg_match( '/^([XYZ])(\d{1,7})([A-Z])$/', $v, $m ) ) {
			$n = str_pad( $m[2], 7, '0', STR_PAD_LEFT );
			return $l[ (int) ( strpos( 'XYZ', $m[1] ) . $n ) % 23 ] === $m[3] ? $m[1] . $n . $m[3] : '';
		}
		if ( preg_match( '/^(\d{1,8})([A-Z])$/', $v, $m ) ) {
			$n = str_pad( $m[1], 8, '0', STR_PAD_LEFT );
			return $l[ (int) $n % 23 ] === $m[2] ? $n . $m[2] : '';
		}
		return '';
	}

	public static function mascara_dni( $dni ) {
		return $dni ? str_repeat( '•', max( 0, strlen( $dni ) - 4 ) ) . substr( $dni, -4 ) : '';
	}

	/** Clau anònima d'una persona (per comptar entrades per DNI sense desar-lo). */
	public static function clau_dni( $dni ) {
		return hash_hmac( 'sha256', 'dni:' . substr( $dni, 0, -1 ), wp_salt( 'auth' ) );
	}

	public static function clau_nom( $nom, $cognoms ) {
		$n = function ( $t ) {
			$t = preg_split( '/[\s\-]+/u', trim( (string) $t ) );
			return preg_replace( '/[^a-z0-9]/', '', strtolower( remove_accents( (string) $t[0] ) ) );
		};
		return hash_hmac( 'sha256', 'nom:' . $n( $nom ) . '|' . $n( $cognoms ), wp_salt( 'auth' ) );
	}

	public static function socis_disponible() {
		return function_exists( 'lvs_es_soci' );
	}

	/** Permet validar socis sense DNI pel nom i cognoms? */
	public static function socis_per_nom() {
		return function_exists( 'lvs_es_soci_alt' ) && function_exists( 'lvs_alt_mode' ) && 'nom' === lvs_alt_mode();
	}

	public static function es_soci_dni( $dni ) {
		return self::socis_disponible() && $dni && lvs_es_soci( $dni );
	}

	public static function es_soci_nom( $nom, $cognoms ) {
		return self::socis_per_nom() && '' !== (string) lvs_es_soci_alt( $nom, $cognoms );
	}

	/** Entrades actives d'una persona en una activitat (opcionalment només de socis). */
	public static function entrades_persona( $event_id, $persona, $nomes_socis = false ) {
		global $wpdb;
		$in = "'" . implode( "','", self::ACTIUS ) . "'";
		return (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM ' . self::table() . " WHERE event_id = %d AND persona = %s AND estat IN ($in)" . ( $nomes_socis ? ' AND soci = 1' : '' ),
			$event_id, $persona
		) ); // phpcs:ignore
	}

	/* ---------------------------------------------------------------
	 * Entrades
	 * ------------------------------------------------------------- */

	public static function nou_codi() {
		$abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		do {
			$c = '';
			for ( $i = 0; $i < 12; $i++ ) {
				$c .= $abc[ random_int( 0, 31 ) ];
			}
		} while ( self::per_codi( $c ) );
		return $c;
	}

	public static function nou_grup() {
		return 'r_' . wp_generate_password( 32, false, false );
	}

	public static function crea( $d ) {
		global $wpdb;
		$fila = wp_parse_args( $d, array(
			'codi' => self::nou_codi(), 'grup' => '', 'event_id' => 0, 'order_id' => 0, 'item_id' => 0,
			'tipus' => '', 'tipus_nom' => '', 'soci' => 0, 'preu' => 0, 'despesa' => 0, 'despesa_mode' => '', 'nom' => '', 'dni_mascara' => '', 'persona' => '',
			'comprador_nom' => '', 'comprador_email' => '', 'estat' => 'pendent', 'origen' => 'web',
			'creat' => current_time( 'mysql' ), 'canvi' => current_time( 'mysql' ),
		) );
		$wpdb->insert( self::table(), $fila );
		if ( $wpdb->insert_id && class_exists( 'LGA_Avis_Venda' ) ) {
			LGA_Avis_Venda::toca( $fila['event_id'] );
		}
		return $wpdb->insert_id ? self::get( $wpdb->insert_id ) : null;
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) ); // phpcs:ignore
	}

	public static function per_codi( $codi ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE codi = %s', strtoupper( trim( (string) $codi ) ) ) ); // phpcs:ignore
	}

	public static function per_grup( $grup ) {
		global $wpdb;
		return $grup ? $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE grup = %s ORDER BY id', $grup ) ) : array(); // phpcs:ignore
	}

	public static function per_ordre( $order_id, $item_id = 0 ) {
		global $wpdb;
		$sql = 'SELECT * FROM ' . self::table() . ' WHERE order_id = %d' . ( $item_id ? ' AND item_id = %d' : '' ) . ' ORDER BY id';
		return $wpdb->get_results( $item_id ? $wpdb->prepare( $sql, $order_id, $item_id ) : $wpdb->prepare( $sql, $order_id ) ); // phpcs:ignore
	}

	public static function per_event( $event_id, $cerca = '', $estat = '' ) {
		global $wpdb;
		$sql = 'SELECT * FROM ' . self::table() . ' WHERE event_id = %d';
		$arg = array( $event_id );
		if ( '' !== $estat ) {
			$sql  .= ' AND estat = %s';
			$arg[] = $estat;
		}
		if ( '' !== $cerca ) {
			$like  = '%' . $wpdb->esc_like( $cerca ) . '%';
			$sql  .= ' AND (nom LIKE %s OR codi LIKE %s OR comprador_email LIKE %s OR comprador_nom LIKE %s OR dni_mascara LIKE %s' . ( ctype_digit( $cerca ) ? ' OR order_id = %d' : '' ) . ')';
			array_push( $arg, $like, $like, $like, $like, $like );
			if ( ctype_digit( $cerca ) ) {
				$arg[] = (int) $cerca;
			}
		}
		return $wpdb->get_results( $wpdb->prepare( $sql . ' ORDER BY nom, id', $arg ) ); // phpcs:ignore
	}

	public static function set_estat( $id, $estat, $extra = array() ) {
		global $wpdb;
		$dades = array_merge( array( 'estat' => $estat, 'canvi' => current_time( 'mysql' ) ), $extra );
		$ok    = false !== $wpdb->update( self::table(), $dades, array( 'id' => (int) $id ) );
		if ( $ok && class_exists( 'LGA_Avis_Venda' ) ) {
			LGA_Avis_Venda::toca( $wpdb->get_var( $wpdb->prepare( 'SELECT event_id FROM ' . self::table() . ' WHERE id = %d', $id ) ) ); // phpcs:ignore
		}
		return $ok;
	}

	/** Resum d'una activitat per a l'administració. */
	public static function resum( $event_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT tipus, tipus_nom, estat, COUNT(*) n, SUM(preu) imp, SUM(despesa) desp FROM ' . self::table() . ' WHERE event_id = %d GROUP BY tipus, tipus_nom, estat', $event_id ) ); // phpcs:ignore
		$r = array( 'venudes' => 0, 'entrades' => 0, 'pendents' => 0, 'retornades' => 0, 'ingressos' => 0.0, 'despeses' => 0.0, 'per_tipus' => array() );
		foreach ( $rows as $x ) {
			$k = $x->tipus_nom ?: $x->tipus;
			if ( ! isset( $r['per_tipus'][ $k ] ) ) {
				$r['per_tipus'][ $k ] = 0;
			}
			if ( in_array( $x->estat, array( 'valida', 'usada' ), true ) ) {
				$r['venudes']           += $x->n;
				$r['ingressos']         += (float) $x->imp;
				$r['despeses']          += (float) $x->desp;
				$r['per_tipus'][ $k ]   += $x->n;
			}
			if ( 'usada' === $x->estat ) {
				$r['entrades'] += $x->n;
			} elseif ( 'pendent' === $x->estat ) {
				$r['pendents'] += $x->n;
			} elseif ( 'retornada' === $x->estat ) {
				$r['retornades'] += $x->n;
			}
		}
		return $r;
	}

	/** Activitats que tenen entrades a la taula (venudes al web, afegides a mà o importades). */
	public static function events_amb_entrades() {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( 'SELECT DISTINCT event_id FROM ' . self::table() ) ); // phpcs:ignore
	}

	/** Enllaç públic a les entrades d'una compra o reserva. */
	public static function url_entrades( $grup ) {
		return add_query_arg( 'lga_entrades', rawurlencode( $grup ), home_url( '/' ) );
	}

	/* ---------------------------------------------------------------
	 * Neteja: places retingudes per comandes no pagades
	 * ------------------------------------------------------------- */

	public static function caduca_pendents() {
		global $wpdb;
		$limit = wp_date( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ); // 'creat' és hora local (current_time).
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT id, order_id FROM ' . self::table() . " WHERE estat = 'pendent' AND creat < %s", $limit ) ); // phpcs:ignore
		foreach ( $rows as $r ) {
			$o = function_exists( 'wc_get_order' ) && $r->order_id ? wc_get_order( $r->order_id ) : null;
			if ( $o && $o->is_paid() ) {
				continue; // La gestiona el ganxo de pagament.
			}
			if ( $o && (int) $o->get_meta( '_lga_manual_caduca' ) > 0 ) {
				continue; // Comanda de l'oficina: té el seu termini (LGA_Comanda_Manual::caduca).
			}
			self::set_estat( $r->id, 'anullada', array( 'notes' => 'Comanda no pagada en 60 minuts: plaça alliberada.' ) );
		}
	}
}
