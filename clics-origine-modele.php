<?php
/**
 * Vidéos MAF : modèle des clics de Pretty Links, enrichi de l'origine des adresses.
 * Chargé seulement dans l'écran des clics et l'export CSV.
 *
 * @package MAF_Videos
 */

defined( 'ABSPATH' ) || exit;

class MAFV_Prli_Click extends PrliClick {
	private $maf_page  = array();
	private $maf_where = '';

	/** Toutes les requêtes de Pretty Links (liste, total, graphique, export) passent par ici. */
	public function get_exclude_where_clause( $where = '', $abbr = 'cl' ) {
		$sql = parent::get_exclude_where_clause( $where, $abbr );
		$cond = mafv_ip_filtres()[ mafv_ip_filtre_actif() ][1];
		if ( '' === $cond ) {
			return $sql;
		}
		return $sql . ( '' === $where && '' === $sql ? '' : ' AND' ) . " {$abbr}.ip IN ( SELECT i.ip FROM " . mafv_ip_table() . " i WHERE {$cond} )";
	}

	public function getRecordCount( $where = '' ) {
		$this->maf_where = $where;
		return parent::getRecordCount( $where );
	}

	public function getPage( $current_p, $p_size, $where = '', $order = '', $include_stats = false ) {
		$this->maf_page = (array) parent::getPage( $current_p, $p_size, $where, $order, $include_stats );
		return $this->maf_page;
	}

	public function getAll( $where = '', $order = '', $include_stats = false, $limit = '' ) {
		$clics  = (array) parent::getAll( $where, $order, $include_stats, $limit );
		$fiches = $this->maf_lire( wp_list_pluck( $clics, 'ip' ) );
		$noms   = array( 'réel', 'douteux', 'robot' );
		foreach ( $clics as $c ) {
			if ( isset( $fiches[ $c->ip ] ) && '' === trim( (string) $c->host ) ) {
				$f       = $fiches[ $c->ip ];
				$c->host = implode( ' | ', array_filter( array( $f->pays, $f->region, $noms[ (int) $f->verdict ] ) ) );
			}
		}
		return $clics;
	}

	private function maf_lire( $ips ) {
		global $wpdb;
		$fiches = array();
		foreach ( array_chunk( array_unique( array_filter( $ips ) ), 500 ) as $lot ) {
			$marques = implode( ',', array_fill( 0, count( $lot ), '%s' ) );
			foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . mafv_ip_table() . " WHERE ip IN ({$marques})", $lot ) ) as $f ) {
				$fiches[ $f->ip ] = $f;
			}
		}
		return $fiches;
	}

	/** Fiches des clics affichés : id du clic => origine. */
	public function maf_fiches() {
		$fiches = $this->maf_lire( wp_list_pluck( $this->maf_page, 'ip' ) );
		$r      = array();
		foreach ( $this->maf_page as $c ) {
			if ( isset( $fiches[ $c->ip ] ) ) {
				$f = $fiches[ $c->ip ];
				$r[ $c->id ] = array( 'p' => $f->pays, 'r' => $f->region, 'v' => $f->ville, 'o' => $f->operateur, 'n' => (int) $f->verdict, 't' => $f->raison );
			}
		}
		return $r;
	}

	/** Nombre de clics par filtre, sur la période et le lien affichés. */
	public function maf_totaux() {
		global $wpdb;
		$where  = $this->maf_where . parent::get_exclude_where_clause( $this->maf_where );
		$lignes = $wpdb->get_results(
			"SELECT i.verdict AS verdict, i.pays AS pays, COUNT(*) AS total FROM {$wpdb->prefix}prli_clicks cl LEFT JOIN " . mafv_ip_table() . ' i ON i.ip = cl.ip'
			. ( '' === $where ? '' : ' WHERE ' . $where ) . ' GROUP BY i.verdict, i.pays'
		);
		$t = array_fill_keys( array_keys( mafv_ip_filtres() ), 0 );
		foreach ( (array) $lignes as $l ) {
			$nb     = (int) $l->total;
			$t['']  += $nb;
			if ( null === $l->verdict ) {
				continue;
			}
			$t[ array( 'reels', 'douteux', 'robots' )[ (int) $l->verdict ] ] += $nb;
			if ( 0 === (int) $l->verdict ) {
				$t[ in_array( $l->pays, mafv_ip_france(), true ) ? 'france' : 'voisins' ] += $nb;
			}
		}
		return $t;
	}
}
