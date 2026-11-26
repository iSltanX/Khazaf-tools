<?php
/**
 * Checks that every version number in the plugin matches.
 *
 * Compares the plugin header Version, the MIZAN_TOOLS_VERSION constant, the
 * readme Stable tag and newest changelog entry, the Project-Id-Version of the
 * .pot and the Arabic .po, the version lines of README.md, the version in
 * every blocks/<name>/block.json and the version in every *.asset.php file.
 * Prints each value, then exits with 0 when all of them match and 1 otherwise.
 *
 * Usage, from any folder: php tools/check-versions.php
 *
 * A development tool, run with plain PHP outside WordPress. It is left out of
 * the release zip.
 *
 * @package mizan-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions -- A command-line tool outside WordPress: it reads local files and prints plain text to a terminal.

// Runs only from the command line. Opened through the web, it stops at once;
// loaded by WordPress, it only declares its functions.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'cli' === PHP_SAPI ? mizan_tools_check_versions( dirname( __DIR__ ) ) : 1 );
}

/**
 * Collects every version, prints them and reports any mismatch.
 *
 * @param string $root Plugin folder.
 * @return int 0 when every version matches, 1 otherwise.
 */
function mizan_tools_check_versions( $root ) {
	$versions = array();
	$problems = array();

	// Plugin header, read the way WordPress reads file headers, and the constant.
	$main = (string) mizan_tools_check_read( $root . '/mizan-tools.php' );

	mizan_tools_check_add(
		$versions,
		$problems,
		'mizan-tools.php: Version header',
		preg_match( '/^[ \t\/*#@]*Version:(.*)$/mi', $main, $match ) ? $match[1] : null
	);

	mizan_tools_check_add(
		$versions,
		$problems,
		'mizan-tools.php: MIZAN_TOOLS_VERSION',
		preg_match( '/define\(\s*[\'"]MIZAN_TOOLS_VERSION[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]\s*\)/', $main, $match ) ? $match[1] : null
	);

	// Readme.
	$readme = (string) mizan_tools_check_read( $root . '/readme.txt' );

	mizan_tools_check_add(
		$versions,
		$problems,
		'readme.txt: Stable tag',
		preg_match( '/^[ \t]*Stable tag:(.*)$/mi', $readme, $match ) ? $match[1] : null
	);

	mizan_tools_check_add(
		$versions,
		$problems,
		'readme.txt: newest changelog entry',
		preg_match( '/^== Changelog ==\s+= ([0-9][^ =]*) =/m', $readme, $match ) ? $match[1] : null
	);

	// Translation files and the repository's own README.
	$headers = array(
		'languages/mizan-tools.pot: Project-Id-Version'   => array( '/languages/mizan-tools.pot', '/^"Project-Id-Version: Mizan Tools ([^\\\\"]+)/m' ),
		'languages/mizan-tools-ar.po: Project-Id-Version' => array( '/languages/mizan-tools-ar.po', '/^"Project-Id-Version: Mizan Tools ([^\\\\"]+)/m' ),
		'README.md: Arabic version line'                  => array( '/README.md', '/الإصدار ([0-9][0-9.]*[0-9])\s*$/mu' ),
		'README.md: English version line'                 => array( '/README.md', '/^\s*Version ([0-9][0-9.]*[0-9])\s*$/m' ),
	);

	foreach ( $headers as $source => $where ) {
		mizan_tools_check_add(
			$versions,
			$problems,
			$source,
			preg_match( $where[1], (string) mizan_tools_check_read( $root . $where[0] ), $match ) ? $match[1] : null
		);
	}

	// Every block.json.
	$block_files = glob( $root . '/blocks/*/block.json' );
	$block_files = is_array( $block_files ) ? $block_files : array();

	if ( ! $block_files ) {
		$problems[] = 'blocks/*/block.json: no files found';
	}

	foreach ( $block_files as $file ) {
		$data = json_decode( (string) mizan_tools_check_read( $file ), true );

		mizan_tools_check_add(
			$versions,
			$problems,
			substr( $file, strlen( $root ) + 1 ),
			( is_array( $data ) && isset( $data['version'] ) && is_string( $data['version'] ) ) ? $data['version'] : null
		);
	}

	// Every *.asset.php, wherever it is. The files are read, not run.
	foreach ( mizan_tools_check_asset_files( $root ) as $file ) {
		mizan_tools_check_add(
			$versions,
			$problems,
			substr( $file, strlen( $root ) + 1 ),
			preg_match( '/[\'"]version[\'"]\s*=>\s*[\'"]([^\'"]*)[\'"]/', (string) mizan_tools_check_read( $file ), $match ) ? $match[1] : null
		);
	}

	// Report.
	$width = 0;
	foreach ( array_keys( $versions ) as $source ) {
		$width = max( $width, strlen( $source ) );
	}

	foreach ( $versions as $source => $version ) {
		echo str_pad( $source, $width ) . '  ' . $version . "\n";
	}

	$distinct = array_values( array_unique( $versions ) );

	if ( count( $distinct ) > 1 ) {
		$problems[] = 'versions differ: ' . implode( ', ', $distinct );
	}

	if ( $problems ) {
		echo "\nFAILED\n";
		foreach ( $problems as $problem ) {
			echo '- ' . $problem . "\n";
		}

		return 1;
	}

	echo "\nOK: " . count( $versions ) . ' versions, all ' . $distinct[0] . "\n";

	return 0;
}

/**
 * Reads a file of the plugin.
 *
 * @param string $path Absolute path.
 * @return string|null Contents, or null when the file cannot be read.
 */
function mizan_tools_check_read( $path ) {
	if ( ! is_file( $path ) || ! is_readable( $path ) ) {
		return null;
	}

	$contents = file_get_contents( $path );

	return false === $contents ? null : $contents;
}

/**
 * Records one version, or a problem when it could not be found.
 *
 * @param array       $versions Versions found so far, by source; updated.
 * @param array       $problems Problems found so far; updated.
 * @param string      $source   Where the version comes from.
 * @param string|null $version  The version, or null when missing.
 * @return void
 */
function mizan_tools_check_add( array &$versions, array &$problems, $source, $version ) {
	if ( null === $version || '' === trim( $version ) ) {
		$problems[] = $source . ': no version found';
		return;
	}

	$versions[ $source ] = trim( $version );
}

/**
 * Finds every *.asset.php file, skipping dependency and VCS folders.
 *
 * @param string $root Plugin folder.
 * @return string[] Absolute paths, sorted.
 */
function mizan_tools_check_asset_files( $root ) {
	$iterator = new RecursiveIteratorIterator(
		new RecursiveCallbackFilterIterator(
			new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ),
			static function ( $file ) {
				return ! ( $file->isDir() && in_array( $file->getFilename(), array( 'node_modules', 'vendor', '.git' ), true ) );
			}
		)
	);

	$files = array();
	foreach ( $iterator as $file ) {
		if ( $file->isFile() && '.asset.php' === substr( $file->getFilename(), -10 ) ) {
			$files[] = $file->getPathname();
		}
	}

	sort( $files );

	return $files;
}
