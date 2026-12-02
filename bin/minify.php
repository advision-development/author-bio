<?php
/**
 * Writes the minified front-end assets the plugin ships:
 *
 *   assets/css/author-bio.css  ->  assets/css/author-bio.min.css
 *   assets/js/author-bio.js    ->  assets/js/author-bio.min.js
 *
 *   php bin/minify.php           regenerate both
 *   php bin/minify.php --check   exit 1 if either committed .min is stale
 *
 * The sources are the files to edit; the .min files are output and are
 * committed so the plugin still installs with no build step. Run this after
 * any change to a source, and `--check` before tagging a release.
 *
 * Deliberately conservative: this removes comments and whitespace and nothing
 * else. No renaming, no rule merging, no shorthand rewriting — the output is
 * the source with the prose taken out, which is what makes it safe to trust
 * without a test suite.
 *
 * Limits of the JS pass, which the current script respects: no regex literals
 * and no template literals. Both would need a real tokenizer to tell apart
 * from division and comments; if the script ever needs one, extend
 * js_tokens() before relying on the output.
 *
 * Plain PHP, no dependencies, kept to the plugin's PHP 7.4 floor. Excluded
 * from the release zip by .gitattributes.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

const ABIO_MINIFY_BANNER = "/* Generated from %s by bin/minify.php. Edit the source, then re-run it. */\n";

$root  = dirname( __DIR__ );
$check = in_array( '--check', $argv, true );

$jobs = array(
	'assets/css/author-bio.css' => 'abio_minify_css',
	'assets/js/author-bio.js'   => 'abio_minify_js',
);

$stale = 0;

foreach ( $jobs as $source => $minify ) {
	$target = preg_replace( '/\.(css|js)$/', '.min.$1', $source );
	$input  = file_get_contents( $root . '/' . $source );

	if ( false === $input ) {
		fwrite( STDERR, "Cannot read {$source}\n" );
		exit( 1 );
	}

	$output = sprintf( ABIO_MINIFY_BANNER, basename( $source ) ) . $minify( $input ) . "\n";

	if ( $check ) {
		$current = is_file( $root . '/' . $target ) ? file_get_contents( $root . '/' . $target ) : '';

		if ( $current !== $output ) {
			fwrite( STDERR, "STALE  {$target} — run php bin/minify.php\n" );
			$stale++;
		} else {
			echo "ok     {$target}\n";
		}
		continue;
	}

	file_put_contents( $root . '/' . $target, $output );
	printf( "%-30s %7d -> %6d bytes\n", $target, strlen( $input ), strlen( $output ) );
}

exit( $stale ? 1 : 0 );

/**
 * Splits CSS or JS into string literals, comments and everything else, so the
 * whitespace rules never reach inside a string.
 *
 * @return array<int, array{0: string, 1: string}> [type, text] pairs.
 */
function abio_minify_tokens( $src, $line_comments ) {
	$tokens = array();
	$len    = strlen( $src );
	$code   = '';

	for ( $i = 0; $i < $len; $i++ ) {
		$c    = $src[ $i ];
		$next = $i + 1 < $len ? $src[ $i + 1 ] : '';

		if ( '"' === $c || "'" === $c ) {
			$end = $i + 1;
			while ( $end < $len && $src[ $end ] !== $c ) {
				$end += '\\' === $src[ $end ] ? 2 : 1;
			}
			$tokens[] = array( 'code', $code );
			$tokens[] = array( 'string', substr( $src, $i, $end - $i + 1 ) );
			$code     = '';
			$i        = $end;
			continue;
		}

		if ( '/' === $c && '*' === $next ) {
			$end = strpos( $src, '*/', $i + 2 );
			$end = false === $end ? $len : $end + 2;
			// A comment separates what is either side of it, so it leaves a
			// space behind; the whitespace pass decides whether that survives.
			$code .= ' ';
			$i     = $end - 1;
			continue;
		}

		if ( $line_comments && '/' === $c && '/' === $next ) {
			$end   = strpos( $src, "\n", $i );
			$end   = false === $end ? $len : $end;
			$code .= "\n";
			$i     = $end;
			continue;
		}

		$code .= $c;
	}

	$tokens[] = array( 'code', $code );

	return $tokens;
}

function abio_minify_css( $src ) {
	$out = '';

	foreach ( abio_minify_tokens( $src, false ) as $token ) {
		list( $type, $text ) = $token;

		if ( 'string' === $type ) {
			$out .= $text;
			continue;
		}

		$text = preg_replace( '/\s+/', ' ', $text );
		// Safe on both sides: block and declaration punctuation, the child
		// combinator, and range comparisons in container queries.
		$text = preg_replace( '/ ?([{};,>]) ?/', '$1', $text );
		// After only. A space *before* a colon is a descendant combinator
		// (`.abio :where(a)`), and a space before `(` is required after
		// `and`/`not` in at-rule conditions. `+` and `-` are never touched:
		// calc() requires the spaces around them.
		$text = preg_replace( '/: /', ':', $text );
		$text = preg_replace( '/\( /', '(', $text );
		$text = preg_replace( '/ \)/', ')', $text );
		$text = str_replace( ';}', '}', $text );
		$out .= $text;
	}

	return trim( $out );
}

function abio_minify_js( $src ) {
	$out = '';

	foreach ( abio_minify_tokens( $src, true ) as $token ) {
		list( $type, $text ) = $token;

		if ( 'string' === $type ) {
			$out .= $text;
			continue;
		}

		// Line breaks are kept: automatic semicolon insertion depends on them,
		// and gzip makes them nearly free.
		$text = preg_replace( '/[ \t]*\n\s*/', "\n", $text );
		$text = preg_replace( '/[ \t]+/', ' ', $text );
		// Never around + or -: `a + +b` must not become `a++b`.
		$text = preg_replace( '/ ?([(){}\[\],;:=<>!&|?]) ?/', '$1', $text );
		$out .= $text;
	}

	return trim( $out );
}
