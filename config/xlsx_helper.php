<?php
/**
 * Pont Pont Handbag Shop - Pure-PHP XLSX (Excel) Generator with Embedded Images
 *
 * Generates standard OpenXML (.xlsx) workbooks containing product details,
 * color variants, categories, and embedded bag images (PNG/JPEG/GIF) inside cells.
 * Works with PHP ZipArchive when available, or falls back to a built-in pure-PHP ZIP writer.
 */

if (!function_exists('xlsxXmlEscape')) {
    /**
     * Escape text for XML 1.0 and strip disallowed control characters.
     */
    function xlsxXmlEscape($value) {
        $str = (string)$value;
        // Strip XML 1.0 illegal control characters (keep \t, \n, \r)
        $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $str);
        if ($str === null) {
            $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$value);
        }
        return htmlspecialchars((string)$str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('xlsxColLetter')) {
    /**
     * Convert 0-based column index to Excel column letters (0 => A, 25 => Z, 26 => AA).
     */
    function xlsxColLetter($index) {
        $index = (int)$index;
        $letter = '';
        while ($index >= 0) {
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = intdiv($index, 26) - 1;
        }
        return $letter;
    }
}

if (!function_exists('xlsxPackZipToFile')) {
    /**
     * Package string entries and on-disk file entries directly into a temporary ZIP (.xlsx) file.
     * Streams disk files without loading large videos into PHP memory.
     */
    function xlsxPackZipToFile($entries, $fileEntries = []) {
        $tmpFile = tempnam(sys_get_temp_dir(), 'pp_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Unable to create temporary XLSX file.');
        }

        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($tmpFile, ZipArchive::OVERWRITE) === true) {
                foreach ($entries as $name => $content) {
                    $zip->addFromString($name, $content);
                }
                foreach ($fileEntries as $name => $diskPath) {
                    if (is_file($diskPath) && is_readable($diskPath)) {
                        $zip->addFile($diskPath, $name);
                        if (defined('ZipArchive::CM_STORE') && method_exists($zip, 'setCompressionName')) {
                            $zip->setCompressionName($name, ZipArchive::CM_STORE);
                        }
                    }
                }
                $zip->close();
                if (is_file($tmpFile) && filesize($tmpFile) > 0) {
                    return $tmpFile;
                }
            }
        }

        // Pure-PHP streaming ZIP builder fallback (DEFLATE for XML/rels, STORE for pre-compressed media)
        $fh = fopen($tmpFile, 'wb');
        if ($fh === false) {
            @unlink($tmpFile);
            throw new RuntimeException('Unable to open temporary XLSX file for writing.');
        }

        $hasDeflate = function_exists('gzdeflate');
        $centralDir = '';
        $offset = 0;
        $entryCount = 0;

        $dosTime = (12 << 11) | (0 << 5) | 0;
        $dosDate = ((2026 - 1980) << 9) | (12 << 5) | 6;

        $writeCentralRecord = static function ($name, $method, $crc, $compSize, $uncompSize, $relOffset) use (&$centralDir, $dosTime, $dosDate) {
            $nameLen = strlen($name);
            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50, 20, 20, 0x0800, $method, $dosTime, $dosDate,
                $crc, $compSize, $uncompSize, $nameLen,
                0, 0, 0, 0, 0, $relOffset
            ) . $name;
        };

        foreach ($entries as $name => $content) {
            $name = str_replace('\\', '/', ltrim((string)$name, '/'));
            $rawData = (string)$content;
            $uncompressedSize = strlen($rawData);
            $crc = crc32($rawData) & 0xFFFFFFFF;

            $isMedia = (strpos($name, 'xl/media/') === 0);
            if ($hasDeflate && !$isMedia && $uncompressedSize > 0) {
                $payload = gzdeflate($rawData, 6);
                $method = 8;
            } else {
                $payload = $rawData;
                $method = 0;
            }
            $compressedSize = strlen($payload);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50, 20, 0x0800, $method, $dosTime, $dosDate,
                $crc, $compressedSize, $uncompressedSize, $nameLen, 0
            );
            fwrite($fh, $localHeader . $name . $payload);
            $writeCentralRecord($name, $method, $crc, $compressedSize, $uncompressedSize, $offset);
            $offset += strlen($localHeader) + $nameLen + $compressedSize;
            $entryCount++;
        }

        foreach ($fileEntries as $name => $diskPath) {
            if (!is_file($diskPath) || !is_readable($diskPath)) {
                continue;
            }
            $name = str_replace('\\', '/', ltrim((string)$name, '/'));
            $size = (int)filesize($diskPath);
            $crcHex = hash_file('crc32b', $diskPath);
            $crc = $crcHex ? (hexdec($crcHex) & 0xFFFFFFFF) : 0;
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50, 20, 0x0800, 0, $dosTime, $dosDate,
                $crc, $size, $size, $nameLen, 0
            );
            fwrite($fh, $localHeader . $name);

            $srcFh = fopen($diskPath, 'rb');
            if ($srcFh !== false) {
                while (!feof($srcFh)) {
                    $buf = fread($srcFh, 1048576);
                    if ($buf !== false && $buf !== '') {
                        fwrite($fh, $buf);
                    }
                }
                fclose($srcFh);
            }

            $writeCentralRecord($name, 0, $crc, $size, $size, $offset);
            $offset += strlen($localHeader) + $nameLen + $size;
            $entryCount++;
        }

        $centralSize = strlen($centralDir);
        $endRecord = pack(
            'VvvvvVVv',
            0x06054b50, 0, 0, $entryCount, $entryCount, $centralSize, $offset, 0
        );
        fwrite($fh, $centralDir . $endRecord);
        fclose($fh);

        return $tmpFile;
    }
}

if (!function_exists('xlsxPackZip')) {
    /**
     * Backward-compatible wrapper returning ZIP binary string.
     */
    function xlsxPackZip($entries, $fileEntries = []) {
        $tmpFile = xlsxPackZipToFile($entries, $fileEntries);
        $bytes = @file_get_contents($tmpFile);
        @unlink($tmpFile);
        return $bytes !== false ? $bytes : '';
    }
}

