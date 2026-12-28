<?php
/**
 * Vidéos MAF : où l'on parle du test des 12 colocs sur le site (validé avec Axel le 28/12/2026).
 *
 * Interrupteur : l'option « maf_t12_lancement » (date AAAA-MM-JJ). Vide ou page du test non publiée = rien ne s'affiche.
 * Avant le lancement, ajouter ?maf12=apercu à une adresse montre les emplacements.
 *
 * 1. Bandeau en haut du site, MAFV_T12_SEMAINES semaines après le lancement, fermable (30 jours).
 * 2. [maf_test_carte] : grande carte (home) ; [maf_test_carte style="ligne"] : bandeau d'une ligne (page Vidéos, page introuvable).
 * 3. [maf_test question="vaisselle"] : une question dans un article, avec une première réponse.
 * 4. Fin de tous les articles : bloc automatique, texte selon la catégorie (mafv_t12_textes_fin).
 * 5. Petite carte à gauche sur les articles de conseils : s'ouvre à la moitié, se replie en languette si on continue à lire.
 * 6. Recherche : carte pour « test », « quiz », « coloc », « personnalité », et quand rien n'est trouvé.
 *
 * @package MAF_Videos
 */

defined( 'ABSPATH' ) || exit;

define( 'MAFV_T12_SEMAINES', 6 );

function mafv_t12_visible() {
	static $v = null;
	if ( null === $v ) {
		$p = mafv_t12_page();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$v = $p && 'publish' === $p->post_status && ( get_option( 'maf_t12_lancement' ) || ( isset( $_GET['maf12'] ) && 'apercu' === $_GET['maf12'] ) );
	}
	return $v;
}

function mafv_t12_bandeau_actif() {
	if ( ! mafv_t12_visible() || mafv_t12_est_page() ) {
		return false;
	}
	$d = strtotime( (string) get_option( 'maf_t12_lancement' ) );
	return ! $d || time() < $d + MAFV_T12_SEMAINES * WEEK_IN_SECONDS;
}

/** Portraits ronds. */
function mafv_t12_tetes( $codes ) {
	$h = '<span class="mt12-tetes" aria-hidden="true">';
	foreach ( $codes as $c ) {
		$h .= '<img src="' . esc_url( MAFV_URL . 'test/img/t-' . $c . '.webp' ) . '" alt="" width="200" height="200" loading="lazy" decoding="async">';
	}
	return $h . '</span>';
}

/** Lien vers le test. $de : l'endroit d'où l'on vient (mesure anonyme). */
function mafv_t12_lien( $de, $texte, $classe = 'mt12-btn' ) {
	return '<a class="' . esc_attr( $classe ) . '" data-mt12="' . esc_attr( $de ) . '" href="' . esc_url( mafv_t12_url() ) . '">' . $texte . '</a>';
}

add_action( 'wp_enqueue_scripts', 'mafv_t12_emp_assets' );
function mafv_t12_emp_assets() {
	if ( ! mafv_t12_visible() || mafv_t12_est_page() ) {
		return;
	}
	wp_enqueue_style( 'maf-test-emplacements', MAFV_URL . 'assets/maf-test-emplacements.css', array(), MAFV_VERSION );
	wp_enqueue_script( 'maf-test-emplacements', MAFV_URL . 'assets/maf-test-emplacements.js', array(), MAFV_VERSION, true );
}

/* -------------------------------------------------------------------------
 * 1. Bandeau
 * ---------------------------------------------------------------------- */

/* Avant l'affichage : bandeau fermé il y a moins de 30 jours ou test déjà fait, il n'apparaît pas du tout. */
add_action( 'wp_head', 'mafv_t12_bandeau_tete', 1 );
function mafv_t12_bandeau_tete() {
	if ( mafv_t12_bandeau_actif() ) {
		echo "<script>try{if(+localStorage.getItem('maf12-bandeau')>Date.now()||localStorage.getItem('maf-12-colocs'))document.documentElement.className+=' mt12-off'}catch(e){}</script>\n";
	}
}

add_action( 'wp_body_open', 'mafv_t12_bandeau', 5 );
function mafv_t12_bandeau() {
	if ( ! mafv_t12_bandeau_actif() ) {
		return;
	}
	echo '<aside class="mt12-band" aria-label="Nouveau sur le site">' // phpcs:ignore WordPress.Security.EscapeOutput
		. mafv_t12_lien( 'bandeau', mafv_t12_tetes( array( 'BCEI', 'RCEA', 'BPDA' ) ) . '<span class="mt12-band-t">Nouveau&nbsp;: <span class="mt12-lg">le test des 12 colocs. </span><strong><span class="mt12-lg">Et vous, </span>quelle est votre personnalité du <span class="mt12-nb">quotidien</span>&nbsp;?</strong></span><span class="mt12-btn">Faire le test</span>', 'mt12-band-l' )
		. '<button type="button" class="mt12-x" aria-label="Fermer ce bandeau">×</button></aside>';
}

