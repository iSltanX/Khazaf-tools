<?php
/**
 * WhatsApp number: one reading of what the store owner typed, shared by the
 * storefront and the editor.
 *
 * The wa.me link needs the number in international form: the country code, then the
 * number without its leading zero, digits only. Store owners type it the way
 * they say it: with Arabic or Persian digits, with spaces and dashes, in the
 * local form (05…), without the zero (5…), or with the zero left in after the
 * country code. Each of those becomes the international form; what cannot be
 * read as a phone number gives no button. Italy, San Marino and the Vatican
 * are the exception: their numbers keep the leading zero after the country
 * code (+39 06…), so it is never dropped there.
 *
 * A number with no + or 00 in front is read in this order: one that starts
 * with 0 is local; one that starts with the store's calling code already has
 * it; one of seven to ten digits is a number of the store's country written
 * without its zero (national numbers in the Arab countries have seven to ten
 * digits), so the code is put in front; a longer one is taken as another
 * country's number with its code and left as typed, and a shorter one is not
 * a phone number. The editor shows the
 * number the button will open, and says when the code was put in front.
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
 * The shortest and longest national numbers, in digits, read as numbers of
 * the store's country when they are typed without their leading zero and
 * without a country code.
 */
const KHAZAF_TOOLS_WHATSAPP_NATIONAL_LENGTH = array( 7, 10 );

/**
 * Reads a phone number as wa.me needs it, and says how it was read.
 *
 * @param string $phone The number as typed.
 * @return array { number: digits in international form, or an empty string
 *               when the text is not a phone number wa.me can open;
 *               code_added: whether the store's calling code was put in front
 *               of a number typed without its zero }.
 */
function khazaf_tools_whatsapp_reading( $phone ) {
	$arabic  = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
	$persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	$latin   = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );

	$typed  = preg_replace( '/[^0-9+]+/', '', str_replace( $persian, $latin, str_replace( $arabic, $latin, (string) $phone ) ) );
	$marked = 1 === preg_match( '/^(\+|00)/', $typed );
	$digits = preg_replace( '/^00/', '', preg_replace( '/\D+/', '', $typed ) );
	$code   = khazaf_tools_calling_code();
	$added  = false;

	if ( '' !== $code && '' !== $digits ) {
		$keeps_zero = in_array( $code, KHAZAF_TOOLS_WHATSAPP_ZERO_KEPT, true );

		if ( '0' === $digits[0] ) {
			// Local form: the store's own country is meant.
			$digits = $code . ( $keeps_zero ? $digits : ltrim( $digits, '0' ) );
		} elseif ( $marked || 0 === strpos( $digits, $code ) ) {
			if ( ! $keeps_zero && 0 === strpos( $digits, $code . '0' ) ) {
				// The zero of the local form, left in after the country code.
				$digits = $code . ltrim( substr( $digits, strlen( $code ) ), '0' );
			}
		} elseif ( strlen( $digits ) >= KHAZAF_TOOLS_WHATSAPP_NATIONAL_LENGTH[0] && strlen( $digits ) <= KHAZAF_TOOLS_WHATSAPP_NATIONAL_LENGTH[1] ) {
			// A number of the store's country, typed without its zero.
			$digits = $code . $digits;
			$added  = true;
		}
	}

	// E.164: at most 15 digits, country code included. Eight is the shortest
	// subscriber number with a country code that wa.me accepts.
	if ( strlen( $digits ) < 8 || strlen( $digits ) > 15 || '0' === $digits[0] ) {
		return array(
			'number'     => '',
			'code_added' => false,
		);
	}

	return array(
		'number'     => $digits,
		'code_added' => $added,
	);
}

/**
 * Reads a phone number as wa.me needs it.
 *
 * @param string $phone The number as typed.
 * @return string Digits in international form, or an empty string when the
 *                text is not a phone number wa.me can open.
 */
function khazaf_tools_whatsapp_number( $phone ) {
	$reading = khazaf_tools_whatsapp_reading( $phone );

	return $reading['number'];
}

/**
 * The prefilled message as the wa.me link carries it: line breaks kept as
 * typed (one kind, \n), cut to the longest length the button carries.
 *
 * @param string $message The message as written in the block.
 * @return string Empty when there is no message.
 */
function khazaf_tools_whatsapp_message( $message ) {
	$message = str_replace( array( "\r\n", "\r" ), "\n", (string) $message );
	$message = trim( sanitize_textarea_field( $message ) );

	return function_exists( 'mb_substr' ) ? mb_substr( $message, 0, KHAZAF_TOOLS_WHATSAPP_MESSAGE_LENGTH ) : substr( $message, 0, KHAZAF_TOOLS_WHATSAPP_MESSAGE_LENGTH );
}

/**
 * The link the button opens: wa.me, the number, and the message.
 *
 * @param string $digits  Number from khazaf_tools_whatsapp_number().
 * @param string $message Message from khazaf_tools_whatsapp_message().
 * @return string Unescaped URL. Every part is digits or rawurlencode() output.
 */
function khazaf_tools_whatsapp_url( $digits, $message ) {
	$url = 'https://wa.me/' . preg_replace( '/\D+/', '', (string) $digits );

	if ( '' !== $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}

	return $url;
}
