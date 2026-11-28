<?php
/**
 * WhatsApp number: one reading of what the store owner typed, shared by the
 * storefront and the editor.
 *
 * The wa.me link needs the number in international form: the country code, then the
 * number without its leading zero, digits only. Store owners type it the way
 * they say it: with Arabic or Persian digits, with spaces and dashes, in the
 * local form (05…), or with the zero left in after the country code. Each of
 * those becomes the international form; what cannot be read as a phone
 * number gives no button. Italy, San Marino and the Vatican are the
 * exception: their numbers keep the leading zero after the country code
 * (+39 06…), so it is never dropped there.
 *
 * blocks/whatsapp-button/index.js mirrors khazaf_tools_whatsapp_number() so
 * the editor warns exactly when the storefront would show nothing.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The longest prefilled message the button carries, in characters. A chat
 * opener is a line or two; a link much longer than this is cut by some
 * browsers and apps.
 */
const KHAZAF_TOOLS_WHATSAPP_MESSAGE_LENGTH = 500;

/**
 * Calling codes whose numbers keep their leading zero in international form:
 * Italy, San Marino and the Vatican.
 */
const KHAZAF_TOOLS_WHATSAPP_ZERO_KEPT = array( '39', '378', '379' );

/**
 * The calling code of the store's country, digits only ("966").
 *
 * @return string Empty when WooCommerce is not running or has no code for the country.
 */
function khazaf_tools_calling_code() {
	if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
		return '';
	}

	$code = WC()->countries->get_country_calling_code( WC()->countries->get_base_country() );
	if ( is_array( $code ) ) {
		$code = reset( $code );
	}

	return preg_replace( '/\D+/', '', (string) $code );
}

/**
 * Reads a phone number as wa.me needs it.
 *
 * @param string $phone The number as typed.
 * @return string Digits in international form, or an empty string when the
 *                text is not a phone number wa.me can open.
 */
function khazaf_tools_whatsapp_number( $phone ) {
	$arabic  = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
	$persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	$latin   = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );

	$digits = str_replace( $persian, $latin, str_replace( $arabic, $latin, (string) $phone ) );
	$digits = preg_replace( '/\D+/', '', $digits );
	$digits = preg_replace( '/^00/', '', $digits );
	$code   = khazaf_tools_calling_code();

	if ( '' !== $code && '' !== $digits ) {
		$keeps_zero = in_array( $code, KHAZAF_TOOLS_WHATSAPP_ZERO_KEPT, true );

		if ( '0' === $digits[0] ) {
			// Local form: the store's own country is meant.
			$digits = $code . ( $keeps_zero ? $digits : ltrim( $digits, '0' ) );
		} elseif ( ! $keeps_zero && 0 === strpos( $digits, $code . '0' ) ) {
			// The zero of the local form, left in after the country code.
			$digits = $code . ltrim( substr( $digits, strlen( $code ) ), '0' );
		}
	}

	// E.164: at most 15 digits, country code included. Eight is the shortest
	// subscriber number with a country code that wa.me accepts.
	if ( strlen( $digits ) < 8 || strlen( $digits ) > 15 || '0' === $digits[0] ) {
		return '';
	}

	return $digits;
}
