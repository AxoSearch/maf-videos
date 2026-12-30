<?php
/**
 * Vidéos MAF : origine des clics dans la liste de Pretty Links.
 *
 * Ajoute sous chaque adresse IP le pays (la région en France) et une pastille
 * « réel / douteux / robot », avec un filtre au-dessus de la liste. Tout se passe dans
 * l'écran Clicks de Pretty Links (série 3.x), rien n'est chargé côté visiteur ni pendant
 * les redirections. Les adresses ne quittent pas le serveur : la localisation se lit
 * dans une base DB-IP Lite (CC BY 4.0) installée dans uploads/maf-ip et renouvelée chaque mois.
 *
 * @package MAF_Videos
 */

defined( 'ABSPATH' ) || exit;

/** À augmenter quand les règles changent : toutes les adresses sont alors réanalysées. */
define( 'MAFV_IP_REGLES', 2 );
define( 'MAFV_IP_PAGE', 'pretty-link-clicks' );

/* -------------------------------------------------------------------------
 * 1. Règles : zone utile, hébergeurs, verdict
 * ---------------------------------------------------------------------- */

/** France et outre-mer. */
function mafv_ip_france() {
	return array( 'FR', 'GP', 'MQ', 'GF', 'RE', 'YT', 'NC', 'PF', 'PM', 'BL', 'MF', 'WF' );
}

/** France, voisins et Québec : les visiteurs qui nous intéressent. */
function mafv_ip_zone( $pays, $region ) {
	return in_array( $pays, mafv_ip_france(), true )
		|| in_array( $pays, array( 'BE', 'CH', 'LU', 'MC', 'DE', 'ES', 'IT', 'AD' ), true )
		|| ( 'CA' === $pays && 0 === stripos( $region, 'Qu' ) );
}

/** Type de réseau : 'relais' (iCloud…), 'vpn', 'hebergeur' ou '' (opérateur classique). */
function mafv_ip_reseau( $asn, $org ) {
	if ( in_array( $asn, array( 13335, 36183, 20940, 54113 ), true ) ) {
		return 'relais';
	}
	if ( in_array( $asn, array( 9009, 212238, 60068, 62240, 136787, 147049, 39351, 62371, 209103 ), true ) ) {
		return 'vpn';
	}
	$hebergeurs = array( 16276, 12876, 24940, 213230, 16509, 14618, 8075, 8068, 396982, 15169, 14061, 63949, 20473, 45102, 37963, 132203, 45090, 136907, 55990, 51167, 60781, 28753, 32934, 396986, 138699, 29169, 47583, 8560, 50474, 200019, 26496, 46606, 31898, 36351, 19551, 714 );
	if ( in_array( $asn, $hebergeurs, true ) ) {
		return 'hebergeur';
	}
	return preg_match( '/hosting|hosted|hostinger|data ?cent(er|re)|\bcloud|\bservers?\b|\bvps\b|\bcolo|dedicated|digitalocean|hetzner|amazon|contabo|leaseweb|tencent|alibaba|bytedance|byteplus|censys|shodan|google|facebook|semrush|hostroyale|webglobe|code200|web2objects/i', $org ) ? 'hebergeur' : '';
}

/**
 * Verdict d'une adresse : 0 = réel, 1 = douteux, 2 = robot, avec la raison.
 *
 * @param array $geo   pays, region, asn, org.
 * @param array $clics lignes (created_at, link_id, browser, robot).
 */
