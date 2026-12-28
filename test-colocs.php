<?php
/**
 * Vidéos MAF : « Le test des 12 colocs » (validé avec Axel le 28/12/2026).
 *
 * - /test-colocataire/ : une page WordPress (seule page indexée). Son contenu vient de test/accueil.html.
 * - /test-colocataire/{profil}/ : la page que reçoit un ami. Générée ici, jamais indexée, absente du plan du site.
 * - /test-colocataire/pari-{profil}/ : la page qui porte un pronostic (même traitement). Le message est dans l'aperçu du lien.
 * - Le dossier test/ est fabriqué par site/quel-habitant/construire-module.mjs (textes : maquette/contenu.js).
 * - Vidéos : champ « Test des 12 colocs » de chaque fiche vidéo (présentation ou profil). Rien ne s'affiche sans vidéo.
 * - Mesure : des compteurs par jour, sans nom, adresse IP, cookie ni identifiant (Vidéos > Test des colocs).
 *
 * @package MAF_Videos
 */

defined( 'ABSPATH' ) || exit;

define( 'MAFV_T12_SLUG', 'test-colocataire' );

/** Profils et questions, fabriqués avec le test. */
function mafv_t12_donnees() {
	static $d = null;
	if ( null === $d ) {
		$d = json_decode( (string) file_get_contents( __DIR__ . '/test/donnees.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$d = is_array( $d ) ? $d : array( 'profils' => array(), 'questions' => array() );
	}
	return $d;
}

/** La page du test (tous statuts), ou null. */
function mafv_t12_page() {
	static $p = false;
	if ( false === $p ) {
		$p = get_page_by_path( MAFV_T12_SLUG );
	}
	return $p;
}

function mafv_t12_url( $profil = '' ) {
	return home_url( '/' . MAFV_T12_SLUG . '/' . ( $profil ? $profil . '/' : '' ) );
}

/** Le profil demandé dans l'adresse (« flemme-olympique »), ou une chaîne vide. */
function mafv_t12_profil() {
	return preg_replace( '/^pari-/', '', (string) get_query_var( 'maf_profil' ) );
}

/** « pari-flemme-olympique » : le pronostic envoyé à quelqu'un. */
function mafv_t12_est_pari() {
	return 0 === strpos( (string) get_query_var( 'maf_profil' ), 'pari-' );
}

function mafv_t12_est_page() {
	return ! is_404() && is_page( MAFV_T12_SLUG );
}

/* -------------------------------------------------------------------------
 * Adresses
 * ---------------------------------------------------------------------- */

add_action( 'init', 'mafv_t12_adresses' );
function mafv_t12_adresses() {
	add_rewrite_tag( '%maf_profil%', '([a-z0-9-]+)' );
	add_rewrite_rule( '^' . MAFV_T12_SLUG . '/([a-z0-9-]+)/?$', 'index.php?pagename=' . MAFV_T12_SLUG . '&maf_profil=$matches[1]', 'top' );
}
/* Une seule fois, quand toutes les extensions ont déclaré leurs adresses. */
add_action( 'wp_loaded', 'mafv_t12_regles' );
function mafv_t12_regles() {
	if ( '1' !== get_option( 'maf_t12_regles' ) ) {
		update_option( 'maf_t12_regles', '1' );
		flush_rewrite_rules( false );
	}
}

/* Adresse inventée : une vraie page introuvable. */
add_action( 'wp', 'mafv_t12_inconnu' );
function mafv_t12_inconnu() {
	$p = mafv_t12_profil();
	if ( $p && ! isset( mafv_t12_donnees()['profils'][ $p ] ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}

/* WordPress ne ramène pas les pages de profil vers la page principale. */
add_filter( 'redirect_canonical', 'mafv_t12_sans_redirection' );
function mafv_t12_sans_redirection( $url ) {
	return mafv_t12_profil() ? false : $url;
}

/* -------------------------------------------------------------------------
 * Affichage
 * ---------------------------------------------------------------------- */

add_filter( 'template_include', 'mafv_t12_gabarit', 98 );
function mafv_t12_gabarit( $template ) {
	return mafv_t12_est_page() ? __DIR__ . '/gabarit-test.php' : $template;
}

add_filter( 'generate_sidebar_layout', 'mafv_t12_sans_barre' );
function mafv_t12_sans_barre( $layout ) {
	return mafv_t12_est_page() ? 'no-sidebar' : $layout;
}

add_filter( 'body_class', 'mafv_t12_body_class' );
function mafv_t12_body_class( $classes ) {
	if ( mafv_t12_est_page() ) {
		$classes[] = 'maf12-page';
	}
	return $classes;
}

/** Vidéos rattachées au test : { presentation: lien, BCEI: lien, … }. Une vidéo masquée n'y figure pas. */
function mafv_t12_videos() {
	$out = array();
	$q   = get_posts(
		array(
			'post_type'   => 'maf_video',
			'post_status' => 'publish',
			'numberposts' => 40,
			'meta_key'    => 'maf_test', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'date',
			'order'       => 'ASC',
		)
	);
	foreach ( $q as $p ) {
		$k = (string) get_post_meta( $p->ID, 'maf_test', true );
		$u = (string) get_post_meta( $p->ID, 'maf_url', true );
		if ( $k && mafv_youtube_id( $u ) && ! get_post_meta( $p->ID, 'maf_masquee', true ) && isset( mafv_t12_emplacements_video()[ $k ] ) ) {
			$out[ $k ] = esc_url_raw( $u );
		}
	}
	return $out;
}

/** Valeurs possibles du champ « Test des 12 colocs » d'une fiche vidéo. */
function mafv_t12_emplacements_video() {
	$l = array( 'presentation' => 'Présentation du test (page du test)' );
	foreach ( mafv_t12_donnees()['profils'] as $p ) {
		$l[ $p['code'] ] = 'Profil : ' . $p['nom'];
	}
	return $l;
}

function mafv_san_test( $v ) {
	return isset( mafv_t12_emplacements_video()[ (string) $v ] ) ? (string) $v : '';
}

add_action( 'wp_enqueue_scripts', 'mafv_t12_assets', 100 );
function mafv_t12_assets() {
	if ( ! mafv_t12_est_page() ) {
		return;
	}
	wp_enqueue_style( 'maf-test', MAFV_URL . 'test/test.css', array(), MAFV_VERSION );
	wp_enqueue_script( 'maf-test', MAFV_URL . 'test/test.js', array(), MAFV_VERSION, true );
	$reglages = wp_json_encode(
		array(
			'videos' => (object) mafv_t12_videos(),
			'compte' => rest_url( 'maf/v1/test' ),
		)
	);
	$mesure   = "MAF12.suivi=function(k){try{if(k[0]==='debut'){var s=sessionStorage.getItem('maf12-de');k=k.concat('de:'+(MAF12.ami?'ami':s||'direct'));}"
		. "window.dataLayer=window.dataLayer||[];if(k[0]==='debut'||k[0]==='fin'||k[0].indexOf('partage:')===0){dataLayer.push({event:'test_'+k[0].split(':')[0],test_nom:'12-colocs',test_detail:k[1]||k[0].split(':')[1]||''});}"
		. "var b=JSON.stringify({k:k});if(!(navigator.sendBeacon&&navigator.sendBeacon(MAF12.compte,b))){fetch(MAF12.compte,{method:'POST',body:b,keepalive:true}).catch(function(){});}}catch(e){}};";
	wp_add_inline_script( 'maf-test', 'window.MAF12=' . $reglages . ';MAF12.ami=' . ( mafv_t12_profil() ? 1 : 0 ) . ';' . $mesure, 'before' );
	// Inutiles ici : formulaire de contact, réécriture de liens.
	foreach ( array( 'contact-form-7', 'link-juice-optimizer', 'wpil-frontend-script' ) as $h ) {
		wp_dequeue_script( $h );
		wp_dequeue_style( $h );
	}
}

/* Image principale et polices demandées tout de suite. */
add_action( 'wp_head', 'mafv_t12_priorites', 2 );
function mafv_t12_priorites() {
	if ( ! mafv_t12_est_page() ) {
		return;
	}
	$b = MAFV_URL . 'test/';
	foreach ( array( 'montserrat-latin-900-normal', 'nunito-latin-700-normal' ) as $f ) {
		echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . esc_url( $b . 'polices/' . $f . '.woff2' ) . '">' . "\n";
	}
	if ( ! mafv_t12_profil() ) {
		echo '<link rel="preload" as="image" fetchpriority="high" href="' . esc_url( $b . 'img/groupe.webp' ) . '" imagesrcset="' . esc_attr( $b . 'img/groupe-m.webp 900w, ' . $b . 'img/groupe.webp 1580w' ) . '" imagesizes="(max-width:900px) 100vw, 58vw">' . "\n";
	}
}

/* -------------------------------------------------------------------------
 * Google et aperçus de partage (Yoast)
 * ---------------------------------------------------------------------- */

function mafv_t12_infos() {
	$p = mafv_t12_profil();
	return $p ? ( mafv_t12_donnees()['profils'][ $p ] ?? null ) : null;
}

add_filter( 'wpseo_title', 'mafv_t12_titre', 20 );
add_filter( 'wpseo_opengraph_title', 'mafv_t12_titre', 20 );
add_filter( 'wpseo_twitter_title', 'mafv_t12_titre', 20 );
function mafv_t12_titre( $t ) {
	$i = mafv_t12_est_page() ? mafv_t12_infos() : null;
	if ( $i ) {
		return mafv_t12_est_pari() ? 'Je parie que tu es « ' . $i['nom'] . ' ». Prouve-moi le contraire' : 'Au quotidien, je suis « ' . $i['nom'] . ' ». Et toi ?';
	}
	// Aperçu d'un lien envoyé à un ami : une question directe. Le titre pour Google reste celui de Yoast.
	return mafv_t12_est_page() && 'wpseo_title' !== current_filter() ? 'Quelle est ta personnalité du quotidien ? Fais le test des 12 colocs' : $t;
}

add_filter( 'wpseo_metadesc', 'mafv_t12_desc', 20 );
add_filter( 'wpseo_opengraph_desc', 'mafv_t12_desc', 20 );
add_filter( 'wpseo_twitter_description', 'mafv_t12_desc', 20 );
function mafv_t12_desc( $d ) {
	$i = mafv_t12_est_page() ? mafv_t12_infos() : null;
	if ( $i && mafv_t12_est_pari() ) {
		return 'Fais le test des 12 colocs et dis-moi si j\'ai gagné mon pari : 20 questions, 4 minutes, gratuit.';
	}
	return $i ? $i['je'] . ' Fais le test des 12 colocs et compare nos deux profils : 20 questions, 4 minutes, gratuit.' : $d;
}

add_filter( 'wpseo_robots', 'mafv_t12_robots', 20 );
function mafv_t12_robots( $r ) {
	return ( mafv_t12_est_page() && mafv_t12_profil() ) ? 'noindex, follow' : $r;
}

add_filter( 'wpseo_canonical', 'mafv_t12_canonique', 20 );
function mafv_t12_canonique( $u ) {
	return ( mafv_t12_est_page() && mafv_t12_profil() ) ? false : $u;
}

add_filter( 'wpseo_opengraph_url', 'mafv_t12_og_url', 20 );
function mafv_t12_og_url( $u ) {
	return ( mafv_t12_est_page() && mafv_t12_profil() ) ? mafv_t12_url( (string) get_query_var( 'maf_profil' ) ) : $u;
}

function mafv_t12_image() {
	return MAFV_URL . 'test/partage/' . ( mafv_t12_profil() ? sanitize_file_name( (string) get_query_var( 'maf_profil' ) ) : 'accueil' ) . '.jpg';
}

add_action( 'wpseo_add_opengraph_images', 'mafv_t12_og_image' );
function mafv_t12_og_image( $images ) {
	if ( mafv_t12_est_page() ) {
		$images->add_image(
			array(
				'url'    => mafv_t12_image(),
				'width'  => 1200,
				'height' => 630,
				'type'   => 'image/jpeg',
			)
		);
	}
}

add_filter( 'wpseo_twitter_image', 'mafv_t12_tw_image', 20 );
function mafv_t12_tw_image( $u ) {
	return mafv_t12_est_page() ? mafv_t12_image() : $u;
}

/* -------------------------------------------------------------------------
 * Mesure anonyme : un nombre par jour et par événement
 * ---------------------------------------------------------------------- */

function mafv_t12_table() {
	global $wpdb;
	return $wpdb->prefix . 'maf_test12';
}

add_action( 'init', 'mafv_t12_installer' );
function mafv_t12_installer() {
	if ( '1' === get_option( 'maf_t12_table' ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . mafv_t12_table() . " (\n jour date NOT NULL,\n cle varchar(60) NOT NULL,\n n int(10) unsigned NOT NULL DEFAULT 0,\n PRIMARY KEY  (jour,cle)\n) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'maf_t12_table', '1' );
}

/** Seuls les événements prévus sont comptés. */
function mafv_t12_cle_valide( $k ) {
	if ( ! is_string( $k ) || strlen( $k ) > 60 ) {
		return false;
	}
	if ( in_array( $k, array( 'debut', 'fin', 'abandon' ), true ) ) {
		return true;
	}
	if ( preg_match( '/^profil:([a-z]{4})$/', $k, $m ) ) {
		return in_array( strtoupper( $m[1] ), wp_list_pluck( mafv_t12_donnees()['profils'], 'code' ), true );
	}
	if ( preg_match( '/^r:([a-z]+):(-?[0-2])$/', $k, $m ) ) {
		return in_array( $m[1], mafv_t12_donnees()['questions'], true );
	}
	return (bool) preg_match( '/^(arret:\d{1,2}|avis:[0-3]|partage:(whatsapp|messenger|instagram|snapchat|sms|facebook|copier|telephone|email|image)|de:(direct|ami|bandeau|home|raccourci|article|fin-article|coin|videos|recherche|introuvable)|vers:[a-z0-9-]{3,50}|video:[a-z0-9_-]{11}|vu:(coin)|bloc:[a-z]+)$/', $k );
}

add_action( 'rest_api_init', 'mafv_t12_rest' );
function mafv_t12_rest() {
	register_rest_route(
		'maf/v1',
		'/test',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => 'mafv_t12_compter',
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => 'GET',
				'callback'            => function () {
					return mafv_t12_bilan( 90 );
				},
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			),
		)
	);
}

function mafv_t12_compter( $req ) {
	$o = json_decode( substr( (string) $req->get_body(), 0, 4000 ), true );
	$l = isset( $o['k'] ) && is_array( $o['k'] ) ? array_slice( $o['k'], 0, 40 ) : array();
	$l = array_values( array_unique( array_filter( $l, 'mafv_t12_cle_valide' ) ) );
	if ( $l ) {
		global $wpdb;
		$jour = current_time( 'Y-m-d' );
		$v    = array();
		foreach ( $l as $k ) {
			$v[] = $wpdb->prepare( '(%s,%s,1)', $jour, $k );
		}
		$wpdb->query( 'INSERT INTO ' . mafv_t12_table() . ' (jour,cle,n) VALUES ' . implode( ',', $v ) . ' ON DUPLICATE KEY UPDATE n=n+1' ); // phpcs:ignore WordPress.DB
	}
	return new WP_REST_Response( null, 204 );
}

/** Totaux par événement sur les derniers jours. */
function mafv_t12_bilan( $jours = 30 ) {
	global $wpdb;
	$depuis = gmdate( 'Y-m-d', time() - (int) $jours * DAY_IN_SECONDS );
	$out    = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT cle, SUM(n) AS n FROM ' . mafv_t12_table() . ' WHERE jour >= %s GROUP BY cle ORDER BY n DESC', $depuis ) ) as $r ) { // phpcs:ignore WordPress.DB
		$out[ $r->cle ] = (int) $r->n;
	}
	return $out;
}

add_action( 'admin_menu', 'mafv_t12_menu' );
function mafv_t12_menu() {
	add_submenu_page( 'edit.php?post_type=maf_video', 'Test des 12 colocs', 'Test des colocs', 'edit_posts', 'maf-test12', 'mafv_t12_ecran' );
}

function mafv_t12_ecran() {
	$b    = mafv_t12_bilan( 30 );
	$noms = wp_list_pluck( mafv_t12_donnees()['profils'], 'nom', 'code' );
	$t    = function ( $titre, $prefixe, $libelle = null ) use ( $b ) {
		$l = array();
		foreach ( $b as $k => $n ) {
			if ( 0 === strpos( $k, $prefixe ) ) {
				$c   = substr( $k, strlen( $prefixe ) );
				$l[] = array( $libelle ? $libelle( $c ) : $c, $n );
			}
		}
		$total = max( 1, array_sum( wp_list_pluck( $l, 1 ) ) );
		echo '<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px 18px"><h2 style="margin-top:0">' . esc_html( $titre ) . '</h2>';
		if ( ! $l ) {
			echo '<p>Rien pour l\'instant.</p>';
		}
		echo '<table>';
		foreach ( $l as $x ) {
			echo '<tr><td style="padding:3px 24px 3px 0">' . esc_html( $x[0] ) . '</td><td style="text-align:right"><strong>' . (int) $x[1] . '</strong></td><td style="padding-left:12px;color:#646970">' . esc_html( number_format_i18n( 100 * $x[1] / $total, 1 ) ) . ' %</td></tr>';
		}
		echo '</table></div>';
	};
	$d    = (int) ( $b['debut'] ?? 0 );
	$f    = (int) ( $b['fin'] ?? 0 );
	echo '<div class="wrap"><h1>Test des 12 colocs, 30 derniers jours</h1><p style="font-size:16px"><strong>' . (int) $d . '</strong> tests commencés, <strong>' . (int) $f . '</strong> terminés' . ( $d ? ' (' . (int) round( 100 * $f / $d ) . ' %)' : '' ) . '. Compteurs anonymes : aucun nom, cookie ni adresse IP.</p><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;max-width:1300px">';
	$t( 'Profils obtenus', 'profil:', function ( $c ) use ( $noms ) { return $noms[ strtoupper( $c ) ] ?? $c; } );
	$t( 'D\'où viennent les gens', 'de:' );
	$t( 'Partages', 'partage:' );
	$t( 'Ce profil te ressemble ?', 'avis:', function ( $c ) { return array( 'Pas du tout', 'Un peu', 'Oui', 'Oui (ancienne réponse)' )[ (int) $c ] ?? $c; } );
	$t( 'Question où l\'on s\'arrête', 'arret:' );
	$t( 'Articles et chaîne ouverts', 'vers:' );
	$t( 'Vidéos lancées', 'video:' );
	echo '</div></div>';
}
