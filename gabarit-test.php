<?php
/**
 * Vidéos MAF : gabarit du test des 12 colocs (en-tête et pied de page du site, contenu fabriqué dans test/).
 *
 * @package MAF_Videos
 */

defined( 'ABSPATH' ) || exit;

$mafv_html = (string) file_get_contents( __DIR__ . '/test/accueil.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
if ( mafv_t12_profil() ) {
	// Page reçue par un ami : l'accueil reste caché, le test affiche le profil.
	$mafv_html = str_replace( '<div id="acc">', '<div id="acc" hidden>', $mafv_html );
}
get_header();
?>
	<div <?php function_exists( 'generate_do_attr' ) ? generate_do_attr( 'content' ) : print( 'id="primary" class="content-area"' ); ?>>
		<main <?php function_exists( 'generate_do_attr' ) ? generate_do_attr( 'main' ) : print( 'id="main" class="site-main"' ); ?>>
			<div id="t12">
				<noscript><p style="background:#ffd05a;padding:12px 20px;margin:0;text-align:center">Le test a besoin de JavaScript pour fonctionner. Vous pouvez lire les 12 profils ci-dessous.</p></noscript>
				<?php echo $mafv_html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</main>
	</div>
<?php
get_footer();