/* -------------------------------------------------------------------------
 * 2. Cartes (home, page Vidéos, page introuvable)
 * ---------------------------------------------------------------------- */

add_shortcode( 'maf_test_carte', 'mafv_t12_sc_carte' );
function mafv_t12_sc_carte( $a ) {
	if ( ! mafv_t12_visible() ) {
		return '';
	}
	$a = shortcode_atts( array( 'style' => 'grande', 'de' => 'home' ), $a );
	if ( 'ligne' === $a['style'] ) {
		return mafv_t12_ligne( $a['de'], 'Et vous, quelle est votre personnalité du <span class="mt12-nb">quotidien</span>&nbsp;?', 'Le test des 12 colocs&nbsp;: 20 questions sur vos petites habitudes, 4 minutes, gratuit.', array( 'RCDI', 'BPEI', 'RPDA' ) );
	}
	$img = MAFV_URL . 'test/img/groupe';
	return '<section class="mt12-carte"><div class="mt12-carte-t"><p class="mt12-k">Nouveau&nbsp;: le test des 12 colocs</p><h2>Quelle est votre personnalité du <span class="mt12-nb">quotidien</span>&nbsp;?</h2><p>20 questions sur vos petites habitudes, un profil parmi 12. Et un message tout prêt pour comparer avec la personne qui partage votre toit.</p>'
		. mafv_t12_lien( $a['de'], 'Commencer le test' ) . '<ul><li>4 minutes</li><li>Gratuit</li><li>Sans inscription</li></ul></div>'
		. '<div class="mt12-carte-i"><img src="' . esc_url( $img . '-m.webp' ) . '" srcset="' . esc_attr( $img . '-m.webp 900w, ' . $img . '.webp 1580w' ) . '" sizes="(max-width:900px) 100vw, 640px" width="900" height="507" alt="Les 12 personnages du test des 12 colocs" loading="lazy" decoding="async"></div></section>';
}

function mafv_t12_ligne( $de, $titre, $texte, $tetes ) {
	return '<aside class="mt12-ligne" aria-label="Le test des 12 colocs">' . mafv_t12_tetes( $tetes ) . '<div><p class="mt12-ligne-t">' . $titre . '</p><p>' . $texte . '</p></div>' . mafv_t12_lien( $de, 'Faire le test' ) . '</aside>';
}

/* -------------------------------------------------------------------------
 * 3. Une question dans un article
 * ---------------------------------------------------------------------- */

/** Questions : [question, image à gauche ou vide, [réponse, valeur dans le test, profil typique, image], …]. */
function mafv_t12_questions() {
	return array(
		'vaisselle' => array( 'Le repas est fini. Et la vaisselle&nbsp;?', '', array( array( 'Elle est déjà faite', 2, 'RCEA', 'vaisselle-1' ), array( 'Je m\'en occupe ce soir', 1, 'RPEA', 'vaisselle-2' ), array( 'Elle trempe. Depuis un moment.', -1, 'BPEI', 'vaisselle-3' ), array( 'Quelle vaisselle&nbsp;?', -2, 'BCEI', 'vaisselle-4' ) ) ),
		'salon'     => array( 'Votre salon, un mardi soir ordinaire&nbsp;?', '', array( array( 'Impeccable', 2, 'RCEI', 'salon-1' ), array( 'Vivant', 1, 'RPEI', 'salon-2' ), array( 'Un peu trop vivant', -1, 'BCEA', 'salon-3' ), array( 'Ne regardez pas', -2, 'BPDA', 'salon-4' ) ) ),
		'samedi'    => array( 'Votre samedi soir idéal&nbsp;?', '', array( array( 'En solo', 2, 'BCEI', 'samedi-1' ), array( 'À deux', 1, 'RCDI', 'samedi-2' ), array( 'Avec quelques amis', -1, 'RPDA', 'samedi-3' ), array( 'Avec tout le monde', -2, 'BPDA', 'samedi-4' ) ) ),
		'demenage'  => array( 'Vous déménagez dans un mois. Vous en êtes où&nbsp;?', 'q-demenage', array( array( 'Mes cartons sont déjà étiquetés', 2, 'RCEA' ), array( 'J\'ai fait une liste', 1, 'RPEA' ), array( 'J\'ai récupéré deux cartons', -1, 'BPEA' ), array( 'Je ferai tout la dernière semaine', -2, 'BPEI' ) ) ),
		'amis'      => array( 'Des amis dorment chez vous tout le week-end. Une seule salle de bain. Votre réaction&nbsp;?', 'q-amis', array( array( 'Vivement dimanche soir', 2, 'RCEI' ), array( 'J\'affiche un planning', 1, 'RPEA' ), array( 'On s\'arrangera', -1, 'RPEI' ), array( 'Ça me rappelle les vacances', -2, 'BPDA' ) ) ),
		'vendredi'  => array( 'Votre soirée de vendredi est annulée. Votre réaction&nbsp;?', 'q-vendredi', array( array( 'Tant mieux, plaid et série', 2, 'RCDI' ), array( 'J\'en profite pour ranger', 1, 'RCEA' ), array( 'Je cherche un autre plan', -1, 'BPEA' ), array( 'J\'invite tout le monde chez moi', -2, 'BPDA' ) ) ),
	);
}

