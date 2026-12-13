<?php
/**
 * Menentukan alamat dasar project secara otomatis.
 * Mendukung project di root domain maupun subfolder seperti /xx2 atau /kelas/xx2.
 * Jika deteksi otomatis tidak sesuai, isi $BASE_URL_MANUAL, contoh: '/xx2'.
 */
$BASE_URL_MANUAL = '';

if (!function_exists('xx2_deteksi_base_url')) {
    function xx2_deteksi_base_url(): string
    {
        $normal = static fn(string $path): string => rtrim(str_replace('\\', '/', $path), '/');

        $projectRoot = $normal((string) (realpath(dirname(__DIR__)) ?: dirname(__DIR__)));
        $scriptFile  = (string) ($_SERVER['SCRIPT_FILENAME'] ?? '');
        $scriptFile  = $normal((string) (realpath($scriptFile) ?: $scriptFile));
        $scriptUrl   = '/' . ltrim(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')), '/');

        // Deteksi utama: cocokkan lokasi file PHP dengan URL yang sedang dibuka.
        if ($scriptFile !== '' && $scriptUrl !== '' && strncasecmp($scriptFile, $projectRoot . '/', strlen($projectRoot) + 1) === 0) {
            $relativeFile = substr($scriptFile, strlen($projectRoot) + 1);
            $urlSuffix = '/' . str_replace('\\', '/', $relativeFile);
            if (strlen($scriptUrl) >= strlen($urlSuffix) && strcasecmp(substr($scriptUrl, -strlen($urlSuffix)), $urlSuffix) === 0) {
                return rtrim(substr($scriptUrl, 0, -strlen($urlSuffix)), '/');
            }

            // Cadangan jika nama URL berbeda karena rewrite atau konfigurasi server.
            $documentRoot = $normal((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
            if ($documentRoot !== '' && strncasecmp($projectRoot, $documentRoot . '/', strlen($documentRoot) + 1) === 0) {
                return rtrim(substr($projectRoot, strlen($documentRoot)), '/');
            }
        }

        // Deteksi cadangan dari kedalaman file yang sedang dijalankan.
        if ($scriptUrl !== '') {
            $relativeDir = dirname(str_replace('\\', '/', substr($scriptFile, strlen($projectRoot) + 1)));
            $urlDir = dirname($scriptUrl);
            if ($relativeDir !== '.' && $relativeDir !== '') {
                $levels = substr_count(trim($relativeDir, '/'), '/') + 1;
                for ($i = 0; $i < $levels; $i++) {
                    $urlDir = dirname($urlDir);
                }
            }
            return $urlDir === '.' || $urlDir === '/' ? '' : rtrim($urlDir, '/');
        }

        return '';
    }
}

if (!defined('BASE_URL')) {
    define('BASE_URL', $BASE_URL_MANUAL !== '' ? '/' . trim($BASE_URL_MANUAL, '/') : xx2_deteksi_base_url());
}
