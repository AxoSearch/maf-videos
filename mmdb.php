<?php
/**
 * Vidéos MAF : petit lecteur de bases de localisation au format MMDB (DB-IP).
 *
 * @package MAF_Videos
 */

defined( 'ABSPATH' ) || exit;

class MAFV_Mmdb {
	private $f;
	private $noeuds;
	private $bits;
	private $version;
	private $donnees;
	private $debut_v4 = null;

	public function __construct( $chemin ) {
		$this->f = @fopen( $chemin, 'rb' );
		if ( ! $this->f ) {
			throw new RuntimeException( 'Base illisible' );
		}
		$taille = filesize( $chemin );
		$lu     = min( $taille, 131072 );
		fseek( $this->f, $taille - $lu );
		$fin    = stream_get_contents( $this->f );
		$marque = "\xab\xcd\xefMaxMind.com";
		$pos    = strrpos( $fin, $marque );
		if ( false === $pos ) {
			throw new RuntimeException( 'Base invalide' );
		}
		$meta          = $this->lire( $taille - $lu + $pos + strlen( $marque ), 0 )[0];
		$this->noeuds  = (int) $meta['node_count'];
		$this->bits    = (int) $meta['record_size'];
		$this->version = (int) $meta['ip_version'];
		if ( ! in_array( $this->bits, array( 24, 28, 32 ), true ) ) {
			throw new RuntimeException( 'Base invalide' );
		}
		$this->donnees = (int) ( $this->noeuds * $this->bits / 4 ) + 16;
	}

	public function __destruct() {
		if ( $this->f ) {
			fclose( $this->f );
		}
	}

	/** Fiche de l'adresse, ou null si elle est inconnue. */
	public function chercher( $ip ) {
		$bin = @inet_pton( $ip );
		if ( false === $bin ) {
			return null;
		}
		// IPv4 écrite en IPv6 (::ffff:1.2.3.4).
		if ( 16 === strlen( $bin ) && 0 === strpos( $bin, str_repeat( "\0", 10 ) . "\xff\xff" ) ) {
			$bin = substr( $bin, 12 );
		}
		$noeud = 0;
		if ( 4 === strlen( $bin ) && 6 === $this->version ) {
			if ( null === $this->debut_v4 ) {
				for ( $i = 0; $i < 96 && $noeud < $this->noeuds; $i++ ) {
					$noeud = $this->suivant( $noeud, 0 );
				}
				$this->debut_v4 = $noeud;
			}
			$noeud = $this->debut_v4;
		} elseif ( 16 === strlen( $bin ) && 4 === $this->version ) {
			return null;
		}
		$total = strlen( $bin ) * 8;
		for ( $i = 0; $i < $total && $noeud < $this->noeuds; $i++ ) {
			$noeud = $this->suivant( $noeud, ( ord( $bin[ $i >> 3 ] ) >> ( 7 - ( $i & 7 ) ) ) & 1 );
		}
		if ( $noeud <= $this->noeuds ) {
			return null;
		}
		return $this->lire( $this->donnees + $noeud - $this->noeuds - 16, $this->donnees )[0];
	}

	private function octets( $pos, $n ) {
		if ( $n < 1 ) {
			return '';
		}
		fseek( $this->f, $pos );
		$s = fread( $this->f, $n );
		if ( false === $s || strlen( $s ) !== $n ) {
			throw new RuntimeException( 'Base tronquée' );
		}
		return $s;
	}

	private function suivant( $noeud, $cote ) {
		$o = array_values( unpack( 'C*', $this->octets( $noeud * $this->bits / 4, $this->bits / 4 ) ) );
		if ( 24 === $this->bits ) {
			$k = $cote * 3;
			return ( $o[ $k ] << 16 ) | ( $o[ $k + 1 ] << 8 ) | $o[ $k + 2 ];
		}
		if ( 28 === $this->bits ) {
			return $cote
				? ( ( $o[3] & 15 ) << 24 ) | ( $o[4] << 16 ) | ( $o[5] << 8 ) | $o[6]
				: ( ( $o[3] >> 4 ) << 24 ) | ( $o[0] << 16 ) | ( $o[1] << 8 ) | $o[2];
		}
		$k = $cote * 4;
		return ( $o[ $k ] << 24 ) | ( $o[ $k + 1 ] << 16 ) | ( $o[ $k + 2 ] << 8 ) | $o[ $k + 3 ];
	}

	private static function entier( $s ) {
		$n = 0;
		foreach ( str_split( $s ) as $c ) {
			$n = ( $n << 8 ) | ord( $c );
		}
		return $n;
	}

	/** Décode une valeur : renvoie [valeur, position suivante]. $base : début des données (pour les renvois). */
	private function lire( $pos, $base ) {
		$c    = ord( $this->octets( $pos++, 1 ) );
		$type = $c >> 5;
		if ( 1 === $type ) {
			$n   = ( $c >> 3 ) & 3;
			$val = self::entier( $this->octets( $pos, $n + 1 ) );
			if ( $n < 3 ) {
				$val += ( $c & 7 ) << ( 8 * ( $n + 1 ) );
				$val += array( 0, 2048, 526336 )[ $n ];
			}
			return array( $this->lire( $base + $val, $base )[0], $pos + $n + 1 );
		}
		if ( 0 === $type ) {
			$type = 7 + ord( $this->octets( $pos++, 1 ) );
		}
		$t = $c & 31;
		if ( $t >= 29 ) {
			$n    = $t - 28;
			$t    = array( 1 => 29, 2 => 285, 3 => 65821 )[ $n ] + self::entier( $this->octets( $pos, $n ) );
			$pos += $n;
		}
		if ( 7 === $type ) {
			$r = array();
			for ( $i = 0; $i < $t; $i++ ) {
				list( $cle, $pos ) = $this->lire( $pos, $base );
				list( $v, $pos )   = $this->lire( $pos, $base );
				$r[ $cle ]         = $v;
			}
			return array( $r, $pos );
		}
		if ( 11 === $type ) {
			$r = array();
			for ( $i = 0; $i < $t; $i++ ) {
				list( $r[], $pos ) = $this->lire( $pos, $base );
			}
			return array( $r, $pos );
		}
		if ( 14 === $type ) {
			return array( (bool) $t, $pos );
		}
		$s = $this->octets( $pos, $t );
		if ( 3 === $type ) {
			$s = unpack( 'E', $s )[1];
		} elseif ( 15 === $type ) {
			$s = unpack( 'G', $s )[1];
		} elseif ( in_array( $type, array( 5, 6, 8, 9 ), true ) ) {
			$s = $t ? self::entier( $s ) : 0;
		}
		return array( $s, $pos + $t );
	}
}