add_shortcode( 'maf_test', 'mafv_t12_sc_question' );
function mafv_t12_sc_question( $a ) {
	$a = shortcode_atts( array( 'question' => '' ), $a );
	$q = mafv_t12_questions()[ $a['question'] ] ?? null;
	if ( ! $q || ! mafv_t12_visible() ) {
		return '';
	}
	$noms = wp_list_pluck( mafv_t12_donnees()['profils'], 'nom', 'code' );
	$img  = MAFV_URL . 'test/img/';
	$h    = '<div class="mt12-bloc' . ( $q[1] ? ' mt12-bloc-i' : '' ) . '" data-im="' . esc_attr( $a['question'] ) . '" data-img="' . esc_url( $img ) . '">';
	if ( $q[1] ) {
		$h .= '<img class="mt12-bloc-g" src="' . esc_url( $img . $q[1] . '.webp' ) . '" alt="" width="800" height="747" loading="lazy" decoding="async">';
	}
	$h .= '<div class="mt12-bloc-c"><p class="mt12-k">Le test des 12 colocs</p><p class="mt12-q">' . $q[0] . '</p><div class="mt12-r' . ( $q[1] ? '' : ' mt12-r-i' ) . '">';
	foreach ( $q[2] as $r ) {
		$h .= '<button type="button" aria-pressed="false" data-v="' . (int) $r[1] . '" data-c="' . esc_attr( $r[2] ) . '" data-nom="' . esc_attr( str_replace( array( '« ', ' »' ), array( "«\u{00a0}", "\u{00a0}»" ), $noms[ $r[2] ] ?? '' ) ) . '">'
			. ( isset( $r[3] ) ? '<img src="' . esc_url( $img . $r[3] . '.webp' ) . '" alt="" loading="lazy" decoding="async">' : '' ) . '<span>' . $r[0] . '</span></button>';
	}
	$h .= '</div><div class="mt12-rep" role="status" hidden><img alt="" width="200" height="200"><div><p>Réponse typique du profil <strong></strong>. Mais une seule question ne dit pas tout&nbsp;: les 19 autres vous donnent votre vrai profil.</p>'
		. mafv_t12_lien( 'article', 'Faire le test complet' ) . '</div></div><p class="mt12-pied">1 question sur 20. Répondez pour voir à quel profil elle ressemble.</p></div></div>';
	return $h;
}

/* -------------------------------------------------------------------------
 * 4. Fin de tous les articles
 * ---------------------------------------------------------------------- */

