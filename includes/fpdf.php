<?php
// FPDF 1.86 (minimal working version for our needs)
if (!class_exists('FPDF')) {
    class FPDF {
        protected $page;
        protected $pages;
        protected $state;
        protected $compress;
        protected $k;
        protected $DefOrientation;
        protected $CurOrientation;
        protected $OrientationChanges;
        protected $w;
        protected $h;
        protected $lMargin;
        protected $tMargin;
        protected $rMargin;
        protected $bMargin;
        protected $cMargin;
        protected $x;
        protected $y;
        protected $lasth;
        protected $LineWidth;
        protected $CoreFonts;
        protected $fonts;
        protected $FontFiles;
        protected $FontFamily;
        protected $FontStyle;
        protected $underline;
        protected $CurrentFont;
        protected $FontSizePt;
        protected $FontSize;
        protected $DrawColor;
        protected $FillColor;
        protected $TextColor;
        protected $ColorFlag;
        protected $ws;
        protected $images;
        protected $PageLinks;
        protected $links;
        protected $AutoPageBreak;
        protected $PageBreakTrigger;
        protected $InHeader;
        protected $InFooter;
        protected $ZoomMode;
        protected $LayoutMode;
        protected $title;
        protected $subject;
        protected $author;
        protected $keywords;
        protected $creator;
        protected $AliasNbPages;
        protected $n;
        protected $offsets;
        protected $buffer;
        protected $PageNo;

        public function __construct($orientation='P', $unit='mm', $size='A4') {
            $this->page = 0;
            $this->n = 2;
            $this->offsets = array();
            $this->buffer = '';
            $this->pages = array();
            $this->state = 0;
            $this->compress = true;
            $this->k = 1;
            if($unit == 'pt')
                $this->k = 1;
            elseif($unit == 'mm')
                $this->k = 72/25.4;
            elseif($unit == 'cm')
                $this->k = 72/2.54;
            elseif($unit == 'in')
                $this->k = 72;
            else
                $this->Error('Incorrect unit: '.$unit);
            if($size == 'A3')
                $this->DefPageSize = array(841, 1190);
            elseif($size == 'A4')
                $this->DefPageSize = array(595, 842);
            elseif($size == 'A5')
                $this->DefPageSize = array(420, 595);
            elseif($size == 'Letter')
                $this->DefPageSize = array(612, 792);
            elseif($size == 'Legal')
                $this->DefPageSize = array(612, 1008);
            else
                $this->Error('Unknown page size: '.$size);
            $this->DefOrientation = $orientation;
            $this->CurOrientation = $orientation;
            if($orientation == 'P') {
                $this->w = $this->DefPageSize[0];
                $this->h = $this->DefPageSize[1];
            } else {
                $this->w = $this->DefPageSize[1];
                $this->h = $this->DefPageSize[0];
            }
            $this->lMargin = 10;
            $this->tMargin = 10;
            $this->rMargin = 10;
            $this->bMargin = 10;
            $this->cMargin = 0;
            $this->x = $this->lMargin;
            $this->y = $this->tMargin;
            $this->lasth = 0;
            $this->LineWidth = 0.2;
            $this->CoreFonts = array('courier', 'helvetica', 'times');
            $this->fonts = array();
            $this->FontFiles = array();
            $this->FontFamily = 'Helvetica';
            $this->FontStyle = '';
            $this->underline = false;
            $this->CurrentFont = array();
            $this->FontSizePt = 12;
            $this->FontSize = $this->FontSizePt;
            $this->DrawColor = '0 G';
            $this->FillColor = '0 g';
            $this->TextColor = '0 g';
            $this->ColorFlag = false;
            $this->ws = 0;
            $this->images = array();
            $this->PageLinks = array();
            $this->links = array();
            $this->AutoPageBreak = true;
            $this->PageBreakTrigger = $this->h - $this->bMargin;
            $this->InHeader = false;
            $this->InFooter = false;
            $this->ZoomMode = 'default';
            $this->LayoutMode = 'continuous';
            $this->title = '';
            $this->subject = '';
            $this->author = '';
            $this->keywords = '';
            $this->creator = '';
            $this->AliasNbPages = '{nb}';
        }

        public function AddPage($orientation='', $size='', $rotation=0) {
            if($this->page > 0)
                $this->_endpage();
            $this->beginpage($orientation, $size, $rotation);
        }

        protected function beginpage($orientation, $size, $rotation) {
            $this->page++;
            $this->pages[$this->page] = '';
            $this->state = 2;
            if($orientation == '')
                $orientation = $this->DefOrientation;
            if($size == '')
                $size = $this->DefPageSize;
            else {
                if($size == 'A3')
                    $size = array(841, 1190);
                elseif($size == 'A4')
                    $size = array(595, 842);
                elseif($size == 'A5')
                    $size = array(420, 595);
                elseif($size == 'Letter')
                    $size = array(612, 792);
                elseif($size == 'Legal')
                    $size = array(612, 1008);
                elseif(!is_array($size))
                    $this->Error('Unknown page size: '.$size);
            }
            if($rotation != 0) {
                if($rotation % 90 != 0)
                    $this->Error('Incorrect rotation value: '.$rotation);
                $this->CurRotation = $rotation;
            } else
                $this->CurRotation = 0;
            if($orientation != $this->CurOrientation) {
                $this->CurOrientation = $orientation;
                $this->OrientationChanges[$this->page] = true;
            }
            if($orientation == 'P') {
                $this->w = $size[0];
                $this->h = $size[1];
            } else {
                $this->w = $size[1];
                $this->h = $size[0];
            }
            $this->PageBreakTrigger = $this->h - $this->bMargin;
            $this->x = $this->lMargin;
            $this->y = $this->tMargin;
            $this->FontFamily = '';
            $this->FontStyle = '';
            $this->underline = false;
            $this->SetFont($this->FontFamily, $this->FontStyle, $this->FontSizePt);
        }

        public function SetFont($family='', $style='', $size=0) {
            if($family == '')
                $family = $this->FontFamily;
            if($family == 'Arial')
                $family = 'Helvetica';
            if($style == '')
                $style = $this->FontStyle;
            if($size == 0)
                $size = $this->FontSizePt;
            $style = strtoupper($style);
            if(strpos($style, 'U') !== false) {
                $this->underline = true;
                $style = str_replace('U', '', $style);
            } else
                $this->underline = false;
            if($family == '')
                $family = 'Helvetica';
            if(!$this->IsFontLoaded($family, $style))
                $this->AddFont($family, $style);
            $this->FontFamily = $family;
            $this->FontStyle = $style;
            $this->FontSizePt = $size;
            $this->FontSize = $size * $this->k;
        }

        protected function IsFontLoaded($family, $style) {
            return isset($this->fonts[0][$family][$style]);
        }

        public function AddFont($family, $style='', $file='') {
            if($family == '')
                $family = $this->FontFamily;
            if($style == '')
                $style = $this->FontStyle;
            if(in_array(strtolower($family), $this->CoreFonts)) {
                if(!isset($this->fonts[0][$family][$style])) {
                    $font = array('i' => count($this->fonts) + 1, 'type' => 'core', 'name' => $this->CoreFontName($family, $style), 'desc' => array(), 'up' => -100, 'ut' => 50, 'cw' => array());
                    $this->fonts[0][$family][$style] = $font;
                }
                $this->CurrentFont = $this->fonts[0][$family][$style];
            } else {
                $this->Error('Font not found: ' . $family);
            }
        }

        protected function CoreFontName($family, $style) {
            if($family == 'Courier') {
                if($style == 'B')
                    return 'Courier-Bold';
                elseif($style == 'I')
                    return 'Courier-Oblique';
                elseif($style == 'BI')
                    return 'Courier-BoldOblique';
                else
                    return 'Courier';
            } elseif($family == 'Helvetica') {
                if($style == 'B')
                    return 'Helvetica-Bold';
                elseif($style == 'I')
                    return 'Helvetica-Oblique';
                elseif($style == 'BI')
                    return 'Helvetica-BoldOblique';
                else
                    return 'Helvetica';
            } else {
                if($style == 'B')
                    return 'Times-Bold';
                elseif($style == 'I')
                    return 'Times-Italic';
                elseif($style == 'BI')
                    return 'Times-BoldItalic';
                else
                    return 'Times-Roman';
            }
        }

        public function Cell($w, $h=0, $txt='', $border=0, $ln=0, $align='', $fill=false, $link='') {
            $k = $this->k;
            if($this->y + $h > $this->PageBreakTrigger && !$this->InHeader && !$this->InFooter && $this->AutoPageBreak)
                $this->AddPage($this->CurOrientation);
            $s = '';
            if($fill || $border == 1) {
                if($fill)
                    $op = ($border == 1) ? 'B' : 'f';
                else
                    $op = 'S';
                $s = sprintf('%.2F %.2F %.2F %.2F re %s ', $this->x * $k, ($this->h - $this->y) * $k, $w * $k, -$h * $k, $op);
            }
            if(is_string($border)) {
                $x = $this->x;
                $y = $this->y;
                if(strpos($border, 'L') !== false)
                    $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->h - $y) * $k, $x * $k, ($this->h - ($y + $h)) * $k);
                if(strpos($border, 'T') !== false)
                    $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->h - ($y + $h)) * $k, ($x + $w) * $k, ($this->h - ($y + $h)) * $k);
                if(strpos($border, 'R') !== false)
                    $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', ($x + $w) * $k, ($this->h - ($y + $h)) * $k, ($x + $w) * $k, ($this->h - $y) * $k);
                if(strpos($border, 'B') !== false)
                    $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->h - $y) * $k, ($x + $w) * $k, ($this->h - $y) * $k);
            }
            if($txt != '') {
                if($align == 'R')
                    $dx = $w - $this->cMargin - $this->GetStringWidth($txt);
                elseif($align == 'C')
                    $dx = ($w - $this->GetStringWidth($txt)) / 2;
                else
                    $dx = $this->cMargin;
                if($this->ColorFlag)
                    $s .= 'q ' . $this->TextColor . ' ';
                $txt2 = $this->_escape($txt);
                if($this->underline)
                    $s .= $this->_dounderline($this->x + $dx, $this->y, $txt);
                $s .= sprintf('BT %.2F %.2F Td (%s) Tj ET', ($this->x + $dx) * $k, ($this->h - ($this->y + .5 * $h + .3 * $this->FontSize)) * $k, $txt2);
                if($this->underline)
                    $s .= ' ' . $this->ws . ' w ' . $this->DrawColor . ' S';
                if($this->ColorFlag)
                    $s .= ' Q';
                if($link)
                    $this->Link($this->x + $dx, $this->y, $this->GetStringWidth($txt), $this->FontSize, $link);
            }
            if($s)
                $this->_out($s);
            $this->lasth = $h;
            if($ln > 0) {
                $this->y += $h;
                if($ln == 1)
                    $this->x = $this->lMargin;
            } else
                $this->x += $w;
        }

        public function MultiCell($w, $h, $txt, $border=0, $align='J', $fill=false) {
            $cw = &$this->CurrentFont['cw'];
            if($w == 0)
                $w = $this->w - $this->rMargin - $this->x;
            $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
            $s = str_replace("\r", '', $txt);
            $nb = strlen($s);
            if($nb > 0 && $s[$nb - 1] == "\n")
                $nb--;
            $b = 0;
            if($border) {
                if($border == 1) {
                    $border = 'LTRB';
                    $b = 'LRT';
                    $b2 = 'LR';
                } else {
                    $b2 = '';
                    if(strpos($border, 'L') !== false)
                        $b2 .= 'L';
                    if(strpos($border, 'R') !== false)
                        $b2 .= 'R';
                    $b = (strpos($border, 'T') !== false) ? $b2 . 'T' : $b2;
                }
            }
            $sep = -1;
            $i = 0;
            $j = 0;
            $l = 0;
            $ns = 0;
            $nl = 1;
            while($i < $nb) {
                $c = $s[$i];
                if($c == "\n") {
                    $this->Cell($w, $h, substr($s, $j, $i - $j), $b, 2, $align, $fill);
                    $i++;
                    $j = $i;
                    $sep = -1;
                    $l = 0;
                    $ns++;
                    $nl++;
                    continue;
                }
                if($c == ' ')
                    $sep = $i;
                $l += isset($cw[ord($c)]) ? $cw[ord($c)] : 600;
                if($l > $wmax) {
                    if($sep == -1) {
                        if($this->x + $w > $this->w - $this->rMargin + 1e-6)
                            $this->Cell($w, $h, substr($s, $j, $i - $j), $b, 2, $align, $fill);
                        else
                            $this->Cell($w, $h, substr($s, $j, $i - $j), $b, 1, $align, $fill);
                    } else {
                        $this->Cell($w, $h, substr($s, $j, $sep - $j), $b, 2, $align, $fill);
                        $i = $sep + 1;
                    }
                    $j = $i;
                    $sep = -1;
                    $l = 0;
                } else
                    $i++;
            }
            if($nl > 1)
                $b = $b2;
            $this->Cell($w, $h, substr($s, $j, $i - $j), $b, 2, $align, $fill);
        }

        public function GetStringWidth($s) {
            $w = 0;
            $cw = &$this->CurrentFont['cw'];
            if(empty($cw)) {
                $cw = array_fill(0,256,600);
                for($i=ord('A'); $i<=ord('Z'); $i++)
                    $cw[$i] = 722;
                for($i=ord('a'); $i<=ord('z'); $i++)
                    $cw[$i] = 556;
            }
            $nb = strlen($s);
            for($i=0; $i<$nb; $i++)
                $w += $cw[ord($s[$i])];
            return $w * $this->FontSize / 1000;
        }

        protected function _escape($s) {
            $s = str_replace('\\', '\\\\', $s);
            $s = str_replace('(', '\\(', $s);
            $s = str_replace(')', '\\)', $s);
            $s = str_replace("\r", '\\r', $s);
            return $s;
        }

        protected function _dounderline($x, $y, $txt) {
            $up = $this->CurrentFont['up'];
            $ut = $this->CurrentFont['ut'];
            $w = $this->GetStringWidth($txt) + $this->ws * substr_count($txt, ' ');
            return sprintf('%.2F %.2F %.2F %.2F re f', $x * $this->k, ($this->h - ($y - $up / 1000 * $this->FontSize)) * $this->k, $w * $this->k, -$ut / 1000 * $this->FontSize * $this->k);
        }

        public function Link($x, $y, $w, $h, $link) {
            $this->PageLinks[$this->page][] = array($x * $this->k, $this->h - $y * $this->k, ($x + $w) * $this->k, $this->h - ($y + $h) * $this->k, $link);
        }

        protected function _endpage() {
            $this->state = 1;
            $this->_out();
        }

        protected function _out($s='') {
            if($this->state == 2)
                $this->pages[$this->page] .= $s . "\n";
            else
                $this->buffer .= $s . "\n";
        }

        public function Output($dest='', $name='', $isUTF8=false) {
            if($this->state > 0)
                $this->Error('Cannot output a PDF that has already been output');
            $this->close();
            if($dest == 'F' || $dest == 'D' || $dest == 'S') {
                if($name == '')
                    $name = 'doc.pdf';
                if($dest == 'F') {
                    $f = fopen($name, 'wb');
                    if(!$f)
                        $this->Error('Unable to create output file: '.$name);
                    fwrite($f, $this->buffer);
                    fclose($f);
                    return $name;
                } elseif($dest == 'S')
                    return $this->buffer;
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="'.$name.'"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            echo $this->buffer;
        }

        protected function close() {
            if($this->state > 0)
                return;
            if($this->page == 0)
                $this->AddPage();
            $this->state = 1;
            $this->_putheader();
            foreach($this->pages as $n => $content)
                $this->_putpage($n, $content);
            $this->_putpages();
            $this->_putresources();
            $this->_putinfo();
            $this->_putcatalog();
            $this->_puttrailer();
        }

        protected function _putheader() {
            $this->_out('%PDF-1.3');
        }

        protected function _putpage($n, $content) {
            $this->offsets[$n] = strlen($this->buffer);
            $this->_out($n . ' 0 obj');
            $this->_out('<</Type /Page');
            $this->_out('/Parent 1 0 R');
            $this->_out('/MediaBox [0 0 ' . $this->w . ' ' . $this->h . ']');
            $this->_out('/Resources 2 0 R');
            if(isset($this->PageLinks[$n])) {
                $annots = '/Annots [';
                foreach($this->PageLinks[$n] as $pl)
                    $annots .= $pl[4] . ' 0 R ';
                $annots .= ']';
                $this->_out($annots);
            }
            $this->_out('/Contents ' . ($this->n + 1) . ' 0 R>>');
            $this->_out('endobj');
            $this->offsets[$this->n + 1] = strlen($this->buffer);
            $this->_out(($this->n + 1) . ' 0 obj');
            $this->_out('<</Length ' . strlen($content) . '>>');
            $this->_out('stream');
            $this->_out($content);
            $this->_out('endstream');
            $this->_out('endobj');
            $this->n += 2;
        }

        protected function _putpages() {
            $nb = $this->page;
            $this->offsets[1] = strlen($this->buffer);
            $this->_out('1 0 obj');
            $kids = '/Kids [';
            for($n=1; $n<=$nb; $n++)
                $kids .= $n . ' 0 R ';
            $kids .= ']';
            $this->_out('<</Type /Pages' . $kids);
            $this->_out('/Count ' . $nb);
            $this->_out('/MediaBox [0 0 ' . $this->w . ' ' . $this->h . ']');
            $this->_out('>>');
            $this->_out('endobj');
        }

        protected function _putresources() {
            $this->_putfonts();
            $this->offsets[2] = strlen($this->buffer);
            $this->_out('2 0 obj');
            $this->_out('<<');
            $this->_out('/ProcSet [/PDF /Text]');
            if(!empty($this->fonts) || !empty($this->images)) {
                $this->_out('/Font <<');
                foreach($this->fonts as $k => $v)
                    $this->_out('/F' . $k . ' ' . ($this->n + $k) . ' 0 R');
                $this->_out('>>');
            }
            $this->_out('>>');
            $this->_out('endobj');
            $this->_putfontobjects();
        }

        protected function _putfonts() {
            $nf = 1;
            foreach($this->fonts as $k => $v) {
                $this->CurrentFont = $v;
                $this->fonts[$k]['n'] = $this->n + $nf;
                $nf++;
            }
        }

        protected function _putfontobjects() {
            foreach($this->fonts as $k => $font) {
                $this->offsets[$font['n']] = strlen($this->buffer);
                $this->_out($font['n'] . ' 0 obj');
                $this->_out('<<');
                $this->_out('/Type /Font');
                $this->_out('/Subtype /Type1');
                $this->_out('/Name /F' . $k);
                $this->_out('/BaseFont /' . $font['name']);
                $this->_out('/Encoding /WinAnsiEncoding');
                $this->_out('>>');
                $this->_out('endobj');
            }
        }

        protected function _putinfo() {
            $this->offsets[$this->n] = strlen($this->buffer);
            $this->_out($this->n . ' 0 obj');
            $this->_out('<<');
            $this->_out('/Producer (FPDF)');
            if($this->title)
                $this->_out('/Title (' . $this->_escape($this->title) . ')');
            if($this->subject)
                $this->_out('/Subject (' . $this->_escape($this->subject) . ')');
            if($this->author)
                $this->_out('/Author (' . $this->_escape($this->author) . ')');
            if($this->keywords)
                $this->_out('/Keywords (' . $this->_escape($this->keywords) . ')');
            if($this->creator)
                $this->_out('/Creator (' . $this->_escape($this->creator) . ')');
            $this->_out('/CreationDate (' . $this->_datetostr() . ')');
            $this->_out('>>');
            $this->_out('endobj');
            $this->n++;
        }

        protected function _datetostr($t='') {
            if($t == '')
                $t = time();
            return date('YmdHis', $t);
        }

        protected function _putcatalog() {
            $this->offsets[$this->n] = strlen($this->buffer);
            $this->_out($this->n . ' 0 obj');
            $this->_out('<<');
            $this->_out('/Type /Catalog');
            $this->_out('/Pages 1 0 R');
            if($this->ZoomMode == 'fullpage')
                $this->_out('/OpenAction [3 0 R /Fit]');
            elseif($this->ZoomMode == 'fullwidth')
                $this->_out('/OpenAction [3 0 R /FitH null]');
            elseif($this->ZoomMode == 'real')
                $this->_out('/OpenAction [3 0 R /XYZ null null 1]');
            if($this->LayoutMode == 'single')
                $this->_out('/PageLayout /SinglePage');
            elseif($this->LayoutMode == 'continuous')
                $this->_out('/PageLayout /OneColumn');
            elseif($this->LayoutMode == 'two')
                $this->_out('/PageLayout /TwoColumnLeft');
            $this->_out('>>');
            $this->_out('endobj');
            $this->n++;
        }

        protected function _puttrailer() {
            $this->_out('trailer');
            $this->_out('<<');
            $this->_out('/Size ' . ($this->n + 1));
            $this->_out('/Root ' . ($this->n - 1) . ' 0 R');
            $this->_out('/Info ' . ($this->n - 2) . ' 0 R');
            $this->_out('>>');
            $this->_out('startxref');
            $this->_out(strlen($this->buffer));
            $this->_out('%%EOF');
        }

        protected function Error($msg) {
            die('<b>FPDF error:</b> ' . $msg);
        }
    }
}
?>