<?php
/**
 * Module: doorsturen na inloggen en na uitloggen, per rol.
 *
 * Eén regel per rol, bv.:
 *   editor=/dashboard/
 *   manager=/dashboard/
 * Rollen zonder regel gaan naar de standaardpagina van WordPress.
 *
 * Beslist op de rollen van de gebruiker, niet op rechten:
 * - Heeft de gebruiker de rol administrator (of is hij super admin), dan geldt enkel de regel
 *   voor administrator. Geen regel voor administrator = de standaard van WordPress.
 * - Anders geldt de eerste regel (in de volgorde van de instellingen) voor één van zijn rollen.
 *   Een eigen rol met rechten om de site in te stellen (bv. manager) volgt dus gewoon zijn
 *   eigen regel. Bij meerdere rollen (bv. manager + editor) wint de bovenste rol in de tabel.
 *
 * Eén adres voor alle rollen kan ook met ASE gratis. Staat doorsturen in ASE aan, dan
 * stuurt ASE meteen door (met exit) en komt deze module niet meer aan bod: de pagina
 * "Doorsturen" waarschuwt daarvoor.
 */

namespace SDE\LoginRedirect;

defined( 'ABSPATH' ) || exit;

function target( $setting, $user ) {
	if ( ! ( $user instanceof \WP_User ) ) {
		return '';
	}
	$mine = (array) $user->roles;
	// Administrator (of super admin op multisite): enkel de regel voor administrator telt.
	// Niet is_super_admin() alleen: op een gewone site is dat waar voor elke rol met delete_users.
	if ( in_array( 'administrator', $mine, true ) || ( is_multisite() && is_super_admin( $user->ID ) ) ) {
		$mine = array( 'administrator' );
	}
	foreach ( \SDE\pairs( \SDE\settings()[ $setting ] ) as $role => $path ) {
		if ( '' !== $path && in_array( $role, $mine, true ) ) {
			return home_url( '/' . ltrim( $path, '/' ) );
		}
	}
	return '';
}

add_filter(
	'login_redirect',
	function ( $redirect_to, $requested, $user ) {
		$url = target( 'login_redirects', $user );
		return $url ? $url : $redirect_to;
	},
	99,
	3
);

add_filter(
	'logout_redirect',
	function ( $redirect_to, $requested, $user ) {
		$url = target( 'logout_redirects', $user );
		return $url ? $url : $redirect_to;
	},
	99,
	3
);