function mafv_ip_verdict( $geo, $clics ) {
	$robots  = 0;
	$anciens = 0;
	$apple   = 0;
	$minutes = array();
	$jours   = array();
	foreach ( $clics as $c ) {
		$ua = trim( rawurldecode( (string) $c->browser ) );
		if ( '' === $ua || (int) $c->robot || preg_match( '#bot\b|crawl|spider|slurp|curl/|wget|python|java/|go-http|okhttp|headless|phantomjs|scrapy|facebookexternalhit|lighthouse|axios|node-fetch|undici|libwww|httpclient|scanner|monitor#i', $ua ) ) {
			$robots++;
		}
		if ( preg_match( '#Chrome/(\d+)#', $ua, $m ) && (int) $m[1] < 109 ) {
			$anciens++;
		}
		if ( preg_match( '#iPhone|iPad|Macintosh#', $ua ) && ! preg_match( '#Chrome/|Edg/#', $ua ) ) {
			$apple++;
		}
		$minute             = substr( $c->created_at, 0, 16 );
		$minutes[ $minute ] = ( $minutes[ $minute ] ?? 0 ) + 1;
		$jours[ substr( $c->created_at, 0, 10 ) ][ $c->link_id ] = 1;
	}
	$nb     = max( 1, count( $clics ) );
	$pic    = $minutes ? max( $minutes ) : 0;
	$liens  = $jours ? max( array_map( 'count', $jours ) ) : 0;
	$zone   = mafv_ip_zone( $geo['pays'], $geo['region'] );
	$reseau = mafv_ip_reseau( $geo['asn'], $geo['org'] );

	if ( $robots * 2 >= $nb ) {
		return array( 2, 'se présente comme un robot' );
	}
	if ( 'hebergeur' === $reseau ) {
		return array( 2, 'serveur informatique, pas un particulier' );
	}
	if ( 'vpn' === $reseau && ! $zone ) {
		return array( 2, 'VPN ou serveur à l’étranger' );
	}
	if ( $pic >= 10 ) {
		return array( 2, $pic . ' clics dans la même minute' );
	}
	if ( '' === $geo['pays'] ) {
		return array( 1, 'localisation inconnue' );
	}
	if ( ! $zone ) {
		return array( 1, 'hors France et pays voisins' );
	}
	if ( $pic >= 5 ) {
		return array( 1, $pic . ' clics dans la même minute' );
	}
	if ( $liens >= 8 ) {
		return array( 1, $liens . ' liens différents le même jour' );
	}
	if ( 'vpn' === $reseau || ( 'relais' === $reseau && $apple * 2 < $nb ) ) {
		return array( 1, 'passe par un VPN' );
	}
	if ( $anciens * 2 >= $nb ) {
		return array( 1, 'navigateur très ancien' );
	}
	return array( 0, 'relais' === $reseau ? 'visiteur Apple (relais privé iCloud)' : 'rien de suspect' );
}

/* -------------------------------------------------------------------------
 * 2. Base de localisation (DB-IP Lite)
 * ---------------------------------------------------------------------- */

function mafv_ip_dossier() {
	return wp_upload_dir()['basedir'] . '/maf-ip';
}

function mafv_ip_base_prete() {
	return is_file( mafv_ip_dossier() . '/city.mmdb' ) && is_file( mafv_ip_dossier() . '/asn.mmdb' );
}

/** Télécharge, décompresse et vérifie un fichier avant de remplacer l'ancien. */
function mafv_ip_telecharger( $type, $mois ) {
	$dossier = mafv_ip_dossier();
	$tmp     = download_url( "https://download.db-ip.com/free/dbip-{$type}-lite-{$mois}.mmdb.gz", 300 );
	if ( is_wp_error( $tmp ) ) {
		return $tmp;
	}
	$partiel = "{$dossier}/{$type}.part";
	$gz      = gzopen( $tmp, 'rb' );
	$sortie  = fopen( $partiel, 'wb' );
	$ok      = $gz && $sortie;
	while ( $ok && ! gzeof( $gz ) ) {
		$bloc = gzread( $gz, 1048576 );
		$ok   = false !== $bloc && strlen( $bloc ) === fwrite( $sortie, $bloc );
	}
	$gz && gzclose( $gz );
	$sortie && fclose( $sortie );
	wp_delete_file( $tmp );
	try {
		$ok = $ok && ( new MAFV_Mmdb( $partiel ) )->chercher( '8.8.8.8' );
	} catch ( Throwable $e ) {
		$ok = false;
	}
	if ( ! $ok || ! rename( $partiel, "{$dossier}/{$type}.mmdb" ) ) {
		wp_delete_file( $partiel );
		return new WP_Error( 'mafv_ip', 'Fichier de localisation incomplet' );
	}
	return true;
}

/** Installe ou renouvelle la base (mois en cours, sinon mois précédent). */
function mafv_ip_installer() {
	if ( get_transient( 'mafv_ip_verrou' ) ) {
		return new WP_Error( 'mafv_ip_verrou', 'Installation déjà en cours' );
	}
	set_transient( 'mafv_ip_verrou', 1, 10 * MINUTE_IN_SECONDS );
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 600 );
	}
	wp_mkdir_p( mafv_ip_dossier() );
	if ( ! file_exists( mafv_ip_dossier() . '/index.php' ) ) {
		file_put_contents( mafv_ip_dossier() . '/index.php', "<?php\n// Silence.\n" );
	}
	$premier = strtotime( gmdate( 'Y-m-01' ) );
	$res     = false;
	foreach ( array( $premier, strtotime( '-1 month', $premier ) ) as $t ) {
		$mois = gmdate( 'Y-m', $t );
		if ( get_option( 'mafv_ip_mois' ) === $mois && mafv_ip_base_prete() ) {
			$res = true;
			break;
		}
		$res = mafv_ip_telecharger( 'asn', $mois );
		if ( ! is_wp_error( $res ) ) {
			$res = mafv_ip_telecharger( 'city', $mois );
		}
		if ( ! is_wp_error( $res ) ) {
			update_option( 'mafv_ip_mois', $mois, false );
			break;
		}
	}
	delete_transient( 'mafv_ip_verrou' );
	return $res;
}