if (!function_exists('xlsxExtractZipToCallbacks')) {
    /**
     * Read entries from a ZIP file and invoke $onEntry($entryName, $tempFilePathOrBytes, $isTempFile)
     * Uses ZipArchive when available, with a pure-PHP ZIP central-directory parser fallback.
     */
    function xlsxReadZipEntries($zipFilePath, callable $onEntry) {
        if (!is_file($zipFilePath) || !is_readable($zipFilePath)) {
            throw new RuntimeException('ZIP ဖိုင် ဖတ်ယူ၍ မရပါ။');
        }

        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($zipFilePath) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = $zip->getNameIndex($i);
                    if ($name === false || substr($name, -1) === '/') {
                        continue;
                    }
                    $stream = $zip->getStream($name);
                    if ($stream !== false) {
                        $tmpOut = tempnam(sys_get_temp_dir(), 'pp_unzip_');
                        $outFh = $tmpOut ? fopen($tmpOut, 'wb') : false;
                        if ($outFh) {
                            while (!feof($stream)) {
                                $buf = fread($stream, 1048576);
                                if ($buf !== false && $buf !== '') {
                                    fwrite($outFh, $buf);
                                }
                            }
                            fclose($outFh);
                            fclose($stream);
                            try {
                                $onEntry($name, $tmpOut);
                            } finally {
                                @unlink($tmpOut);
                            }
                        } else {
                            fclose($stream);
                        }
                    }
                }
                $zip->close();
                return;
            }
        }

        // Pure-PHP ZIP reader fallback (Central Directory + Local File Header)
        $fh = fopen($zipFilePath, 'rb');
        if ($fh === false) {
            throw new RuntimeException('ZIP ဖိုင် ဖွင့်၍ မရပါ။');
        }
        $fileSize = filesize($zipFilePath);
        $tailLen = min(65557, $fileSize);
        fseek($fh, $fileSize - $tailLen);
        $tail = fread($fh, $tailLen);
        $eocdPos = strrpos($tail, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            fclose($fh);
            throw new RuntimeException('ZIP ဖိုင် Format မမှန်ကန်ပါ။');
        }
        $eocd = unpack('Vsig/vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($tail, $eocdPos, 22));
        $cdOffset = $eocd['cdOffset'];
        $totalEntries = $eocd['totalEntries'];

        fseek($fh, $cdOffset);
        $cdData = ($eocd['cdSize'] > 0) ? fread($fh, $eocd['cdSize']) : '';
        $pos = 0;
        for ($i = 0; $i < $totalEntries && $pos + 46 <= strlen($cdData); $i++) {
            $hdr = unpack('Vsig/vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOffset', substr($cdData, $pos, 46));
            if ($hdr['sig'] !== 0x02014b50) {
                break;
            }
            $pos += 46;
            $name = substr($cdData, $pos, $hdr['nameLen']);
            $pos += $hdr['nameLen'] + $hdr['extraLen'] + $hdr['commentLen'];
            if (substr($name, -1) === '/') {
                continue;
            }

            fseek($fh, $hdr['localOffset']);
            $lh = unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', fread($fh, 30));
            if ($lh['sig'] !== 0x04034b50) {
                continue;
            }
            fseek($fh, $hdr['localOffset'] + 30 + $lh['nameLen'] + $lh['extraLen']);

            $compSize = $hdr['compSize'];
            $method = $hdr['method'];
            $tmpOut = tempnam(sys_get_temp_dir(), 'pp_unzip_');
            if (!$tmpOut) {
                continue;
            }

            if ($method === 0) {
                $outFh = fopen($tmpOut, 'wb');
                $rem = $compSize;
                while ($rem > 0 && !feof($fh)) {
                    $chunk = fread($fh, min(1048576, $rem));
                    if ($chunk === false || $chunk === '') break;
                    fwrite($outFh, $chunk);
                    $rem -= strlen($chunk);
                }
                fclose($outFh);
            } elseif ($method === 8 && function_exists('gzinflate')) {
                $compBytes = ($compSize > 0) ? fread($fh, $compSize) : '';
                $raw = ($compBytes !== '') ? @gzinflate($compBytes) : '';
                if ($raw === false) {
                    @unlink($tmpOut);
                    continue;
                }
                file_put_contents($tmpOut, $raw);
            } else {
                @unlink($tmpOut);
                continue;
            }

            try {
                $onEntry($name, $tmpOut);
            } finally {
                @unlink($tmpOut);
            }
        }
        fclose($fh);
    }
}

