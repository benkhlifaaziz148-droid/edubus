<?php
require __DIR__ . '/db.php';
require __DIR__ . '/includes/fpdf.php';

$monumentNom = "Médina de Bizerte";

// Create beautiful PDF using FPDF library
$uploadDir = __DIR__ . '/uploads/cours/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$timestamp = date('Ymd_His');
$safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $monumentNom);
$pdfFilename = $safeName . '_' . $timestamp . '.pdf';
$pdfPath = $uploadDir . $pdfFilename;

$titre = "Cours sur $monumentNom";
$description = "Découverte de l'histoire et de l'architecture de $monumentNom en Tunisie";
$contenu = "Ce cours présente l'histoire, l'architecture et l'importance culturelle de $monumentNom. Construit au 3ème siècle, c'est l'un des plus grands amphithéâtres romains du monde, témoignant de la grandeur de la civilisation romaine en Afrique du Nord. La médina de Bizerte est une ancienne cité phénicienne puis romaine, connue pour son port et sa kasbah.";

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 18);
$pdf->Cell(0, 15, iconv('UTF-8', 'windows-1252//TRANSLIT', $titre), 0, 1, 'C');

$pdf->SetFont('Arial', 'I', 12);
$pdf->SetTextColor(100, 100, 100);
$pdf->MultiCell(0, 8, iconv('UTF-8', 'windows-1252//TRANSLIT', $description), 0, 'C');
$pdf->Ln(10);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 11);
$pdf->MultiCell(0, 7, iconv('UTF-8', 'windows-1252//TRANSLIT', $contenu));

$pdf->Output('F', $pdfPath);

echo "✅ Beautiful PDF generated at: $pdfPath\n";
echo "Open it with your PDF reader to see how it looks!";