/* Entretien hebdomadaire : base du mois, oubli des adresses dont les clics ont été supprimés. */
add_action( 'mafv_ip_entretien', 'mafv_ip_entretien' );
function mafv_ip_entretien() {
	global $wpdb;
	if ( ! class_exists( 'PrliClick' ) ) {
		return;
	}
	mafv_ip_installer();
	if ( get_option( 'mafv_ip_table' ) ) {
		$wpdb->query( 'DELETE i FROM ' . mafv_ip_table() . " i LEFT JOIN {$wpdb->prefix}prli_clicks cl ON cl.ip = i.ip WHERE cl.id IS NULL" );
	}
}

/* -------------------------------------------------------------------------
 * 3. Analyse des adresses (une fiche par IP)
 * ---------------------------------------------------------------------- */

function mafv_ip_table() {
	global $wpdb;
	return $wpdb->prefix . 'maf_ip';
}

function mafv_ip_creer_table() {
	global $wpdb;
	if ( '1' === (string) get_option( 'mafv_ip_table' ) ) {
		return;
	}
	// Même interclassement que la colonne de Pretty Links, pour pouvoir comparer les deux.
	$col     = $wpdb->get_row( "SHOW FULL COLUMNS FROM {$wpdb->prefix}prli_clicks LIKE 'ip'" );
	$interc  = $col && ! empty( $col->Collation ) ? preg_replace( '/\W/', '', $col->Collation ) : '';
	$charset = $interc ? 'CHARACTER SET ' . explode( '_', $interc )[0] . ' COLLATE ' . $interc : '';
	$ok      = $wpdb->query(
		'CREATE TABLE IF NOT EXISTS ' . mafv_ip_table() . " (
			ip varchar(100) {$charset} NOT NULL,
			nb int NOT NULL DEFAULT 0,
			regles int NOT NULL DEFAULT 0,
			pays varchar(2) NOT NULL DEFAULT '',
			region varchar(100) NOT NULL DEFAULT '',
			ville varchar(100) NOT NULL DEFAULT '',
			operateur varchar(150) NOT NULL DEFAULT '',
			verdict int NOT NULL DEFAULT 1,
			raison varchar(150) NOT NULL DEFAULT '',
			PRIMARY KEY  (ip)
		) " . $wpdb->get_charset_collate()
	);
	if ( false !== $ok ) {
		update_option( 'mafv_ip_table', '1', false );
	}
}

/** Adresses nouvelles, ou dont le nombre de clics a changé depuis leur analyse. */
function mafv_ip_a_analyser() {
	global $wpdb;
	return $wpdb->get_results(
		"SELECT c.ip, c.nb FROM ( SELECT ip, COUNT(*) AS nb FROM {$wpdb->prefix}prli_clicks WHERE ip <> '' GROUP BY ip ) c
		LEFT JOIN " . mafv_ip_table() . ' i ON i.ip = c.ip
		WHERE i.ip IS NULL OR i.nb <> c.nb OR i.regles <> ' . (int) MAFV_IP_REGLES
	);
}

/** Localise une adresse. */
function mafv_ip_localiser( $ip, $villes, $reseaux ) {
	$v      = $villes->chercher( $ip );
	$r      = $reseaux->chercher( $ip );
	$region = (string) ( $v['subdivisions'][0]['names']['en'] ?? '' );
	$fr     = array( 'Brittany' => 'Bretagne', 'Normandy' => 'Normandie', 'Corsica' => 'Corse', 'Quebec' => 'Québec' );
	return array(
		'pays'   => preg_match( '/^[A-Z]{2}$/', (string) ( $v['country']['iso_code'] ?? '' ) ) && 'ZZ' !== $v['country']['iso_code'] ? $v['country']['iso_code'] : '',
		'region' => $fr[ $region ] ?? $region,
		'ville'  => (string) ( $v['city']['names']['en'] ?? '' ),
		'asn'    => (int) ( $r['autonomous_system_number'] ?? 0 ),
		'org'    => (string) ( $r['autonomous_system_organization'] ?? '' ),
	);
}

