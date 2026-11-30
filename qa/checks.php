<?php
/**
 * Custom security + compatibility checks for every plugin in this repo.
 * Complements PHPCS (phpcs.xml) with checks it cannot express.
 *
 *   php qa/checks.php            -> checks all plugins
 *   php qa/checks.php <slug>     -> checks one plugin
 *   php qa/checks.php --offline  -> skip the wordpress.org version lookup
 *
 * Exit code 1 if any ERROR is found, 0 otherwise (WARNs do not fail).
 */

const ROOT          = __DIR__ . '/..';
const FALLBACK_WP   = '7.1';   // Used when offline. Bump when a new WP major ships.
const MIN_PHP       = '7.4';

$args     = array_slice( $argv, 1 );
$offline  = in_array( '--offline', $args, true );
$only     = array_values( array_filter( $args, fn( $a ) => '--' !== substr( $a, 0, 2 ) ) );
$results  = [ 'ERROR' => 0, 'WARN' => 0 ];

function report( string $level, string $file, int $line, string $msg ): void {
	global $results;
	static $seen = [];
	$key = "$file|$line|$msg";
	if ( isset( $seen[ $key ] ) ) {
		return;
	}
	$seen[ $key ] = true;

	// Verified false positive: "// qa-ignore: <reason>" on the flagged line or the line above.
	// Plugin-level findings (line 0) can be suppressed with "qa-ignore[<file-level>]: <reason>" anywhere in the file
	// where <file-level> is a word from the message, e.g. "qa-ignore[idempotent]: ...".
	if ( is_file( $file ) ) {
		$lines = file( $file );
		if ( $line > 0 ) {
			foreach ( [ $line - 1, $line - 2 ] as $i ) {
				if ( isset( $lines[ $i ] ) && preg_match( '/qa-ignore:\s*\S/', $lines[ $i ] ) ) {
					$results['IGNORED'] = ( $results['IGNORED'] ?? 0 ) + 1;
					return;
				}
			}
		} elseif ( preg_match_all( '/qa-ignore\[(\w+)\]:\s*\S/', implode( '', $lines ), $mm ) ) {
			foreach ( $mm[1] as $word ) {
				if ( false !== stripos( $msg, $word ) ) {
					$results['IGNORED'] = ( $results['IGNORED'] ?? 0 ) + 1;
					return;
				}
			}
		}
	}
	$results[ $level ]++;
	$rel = str_replace( '\\', '/', substr( realpath( $file ) ?: $file, strlen( realpath( ROOT ) ) + 1 ) );
	printf( "  %-5s %s%s  %s\n", $level, $rel, $line ? ":$line" : '', $msg );
}

function latest_wp(): string {
	global $offline;
	if ( ! $offline ) {
		$ctx  = stream_context_create( [ 'http' => [ 'timeout' => 8 ] ] );
		$json = @file_get_contents( 'https://api.wordpress.org/core/version-check/1.7/', false, $ctx );
		$data = $json ? json_decode( $json, true ) : null;
		if ( ! empty( $data['offers'][0]['version'] ) ) {
			return $data['offers'][0]['version'];
		}
	}
	return FALLBACK_WP;
}

function major( string $v ): string {
	$p = explode( '.', $v );
	return $p[0] . '.' . ( $p[1] ?? '0' );
}

function php_files( string $dir ): array {
	$out = [];
	$it  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $f ) {
		$p = str_replace( '\\', '/', $f->getPathname() );
		if ( preg_match( '#/(vendor|node_modules)/#', $p ) ) {
			continue;
		}
		$out[] = $p;
	}
	sort( $out );
	return $out;
}

function line_of( string $src, int $offset ): int {
	return substr_count( substr( $src, 0, $offset ), "\n" ) + 1;
}