if (!function_exists('prepareProductImageForXlsx')) {
    /**
     * Load, validate, and optimize a product/color image into Excel-compatible bytes (jpg/png/gif).
     * Returns ['ext' => 'jpg'|'png'|'gif', 'bytes' => string, 'width' => int, 'height' => int] or null.
     */
    function prepareProductImageForXlsx($imgPathOrUrl, $projectRoot, &$cache = []) {
        $src = trim((string)$imgPathOrUrl);
        if ($src === '') {
            return null;
        }
        if (array_key_exists($src, $cache)) {
            return $cache[$src];
        }

        $rawBytes = null;

        // 1. Base64 data URI
        if (preg_match('#^data:image/(png|jpe?g|gif|webp);base64,(.+)$#is', $src, $m)) {
            $decoded = base64_decode($m[2], true);
            if ($decoded !== false && $decoded !== '') {
                $rawBytes = $decoded;
            }
        } else {
            // 2. Map local domain URLs (pontpontbagshop.com / fgk.ije.mybluehost.me) directly to local disk
            $localCandidate = $src;
            if (preg_match('#^https?://([^/]+)/(assets/.+)$#i', $src, $um)) {
                $host = strtolower($um[1]);
                if (in_array($host, ['pontpontbagshop.com', 'www.pontpontbagshop.com', 'fgk.ije.mybluehost.me'], true)) {
                    $localCandidate = $um[2];
                }
            }

            if (!preg_match('#^https?://#i', $localCandidate)) {
                $relPath = ltrim(str_replace('\\', '/', $localCandidate), '/');
                // Strip query string if any
                $relPath = strtok($relPath, '?');
                $assetsRoot = realpath($projectRoot . '/assets');
                $fullPath = realpath($projectRoot . '/' . $relPath);
                if ($assetsRoot && $fullPath && strpos($fullPath, $assetsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($fullPath)) {
                    $data = @file_get_contents($fullPath);
                    if ($data !== false && $data !== '') {
                        $rawBytes = $data;
                    }
                }
            } elseif (function_exists('isSafeExternalUrl') && function_exists('makeHttpRequest') && isSafeExternalUrl($src)) {
                // 3. Safe remote URL fallback
                $res = makeHttpRequest($src, 'GET', ['Accept' => 'image/*'], null, 6);
                if ($res['status'] >= 200 && $res['status'] < 300 && !empty($res['body'])) {
                    $rawBytes = $res['body'];
                }
            }
        }

        if ($rawBytes === null || $rawBytes === '') {
            $cache[$src] = null;
            return null;
        }

        $info = @getimagesizefromstring($rawBytes);
        if (!$info || empty($info[0]) || empty($info[1])) {
            $cache[$src] = null;
            return null;
        }

        $origW = (int)$info[0];
        $origH = (int)$info[1];
        $imgType = (int)$info[2];

        $extMap = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_GIF  => 'gif',
        ];
        $ext = $extMap[$imgType] ?? null;

        // Resize large images (> 480px) or convert WebP using GD so the Excel workbook stays crisp & lightweight
        $maxDim = 480;
        $needsConvert = ($ext === null); // e.g., WebP -> JPEG/PNG
        $needsResize = ($origW > $maxDim || $origH > $maxDim || strlen($rawBytes) > 250000);

        if (($needsConvert || $needsResize) && function_exists('imagecreatefromstring')) {
            $gdSrc = @imagecreatefromstring($rawBytes);
            if ($gdSrc !== false) {
                $scale = min(1.0, $maxDim / max($origW, $origH));
                $newW = max(1, (int)round($origW * $scale));
                $newH = max(1, (int)round($origH * $scale));

                $gdDst = imagecreatetruecolor($newW, $newH);
                if ($gdDst !== false) {
                    // Fill white background when converting to JPEG so transparent PNGs/WebPs don't turn black
                    $usePng = ($imgType === IMAGETYPE_PNG && strlen($rawBytes) <= 400000 && $newW <= 480 && $newH <= 480);
                    if ($usePng) {
                        imagealphablending($gdDst, false);
                        imagesavealpha($gdDst, true);
                        $transparent = imagecolorallocatealpha($gdDst, 255, 255, 255, 127);
                        imagefilledrectangle($gdDst, 0, 0, $newW, $newH, $transparent);
                    } else {
                        $white = imagecolorallocate($gdDst, 255, 255, 255);
                        imagefilledrectangle($gdDst, 0, 0, $newW, $newH, $white);
                    }

                    imagecopyresampled($gdDst, $gdSrc, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

                    ob_start();
                    if ($usePng) {
                        imagepng($gdDst, null, 6);
                        $outExt = 'png';
                    } else {
                        imagejpeg($gdDst, null, 84);
                        $outExt = 'jpg';
                    }
                    $optimizedBytes = ob_get_clean();
                    imagedestroy($gdDst);
                    imagedestroy($gdSrc);

                    if ($optimizedBytes !== false && $optimizedBytes !== '') {
                        $result = [
                            'ext'    => $outExt,
                            'bytes'  => $optimizedBytes,
                            'width'  => $newW,
                            'height' => $newH,
                        ];
                        $cache[$src] = $result;
                        return $result;
                    }
                } else {
                    imagedestroy($gdSrc);
                }
            }
        }

        if ($ext === null) {
            // Unsupported format (e.g. WebP without GD)
            $cache[$src] = null;
            return null;
        }

        $result = [
            'ext'    => $ext,
            'bytes'  => $rawBytes,
            'width'  => $origW,
            'height' => $origH,
        ];
        $cache[$src] = $result;
        return $result;
    }
}

if (!function_exists('resolveHoverVideoForXlsx')) {
    /**
     * Resolve local hover video file for embedding inside .xlsx archive and build clickable URL.
     *
     * @param string $videoSrc
     * @param string $projectRoot
     * @param string $shopBaseUrl
     * @return array|null ['liveUrl' => string, 'diskPath' => string|null, 'ext' => string|null, 'filename' => string|null, 'size' => int]
     */
    function resolveHoverVideoForXlsx($videoSrc, $projectRoot, $shopBaseUrl = 'https://pontpontbagshop.com') {
        $src = trim((string)$videoSrc);
        if ($src === '') {
            return null;
        }
        $shopBaseUrl = rtrim($shopBaseUrl, '/');
        $localCandidate = $src;
        $liveUrl = $src;

        if (preg_match('#^https?://([^/]+)/(assets/.+)$#i', $src, $m)) {
            $host = strtolower($m[1]);
            if (in_array($host, ['pontpontbagshop.com', 'www.pontpontbagshop.com', 'fgk.ije.mybluehost.me'], true)) {
                $localCandidate = $m[2];
            }
        } elseif (!preg_match('#^https?://#i', $src)) {
            $liveUrl = $shopBaseUrl . '/' . ltrim($src, '/');
        }

        $diskPath = null;
        $ext = null;
        $filename = null;
        $size = 0;

        if (!preg_match('#^https?://#i', $localCandidate)) {
            $relPath = strtok(ltrim(str_replace('\\', '/', $localCandidate), '/'), '?');
            $videosRoot = realpath($projectRoot . '/assets/uploads/videos');
            $fullPath = realpath($projectRoot . '/' . $relPath);
            if ($videosRoot && $fullPath && strpos($fullPath, $videosRoot . DIRECTORY_SEPARATOR) === 0 && is_file($fullPath)) {
                $candExt = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
                if (in_array($candExt, ['mp4', 'webm', 'mov'], true)) {
                    $diskPath = $fullPath;
                    $ext = $candExt;
                    $filename = basename($fullPath);
                    $size = (int)filesize($fullPath);
                }
            }
        }

        return [
            'liveUrl'  => $liveUrl,
            'diskPath' => $diskPath,
            'ext'      => $ext,
            'filename' => $filename,
            'size'     => $size,
        ];
    }
}

if (!function_exists('xlsxBuildWorksheetXml')) {
    /**
     * Build a single worksheet XML string (`xl/worksheets/sheet{n}.xml`).
     *
     * @param array $columns [['width' => float], ...]
     * @param array $rows [['height' => float|null, 'cells' => [['type' => 's'|'n', 'value' => mixed, 'style' => int], ...]], ...]
     * @param bool $hasDrawing
     * @param string|null $autoFilterRef e.g. 'A1:W15'
     * @param array $hyperlinks [['ref' => 'S2', 'rId' => 'rId2'], ...]
     * @param string $drawingRelId
     * @return string
     */
    function xlsxBuildWorksheetXml($columns, $rows, $hasDrawing = false, $autoFilterRef = null, $hyperlinks = [], $drawingRelId = 'rId1') {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        $xml .= '<sheetFormatPr defaultRowHeight="20"/>';

        if (!empty($columns)) {
            $xml .= '<cols>';
            foreach ($columns as $idx => $col) {
                $colNum = $idx + 1;
                $width = number_format((float)($col['width'] ?? 15), 2, '.', '');
                $xml .= "<col min=\"{$colNum}\" max=\"{$colNum}\" width=\"{$width}\" customWidth=\"1\"/>";
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $htAttr = '';
            if (!empty($row['height'])) {
                $ht = number_format((float)$row['height'], 2, '.', '');
                $htAttr = " ht=\"{$ht}\" customHeight=\"1\"";
            }
            $xml .= "<row r=\"{$rowNum}\"{$htAttr}>";
            foreach ($row['cells'] as $cIdx => $cell) {
                $ref = xlsxColLetter($cIdx) . $rowNum;
                $style = (int)($cell['style'] ?? 0);
                $type = $cell['type'] ?? 's';
                $val = $cell['value'] ?? '';

                if ($type === 'n' && $val !== '' && $val !== null && is_numeric($val)) {
                    $numVal = 0 + $val;
                    $xml .= "<c r=\"{$ref}\" s=\"{$style}\"><v>{$numVal}</v></c>";
                } else {
                    $escaped = xlsxXmlEscape($val);
                    $xml .= "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$style}\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';

        if ($autoFilterRef) {
            $xml .= '<autoFilter ref="' . xlsxXmlEscape($autoFilterRef) . '"/>';
        }
        if (!empty($hyperlinks)) {
            $xml .= '<hyperlinks>';
            foreach ($hyperlinks as $hl) {
                $ref = xlsxXmlEscape($hl['ref']);
                $rId = xlsxXmlEscape($hl['rId']);
                $xml .= "<hyperlink ref=\"{$ref}\" r:id=\"{$rId}\"/>";
            }
            $xml .= '</hyperlinks>';
        }
        if ($hasDrawing) {
            $xml .= '<drawing r:id="' . xlsxXmlEscape($drawingRelId) . '"/>';
        }
        $xml .= '</worksheet>';
        return $xml;
    }
}

if (!function_exists('xlsxBuildDrawingXml')) {
    /**
     * Build `xl/drawings/drawing{n}.xml` and its `.rels` for images anchored inside column A cells.
     *
     * @param array $placements [['rowIdx0' => int, 'colIdx0' => int, 'mediaId' => string, 'width' => int, 'height' => int, 'name' => string], ...]
     * @param array $mediaFiles ['mediaId' => ['filename' => 'image1.jpg', ...]]
     * @return array ['xml' => string, 'rels' => string]
     */
    function xlsxBuildDrawingXml($placements, $mediaFiles) {
        $emuPerPx = 9525;
        $cellW = 124; // ~Col width 17 in pixels
        $cellH = 104; // ~Row height 78pt in pixels
        $maxW = 110;
        $maxH = 92;

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        $ridMap = [];
        $ridCounter = 1;
        $picId = 1;

        foreach ($placements as $pl) {
            $mId = $pl['mediaId'];
            if (!isset($mediaFiles[$mId])) {
                continue;
            }
            if (!isset($ridMap[$mId])) {
                $rId = 'rId' . $ridCounter++;
                $ridMap[$mId] = $rId;
                $target = '../media/' . $mediaFiles[$mId]['filename'];
                $rels .= "<Relationship Id=\"{$rId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/image\" Target=\"{$target}\"/>";
            } else {
                $rId = $ridMap[$mId];
            }

            $origW = max(1, (int)$pl['width']);
            $origH = max(1, (int)$pl['height']);
            $scale = min($maxW / $origW, $maxH / $origH);
            $drawW = max(1, (int)round($origW * $scale));
            $drawH = max(1, (int)round($origH * $scale));

            $colOffPx = max(2, (int)floor(($cellW - $drawW) / 2));
            $rowOffPx = max(2, (int)floor(($cellH - $drawH) / 2));

            $fromColOff = $colOffPx * $emuPerPx;
            $fromRowOff = $rowOffPx * $emuPerPx;
            $toColOff = ($colOffPx + $drawW) * $emuPerPx;
            $toRowOff = ($rowOffPx + $drawH) * $emuPerPx;

            $col = (int)$pl['colIdx0'];
            $row = (int)$pl['rowIdx0'];
            $picName = xlsxXmlEscape($pl['name'] ?? ('Bag_' . $picId));

            $xml .= '<xdr:twoCellAnchor editAs="oneCell">';
            $xml .= "<xdr:from><xdr:col>{$col}</xdr:col><xdr:colOff>{$fromColOff}</xdr:colOff><xdr:row>{$row}</xdr:row><xdr:rowOff>{$fromRowOff}</xdr:rowOff></xdr:from>";
            $xml .= "<xdr:to><xdr:col>{$col}</xdr:col><xdr:colOff>{$toColOff}</xdr:colOff><xdr:row>{$row}</xdr:row><xdr:rowOff>{$toRowOff}</xdr:rowOff></xdr:to>";
            $xml .= '<xdr:pic>';
            $xml .= "<xdr:nvPicPr><xdr:cNvPr id=\"{$picId}\" name=\"{$picName}\"/><xdr:cNvPicPr><a:picLocks noChangeAspect=\"1\"/></xdr:cNvPicPr></xdr:nvPicPr>";
            $xml .= "<xdr:blipFill><a:blip xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\" r:embed=\"{$rId}\"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>";
            $xml .= '<xdr:spPr><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>';
            $xml .= '</xdr:pic>';
            $xml .= '<xdr:clientData/>';
            $xml .= '</xdr:twoCellAnchor>';
            $picId++;
        }

        $xml .= '</xdr:wsDr>';
        $rels .= '</Relationships>';

        return ['xml' => $xml, 'rels' => $rels];
    }
}

if (!function_exists('buildProductsExcelBackupXlsx')) {
    /**
     * Build the full Products Backup .xlsx binary with embedded bag photos.
     *
     * Sheets:
     * 1. Products (with main bag image embedded in Column A)
     * 2. Color Variants (with each color variant bag image embedded in Column A)
     * 3. Categories & Summary
     *
     * @param array $products Normalized products list
     * @param array $categories Categories list
     * @param array $meta ['exportedAtLocal' => string, 'exportedBy' => string]
     * @param string $projectRoot Absolute path to project root
     * @return array ['bytes' => string, 'stats' => array]
     */
    function buildProductsExcelBackupXlsx($products, $categories, $meta, $projectRoot, $shopBaseUrl = 'https://pontpontbagshop.com', $options = []) {
        $localMediaLinks = !empty($options['localMediaLinks']);
        $imageCache = [];
        $mediaFiles = []; // key => ['filename' => ..., 'ext' => ..., 'bytes' => ..., 'width' => ..., 'height' => ...]
        $mediaCounter = 1;
        $rawImageFiles = []; // 'images/<basename>' => absolute disk path
        $videoFiles = []; // realpath => ['archivePath' => ..., 'diskPath' => ..., 'ext' => ..., 'filename' => ...]
        $videoCounter = 1;
        $usedExts = [];

        $registerRawImageFile = static function ($imgSrc) use ($projectRoot, &$rawImageFiles) {
            $src = trim((string)$imgSrc);
            if ($src === '') return;
            $localCandidate = $src;
            if (preg_match('#^https?://([^/]+)/(assets/.+)$#i', $src, $um)) {
                $host = strtolower($um[1]);
                if (in_array($host, ['pontpontbagshop.com', 'www.pontpontbagshop.com', 'fgk.ije.mybluehost.me'], true)) {
                    $localCandidate = $um[2];
                }
            }
            if (!preg_match('#^https?://#i', $localCandidate)) {
                $relPath = strtok(ltrim(str_replace('\\', '/', $localCandidate), '/'), '?');
                $assetsRoot = realpath($projectRoot . '/assets');
                $fullPath = realpath($projectRoot . '/' . $relPath);
                if ($assetsRoot && $fullPath && strpos($fullPath, $assetsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($fullPath)) {
                    $rawImageFiles['images/' . basename($fullPath)] = $fullPath;
                }
            }
        };

        $registerMedia = static function ($imgSrc) use ($projectRoot, &$imageCache, &$mediaFiles, &$mediaCounter, &$usedExts) {
            $img = prepareProductImageForXlsx($imgSrc, $projectRoot, $imageCache);
            if (!$img) {
                return null;
            }
            $hashKey = md5($img['bytes']);
            if (!isset($mediaFiles[$hashKey])) {
                $ext = $img['ext'];
                $usedExts[$ext] = true;
                $mediaFiles[$hashKey] = [
                    'filename' => 'image' . $mediaCounter++ . '.' . $ext,
                    'ext'      => $ext,
                    'bytes'    => $img['bytes'],
                    'width'    => $img['width'],
                    'height'   => $img['height'],
                ];
            }
            return $hashKey;
        };

        // ------------------------------------------------------------------
        // SHEET 1: PRODUCTS (with main bag image in Column A)
        // ------------------------------------------------------------------
        $s1Cols = [
            ['width' => 17],  // A: Bag Photo
            ['width' => 23],  // B: Product ID
            ['width' => 22],  // C: Product Code
            ['width' => 26],  // D: Name (En)
            ['width' => 30],  // E: Name (Mm)
            ['width' => 16],  // F: Category
            ['width' => 20],  // G: Category (Mm)
            ['width' => 14],  // H: Price (Ks)
            ['width' => 16],  // I: Original Price (Ks)
            ['width' => 17],  // J: Wholesale Price (Ks)
            ['width' => 16],  // K: Brand / Badge
            ['width' => 13],  // L: Out Of Stock
            ['width' => 13],  // M: Is Promotion
            ['width' => 15],  // N: Promo End Date
            ['width' => 22],  // O: Material
            ['width' => 18],  // P: Dimensions
            ['width' => 36],  // Q: Colors & Codes
            ['width' => 42],  // R: Image Path / URL
            ['width' => 42],  // S: Hover Video URL
            ['width' => 36],  // T: Description (En)
            ['width' => 40],  // U: Description (Mm)
            ['width' => 10],  // V: Rating
            ['width' => 13],  // W: Reviews Count
        ];

        $s1Headers = [
            'Bag Photo (ပုံ)', 'Product ID', 'Product Code', 'Name (En)', 'Name (Mm)',
            'Category', 'Category (Mm)', 'Price (Ks)', 'Original Price (Ks)', 'Wholesale Price (Ks)',
            'Brand / Badge', 'Out Of Stock', 'Is Promotion', 'Promo End Date',
            'Material', 'Dimensions', 'Colors & Codes', 'Image Path / URL', 'Hover Video URL',
            'Description (En)', 'Description (Mm)', 'Rating', 'Reviews Count'
        ];

        $s1Rows = [];
        $s1Rows[] = [
            'height' => 28,
            'cells'  => array_map(static function ($h) {
                return ['type' => 's', 'value' => $h, 'style' => 1];
            }, $s1Headers)
        ];

        $s1Placements = [];
        $s1Hyperlinks = [];
        $s1ExternalRels = [];
        $s1RelCounter = 2; // rId1 reserved for drawing1.xml when present
        $s2Placements = [];
        $s3Placements = [];
        $s3Hyperlinks = [];
        $s3ExternalRels = [];
        $s3RelCounter = 2; // rId1 reserved for drawing3.xml when present

        // ------------------------------------------------------------------
        // SHEET 3 PRE-HEADER: HOVER VIDEOS (embedded + clickable links)
        // ------------------------------------------------------------------
        $s3VidCols = [
            ['width' => 17], // A: Bag Photo
            ['width' => 23], // B: Product ID
            ['width' => 20], // C: Product Code
            ['width' => 30], // D: Product Name (Mm)
            ['width' => 34], // E: Clickable Video Link
            ['width' => 46], // F: Original Video Path / URL
            ['width' => 36], // G: Embedded File inside XLSX ZIP
            ['width' => 14], // H: File Size
        ];
        $s3VidHeaders = [
            'Bag Photo (ပုံ)', 'Product ID', 'Product Code', 'Product Name (Mm)',
            'Video Link (နှိပ်၍ ကြည့်ရန်)', 'Original Video Path / URL', 'Backup File in XLSX', 'File Size'
        ];
        $s3VidRows = [];
        $s3VidRows[] = [
            'height' => 28,
            'cells'  => array_map(static function ($h) {
                return ['type' => 's', 'value' => $h, 'style' => 1];
            }, $s3VidHeaders)
        ];
        $hoverVideoProductCount = 0;

        // ------------------------------------------------------------------
        // SHEET 2: COLOR VARIANTS (with each color bag photo in Column A)
        // ------------------------------------------------------------------
        $s2Cols = [
            ['width' => 17], // A: Color Bag Photo
            ['width' => 23], // B: Product ID
            ['width' => 18], // C: Product Code
            ['width' => 30], // D: Product Name (Mm)
            ['width' => 20], // E: Color Name
            ['width' => 18], // F: Color Code
            ['width' => 12], // G: Hex Color
            ['width' => 15], // H: Stock Status
            ['width' => 46], // I: Color Image Path / URL
        ];
        $s2Headers = [
            'Color Photo (ပုံ)', 'Product ID', 'Product Code', 'Product Name (Mm)',
            'Color Name', 'Color Code', 'Hex Color', 'Stock Status', 'Color Image Path / URL'
        ];
        $s2Rows = [];
        $s2Rows[] = [
            'height' => 28,
            'cells'  => array_map(static function ($h) {
                return ['type' => 's', 'value' => $h, 'style' => 1];
            }, $s2Headers)
        ];

        $colorVariantCount = 0;

        foreach ($products as $pIdx => $p) {
            $rowIdx0 = $pIdx + 1;
            $colors = is_array($p['colors'] ?? null) ? $p['colors'] : [];
            $colorsSummary = implode(' | ', array_map(static function ($c) {
                $name = (string)($c['name'] ?? '');
                $code = !empty($c['code']) ? ' [' . $c['code'] . ']' : '';
                $hex = !empty($c['hex']) ? ' (' . $c['hex'] . ')' : '';
                $oos = !empty($c['outOfStock']) ? ' [OUT OF STOCK]' : '';
                return $name . $code . $hex . $oos;
            }, $colors));

            $mainImgSrc = (string)($p['image'] ?? '');
            $registerRawImageFile($mainImgSrc);
            $mainMediaKey = $registerMedia($mainImgSrc);
            $photoPlaceholder = $mainMediaKey ? '' : '(No Image)';

            if ($mainMediaKey) {
                $s1Placements[] = [
                    'rowIdx0' => $rowIdx0,
                    'colIdx0' => 0,
                    'mediaId' => $mainMediaKey,
                    'width'   => $mediaFiles[$mainMediaKey]['width'],
                    'height'  => $mediaFiles[$mainMediaKey]['height'],
                    'name'    => 'Product_' . ($p['productCode'] ?: $p['id']),
                ];
            }

            $rowStyle = ($pIdx % 2 === 1) ? 3 : 0;
            $numStyle = ($pIdx % 2 === 1) ? 4 : 2;
            $ctrStyle = ($pIdx % 2 === 1) ? 6 : 5;
            $linkStyle = ($pIdx % 2 === 1) ? 8 : 7;

            $rawHoverVideo = (string)($p['hoverVideo'] ?? '');
            $videoMeta = resolveHoverVideoForXlsx($rawHoverVideo, $projectRoot, $shopBaseUrl);
            $s1VideoCellStyle = $rowStyle;
            $s1VideoCellVal = $rawHoverVideo;
            if ($videoMeta) {
                $localRelVideoPath = null;
                if (!empty($videoMeta['diskPath'])) {
                    $realVid = realpath($videoMeta['diskPath']) ?: $videoMeta['diskPath'];
                    if (!isset($videoFiles[$realVid])) {
                        $vExt = $videoMeta['ext'];
                        $usedExts[$vExt] = true;
                        $archiveName = 'video_' . $videoCounter++ . '_' . $videoMeta['filename'];
                        $videoFiles[$realVid] = [
                            'archivePath' => 'xl/media/videos/' . $archiveName,
                            'zipRelPath'  => 'videos/' . $videoMeta['filename'],
                            'diskPath'    => $videoMeta['diskPath'],
                            'filename'    => $videoMeta['filename'],
                            'ext'         => $vExt,
                            'size'        => $videoMeta['size'],
                        ];
                    }
                    $localRelVideoPath = $videoFiles[$realVid]['zipRelPath'];
                }
                $linkTarget = ($localMediaLinks && $localRelVideoPath) ? $localRelVideoPath : ($videoMeta['liveUrl'] ?? '');
                if ($linkTarget !== '') {
                    $rId = 'rId' . $s1RelCounter++;
                    $s1Hyperlinks[] = ['ref' => 'S' . ($rowIdx0 + 1), 'rId' => $rId];
                    $s1ExternalRels[$rId] = $linkTarget;
                    $s1VideoCellStyle = $linkStyle;
                    $s1VideoCellVal = ($localMediaLinks && $localRelVideoPath)
                        ? ('▶ ' . $localRelVideoPath)
                        : $linkTarget;
                }

                // Also add row to Sheet 3 (Hover Videos)
                $vRowIdx0 = count($s3VidRows);
                if ($mainMediaKey) {
                    $s3Placements[] = [
                        'rowIdx0' => $vRowIdx0,
                        'colIdx0' => 0,
                        'mediaId' => $mainMediaKey,
                        'width'   => $mediaFiles[$mainMediaKey]['width'],
                        'height'  => $mediaFiles[$mainMediaKey]['height'],
                        'name'    => 'VideoThumb_' . ($p['productCode'] ?: $p['id']),
                    ];
                }
                $vRowStyle = ($hoverVideoProductCount % 2 === 1) ? 3 : 0;
                $vCtrStyle = ($hoverVideoProductCount % 2 === 1) ? 6 : 5;
                $vLinkStyle = ($hoverVideoProductCount % 2 === 1) ? 8 : 7;

                $vLinkRId = 'rId' . $s3RelCounter++;
                $s3Hyperlinks[] = ['ref' => 'E' . ($vRowIdx0 + 1), 'rId' => $vLinkRId];
                $s3ExternalRels[$vLinkRId] = $linkTarget ?: $videoMeta['liveUrl'];

                $realVidKey = !empty($videoMeta['diskPath']) ? (realpath($videoMeta['diskPath']) ?: $videoMeta['diskPath']) : null;
                $embeddedPath = ($realVidKey && isset($videoFiles[$realVidKey]))
                    ? ($localMediaLinks ? $videoFiles[$realVidKey]['zipRelPath'] : $videoFiles[$realVidKey]['archivePath'])
                    : '(External Video URL)';
                $sizeStr = '-';
                if (!empty($videoMeta['size'])) {
                    $sizeStr = ($videoMeta['size'] >= 1048576)
                        ? number_format($videoMeta['size'] / 1048576, 2) . ' MB'
                        : number_format($videoMeta['size'] / 1024, 1) . ' KB';
                }

                $s3VidRows[] = [
                    'height' => 78,
                    'cells'  => [
                        ['type' => 's', 'value' => $photoPlaceholder, 'style' => $vCtrStyle],
                        ['type' => 's', 'value' => $p['id'] ?? '', 'style' => $vRowStyle],
                        ['type' => 's', 'value' => $p['productCode'] ?? '', 'style' => $vRowStyle],
                        ['type' => 's', 'value' => $p['nameMm'] ?: ($p['nameEn'] ?? ''), 'style' => $vRowStyle],
                        ['type' => 's', 'value' => '🎬 ဗီဒီယို ကြည့်ရန် / Download ဖွင့်မည်', 'style' => $vLinkStyle],
                        ['type' => 's', 'value' => $rawHoverVideo, 'style' => $vRowStyle],
                        ['type' => 's', 'value' => $embeddedPath, 'style' => $vRowStyle],
                        ['type' => 's', 'value' => $sizeStr, 'style' => $vCtrStyle],
                    ]
                ];
                $hoverVideoProductCount++;
            }

            $s1Rows[] = [
                'height' => 78,
                'cells'  => [
                    ['type' => 's', 'value' => $photoPlaceholder, 'style' => $ctrStyle],
                    ['type' => 's', 'value' => $p['id'] ?? '', 'style' => $rowStyle],
                    ['type' => 's', 'value' => $p['productCode'] ?? '', 'style' => $rowStyle],
                    ['type' => 's', 'value' => $p['nameEn'] ?? '', 'style' => $rowStyle],
                    ['type' => 's', 'value' => $p['nameMm'] ?? '', 'style' => $rowStyle],
                    ['type' => 's', 'value' => $p['category'] ?? '', 'style' => $rowStyle],
                    ['type' => 's', 'value' => $p['categoryMm'] ?? '', 'style' => $rowStyle],
                    ['type' => 'n', 'value' => (int)($p['price'] ?? 0), 'style' => $numStyle],
                    ['type' => ($p['originalPrice'] !== null && $p['originalPrice'] !== '') ? 'n' : 's', 'value' => ($p['originalPrice'] !== null && $p['originalPrice'] !== '') ? (int)$p['originalPrice'] : '', 'style' => $numStyle],
                    ['type' => ($p['wholesalePrice'] !== null && $p['wholesalePrice'] !== '') ? 'n' : 's', 'value' => ($p['wholesalePrice'] !== null && $p['wholesalePrice'] !== '') ? (int)$p['wholesalePrice'] : '', 'style' => $numStyle],
                    ['type' => 's', 'value' => $p['badge'] ?? '', 'style' => $ctrStyle],
                    ['type' => 's', 'value' => !empty($p['outOfStock']) ? 'YES' : 'NO', 'style' => $ctrStyle],
                    ['type' => 's', 'value' => !empty($p['isPromotion']) ? 'YES' : 'NO', 'style' => $ctrStyle],
                    ['type' => 's', 'value' => $p['promotionEndDate'] ?? '', 'style' => $ctrStyle],
                    ['type' => 's', 'value' => $p['material'] ?? '', 'style' => $rowStyle],
                    ['type' => 's', 'value' => $p['dimensions'] ?? '', 'style' => $rowStyle],
                    ['type' => 's', 'value' => $colorsSummary, 'style' => $rowStyle],
                    ['type' => 's', 'value' => $mainImgSrc, 'style' => $rowStyle],
                    ['type' => 's', 'value' => $s1VideoCellVal, 'style' => $s1VideoCellStyle],
                    ['type' => 's', 'value' => $p['descriptionEn'] ?? '', 'style' => $rowStyle],
                    ['type' => 's', 'value' => $p['descriptionMm'] ?? '', 'style' => $rowStyle],
                    ['type' => 'n', 'value' => (float)($p['rating'] ?? 5.0), 'style' => $ctrStyle],
                    ['type' => 'n', 'value' => (int)($p['reviewsCount'] ?? 0), 'style' => $ctrStyle],
                ]
            ];

            // Color Variants rows
            foreach ($colors as $cIdx => $c) {
                $cRowIdx0 = count($s2Rows);
                $cImgSrc = trim((string)($c['image'] ?? '')) ?: $mainImgSrc;
                $registerRawImageFile($cImgSrc);
                $cMediaKey = $registerMedia($cImgSrc);
                $cPlaceholder = $cMediaKey ? '' : '(No Image)';

                if ($cMediaKey) {
                    $s2Placements[] = [
                        'rowIdx0' => $cRowIdx0,
                        'colIdx0' => 0,
                        'mediaId' => $cMediaKey,
                        'width'   => $mediaFiles[$cMediaKey]['width'],
                        'height'  => $mediaFiles[$cMediaKey]['height'],
                        'name'    => 'Color_' . ($c['code'] ?? $p['id'] . '_' . $cIdx),
                    ];
                }

                $cRowStyle = ($colorVariantCount % 2 === 1) ? 3 : 0;
                $cCtrStyle = ($colorVariantCount % 2 === 1) ? 6 : 5;

                $s2Rows[] = [
                    'height' => 78,
                    'cells'  => [
                        ['type' => 's', 'value' => $cPlaceholder, 'style' => $cCtrStyle],
                        ['type' => 's', 'value' => $p['id'] ?? '', 'style' => $cRowStyle],
                        ['type' => 's', 'value' => $p['productCode'] ?? '', 'style' => $cRowStyle],
                        ['type' => 's', 'value' => $p['nameMm'] ?: ($p['nameEn'] ?? ''), 'style' => $cRowStyle],
                        ['type' => 's', 'value' => $c['name'] ?? '', 'style' => $cRowStyle],
                        ['type' => 's', 'value' => $c['code'] ?? '', 'style' => $cCtrStyle],
                        ['type' => 's', 'value' => $c['hex'] ?? '', 'style' => $cCtrStyle],
                        ['type' => 's', 'value' => !empty($c['outOfStock']) ? 'OUT OF STOCK' : 'In Stock', 'style' => $cCtrStyle],
                        ['type' => 's', 'value' => $cImgSrc, 'style' => $cRowStyle],
                    ]
                ];
                $colorVariantCount++;
            }
        }

        if ($hoverVideoProductCount === 0) {
            $s3VidRows[] = [
                'height' => 26,
                'cells'  => [
                    ['type' => 's', 'value' => '-', 'style' => 5],
                    ['type' => 's', 'value' => '-', 'style' => 0],
                    ['type' => 's', 'value' => '-', 'style' => 0],
                    ['type' => 's', 'value' => 'Mouse-Over Video ထည့်သွင်းထားသော ပစ္စည်း မရှိသေးပါ', 'style' => 0],
                    ['type' => 's', 'value' => '', 'style' => 0],
                    ['type' => 's', 'value' => '', 'style' => 0],
                    ['type' => 's', 'value' => '', 'style' => 0],
                    ['type' => 's', 'value' => '-', 'style' => 5],
                ]
            ];
        }

        // ------------------------------------------------------------------
        // SHEET 4: CATEGORIES & SUMMARY
        // ------------------------------------------------------------------
        $s4Cols = [
            ['width' => 30],
            ['width' => 52],
            ['width' => 32],
            ['width' => 14],
        ];
        $s4Rows = [
            [
                'height' => 28,
                'cells'  => [
                    ['type' => 's', 'value' => 'Backup Field', 'style' => 1],
                    ['type' => 's', 'value' => 'Value', 'style' => 1],
                    ['type' => 's', 'value' => '', 'style' => 1],
                    ['type' => 's', 'value' => '', 'style' => 1],
                ]
            ],
            ['height' => 22, 'cells' => [['type' => 's', 'value' => 'Shop Name', 'style' => 0], ['type' => 's', 'value' => 'Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင်)', 'style' => 0]]],
            ['height' => 22, 'cells' => [['type' => 's', 'value' => 'Exported At (MMT)', 'style' => 3], ['type' => 's', 'value' => $meta['exportedAtLocal'] ?? gmdate('Y-m-d H:i:s'), 'style' => 3]]],
            ['height' => 22, 'cells' => [['type' => 's', 'value' => 'Exported By', 'style' => 0], ['type' => 's', 'value' => $meta['exportedBy'] ?? 'admin', 'style' => 0]]],
            ['height' => 22, 'cells' => [['type' => 's', 'value' => 'Total Products', 'style' => 3], ['type' => 'n', 'value' => count($products), 'style' => 4]]],
            ['height' => 22, 'cells' => [['type' => 's', 'value' => 'Total Color Variants', 'style' => 0], ['type' => 'n', 'value' => $colorVariantCount, 'style' => 2]]],
            ['height' => 22, 'cells' => [['type' => 's', 'value' => 'Embedded Bag Images (Unique)', 'style' => 3], ['type' => 'n', 'value' => count($mediaFiles), 'style' => 4]]],
            ['height' => 22, 'cells' => [['type' => 's', 'value' => 'Hover Video Products', 'style' => 0], ['type' => 'n', 'value' => $hoverVideoProductCount, 'style' => 2]]],
            ['height' => 22, 'cells' => [['type' => 's', 'value' => 'Embedded Video Files (Unique)', 'style' => 3], ['type' => 'n', 'value' => count($videoFiles), 'style' => 4]]],
            ['height' => 22, 'cells' => [['type' => 's', 'value' => 'Total Categories', 'style' => 0], ['type' => 'n', 'value' => count($categories), 'style' => 2]]],
            ['height' => 30, 'cells' => [['type' => 's', 'value' => 'Extract Raw Media Tip', 'style' => 3], ['type' => 's', 'value' => 'ဤ .xlsx ဖိုင်ကို .zip ပြောင်း၍ ဖြည်လျှင် xl/media/ (ပုံများ) နှင့် xl/media/videos/ (ဗီဒီယိုများ) ကို မူရင်းဖိုင်အတိုင်း ရယူနိုင်ပါသည်။', 'style' => 3]]],
            ['height' => 16, 'cells' => []],
            [
                'height' => 26,
                'cells'  => [
                    ['type' => 's', 'value' => 'Category ID', 'style' => 1],
                    ['type' => 's', 'value' => 'Category Label (En)', 'style' => 1],
                    ['type' => 's', 'value' => 'Category Label (Mm)', 'style' => 1],
                    ['type' => 's', 'value' => 'Sort Order', 'style' => 1],
                ]
            ],
        ];
        foreach ($categories as $cIdx => $cat) {
            $st = ($cIdx % 2 === 1) ? 3 : 0;
            $nst = ($cIdx % 2 === 1) ? 6 : 5;
            $s4Rows[] = [
                'height' => 22,
                'cells'  => [
                    ['type' => 's', 'value' => $cat['id'] ?? '', 'style' => $st],
                    ['type' => 's', 'value' => $cat['labelEn'] ?? '', 'style' => $st],
                    ['type' => 's', 'value' => $cat['labelMm'] ?? '', 'style' => $st],
                    ['type' => 'n', 'value' => (int)($cat['sortOrder'] ?? $cIdx), 'style' => $nst],
                ]
            ];
        }

        // ------------------------------------------------------------------
        // BUILD OPENXML PACKAGE FILES
        // ------------------------------------------------------------------
        $hasD1 = !empty($s1Placements);
        $hasD2 = !empty($s2Placements);
        $hasD3 = !empty($s3Placements);

        $s1LastRow = max(1, count($s1Rows));
        $s2LastRow = max(1, count($s2Rows));
        $s3LastRow = max(1, count($s3VidRows));

        $entries = [];

        // 1. _rels/.rels
        $entries['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        // 2. xl/workbook.xml & xl/_rels/workbook.xml.rels
        $entries['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Products" sheetId="1" r:id="rId1"/>'
            . '<sheet name="Color Variants" sheetId="2" r:id="rId2"/>'
            . '<sheet name="Hover Videos" sheetId="3" r:id="rId3"/>'
            . '<sheet name="Categories &amp; Summary" sheetId="4" r:id="rId4"/>'
            . '</sheets>'
            . '</workbook>';

        $entries['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/>'
            . '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet4.xml"/>'
            . '<Relationship Id="rId5" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        // 3. xl/styles.xml (includes hyperlink styles 7 & 8)
        $entries['xl/styles.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="10"/><name val="Calibri"/><color rgb="FF1C1917"/></font>'
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>'
            . '<font><u/><sz val="10"/><name val="Calibri"/><color rgb="FF0369A1"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1C1917"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFAFAF9"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFE7E5E4"/></left>'
            . '<right style="thin"><color rgb="FFE7E5E4"/></right>'
            . '<top style="thin"><color rgb="FFE7E5E4"/></top>'
            . '<bottom style="thin"><color rgb="FFE7E5E4"/></bottom>'
            . '<diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="9">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        // 4. Worksheets
        $entries['xl/worksheets/sheet1.xml'] = xlsxBuildWorksheetXml($s1Cols, $s1Rows, $hasD1, "A1:W{$s1LastRow}", $s1Hyperlinks, 'rId1');
        $entries['xl/worksheets/sheet2.xml'] = xlsxBuildWorksheetXml($s2Cols, $s2Rows, $hasD2, "A1:I{$s2LastRow}");
        $entries['xl/worksheets/sheet3.xml'] = xlsxBuildWorksheetXml($s3VidCols, $s3VidRows, $hasD3, "A1:H{$s3LastRow}", $s3Hyperlinks, 'rId1');
        $entries['xl/worksheets/sheet4.xml'] = xlsxBuildWorksheetXml($s4Cols, $s4Rows, false, null);

        // 5. Drawings, Hyperlink Relationships & Media
        if ($hasD1 || !empty($s1ExternalRels)) {
            $s1Rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            if ($hasD1) {
                $s1Rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>';
            }
            foreach ($s1ExternalRels as $rId => $extUrl) {
                $s1Rels .= '<Relationship Id="' . xlsxXmlEscape($rId) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/hyperlink" Target="' . xlsxXmlEscape($extUrl) . '" TargetMode="External"/>';
            }
            $s1Rels .= '</Relationships>';
            $entries['xl/worksheets/_rels/sheet1.xml.rels'] = $s1Rels;

            if ($hasD1) {
                $d1 = xlsxBuildDrawingXml($s1Placements, $mediaFiles);
                $entries['xl/drawings/drawing1.xml'] = $d1['xml'];
                $entries['xl/drawings/_rels/drawing1.xml.rels'] = $d1['rels'];
            }
        }

        if ($hasD2) {
            $entries['xl/worksheets/_rels/sheet2.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing2.xml"/>'
                . '</Relationships>';
            $d2 = xlsxBuildDrawingXml($s2Placements, $mediaFiles);
            $entries['xl/drawings/drawing2.xml'] = $d2['xml'];
            $entries['xl/drawings/_rels/drawing2.xml.rels'] = $d2['rels'];
        }

        if ($hasD3 || !empty($s3ExternalRels)) {
            $s3Rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            if ($hasD3) {
                $s3Rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing3.xml"/>';
            }
            foreach ($s3ExternalRels as $rId => $extUrl) {
                $s3Rels .= '<Relationship Id="' . xlsxXmlEscape($rId) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/hyperlink" Target="' . xlsxXmlEscape($extUrl) . '" TargetMode="External"/>';
            }
            $s3Rels .= '</Relationships>';
            $entries['xl/worksheets/_rels/sheet3.xml.rels'] = $s3Rels;

            if ($hasD3) {
                $d3 = xlsxBuildDrawingXml($s3Placements, $mediaFiles);
                $entries['xl/drawings/drawing3.xml'] = $d3['xml'];
                $entries['xl/drawings/_rels/drawing3.xml.rels'] = $d3['rels'];
            }
        }

        foreach ($mediaFiles as $m) {
            $entries['xl/media/' . $m['filename']] = $m['bytes'];
        }

        $fileEntries = [];
        foreach ($videoFiles as $vf) {
            $fileEntries[$vf['archivePath']] = $vf['diskPath'];
        }

        // 6. [Content_Types].xml
        $ctXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>';
        $mimeByExt = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'mp4'  => 'video/mp4',
            'webm' => 'video/webm',
            'mov'  => 'video/quicktime',
        ];
        foreach (array_keys($usedExts) as $ext) {
            if (isset($mimeByExt[$ext])) {
                $ctXml .= "<Default Extension=\"{$ext}\" ContentType=\"{$mimeByExt[$ext]}\"/>";
            }
        }
        $ctXml .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet4.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        if ($hasD1) {
            $ctXml .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        }
        if ($hasD2) {
            $ctXml .= '<Override PartName="/xl/drawings/drawing2.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        }
        if ($hasD3) {
            $ctXml .= '<Override PartName="/xl/drawings/drawing3.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        }
        $ctXml .= '</Types>';
        $entries['[Content_Types].xml'] = $ctXml;

        $tmpZipPath = xlsxPackZipToFile($entries, $fileEntries);

        return [
            'filePath'      => $tmpZipPath,
            'rawImageFiles' => $rawImageFiles,
            'rawVideoFiles' => array_reduce($videoFiles, static function ($acc, $vf) {
                $acc[$vf['zipRelPath']] = $vf['diskPath'];
                return $acc;
            }, []),
            'stats'         => [
                'products'           => count($products),
                'colorVariants'      => $colorVariantCount,
                'uniqueImages'       => count($mediaFiles),
                'rawImagesCount'     => count($rawImageFiles),
                'hoverVideoProducts' => $hoverVideoProductCount,
                'uniqueVideos'       => count($videoFiles),
                'categories'         => count($categories),
            ]
        ];
    }
}