/** Analyse les adresses en attente pendant quelques secondes au plus. Renvoie le nombre restant. */
function mafv_ip_analyser( $secondes = 3 ) {
	global $wpdb;
	mafv_ip_creer_table();
	$file = mafv_ip_a_analyser();
	if ( ! $file ) {
		return 0;
	}
	$villes  = new MAFV_Mmdb( mafv_ip_dossier() . '/city.mmdb' );
	$reseaux = new MAFV_Mmdb( mafv_ip_dossier() . '/asn.mmdb' );
	$fin     = microtime( true ) + $secondes;
	$faits   = 0;
	foreach ( array_chunk( $file, 100 ) as $lot ) {
		$marques = implode( ',', array_fill( 0, count( $lot ), '%s' ) );
		$clics   = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT ip, created_at, link_id, browser, robot FROM {$wpdb->prefix}prli_clicks WHERE ip IN ({$marques})", wp_list_pluck( $lot, 'ip' ) ) ) as $c ) {
			$clics[ $c->ip ][] = $c;
		}
		$lignes  = array();
		$valeurs = array();
		foreach ( $lot as $l ) {
			$geo = mafv_ip_localiser( $l->ip, $villes, $reseaux );
			list( $verdict, $raison ) = mafv_ip_verdict( $geo, $clics[ $l->ip ] ?? array() );
			$lignes[] = '(%s,%d,%d,%s,%s,%s,%s,%d,%s)';
			array_push( $valeurs, $l->ip, $l->nb, MAFV_IP_REGLES, $geo['pays'], mb_substr( $geo['region'], 0, 100 ), mb_substr( $geo['ville'], 0, 100 ), mb_substr( $geo['org'], 0, 150 ), $verdict, $raison );
		}
		$ok = $wpdb->query( $wpdb->prepare( 'REPLACE INTO ' . mafv_ip_table() . ' (ip,nb,regles,pays,region,ville,operateur,verdict,raison) VALUES ' . implode( ',', $lignes ), $valeurs ) );
		if ( false === $ok ) {
			throw new RuntimeException( 'Enregistrement impossible' );
		}
		$faits += count( $lot );
		if ( microtime( true ) > $fin ) {
			break;
		}
	}
	return count( $file ) - $faits;
}

/* Étapes longues (première installation, gros lot d'adresses) : lancées depuis l'écran des clics. */
add_action( 'wp_ajax_mafv_ip_avancer', 'mafv_ip_avancer' );
function mafv_ip_avancer() {
	check_ajax_referer( 'mafv_ip' );
	if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'PrliClick' ) ) {
		wp_send_json_error( 'Accès refusé' );
	}
	try {
		if ( ! mafv_ip_base_prete() ) {
			$res = mafv_ip_installer();
			if ( is_wp_error( $res ) ) {
				wp_send_json_error( $res->get_error_message() );
			}
		}
		wp_send_json_success( array( 'reste' => mafv_ip_analyser( 8 ) ) );
	} catch ( Throwable $e ) {
		wp_send_json_error( $e->getMessage() );
	}
}

/* -------------------------------------------------------------------------
 * 4. Branchement dans l'écran « Clicks » de Pretty Links
 * ---------------------------------------------------------------------- */

/** Filtres proposés : clé => [libellé, condition SQL sur la fiche « i »]. */
function mafv_ip_filtres() {
	$fr = "'" . implode( "','", mafv_ip_france() ) . "'";
	return array(
		''        => array( 'Tous', '' ),
		'reels'   => array( 'Clics réels', 'i.verdict = 0' ),
		'france'  => array( 'dont France', "i.verdict = 0 AND i.pays IN ({$fr})" ),
		'voisins' => array( 'dont voisins', "i.verdict = 0 AND i.pays NOT IN ({$fr})" ),
		'douteux' => array( 'Douteux', 'i.verdict = 1' ),
		'robots'  => array( 'Robots', 'i.verdict = 2' ),
	);
}

function mafv_ip_filtre_actif() {
	$f = isset( $_REQUEST['maf_ip'] ) ? sanitize_key( wp_unslash( $_REQUEST['maf_ip'] ) ) : '';
	return isset( mafv_ip_filtres()[ $f ] ) ? $f : '';
}

/** Nombre de lignes choisi (50 ou 100), 0 pour les 10 lignes habituelles de Pretty Links. */
function mafv_ip_lignes() {
	$n = isset( $_REQUEST['size'] ) ? (int) $_REQUEST['size'] : 0;
	return in_array( $n, array( 50, 100 ), true ) ? $n : 0;
}

