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

use Yoast\PHPUnitPolyfills\TestCases\TestCase;

/**
 * Parser
 *
 * @author  Remco Tolsma
 * @version 1.2.5
 * @since   1.1.0
 */
class ParserTest extends TestCase {
	/**
	 * Parser.
	 *
	 * @var Parser
	 */
	private $parser;

	/**
	 * Setup.
	 */
	public function set_up() {
		parent::set_up();

		$this->parser = new Parser();
	}

	/**
	 * Test string to amount.
	 *
	 * @link https://github.com/pronamic/wp-pronamic-ideal/blob/3.7.3/classes/Pronamic/WP/Pay/Settings.php#L71-L91
	 * @link https://github.com/WordPress/WordPress/blob/4.9.6/wp-includes/class-wp-locale.php
	 * @link https://github.com/WordPress/WordPress/blob/4.9.6/wp-includes/functions.php#L206-L237
	 *
	 * @dataProvider string_to_amount_provider
	 *
	 * @param string $thousands_sep Thousands seperator.
	 * @param string $decimal_sep   Decimal seperator.
	 * @param string $string        String value to convert.
	 * @param float  $expected      Expected float value.
	 */
	public function test_string_to_amount( $thousands_sep, $decimal_sep, $string, $expected ) {
		global $wp_locale;

		$wp_locale->number_format['thousands_sep'] = $thousands_sep;
		$wp_locale->number_format['decimal_point'] = $decimal_sep;

		try {
			$money = $this->parser->parse( $string );

			$value = $money->get_value();
		} catch ( \Exception $e ) {
			$value = null;
		}

		$this->assertEquals( $expected, $value );
	}

	/**
	 * String to amount provider.
	 *
	 * @return array
	 */
	public function string_to_amount_provider() {
		return [
			// Thousands separator is '' and decimal separator is '.'.
			[ '', '.', '1', 1 ],
			[ '', '.', '2,5', 2.5 ],
			[ '', '.', '2,50', 2.5 ],
			[ '', '.', '1250,00', 1250 ],
			[ '', '.', '1250,75', 1250.75 ],
			[ '', '.', '1250.75', 1250.75 ],
			[ '', '.', '1.250,00', 1250 ],
			[ '', '.', '2.500,75', 2500.75 ],
			[ '', '.', '2500,75-', -2500.75 ],
			[ '', '.', '-2500,75', -2500.75 ],
			[ '', '.', '2500-', -2500 ],
			[ '', '.', '-2500', -2500 ],
			[ '', '.', '1-', -1 ],
			// Thousands separator is '.' and decimal separator is ','.
			[ '.', ',', '1', 1 ],
			[ '.', ',', '2,5', 2.5 ],
			[ '.', ',', '2,50', 2.5 ],
			[ '.', ',', '1250,00', 1250 ],
			[ '.', ',', '2500,75', 2500.75 ],
			[ '.', ',', '1.250,00', 1250 ],
			[ '.', ',', '2.500,75', 2500.75 ],
			[ '.', ',', '2.500,750', 2500.75 ],
			[ '.', ',', '1.234.567.890', 1234567890 ],
			[ '.', ',', '2.500,75-', -2500.75 ],
			[ '.', ',', '-2.500,75', -2500.75 ],
			[ '.', ',', '2.500-', -2500 ],
			[ '.', ',', '-2.500', -2500 ],
			[ '.', ',', '1-', -1 ],
			// Thousands separator is ',' and decimal separator is '.'.
			[ ',', '.', '1', 1 ],
			[ ',', '.', '2.5', 2.5 ],
			[ ',', '.', '2.50', 2.5 ],
			[ ',', '.', '1250.00', 1250 ],
			[ ',', '.', '1250.75', 1250.75 ],
			[ ',', '.', '1,250.00', 1250 ],
			[ ',', '.', '2,500.75', 2500.75 ],
			[ ',', '.', '2,500.', 2500 ],
			[ ',', '.', '2,500.75-', -2500.75 ],
			[ ',', '.', '-2,500.75', -2500.75 ],
			[ ',', '.', '2,500-', -2500 ],
			[ ',', '.', '-2,500', -2500 ],
			[ ',', '.', '1-', -1 ],
			// Thousands separator is ' ' and decimal separator is '.'.
			[ ' ', '.', '2 500.75', 2500.75 ],
			// Thousands separator is 't' and decimal separator is '.'.
			[ 't', '.', '2t500.75', 2500.75 ],
			[ 't', '.', '2t500.7', 2500.7 ],
			// Thousands separator is 't' and decimal separator is '-'.
			[ 't', '-', '2t500-75', 2500.75 ],
			[ 't', '-', '2t500-7', 2500.7 ],
			// Thousands separator is 't' and decimal separator is ' '.
			[ 't', ' ', '2t500 75', 2500.75 ],
			[ 't', ' ', '2t500 7', 2500.7 ],
			// Thousands separator is ' ' and decimal separator is 'd'.
			[ ' ', 'd', '2 500d75', 2500.75 ],
			[ ' ', 'd', '2 500d7', 2500.7 ],
			[ ' ', 'd', '-2 500d75', -2500.75 ],
			[ ' ', 'd', '-2 500d7', -2500.7 ],
			// Other.
			[ '.', ',', 'EUR 1.250', 1250 ],
			[ '.', ',', 'EUR 1.250,75', 1250.75 ],
			[ '.', ',', 'EUR -1.250', -1250 ],
			[ '.', ',', 'EUR -1.250,75', -1250.75 ],
			[ '.', ',', '1.250,-', 1250 ],
			[ '.', ',', '-1.250,-', -1250 ],
			[ '', '', '123456789', 123456789 ],
			[ false, false, '123 456 789', 123456789 ],
		];
	}