/** Un texte par catégorie. Un nouvel article prend celui de sa catégorie, sans rien régler. « defaut » sert aux autres. */
function mafv_t12_textes_fin() {
	return array(
		'defaut'                    => array( 'Et vous, quelle est votre personnalité du <span class="mt12-nb">quotidien</span>&nbsp;?', 'Maniaque en chef, Tête en l\'air, Hôte cinq étoiles… Le test des 12 colocs vous le dit en 4 minutes.', array( 'RCEA', 'BPEI', 'RPDA' ) ),
		'categorie-quotidien'       => array( 'Et chez vous, qui est la Flemme olympique&nbsp;?', 'Le test des 12 colocs révèle votre profil au quotidien en 20 questions. À faire chacun de son côté, puis à comparer.', array( 'BCEI', 'RCEA', 'RPEA' ) ),
		'categorie-installation'    => array( 'Bientôt sous le même toit&nbsp;?', 'Faites le test des 12 colocs chacun de votre côté. Vous saurez qui va étiqueter les cartons et qui va perdre les clés.', array( 'RPEA', 'BPEI', 'BPEA' ) ),
		'categorie-espace-mobilier' => array( 'Votre salon parle déjà de vous', 'Accro au cocooning ou Pro du «&nbsp;ça peut servir&nbsp;»&nbsp;? Le test des 12 colocs trouve votre profil en 4 minutes.', array( 'RCDI', 'BCEA', 'RPEI' ) ),
		'categorie-decoration'      => array( 'Plutôt Minimaliste zen ou Panier percé&nbsp;?', 'Vos petites habitudes en disent long. Le test des 12 colocs trouve votre profil en 20 questions.', array( 'RCEI', 'BCDI', 'RPDA' ) ),
		'categorie-animaux'         => array( 'Votre animal connaît déjà votre vraie personnalité', 'Et vous&nbsp;? Le test des 12 colocs vous donne votre profil du quotidien en 4 minutes.', array( 'RCDI', 'RPEI', 'BCEI' ) ),
		'categorie-avis'            => array( 'Vous comparez toujours tout avant d\'acheter&nbsp;?', 'C\'est peut-être votre profil qui parle. Le test des 12 colocs vous le dit en 4 minutes.', array( 'RCEA', 'BCEA', 'BCDI' ) ),
	);
}

/** Catégorie principale d'un article (celle choisie dans Yoast, sinon la première). */
function mafv_t12_categorie( $id ) {
	$p = (int) get_post_meta( $id, '_yoast_wpseo_primary_category', true );
	$t = $p ? get_term( $p, 'category' ) : null;
	if ( ! $t instanceof WP_Term ) {
		$l = get_the_category( $id );
		$t = $l ? $l[0] : null;
	}
	return $t instanceof WP_Term ? $t->slug : '';
}

/* Après l'encadré de l'auteur, juste avant « Articles similaires » (qui passe à 99). */
add_filter( 'the_content', 'mafv_t12_fin_article', 98 );
function mafv_t12_fin_article( $c ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() || ! mafv_t12_visible() ) {
		return $c;
	}
	$l = mafv_t12_textes_fin();
	$t = $l[ mafv_t12_categorie( get_the_ID() ) ] ?? $l['defaut'];
	return $c . mafv_t12_ligne( 'fin-article', $t[0], $t[1], $t[2] );
}

/* -------------------------------------------------------------------------
 * 5. Petite carte à gauche
 * ---------------------------------------------------------------------- */

add_action( 'wp_footer', 'mafv_t12_coin' );
function mafv_t12_coin() {
	if ( ! is_singular( 'post' ) || ! mafv_t12_visible() ) {
		return;
	}
	$p = get_queried_object();
	// Jamais là où l'on compare pour acheter, ni dans un article qui a déjà sa question.
	if ( 'categorie-avis' === mafv_t12_categorie( $p->ID ) || preg_match( '/^(meilleur|avis-|comparatif|marque-)/', $p->post_name ) || has_shortcode( (string) $p->post_content, 'maf_test' ) ) {
		return;
	}
	$img = esc_url( MAFV_URL . 'test/img/t-BPEI.webp' );
	echo '<aside class="mt12-coin" aria-label="Le test des 12 colocs" hidden>' // phpcs:ignore WordPress.Security.EscapeOutput
		. '<button type="button" class="mt12-lang" aria-expanded="false" aria-label="Ouvrir : le test des 12 colocs"><img src="' . $img . '" alt="" width="200" height="200"></button>'
		. '<div class="mt12-coin-c"><button type="button" class="mt12-x" aria-label="Fermer">×</button><p class="mt12-k">Une pause&nbsp;?</p><p class="mt12-coin-t">Quelle est votre personnalité du <span class="mt12-nb">quotidien</span>&nbsp;?</p><p>20 questions sur vos petites habitudes, un profil parmi 12.</p>'
		. mafv_t12_lien( 'coin', 'Faire le test' ) . '</div></aside>';
}

/* -------------------------------------------------------------------------
 * 6. Recherche
 * ---------------------------------------------------------------------- */

add_action( 'generate_before_main_content', 'mafv_t12_recherche', 20 );
function mafv_t12_recherche() {
	if ( ! is_search() || ! mafv_t12_visible() ) {
		return;
	}
	global $wp_query;
	if ( ! (int) $wp_query->found_posts || preg_match( '/\b(tests?|quizz?|coloc|colocs|colocataires?|colocation|personnalit|profils?)/iu', get_search_query( false ) ) ) {
		echo '<div class="mt12-rech">' . mafv_t12_sc_carte( array( 'style' => 'ligne', 'de' => 'recherche' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
