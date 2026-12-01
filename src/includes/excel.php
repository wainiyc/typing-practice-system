<?php
/**
 * 极简 Excel(xlsx) 读写：不依赖 Composer / PhpSpreadsheet
 */

/** 去掉 XML 命名空间，便于 SimpleXML 直接取值 */
function xlsx_strip_ns($xml)
{
    $xml = preg_replace('/\sxmlns(:\w+)?="[^"]*"/', '', $xml);
    $xml = preg_replace('/<(\/?)(\w+):/', '<$1', $xml);
    return $xml;
}

function xlsx_si_text($si)
{
    if (isset($si->t)) {
        return (string) $si->t;
    }
    $s = '';
    if (isset($si->r)) {
        foreach ($si->r as $r) {
            $s .= (string) $r->t;
        }
    }
    return $s;
}

/** A1 → 0 基列号 */
function xlsx_col_index($ref)
{
    if (!preg_match('/^([A-Z]+)/', strtoupper($ref), $m)) {
        return 0;
    }
    $letters = $m[1];
    $n = 0;
    for ($i = 0; $i < strlen($letters); $i++) {
        $n = $n * 26 + (ord($letters[$i]) - 64);
    }
    return $n - 1;
}

/** 0 基列号 → 字母 */
function xlsx_col_letter($index)
{
    $index = (int) $index;
    $s = '';
    do {
        $s = chr(65 + ($index % 26)) . $s;
        $index = (int) floor($index / 26) - 1;
    } while ($index >= 0);
    return $s;
}

/**
 * 读取表格文件（xlsx / csv）为二维数组
 * @return array ['rows' => [...]] 或 ['error' => '...']
 */
function xlsx_read_rows($path)
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

    if ($ext === 'csv') {
        $fp = fopen($path, 'r');
        if (!$fp) { return array('error' => '无法读取文件'); }
        $rows = array();
        while (($line = fgetcsv($fp)) !== false) {
            $cells = array();
            foreach ($line as $c) {
                $c = trim((string) $c);
                if (!mb_check_encoding($c, 'UTF-8')) {
                    $c = mb_convert_encoding($c, 'UTF-8', 'GBK');
                }
                $cells[] = $c;
            }
            $rows[] = $cells;
        }
        fclose($fp);
        return array('rows' => $rows);
    }

    if (!class_exists('ZipArchive')) {
        return array('error' => '服务器未开启 ZipArchive 扩展，无法读取 xlsx');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return array('error' => '无法打开文件，请确认是 xlsx 格式');
    }

    $shared = array();
    $ss = $zip->getFromName('xl/sharedStrings.xml');
    if ($ss !== false) {
        $xml = @simplexml_load_string(xlsx_strip_ns($ss));
        if ($xml) {
            foreach ($xml->si as $si) {
                $shared[] = xlsx_si_text($si);
            }
        }
    }

    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($sheet === false) {
        for ($i = 1; $i <= 10; $i++) {
            $s = $zip->getFromName('xl/worksheets/sheet' . $i . '.xml');
            if ($s !== false) { $sheet = $s; break; }
        }
    }
    $zip->close();

    if ($sheet === false) {
        return array('error' => '文件里没有找到工作表');
    }
    $xml = @simplexml_load_string(xlsx_strip_ns($sheet));
    if (!$xml) {
        return array('error' => '文件内容无法解析');
    }

    $rows = array();
    if (isset($xml->sheetData->row)) {
        foreach ($xml->sheetData->row as $row) {
            $cells = array();
            $maxCol = -1;
            if (isset($row->c)) {
                foreach ($row->c as $c) {
                    $ref = (string) $c['r'];
                    $col = xlsx_col_index($ref);
                    $t = (string) $c['t'];
                    if ($t === 's') {
                        $idx = (int) $c->v;
                        $val = isset($shared[$idx]) ? $shared[$idx] : '';
                    } elseif ($t === 'inlineStr') {
                        $val = isset($c->is->t) ? (string) $c->is->t : '';
                    } else {
                        $val = (string) $c->v;
                    }
                    $cells[$col] = trim($val);
                    if ($col > $maxCol) { $maxCol = $col; }
                }
            }
            $line = array();
            for ($i = 0; $i <= $maxCol; $i++) {
                $line[] = isset($cells[$i]) ? $cells[$i] : '';
            }
            $rows[] = $line;
        }
    }
    return array('rows' => $rows);
}

/**
 * 输出 xlsx 下载
 * @param array  $rows    二维数组，第一行作为表头（加粗底色）
 * @param string $filename 下载文件名
 * @param string $sheetName 工作表名
 */
function xlsx_send($rows, $filename, $sheetName = 'Sheet1')
{
    if (!class_exists('ZipArchive')) {
        header('Content-Type: text/plain; charset=utf-8');
        echo '服务器未开启 ZipArchive 扩展，无法导出 Excel，请联系管理员。';
        exit;
    }
    $sheetName = preg_replace('/[\\\\\/\?\*\[\]:]/', '', $sheetName);
    if ($sheetName === '') { $sheetName = 'Sheet1'; }

    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
           . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
           . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
           . '<sheetData>';

    $r = 0;
    foreach ($rows as $row) {
        $r++;
        $sheet .= '<row r="' . $r . '">';
        $c = 0;
        foreach ($row as $val) {
            $ref = xlsx_col_letter($c) . $r;
            $style = ($r === 1) ? '1' : '2';
            $text = (string) $val;
            $sheet .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">'
                    . htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</t></is></c>';
            $c++;
        }
        $sheet .= '</row>';
    }
    $sheet .= '</sheetData></worksheet>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . htmlspecialchars($sheetName, ENT_QUOTES | ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2">'
        . '<font><sz val="11"/><color theme="1"/><name val="宋体"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FF1B4B8F"/><name val="宋体"/></font>'
        . '</fonts>'
        . '<fills count="3">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFEDF4FF"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="3">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        header('Content-Type: text/plain; charset=utf-8');
        echo '导出失败：无法创建临时文件';
        exit;
    }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/styles.xml', $styles);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->close();

    $ascii = 'export-' . date('YmdHis') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: no-store');
    readfile($tmp);
    @unlink($tmp);
    exit;
}
