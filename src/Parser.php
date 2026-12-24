<?php
/**
 * Parser
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-3.0-or-later
 * @package   Pronamic\WordPress\Money
 */

namespace Pronamic\WordPress\Money;

use Exception;

/**
 * Parser
 *
 * @author  Remco Tolsma
 * @version 2.5.0
 * @since   1.1.0
 */
class Parser {
	/**
	 * Parse.
	 *
	 * Text around the amount, such as a currency symbol or code, is ignored. Strings
	 * in which the amount is ambiguous, such as `12abc34` or `10 20`, are rejected.
	 *
	 * @link https://github.com/wp-pay/core/blob/2.0.2/src/Core/Util.php#L128-L176
	 *
	 * @param string          $string   String to parse as money.
	 * @param Currency|string $currency Currency for the parsed amount.
	 *
	 * @return Money
	 *
	 * @throws Exception Throws exception when parsing string fails.
	 */
	public function parse( $string, $currency = 'EUR' ) {
		global $wp_locale;

		$locale_decimal_sep = (string) $wp_locale->number_format['decimal_point'];

		$decimal_seps = $this->get_separators_pattern( [ $locale_decimal_sep, '.', ',' ] );

		$separators = $this->get_separators_pattern(
			[
				$locale_decimal_sep,
				(string) $wp_locale->number_format['thousands_sep'],
				'.',
				',',
				"'",
				'’',
			],
			'\s'
		);

		/*
		 * Find the one number in the string, digits elsewhere in the string are not allowed.
		 *
		 * - A minus sign is only allowed at the start or end of the string, or directly before the number.
		 * - A separator before the first digit is part of the number (e.g. `.50`), unless it ends an abbreviation (e.g. `Fr.50`).
		 * - Consider `-` after decimal separator as alternative notation for 'no minor units' (e.g. `€ 5,-`).
		 *
		 * @link https://taaladvies.net/taal/advies/vraag/275/euro_komma_en_streepje_in_de_notatie_van_hele_bedragen/
		 */
		$pattern = '/^\s*(?<minus_start>-?)[^\d-]*?(?<minus_number>-?)'
			. '(?<number>(?:(?<!\p{L})[.,])?[0-9](?:' . $separators . '?[0-9])*)'
			. '(?:(?<no_minor_units>[.,][-–—])|(?<minus_end>\s*-\s*$))?[^\d-]*$/Du';

		if ( 1 !== \preg_match( $pattern, $string, $matches ) ) {
			throw new Exception( 'Could not parse value to money object.' );
		}

		$minus = $matches['minus_start'] . $matches['minus_number'] . \trim( $matches['minus_end'] ?? '' );

		if ( \strlen( $minus ) > 1 ) {
			throw new Exception( 'Could not parse value to money object, multiple minus signs found.' );
		}

		$full = $matches['number'];
		$half = '';

		if ( '' === ( $matches['no_minor_units'] ?? '' ) ) {
			// One or two digits after the last separator are always minor units, regardless of the locale.
			$is_split = \preg_match( '/^(.*)' . $decimal_seps . '([0-9]{1,2})$/Dsu', $full, $parts );

			// Otherwise only the decimal separator of the locale, if used once, separates the minor units.
			if ( 1 !== $is_split && '' !== $locale_decimal_sep && 1 === \substr_count( $full, $locale_decimal_sep ) ) {
				$is_split = \preg_match( '/^(.*)' . \preg_quote( $locale_decimal_sep, '/' ) . '([0-9]+)$/Dsu', $full, $parts );
			}

			if ( 1 === $is_split ) {
				$full = $parts[1];
				$half = $parts[2];
			}
		}

		// Digits must be ungrouped or grouped with one thousands separator, the last group always has three digits.
		if ( 1 !== \preg_match( '/^(?:[0-9]*|[0-9]{1,3}(' . $separators . ')(?:[0-9]{2,3}\1)*[0-9]{3})$/Du', $full ) ) {
			throw new Exception( 'Could not parse value to money object, the amount is ambiguous.' );
		}

		$value = \filter_var( $minus . \preg_replace( '/[^0-9]/', '', $full ) . '.' . $half, FILTER_VALIDATE_FLOAT );

		if ( false === $value ) {
			throw new Exception( 'Could not parse value to money object.' );
		}

		return new Money( $value, $currency );
	}

	/**
	 * Get regular expression pattern that matches one of the separators.
	 *
	 * @param string[] $separators Separators.
	 * @param string   $extra      Extra pattern to match.
	 * @return string
	 */
	private function get_separators_pattern( $separators, $extra = '' ) {
		$patterns = \array_map(
			function ( $separator ) {
				return \preg_quote( $separator, '/' );
			},
			\array_filter( $separators )
		);

		if ( '' !== $extra ) {
			$patterns[] = $extra;
		}

		return '(?:' . \implode( '|', \array_unique( $patterns ) ) . ')';
	}
}
