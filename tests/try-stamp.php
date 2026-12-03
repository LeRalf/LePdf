<?php
/**
 * Manual check of open(), stampImage() and stampHtml() with a real PDF inside a real ProcessWire installation.
 * The automated tests (tests/run.php) only use PDFs made by LePdf itself; this script shows whether
 * a PDF from your own project can be imported and stamped.
 *
 * Usage:   php tests/try-stamp.php <processwire-root> <input.pdf> [output.pdf]
 * Example: php tests/try-stamp.php /var/www/site /var/www/lists/list-12.pdf
 *
 * The module LePdf must be installed in that ProcessWire installation. The input file is only read.
 * Without an output name the result is written next to the input as <name>-stamped.pdf.
 */

if(PHP_SAPI !== 'cli') exit("Run this script on the command line.\n");

$root = isset($argv[1]) ? rtrim($argv[1], '/\\') : '';
$input = isset($argv[2]) ? $argv[2] : '';
if($root === '' || $input === '') {
	exit("Usage: php tests/try-stamp.php <processwire-root> <input.pdf> [output.pdf]\n");
}
if(!is_file($root . '/index.php')) exit("No ProcessWire index.php found in: $root\n");
if(!is_file($input)) exit("Input file not found: $input\n");
if(!function_exists('imagecreatetruecolor')) exit("The GD extension is needed here to draw a test signature.\n");

$output = isset($argv[3]) ? $argv[3] : preg_replace('/\.pdf$/i', '', $input) . '-stamped.pdf';
if(realpath($output) === realpath($input)) exit("The output file must not be the input file.\n");

// Draw a simple test "signature": a black zigzag line on a transparent background (PNG).
$img = imagecreatetruecolor(300, 100);
imagesavealpha($img, true);
imagealphablending($img, false);
imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
imagealphablending($img, true);
$black = imagecolorallocate($img, 0, 0, 0);
imagesetthickness($img, 3);
$points = [[10, 70], [50, 20], [90, 80], [130, 25], [170, 75], [210, 30], [290, 60]];
for($i = 1; $i < count($points); $i++) {
	imageline($img, $points[$i - 1][0], $points[$i - 1][1], $points[$i][0], $points[$i][1], $black);
}
ob_start();
imagepng($img);
$data = 'data:image/png;base64,' . base64_encode(ob_get_clean());

// Start ProcessWire.
include $root . '/index.php';
$modules = \ProcessWire\wire('modules');

try {
	$pdf = $modules->get('LePdf');
	if(!$pdf) exit("The module LePdf is not installed in this ProcessWire installation.\n");
	$pdf->open(realpath($input))
		->stampImage($data, 20, 240, 50)                   // x, y, width in mm from the top left, last page
		->stampHtml('<p style="font-size: 8pt">Test stamp ' . date('d.m.Y H:i') . '</p>', 20, 262, 100, 8);
	$path = $pdf->save($output);
	echo "OK: written to $path (" . filesize($path) . " bytes)\n";
	echo "Open it and check: the original pages are unchanged, the zigzag line and the test stamp are on the last page.\n";
} catch(\Exception $e) {
	echo "FAILED: " . $e->getMessage() . "\n";
	exit(1);
}
