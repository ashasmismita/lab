<?php
class SimpleXLSX {
    private $rows = [];
    public static function parse($filename){
        $xlsx = new self();
        if ($xlsx->_parse($filename)) return $xlsx;
        return false;
    }
    public function rows($i=0){ return $this->rows[$i] ?? []; }
    private function _parse($filename){
        if (!class_exists('ZipArchive')) return false;
        $zip = new ZipArchive();
        if ($zip->open($filename) !== true) return false;
        $sheetXML = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (!$sheetXML) return false;
        $xml = simplexml_load_string($sheetXML);
        $rows = [];
        foreach($xml->sheetData->row as $row){
            $r = [];
            foreach($row->c as $c){
                $v = (string)$c->v;
                $r[] = $v;
            }
            $rows[] = $r;
        }
        $this->rows[0] = $rows;
        $zip->close();
        return true;
    }
}