/** Collect callbacks a plugin hands to WordPress, keyed by kind. */
function wp_callbacks( string $src ): array {
	$cb = [];
	$patterns = [
		'shortcode' => "/add_shortcode\s*\(\s*['\"][^'\"]+['\"]\s*,\s*['\"](\w+)['\"]/",
		'setting'   => "/register_setting\s*\(\s*[^,;]+,\s*[^,;]+,\s*['\"](\w+)['\"]\s*\)/s",
		'sanitize'  => "/['\"]sanitize_callback['\"]\s*=>\s*['\"](\w+)['\"]/",
		'render'    => "/['\"]render_callback['\"]\s*=>\s*['\"](\w+)['\"]/",
	];
	foreach ( $patterns as $kind => $re ) {
		if ( preg_match_all( $re, $src, $m ) ) {
			foreach ( $m[1] as $name ) {
				$cb[ $name ] = $kind;
			}
		}
	}
	return $cb;
}

function check_plugin( string $dir, string $latest ): void {
	$slug = basename( $dir );
	$main = "$dir/$slug.php";
	echo "\n== $slug\n";
	$all_src = '';
	$files   = php_files( $dir );
	foreach ( $files as $f ) {
		if ( '.php' === substr( $f, -4 ) ) {
			$all_src .= file_get_contents( $f ) . "\n";
		}
	}

	// ---- 1. Plugin header --------------------------------------------------
	$head = file_get_contents( $main, false, null, 0, 8192 );
	$hdr  = [];
	foreach ( [ 'Plugin Name', 'Version', 'Requires at least', 'Tested up to', 'Requires PHP', 'Text Domain', 'License', 'Requires Plugins', 'WC requires at least', 'WC tested up to', 'Author', 'Update URI' ] as $k ) {
		if ( preg_match( '/^[\s\*#@]*' . preg_quote( $k, '/' ) . ':\s*(.+)$/mi', $head, $m ) ) {
			$hdr[ $k ] = trim( $m[1] );
		}
	}
	$readme = file_exists( "$dir/readme.txt" ) ? file_get_contents( "$dir/readme.txt" ) : '';
	if ( ! isset( $hdr['Tested up to'] ) && preg_match( '/^Tested up to:\s*(.+)$/mi', $readme, $m ) ) {
		$hdr['Tested up to'] = trim( $m[1] );
	}
	foreach ( [ 'Requires at least', 'Requires PHP', 'Tested up to', 'Text Domain', 'License' ] as $k ) {
		if ( empty( $hdr[ $k ] ) ) {
			report( 'WARN', $main, 0, "Plugin header missing '$k'." );
		}
	}
	if ( ! empty( $hdr['Tested up to'] ) && version_compare( major( $hdr['Tested up to'] ), major( $latest ), '<' ) ) {
		report( 'WARN', $main, 0, "Tested up to {$hdr['Tested up to']} is behind current WordPress $latest — retest and bump." );
	}
	if ( ! empty( $hdr['Requires PHP'] ) && version_compare( $hdr['Requires PHP'], MIN_PHP, '<' ) ) {
		report( 'WARN', $main, 0, "Requires PHP {$hdr['Requires PHP']} is below the WordPress minimum (" . MIN_PHP . ').' );
	}
	// Not on WordPress.org: without Update URI, a same-slug WordPress.org plugin would be offered as an
	// "update" and replace our code. The updater (shared/) also needs it to answer the update check.
	if ( empty( $hdr['Update URI'] ) || ! preg_match( '#^https://github\.com/#', $hdr['Update URI'] ) ) {
		report( 'ERROR', $main, 0, "Missing 'Update URI: https://github.com/...' header — see shared/class-chetaru-plugin-updater.php." );
	} elseif ( false === strpos( $all_src, 'Chetaru_Plugin_Updater::register(' ) ) {
		report( 'ERROR', $main, 0, 'Has Update URI but never calls Chetaru_Plugin_Updater::register( __FILE__ ) — no dashboard updates.' );
	}
	if ( isset( $hdr['Author'] ) && preg_match( '/your name/i', $hdr['Author'] ) ) {
		report( 'WARN', $main, 0, "Placeholder Author header: '{$hdr['Author']}'." );
	}

	// ---- 2. WooCommerce dependency hygiene ----------------------------------
	$uses_wc = (bool) preg_match( '/\b(is_woocommerce|is_shop|wc_get_product|WC\(\)|woocommerce_)/', $all_src );
	if ( $uses_wc ) {
		if ( empty( $hdr['Requires Plugins'] ) || false === stripos( $hdr['Requires Plugins'], 'woocommerce' ) ) {
			report( 'ERROR', $main, 0, "Uses WooCommerce but lacks 'Requires Plugins: woocommerce' (site fatals if WC is deactivated unless every call is guarded)." );
		}
		if ( ! preg_match( "/declare_compatibility\s*\(\s*['\"]custom_order_tables['\"]/", $all_src ) ) {
			report( 'WARN', $main, 0, 'No HPOS declaration (FeaturesUtil::declare_compatibility custom_order_tables) — WooCommerce flags the plugin as incompatible.' );
		}
		if ( ! preg_match( "/declare_compatibility\s*\(\s*['\"]cart_checkout_blocks['\"]/", $all_src ) ) {
			report( 'WARN', $main, 0, 'No cart_checkout_blocks compatibility declaration.' );
		}
		foreach ( [ 'WC requires at least', 'WC tested up to' ] as $k ) {
			if ( empty( $hdr[ $k ] ) ) {
				report( 'WARN', $main, 0, "Plugin header missing '$k'." );
			}
		}
	}

	// ---- 3. block.json -------------------------------------------------------
	foreach ( $files as $f ) {
		if ( 'block.json' !== basename( $f ) ) {
			continue;
		}
		$j = json_decode( file_get_contents( $f ), true );
		if ( ! is_array( $j ) ) {
			report( 'ERROR', $f, 0, 'Invalid JSON.' );
			continue;
		}
		if ( (int) ( $j['apiVersion'] ?? 1 ) < 3 ) {
			report( 'ERROR', $f, 0, 'apiVersion < 3 — WordPress 6.9+/7.x iframed editor requires apiVersion 3.' );
		}
		if ( empty( $j['$schema'] ) ) {
			report( 'WARN', $f, 0, 'Missing $schema.' );
		}
	}

	// ---- 4. JavaScript sinks ---------------------------------------------------
	foreach ( $files as $f ) {
		if ( '.js' !== substr( $f, -3 ) || preg_match( '/\.min\.js$/', $f ) ) {
			continue;
		}
		$src = file_get_contents( $f );
		$sinks = [
			'/\.(innerHTML|outerHTML)\s*\+?=/'   => 'innerHTML/outerHTML assignment — make sure the value is not user/URL controlled (prefer textContent).',
			'/\binsertAdjacentHTML\s*\(/'          => 'insertAdjacentHTML — make sure the value is not user/URL controlled.',
			'/\bdocument\.write\s*\(/'              => 'document.write().',
			'/(?<![\w.])eval\s*\(|new\s+Function\s*\(/' => 'eval()/new Function().',
			'/dangerouslySetInnerHTML/'             => 'dangerouslySetInnerHTML — confirm content is trusted/static.',
			'/\$\([^)]*location\.(hash|search)/'    => 'jQuery selector built from location — DOM XSS risk.',
		];
		foreach ( $sinks as $re => $msg ) {
			if ( preg_match_all( $re, $src, $m, PREG_OFFSET_CAPTURE ) ) {
				foreach ( $m[0] as $hit ) {
					report( 'WARN', $f, line_of( $src, $hit[1] ), $msg );
				}
			}
		}
	}

	// ---- 5. Per-file PHP source checks ----------------------------------------
	$callbacks = wp_callbacks( $all_src );
	foreach ( $files as $f ) {
		if ( '.php' !== substr( $f, -4 ) ) {
			continue;
		}
		$src = file_get_contents( $f );

		// Syntax (current PHP); PHPCompatibility covers 7.4+ semantics.
		exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $f ) . ' 2>&1', $o, $rc );
		if ( 0 !== $rc ) {
			report( 'ERROR', $f, 0, 'PHP syntax error: ' . trim( implode( ' ', $o ) ) );
		}
		unset( $o );

		// Direct access guard (skip files that only return data, e.g. *.asset.php, and uninstall.php which checks WP_UNINSTALL_PLUGIN).
		$code    = trim( preg_replace( '#(<\?php|//[^\n]*|/\*.*?\*/|\#[^\n]*)#s', '', $src ) );
		$is_data = '' === $code || preg_match( '/^return\s/', $code );
		if ( ! $is_data && ! preg_match( "/defined\s*\(\s*['\"](ABSPATH|WP_UNINSTALL_PLUGIN)['\"]\s*\)/", $src ) ) {
			report( 'ERROR', $f, 0, 'No ABSPATH guard — file can be requested directly.' );
		}

		// Dangerous / obfuscation functions.
		$danger = [
			'eval'           => 'ERROR', 'assert'      => 'ERROR', 'create_function' => 'ERROR',
			'shell_exec'     => 'ERROR', 'exec'        => 'ERROR', 'system'          => 'ERROR',
			'passthru'       => 'ERROR', 'proc_open'   => 'ERROR', 'popen'           => 'ERROR',
			'unserialize'    => 'ERROR', 'gzinflate'   => 'WARN',  'str_rot13'       => 'WARN',
			'base64_decode'  => 'WARN',  'extract'     => 'WARN',  'move_uploaded_file' => 'WARN',
		];
		foreach ( $danger as $fn => $lvl ) {
			if ( preg_match_all( '/(?<![\w>$:])' . $fn . '\s*\(/', $src, $m, PREG_OFFSET_CAPTURE ) ) {
				foreach ( $m[0] as $hit ) {
					report( $lvl, $f, line_of( $src, $hit[1] ), "Use of $fn() — verify it is safe." );
				}
			}
		}

		// Host header used to build URLs (host-header injection / cache poisoning).
		if ( preg_match_all( "/\\\$_SERVER\s*\[\s*['\"](HTTP_HOST|SERVER_NAME|HTTP_X_FORWARDED_HOST)['\"]\s*\]/", $src, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $hit ) {
				report( 'ERROR', $f, line_of( $src, $hit[1] ), 'URL built from request Host header — use home_url()/site_url() instead.' );
			}
		}

		// Raw superglobal echoed.
		if ( preg_match_all( '/(echo|print)\s+[^;]*\$_(GET|POST|REQUEST|COOKIE|SERVER)\b/', $src, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $hit ) {
				report( 'ERROR', $f, line_of( $src, $hit[1] ), 'Superglobal echoed directly.' );
			}
		}

		// AJAX / REST / admin-post handlers: need capability checks (and nonce).
		if ( preg_match_all( "/register_rest_route\s*\((.*?)\)\s*;/s", $src, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[1] as $hit ) {
				if ( false === strpos( $hit[0], 'permission_callback' ) ) {
					report( 'ERROR', $f, line_of( $src, $hit[1] ), 'register_rest_route without permission_callback.' );
				}
			}
		}
		if ( preg_match_all( "/add_action\s*\(\s*['\"]wp_ajax_nopriv_\w+/", $src, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $hit ) {
				report( 'WARN', $f, line_of( $src, $hit[1] ), 'Unauthenticated AJAX endpoint — confirm nonce, validation and rate limiting.' );
			}
		}
		// Request handlers that verify a nonce but never check capability.
		if ( preg_match_all( '/function\s+(\w+)\s*\([^)]*\)[^{]*\{/', $src, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[1] as $i => $fn ) {
				$start = $m[0][ $i ][1];
				$body  = substr( $src, $start, 6000 );
				$next  = preg_match( '/\n\s*function\s+\w+\s*\(/', $body, $nm, PREG_OFFSET_CAPTURE, 10 ) ? $nm[0][1] : strlen( $body );
				$body  = substr( $body, 0, $next );
				$handles_post = preg_match( '/\$_(POST|GET|REQUEST)\s*\[/', $body );
				$nonce        = preg_match( '/(check_admin_referer|wp_verify_nonce|check_ajax_referer)/', $body );
				$cap          = preg_match( '/current_user_can\s*\(/', $body );
				$writes       = preg_match( '/(update_option|delete_option|add_option|flush_rewrite_rules|wp_insert_|wp_update_|wp_delete_|\$wpdb->(query|insert|update|delete))/', $body );
				if ( $handles_post && $writes && ! $cap ) {
					report( $nonce ? 'WARN' : 'ERROR', $f, line_of( $src, $start ), "{$fn[0]}() changes data from request input without current_user_can()" . ( $nonce ? '' : ' or a nonce' ) . '.' );
				}
			}
		}

		// SQL built with variables but not prepared.
		if ( preg_match_all( '/\$wpdb->(query|get_results|get_var|get_row|get_col)\s*\(\s*(?!\$wpdb->prepare)([^;]*\$[a-z_]+[^;]*);/i', $src, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $hit ) {
				if ( ! preg_match( '/^\$wpdb->\w+\s*\(\s*\$wpdb->prepare/', $hit[0] ) && preg_match( '/["\'][^"\']*\$|\.\s*\$/', $hit[0] ) ) {
					report( 'ERROR', $f, line_of( $src, $hit[1] ), 'SQL with interpolated variable not wrapped in $wpdb->prepare().' );
				}
			}
		}

		// Strict scalar/array types on callbacks WordPress invokes: WP passes '' / null
		// (e.g. shortcode with no attributes, unchecked checkbox on options.php) -> TypeError fatal.
		if ( preg_match_all( '/function\s+(\w+)\s*\(([^)]*)\)/', $src, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[1] as $i => $fn ) {
				$name = $fn[0];
				if ( ! isset( $callbacks[ $name ] ) ) {
					continue;
				}
				$params = $m[2][ $i ][0];
				$first  = trim( explode( ',', $params )[0] );
				if ( preg_match( '/^(array|string|int|float|bool)\s+\$/', $first, $tm ) ) {
					$why = 'shortcode' === $callbacks[ $name ]
						? 'shortcode callbacks receive \'\' (not array) when used without attributes'
						: 'WordPress can pass null/other types to ' . $callbacks[ $name ] . ' callbacks';
					report( 'ERROR', $f, line_of( $src, $m[0][ $i ][1] ), "$name(): first param typed '{$tm[1]}' but $why → TypeError fatal. Drop the type and cast inside." );
				}
			}
		}

		// Textdomain loaded too early (WP 6.7+ notice): load_plugin_textdomain at file scope / plugins_loaded is fine; translations at file scope are not.
		if ( preg_match_all( '/^(?:\$\w+\s*=\s*|define\s*\([^,]+,\s*)(?:__|_e|esc_html__|esc_attr__|_x|_n)\s*\(/m', $src, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $hit ) {
				report( 'WARN', $f, line_of( $src, $hit[1] ), 'Translation call at file scope — triggers "_load_textdomain_just_in_time was called incorrectly" (WP 6.7+). Move into an init-or-later hook.' );
			}
		}

		// Insecure cookie flags.
		if ( preg_match_all( "/['\"]wc_session_use_secure_cookie['\"]\s*,\s*['\"]__return_false['\"]/", $src, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $hit ) {
				report( 'ERROR', $f, line_of( $src, $hit[1] ), 'Forces WooCommerce session cookie without the Secure flag.' );
			}
		}

		// Unguarded WooCommerce conditionals at runtime (fatal when WC inactive).
		if ( empty( $hdr['Requires Plugins'] ) && preg_match_all( '/(?<![\w>\'"])(is_woocommerce|is_shop|is_product|is_cart|is_checkout|wc_get_product)\s*\(/', $src, $m, PREG_OFFSET_CAPTURE ) ) {
			if ( ! preg_match( "/(class_exists\s*\(\s*['\"]WooCommerce['\"]|function_exists\s*\(\s*['\"]is_woocommerce['\"])/", $all_src ) ) {
				$hit = $m[0][0];
				report( 'ERROR', $f, line_of( $src, $hit[1] ), "{$m[1][0][0]}() called with no WooCommerce-active guard — fatal error if WooCommerce is deactivated." );
			}
		}
	}

	// ---- 6. Double-sanitize trap: register_setting with a 'default' means core runs the
	// sanitize_callback twice on the first save (update_option -> add_option, core #21989).
	// A callback that rebuilds a key from a form-only field (e.g. enabled_* -> disabled_*) loses data.
	if ( preg_match_all( "/register_setting\s*\((.*?)\)\s*;/s", $all_src, $m ) ) {
		foreach ( $m[1] as $args_src ) {
			if ( false !== strpos( $args_src, "'default'" ) && preg_match( "/'sanitize_callback'\s*=>\s*'(\w+)'/", $args_src, $sm ) ) {
				if ( preg_match( '/function\s+' . $sm[1] . '\s*\([^)]*\)\s*\{(.*?)\n\}/s', $all_src, $fm )
					&& preg_match_all( "/\\\$in\[\s*'(\w+)'\s*\]/", $fm[1], $inkeys )
					&& preg_match_all( "/\\\$out\[\s*'(\w+)'\s*\]/", $fm[1], $outkeys ) ) {
					$lost = array_diff( array_unique( $inkeys[1] ), array_unique( $outkeys[1] ) );
					if ( $lost ) {
						$at_file = $main;
						$at_line = 0;
						foreach ( $files as $cand ) {
							$csrc = '.php' === substr( $cand, -4 ) ? file_get_contents( $cand ) : '';
							if ( preg_match( '/function\s+' . $sm[1] . '\s*\(/', $csrc, $pm, PREG_OFFSET_CAPTURE ) ) {
								$at_file = $cand;
								$at_line = line_of( $csrc, $pm[0][1] );
								break;
							}
						}
						report( 'ERROR', $at_file, $at_line, "{$sm[1]}() reads input key(s) [" . implode( ', ', $lost ) . "] that it does not output; with a registered 'default' core sanitizes twice on first save, so those values are lost. Make the callback idempotent." );
					}
				}
			}
		}
	}

	// ---- 7. Uninstall ------------------------------------------------------
	$has_options = preg_match( '/(update_option|add_option|register_setting)\s*\(/', $all_src );
	if ( $has_options && ! file_exists( "$dir/uninstall.php" ) && ! preg_match( '/register_uninstall_hook\s*\(/', $all_src ) ) {
		report( 'WARN', $main, 0, 'Stores options but has no uninstall.php / register_uninstall_hook — leaves data behind.' );
	}
}

$latest  = latest_wp();
$plugins = [];
foreach ( glob( ROOT . '/*', GLOB_ONLYDIR ) as $d ) {
	$slug = basename( $d );
	if ( file_exists( "$d/$slug.php" ) && ( ! $only || in_array( $slug, $only, true ) ) ) {
		$plugins[] = $d;
	}
}
echo 'Checking ' . count( $plugins ) . " plugin(s) against WordPress $latest, PHP " . MIN_PHP . '+ (running on PHP ' . PHP_VERSION . ")\n";
foreach ( $plugins as $d ) {
	check_plugin( $d, $latest );
}
printf( "\n%d error(s), %d warning(s), %d suppressed by qa-ignore\n", $results['ERROR'], $results['WARN'], $results['IGNORED'] ?? 0 );
exit( $results['ERROR'] > 0 ? 1 : 0 );