	/**
	 * Test that text around the amount does not change the amount, regardless of the separators of the locale.
	 *
	 * @dataProvider separators_independent_provider
	 *
	 * @param string $string   String value to convert.
	 * @param float  $expected Expected float value.
	 */
	public function test_separators_independent_amount( $string, $expected ) {
		global $wp_locale;

		foreach ( [ [ '.', ',' ], [ ',', '.' ] ] as list( $thousands_sep, $decimal_sep ) ) {
			$wp_locale->number_format['thousands_sep'] = $thousands_sep;
			$wp_locale->number_format['decimal_point'] = $decimal_sep;

			$this->assertEquals( $expected, $this->parser->parse( $string )->get_value(), 'Decimal separator: ' . $decimal_sep );
		}
	}

	/**
	 * Separators independent provider.
	 *
	 * @return array
	 */
	public function separators_independent_provider() {
		return [
			[ '25.00 euro', 25 ],
			[ '25,00 euro', 25 ],
			[ '25.00 €', 25 ],
			[ '25,00 €', 25 ],
			[ '€ 25.00', 25 ],
			[ '€ 25,00', 25 ],
			[ '€ 25,00.', 25 ],
			[ '1.250,00 EUR', 1250 ],
			[ '1,250.00 EUR', 1250 ],
			[ "1\u{00A0}250,00 €", 1250 ],
			[ "1'250.00 CHF", 1250 ],
			[ '1.234.567', 1234567 ],
			[ 'Ticket € 25,00', 25 ],
			[ 'Fr.50', 50 ],
			[ '.50', 0.5 ],
			[ '€ 5,-', 5 ],
			[ '€ 5,–', 5 ],
			[ '5,- euro', 5 ],
			[ '-5,-', -5 ],
			[ '€ -25,00', -25 ],
			[ '-€ 25,00', -25 ],
			[ '2.500,75-', -2500.75 ],
		];
	}

	/**
	 * Test that ambiguous strings are rejected, regardless of the separators of the locale.
	 *
	 * @dataProvider ambiguous_provider
	 *
	 * @param string $string String value to convert.
	 */
	public function test_ambiguous_string( $string ) {
		global $wp_locale;

		foreach ( [ [ '.', ',' ], [ ',', '.' ] ] as list( $thousands_sep, $decimal_sep ) ) {
			$wp_locale->number_format['thousands_sep'] = $thousands_sep;
			$wp_locale->number_format['decimal_point'] = $decimal_sep;

			$money = null;

			try {
				$money = $this->parser->parse( $string );
			} catch ( \Exception $e ) {
				$this->assertStringStartsWith( 'Could not parse value to money object', $e->getMessage() );
			}

			$this->assertNull( $money, 'Decimal separator: ' . $decimal_sep );
		}
	}

	/**
	 * Ambiguous provider.
	 *
	 * @return array
	 */
	public function ambiguous_provider() {
		return [
			[ '' ],
			[ '€' ],
			[ '12abc34' ],
			[ '1e3' ],
			[ '10 20' ],
			[ '10-20' ],
			[ '25,00 10' ],
			[ '2 x € 25,00' ],
			[ '25.00,-' ],
			[ '-25-' ],
			[ 'Pre-order € 25,00' ],
		];
	}

	/**
	 * Test that the parser defaults to EUR when no currency is given.
	 */
	public function test_parse_default_currency() {
		$money = $this->parser->parse( '10,00' );

		$this->assertEquals( 'EUR', $money->get_currency()->get_alphabetic_code() );
	}

	/**
	 * Test that the parser uses the given currency.
	 */
	public function test_parse_with_currency() {
		$money = $this->parser->parse( '10,00', 'USD' );

		$this->assertEquals( 'USD', $money->get_currency()->get_alphabetic_code() );
	}
}
