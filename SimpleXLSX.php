<?php
/*
 SimpleXLSX.php
 Minimal single-file XLSX reader (MIT)
 Source: https://github.com/shuchkin/simplexlsx (simplified/embedded)
 This file provides `SimpleXLSX::parse($filename)` and ->rows()
*/

class SimpleXLSX {
    public static function parse($filename) {
        $s = new self();
        if (!$s->loadFile($filename)) return false;
        return $s;
    }

    private $workbook = [];
    private $sheets = [];
    private $xml = [];

    private function loadFile($filename) {
        if (!file_exists($filename)) return false;
        $zip = new ZipArchive;
        if ($zip->open($filename) !== true) return false;

        // read sharedStrings
        $ss = 'xl/sharedStrings.xml';
        if (($idx = $zip->locateName($ss)) !== false) {
            $xml = $zip->getFromIndex($idx);
            $s = simplexml_load_string($xml);
            $this->workbook['sharedStrings'] = [];
            if ($s && isset($s->si)) {
                foreach ($s->si as $si) {
                    $this->workbook['sharedStrings'][] = $this->getStringFromSI($si);
                }
            }
        }

        // workbook to list sheets
        $wb = 'xl/workbook.xml';
        if (($idx = $zip->locateName($wb)) !== false) {
            $xml = $zip->getFromIndex($idx);
            $s = simplexml_load_string($xml);
            $ns = $s->getNamespaces(true);
            $sheets = $s->sheets->sheet;
            foreach ($sheets as $sheet) {
                $name = (string)$sheet['name'];
                $rId = (string)$sheet['{http://schemas.openxmlformats.org/officeDocument/2006/relationships}id'];
                $this->sheets[] = ['name'=>$name,'rId'=>$rId];
            }
        }

        // relationships
        $rels = 'xl/_rels/workbook.xml.rels';
        $relsArr = [];
        if (($idx = $zip->locateName($rels)) !== false) {
            $xml = $zip->getFromIndex($idx);
            $s = simplexml_load_string($xml);
            foreach ($s->Relationship as $rel) {
                $relsArr[(string)$rel['Id']] = (string)$rel['Target'];
            }
        }

        // load first sheet by default
        if (count($this->sheets) > 0) {
            $first = $this->sheets[0];
            if (isset($relsArr[$first['rId']]) && $relsArr[$first['rId']] !== '') {
                $sheetPath = 'xl/' . ltrim($relsArr[$first['rId']], '/');
            } else {
                // fallback to common worksheets path if relationship id not found
                $sheetPath = 'xl/worksheets/sheet1.xml';
            }
            if (($idx = $zip->locateName($sheetPath)) !== false) {
                $xml = $zip->getFromIndex($idx);
                $this->xml[0] = simplexml_load_string($xml);
            }
        }

        $zip->close();
        return true;
    }

    private function getStringFromSI($si) {
        // handle text nodes and rich text
        if (isset($si->t)) return (string)$si->t;
        $s = '';
        if (isset($si->r)) {
            foreach ($si->r as $r) {
                $s .= (string)$r->t;
            }
        }
        return $s;
    }

    public function rows() {
        $out = [];
        if (!isset($this->xml[0])) return $out;
        $sheet = $this->xml[0];
        $ns = $sheet->getNamespaces(true);
        foreach ($sheet->sheetData->row as $r) {
            $row = [];
            foreach ($r->c as $c) {
                $v = '';
                $t = (string)$c['t'];
                if (isset($c->v)) {
                    $v = (string)$c->v;
                    if ($t === 's') {
                        $idx = (int)$v;
                        $v = $this->workbook['sharedStrings'][$idx] ?? '';
                    }
                }
                $row[] = $v;
            }
            $out[] = $row;
        }
        return $out;
    }
}
