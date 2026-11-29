<?php

namespace App\Core;

class UploadService {
    
    public static function uploadImage($file, $destinationFolder, $maxWidth = 800) {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
            throw new \Exception("Gagal mengunggah file. Error code: " . $file['error']);
        }

        $tmpName = $file['tmp_name'];
        
        $imgInfo = getimagesize($tmpName);
        if ($imgInfo === false) {
            throw new \Exception("File bukan gambar yang valid.");
        }

        $mime = $imgInfo['mime'];
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allowedMimeTypes)) {
            throw new \Exception("Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.");
        }

        switch ($mime) {
            case 'image/jpeg': $srcImg = imagecreatefromjpeg($tmpName); break;
            case 'image/png': $srcImg = imagecreatefrompng($tmpName); break;
            case 'image/webp': $srcImg = imagecreatefromwebp($tmpName); break;
            default: throw new \Exception("Format tidak didukung.");
        }

        $origWidth = $imgInfo[0];
        $origHeight = $imgInfo[1];
        
        $targetWidth = $origWidth;
        $targetHeight = $origHeight;
        
        // Sesuaikan dimensi secara proporsional sesuai rasio asli (Preserve aspect ratio tanpa crop)
        // Mendukung logo sponsor, poster, header dalam berbagai bentuk (persegi, lanskap/melebar, atau meninggi)
        if ($origWidth > $maxWidth || $origHeight > $maxWidth) {
            $ratio = min($maxWidth / $origWidth, $maxWidth / $origHeight);
            $targetWidth = max(1, (int)round($origWidth * $ratio));
            $targetHeight = max(1, (int)round($origHeight * $ratio));
        }

        $dstImg = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($dstImg, false);
            imagesavealpha($dstImg, true);
            $transparent = imagecolorallocatealpha($dstImg, 255, 255, 255, 127);
            imagefilledrectangle($dstImg, 0, 0, $targetWidth, $targetHeight, $transparent);
        }

        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $targetWidth, $targetHeight, $origWidth, $origHeight);

        $ext = ($mime === 'image/png') ? 'png' : (($mime === 'image/webp') ? 'webp' : 'jpg');
        $newName = uniqid('img_') . '_' . time() . '.' . $ext;
        
        $uploadDir = __DIR__ . '/../../public/uploads/' . $destinationFolder . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $targetFile = $uploadDir . $newName;

        switch ($mime) {
            case 'image/jpeg': imagejpeg($dstImg, $targetFile, 85); break;
            case 'image/png': imagepng($dstImg, $targetFile, 8); break;
            case 'image/webp': imagewebp($dstImg, $targetFile, 85); break;
        }

        imagedestroy($srcImg);
        imagedestroy($dstImg);

        return $newName;
    }

    public static function uploadDocument($file, $destinationFolder, $maxSizeMB = 5) {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
            throw new \Exception("Gagal mengunggah dokumen. Error code: " . $file['error']);
        }
        
        $maxBytes = $maxSizeMB * 1024 * 1024;
        if ($file['size'] > $maxBytes) {
            throw new \Exception("Ukuran file melebihi batas " . $maxSizeMB . "MB.");
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if ($mime !== 'application/pdf') {
            throw new \Exception("Hanya file PDF yang diizinkan untuk dokumen.");
        }
        
        $newName = uniqid('doc_') . '_' . time() . '.pdf';
        $uploadDir = __DIR__ . '/../../public/uploads/' . $destinationFolder . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $targetFile = $uploadDir . $newName;
        if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
            throw new \Exception("Gagal memindahkan file dokumen yang diunggah.");
        }
        
        return $newName;
    }
    
    public static function uploadPaymentProof($file) {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
            throw new \Exception("Gagal mengunggah bukti bayar. Error code: " . $file['error']);
        }
        
        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
            }
        }
        if (empty($mime) && isset($file['type'])) {
            $mime = $file['type'];
        }
        
        if ($mime === 'application/pdf') {
            return self::uploadDocument($file, 'payments');
        }
        
        try {
            return self::uploadImage($file, 'payments');
        } catch (\Throwable $e) {
            // Fallback jika proses kompresi GD gagal (misal resolusi kamera terlalu besar melebihi memory_limit PHP)
            $origName = $file['name'] ?? '';
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'])) {
                $ext = 'jpg';
            }
            $newName = uniqid('pay_') . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../../public/uploads/payments/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $targetFile = $uploadDir . $newName;
            if (is_uploaded_file($file['tmp_name'])) {
                if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                    return $newName;
                }
            } elseif (copy($file['tmp_name'], $targetFile)) {
                return $newName;
            }
            throw new \Exception("Gagal memproses file bukti bayar: " . $e->getMessage());
        }
    }
    
    public static function deleteFile($folder, $filename) {
        if (empty($filename)) return false;
        
        // Prevent directory traversal
        $filename = basename($filename);
        $filePath = __DIR__ . '/../../public/uploads/' . $folder . '/' . $filename;
        
        if (file_exists($filePath)) {
            return unlink($filePath);
        }
        return false;
    }

    /**
     * Crop / auto-trim margin kosong lalu normalkan logo sponsor ke kanvas PNG transparan berukuran seragam.
     */
    public static function normalizeSponsorLogo(
        string $sourcePath,
        string $destPath,
        int $canvasW = 400,
        int $canvasH = 160,
        ?array $cropRect = null,
        bool $autoTrim = true,
        bool $fitCanvas = true
    ): bool {
        if (!is_file($sourcePath)) {
            return false;
        }
        $dir = dirname($destPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $raw = @file_get_contents($sourcePath);
        $srcImg = ($raw !== false && function_exists('imagecreatefromstring')) ? @imagecreatefromstring($raw) : false;
        if (!$srcImg) {
            return @copy($sourcePath, $destPath);
        }

        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($srcImg);
        }
        imagealphablending($srcImg, true);
        imagesavealpha($srcImg, true);

        $srcW = imagesx($srcImg);
        $srcH = imagesy($srcImg);

        // 1. Optional manual crop rect (koordinat piksel sumber)
        $workImg = $srcImg;
        if ($cropRect && ($cropRect['w'] ?? 0) >= 2 && ($cropRect['h'] ?? 0) >= 2) {
            $cx = max(0, min($srcW - 1, (int)$cropRect['x']));
            $cy = max(0, min($srcH - 1, (int)$cropRect['y']));
            $cw = max(1, min($srcW - $cx, (int)$cropRect['w']));
            $ch = max(1, min($srcH - $cy, (int)$cropRect['h']));

            $cropped = imagecreatetruecolor($cw, $ch);
            imagealphablending($cropped, false);
            imagesavealpha($cropped, true);
            $trans = imagecolorallocatealpha($cropped, 255, 255, 255, 127);
            imagefilledrectangle($cropped, 0, 0, $cw, $ch, $trans);
            imagecopy($cropped, $srcImg, 0, 0, $cx, $cy, $cw, $ch);
            imagedestroy($srcImg);
            $workImg = $cropped;
        }

        $w = imagesx($workImg);
        $h = imagesy($workImg);

        // 2. Optional auto-trim margin transparan atau putih polos berdasarkan sampel 4 sudut
        if ($autoTrim && $w > 4 && $h > 4) {
            $corners = [
                imagecolorat($workImg, 0, 0),
                imagecolorat($workImg, $w - 1, 0),
                imagecolorat($workImg, 0, $h - 1),
                imagecolorat($workImg, $w - 1, $h - 1),
            ];
            $transCorners = 0;
            $whiteCorners = 0;
            foreach ($corners as $c) {
                $a = ($c >> 24) & 0x7F;
                $r = ($c >> 16) & 0xFF;
                $g = ($c >> 8) & 0xFF;
                $b = $c & 0xFF;
                if ($a >= 110) $transCorners++;
                elseif ($r >= 242 && $g >= 242 && $b >= 242) $whiteCorners++;
            }

            $trimMode = $transCorners >= 3 ? 'alpha' : ($whiteCorners >= 3 ? 'white' : null);
            if ($trimMode !== null) {
                $step = max(1, (int)floor(min($w, $h) / 300));
                $minX = $w; $minY = $h; $maxX = -1; $maxY = -1;
                for ($y = 0; $y < $h; $y += $step) {
                    for ($x = 0; $x < $w; $x += $step) {
                        $c = imagecolorat($workImg, $x, $y);
                        $a = ($c >> 24) & 0x7F;
                        $r = ($c >> 16) & 0xFF;
                        $g = ($c >> 8) & 0xFF;
                        $b = $c & 0xFF;
                        $isFg = ($trimMode === 'alpha')
                            ? ($a < 110)
                            : ($a < 110 && ($r < 242 || $g < 242 || $b < 242));
                        if ($isFg) {
                            if ($x < $minX) $minX = $x;
                            if ($x > $maxX) $maxX = $x;
                            if ($y < $minY) $minY = $y;
                            if ($y > $maxY) $maxY = $y;
                        }
                    }
                }
                if ($maxX > $minX && $maxY > $minY) {
                    $minX = max(0, $minX - $step);
                    $minY = max(0, $minY - $step);
                    $maxX = min($w - 1, $maxX + $step);
                    $maxY = min($h - 1, $maxY + $step);
                    $tw = $maxX - $minX + 1;
                    $th = $maxY - $minY + 1;
                    $trimmed = imagecreatetruecolor($tw, $th);
                    imagealphablending($trimmed, false);
                    imagesavealpha($trimmed, true);
                    $trans = imagecolorallocatealpha($trimmed, 255, 255, 255, 127);
                    imagefilledrectangle($trimmed, 0, 0, $tw, $th, $trans);
                    imagecopy($trimmed, $workImg, 0, 0, $minX, $minY, $tw, $th);
                    imagedestroy($workImg);
                    $workImg = $trimmed;
                    $w = $tw;
                    $h = $th;
                }
            }
        }

        // 3. Fit centered ke kanvas standar 400x160 PNG transparan agar semua sponsor proporsional seragam
        if ($fitCanvas && $canvasW > 20 && $canvasH > 20) {
            $pad = 8;
            $scale = min(($canvasW - $pad * 2) / max(1, $w), ($canvasH - $pad * 2) / max(1, $h));
            $drawW = max(1, (int)round($w * $scale));
            $drawH = max(1, (int)round($h * $scale));
            $dstX = (int)floor(($canvasW - $drawW) / 2);
            $dstY = (int)floor(($canvasH - $drawH) / 2);

            $dstImg = imagecreatetruecolor($canvasW, $canvasH);
            imagealphablending($dstImg, false);
            imagesavealpha($dstImg, true);
            $trans = imagecolorallocatealpha($dstImg, 255, 255, 255, 127);
            imagefilledrectangle($dstImg, 0, 0, $canvasW, $canvasH, $trans);
            imagealphablending($dstImg, true);
            imagecopyresampled($dstImg, $workImg, $dstX, $dstY, 0, 0, $drawW, $drawH, $w, $h);
            imagesavealpha($dstImg, true);
            $ok = imagepng($dstImg, $destPath, 8);
            imagedestroy($dstImg);
        } else {
            imagesavealpha($workImg, true);
            $ok = imagepng($workImg, $destPath, 8);
        }

        imagedestroy($workImg);
        return $ok;
    }
}
