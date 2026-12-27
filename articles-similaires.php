<?php
/**
 * Vidéos MAF : « Articles similaires » en fin d'article (extension Related Posts for WordPress).
 * Trois cartes au style des résultats de recherche : image entière en 3:2, titre, extrait court, carte cliquable.
 *
 * @package MAF_Videos
 */

defined( 'ABSPATH' ) || exit;

/* Image non recadrée (768 px) à la place de la vignette carrée de 150 px. */
add_filter( 'rp4wp_thumbnail_size', 'mafv_similaires_taille_image' );
function mafv_similaires_taille_image() {
	return 'medium_large';
}

/* Style chargé seulement sur les articles, après celui de Related Posts. */
add_action( 'wp_enqueue_scripts', 'mafv_similaires_assets' );
function mafv_similaires_assets() {
	if ( is_singular( 'post' ) ) {
		wp_enqueue_style( 'maf-similaires', MAFV_URL . 'assets/maf-similaires.css', array(), MAFV_VERSION );
	}
}

/* Largeur réelle des cartes indiquée au navigateur : il ne charge plus l'image d'origine, trop lourde. */
add_action( 'rp4wp_before_image', 'mafv_similaires_sizes_on' );
function mafv_similaires_sizes_on() {
	add_filter( 'wp_get_attachment_image_attributes', 'mafv_similaires_sizes' );
}
add_action( 'rp4wp_after_image', 'mafv_similaires_sizes_off' );
function mafv_similaires_sizes_off() {
	remove_filter( 'wp_get_attachment_image_attributes', 'mafv_similaires_sizes' );
}
function mafv_similaires_sizes( $attr ) {
	$attr['sizes'] = '(max-width: 767px) 100vw, 380px';
	return $attr;
}
