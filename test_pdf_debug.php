<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Test TCPDF installation and basic functionality
echo "Test: Loading vendor autoload...\n";
if (!file_exists('vendor/autoload.php')) {
    echo "ERROR: vendor/autoload.php not found!\n";
    exit;
}

require 'vendor/autoload.php';
echo "✓ vendor/autoload.php loaded\n";

echo "\nTest: Checking if TCPDF class exists...\n";
if (class_exists('TCPDF')) {
    echo "✓ TCPDF class found\n";
} else {
    echo "ERROR: TCPDF class not found!\n";
    exit;
}

echo "\nTest: Creating TCPDF instance...\n";
try {
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    echo "✓ TCPDF instance created\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit;
}

echo "\nTest: Setting document properties...\n";
try {
    $pdf->SetCreator('Test');
    $pdf->SetTitle('Test PDF');
    echo "✓ Properties set\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit;
}

echo "\nTest: Adding page...\n";
try {
    $pdf->AddPage();
    echo "✓ Page added\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit;
}

echo "\nTest: Setting font and adding content...\n";
try {
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'Test PDF Generation', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Cell(0, 10, 'This is a test PDF', 0, 1);
    echo "✓ Content added\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit;
}

echo "\nTest: Generating PDF output...\n";
try {
    $pdf_content = $pdf->Output('', 'S');
    echo "✓ PDF generated successfully\n";
    echo "PDF size: " . strlen($pdf_content) . " bytes\n";
    
    if (strlen($pdf_content) > 0) {
        echo "✓ PDF content is valid\n";
    } else {
        echo "ERROR: PDF content is empty!\n";
    }
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit;
}

echo "\n✓✓✓ All tests passed! TCPDF is working correctly ✓✓✓\n";
?>
