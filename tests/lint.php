<?php
/** Parses all shipped PHP without executing plugin code. Run with the target PHP version. */
$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__ ), FilesystemIterator::SKIP_DOTS ) );
$count = 0;
foreach ( $files as $file ) {
	if ( 'php' === $file->getExtension() && ! str_contains( $file->getPathname(), '/.git/' ) && ! str_contains( $file->getPathname(), '/vendor/' ) ) {
		token_get_all( file_get_contents( $file->getPathname() ), TOKEN_PARSE );
		++$count;
	}
}
echo "PASS: {$count} PHP files parsed on " . PHP_VERSION . "\n";
