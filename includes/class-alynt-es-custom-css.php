<?php
/**
 * Validates administrator-supplied search styles.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enforces the same Custom CSS policy on save and on the frontend.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */
class Alynt_ES_Custom_CSS {
	private const MAX_LENGTH = 10000;

	// Match comments and strings as whole tokens so their text isn't mistaken for CSS identifiers.
	private const TOKENS = <<<'REGEX'
~ /\*.*?(?:\*/|\z)
| "(?:[^"\\\r\n\f]|\\(?:\r\n|.))*"
| '(?:[^'\\\r\n\f]|\\(?:\r\n|.))*'
| (?<identifier>@?(?:[-_a-zA-Z0-9\x80-\xff]|\\(?:[a-fA-F0-9]{1,6}(?:\r\n|[\t\n\f\r ])?|[^\r\n\f]))+)
~sx
REGEX;

	/**
	 * Returns validated CSS and a reason when the stylesheet is rejected.
	 *
	 * @param mixed $value Submitted or saved CSS.
	 * @return array{css: string, reason: string}
	 */
	public static function validate( $value ): array {
		if ( ! is_string( $value ) || false !== strpos( $value, "\0" ) ) {
			return array(
				'css'    => '',
				'reason' => 'invalid',
			);
		}

		if ( strlen( $value ) > self::MAX_LENGTH * 4 ) {
			return array(
				'css'    => '',
				'reason' => 'too_long',
			);
		}

		$css = wp_strip_all_tags( $value );
		if ( mb_strlen( $css ) > self::MAX_LENGTH ) {
			return array(
				'css'    => '',
				'reason' => 'too_long',
			);
		}

		if ( ! self::has_safe_references( $css ) ) {
			return array(
				'css'    => '',
				'reason' => 'unsafe',
			);
		}

		return array(
			'css'    => $css,
			'reason' => '',
		);
	}

	/**
	 * Checks at-rules, URL references, and functions that can accept resource strings.
	 *
	 * @param string $css Stylesheet with HTML removed.
	 * @return bool Whether the stylesheet passes the resource policy.
	 */
	private static function has_safe_references( string $css ): bool {
		if ( false === preg_match_all( self::TOKENS, $css, $tokens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			return false;
		}

		foreach ( $tokens as $token ) {
			if ( ! isset( $token['identifier'] ) ) {
				continue;
			}

			list( $identifier, $offset ) = $token['identifier'];
			$name                        = self::normalize_identifier( $identifier );

			if ( '@import' === $name ) {
				return false;
			}

			if ( in_array( $name, array( 'behavior', 'binding', '-moz-binding', 'javascript' ), true ) ) {
				$tail = substr( $css, $offset + strlen( $identifier ) );
				if ( preg_match( '~\A(?:\s|/\*.*?\*/)*:~s', $tail ) ) {
					return false;
				}
			}

			if ( in_array( $name, array( 'url', 'src', 'image', 'image-set', '-webkit-image-set', 'expression' ), true ) ) {
				$tail = substr( $css, $offset + strlen( $identifier ) );
				if ( preg_match( '~\A(?:\s|/\*.*?\*/)*\(\s*~s', $tail, $opening )
					&& ( 'url' !== $name || ! self::is_local_url( substr( $tail, strlen( $opening[0] ) ) ) ) ) {
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Decodes the ASCII characters used by the policy's CSS keywords.
	 *
	 * @param string $identifier CSS identifier token.
	 * @return string Lowercase identifier for policy comparisons.
	 */
	private static function normalize_identifier( string $identifier ): string {
		$decoded = preg_replace_callback(
			'~\\\\(?:([a-fA-F0-9]{1,6})(?:\r\n|[\t\n\f\r ])?|([^\r\n\f]))~',
			static function ( array $parts ): string {
				if ( '' === $parts[1] ) {
					return $parts[2];
				}

				$codepoint = hexdec( $parts[1] );
				return 0 < $codepoint && 128 > $codepoint ? chr( (int) $codepoint ) : "\x80";
			},
			$identifier
		);

		return strtolower( $decoded ?? $identifier );
	}

	/**
	 * Recognizes plain relative references, including quoted paths and fragments.
	 *
	 * @param string $value CSS starting at the first character inside url().
	 * @return bool Whether the reference is a local path or fragment.
	 */
	private static function is_local_url( string $value ): bool {
		if ( ! preg_match( '~\A(?:(["\'])([^"\'\s()]+)\1|([^"\'\s()]+))\s*\)~', $value, $match ) ) {
			return false;
		}

		$reference = $match[3] ?? $match[2];

		return 1 === preg_match( '~\A(?!//)[a-zA-Z0-9._/%?&=\#+\~-]+\z~', $reference );
	}
}