/** Remplace l'objet « clics » de Pretty Links par une version qui connaît l'origine des adresses. */
function mafv_ip_brancher() {
	global $prli_click;
	if ( ! class_exists( 'PrliClick' ) || ! is_a( $prli_click, 'PrliClick' ) || ! method_exists( 'PrliClick', 'get_exclude_where_clause' ) || ! mafv_ip_base_prete() ) {
		return false;
	}
	require_once __DIR__ . '/clics-origine-modele.php';
	$prli_click = new MAFV_Prli_Click();
	return true;
}

add_action(
	'current_screen',
	function () {
		if ( ! isset( $_GET['page'] ) || MAFV_IP_PAGE !== $_GET['page'] || ! class_exists( 'PrliClick' ) ) {
			return;
		}
		if ( ! wp_next_scheduled( 'mafv_ip_entretien' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', 'mafv_ip_entretien' );
		}
		$reste = -1;
		if ( mafv_ip_base_prete() ) {
			try {
				$reste = mafv_ip_analyser( 2 );
				mafv_ip_brancher();
			} catch ( Throwable $e ) {
				$reste = -1;
			}
		}
		add_action(
			'admin_print_footer_scripts',
			function () use ( $reste ) {
				mafv_ip_afficher( $reste );
			}
		);
		// Le filtre et le nombre de lignes choisis suivent la pagination, le tri et les liens de la page.
		$suivre = array_filter( array( 'maf_ip' => mafv_ip_filtre_actif(), 'size' => mafv_ip_lignes() ) );
		if ( $suivre ) {
			add_filter(
				'admin_url',
				function ( $url ) use ( $suivre ) {
					return false !== strpos( $url, 'page=' . MAFV_IP_PAGE ) ? $url . '&' . http_build_query( $suivre ) : $url;
				}
			);
		}
	}
);

/* Export CSV : même filtre que la liste, origine écrite dans la colonne « Host » restée vide. */
add_action(
	'init',
	function () {
		if ( isset( $_GET['action'] ) && 'prli_download_csv_hit_report' === $_GET['action'] && current_user_can( 'manage_options' ) ) {
			mafv_ip_brancher();
		}
	},
	5
);

function mafv_ip_afficher( $reste ) {
	global $prli_click;
	$donnees = array(
		'reste'   => $reste,
		'nonce'   => wp_create_nonce( 'mafv_ip' ),
		'filtre'  => mafv_ip_filtre_actif(),
		'clics'   => new stdClass(),
		'filtres' => array(),
		'lignes'  => array(),
		'drapeau' => 'https://s.w.org/images/core/emoji/15.0.3/svg/',
	);
	if ( $prli_click instanceof MAFV_Prli_Click ) {
		$donnees['clics'] = (object) $prli_click->maf_fiches();
		$params           = array_filter( $prli_click->get_params_array(), function ( $v ) {
			return '' !== $v && 'all' !== $v;
		} );
		unset( $params['paged'], $params['group'] );
		$params['page'] = MAFV_IP_PAGE;
		$filtre  = mafv_ip_filtre_actif();
		$base    = admin_url( 'admin.php' ) . '?';
		foreach ( array( 10, 50, 100 ) as $n ) {
			$donnees['lignes'][] = array(
				'n'   => $n,
				'on'  => $n === ( mafv_ip_lignes() ?: 10 ),
				'url' => $base . http_build_query( $params + array_filter( array( 'maf_ip' => $filtre, 'size' => 10 === $n ? 0 : $n ) ) ),
			);
		}
		if ( mafv_ip_lignes() ) {
			$params['size'] = mafv_ip_lignes();
		}
		foreach ( $prli_click->maf_totaux() as $cle => $nb ) {
			$donnees['filtres'][] = array(
				'cle'   => $cle,
				'texte' => mafv_ip_filtres()[ $cle ][0],
				'nb'    => $nb,
				'url'   => admin_url( 'admin.php' ) . '?' . http_build_query( $cle ? $params + array( 'maf_ip' => $cle ) : $params ),
			);
		}
	}
	echo '<style>' . file_get_contents( __DIR__ . '/assets/maf-clics.css' ) . '</style>';
	echo '<script>window.mafClics=' . wp_json_encode( $donnees, JSON_HEX_TAG | JSON_HEX_AMP ) . ';' . file_get_contents( __DIR__ . '/assets/maf-clics.js' ) . '</script>';
}
