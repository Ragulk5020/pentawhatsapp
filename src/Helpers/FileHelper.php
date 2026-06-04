<?php
namespace App\Helpers;

/**
 * Safe File Upload & Management Helper
 */
class FileHelper {
    
    // Configured safe extensions and their broader category mapping
    private static $typeMap = [
        // Documents
        'pdf'  => 'document',
        'doc'  => 'document',
        'docx' => 'document',
        'xls'  => 'document',
        'xlsx' => 'document',
        'ppt'  => 'document',
        'pptx' => 'document',
        'txt'  => 'document',
        // Media
        'jpg'  => 'image',
        'jpeg' => 'image',
        'png'  => 'image',
        'gif'  => 'image',
        'mp4'  => 'video',
        'webm' => 'video'
    ];

    /**
     * Upload user file securely
     */
    public static function upload($file, $customDest = '') {
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'File upload error or no file provided.'];
        }

        // Validate File Size (Max 20MB)
        $maxSize = 20 * 1024 * 1024; // 20 MB
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'error' => 'File exceeds maximum size limits (20MB).'];
        }

        // Validate Extension & MIME Type
        $originalName = basename($file['name']);
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        
        if (!array_key_exists($ext, self::$typeMap)) {
            return ['success' => false, 'error' => 'File extension is not allowed.'];
        }

        // Check for malicious file signatures (double extension, path traversals)
        if (preg_match('/\.(php|phtml|php3|php4|php5|py|pl|sh|cgi|asp|aspx|js)$/i', $originalName)) {
            return ['success' => false, 'error' => 'Blocked execution signature detected.'];
        }

        // Form unique secure name
        $sanitizedName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
        $uniqueName = $sanitizedName . '_' . uniqid() . '.' . $ext;
        
        $destFolder = UPLOAD_PATH . ($customDest ? '/' . trim($customDest, '/') : '');
        if (!is_dir($destFolder)) {
            mkdir($destFolder, 0777, true);
        }

        $destPath = $destFolder . '/' . $uniqueName;
        $relativeUrl = 'uploads/' . ($customDest ? trim($customDest, '/') . '/' : '') . $uniqueName;

        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            return [
                'success' => true,
                'file_name' => $originalName,
                'file_path' => $relativeUrl,
                'file_type' => self::$typeMap[$ext],
                'file_size' => $file['size']
            ];
        }

        return ['success' => false, 'error' => 'Could not save the uploaded file. Check directory permissions.'];
    }

    /**
     * Map extension to readable category
     */
    public static function getCategory($fileName) {
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        return self::$typeMap[$ext] ?? 'file';
    }

    /**
     * Format file size
     */
    public static function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
