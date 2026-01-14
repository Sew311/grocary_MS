<?php
// upload_handler.php - Handle file uploads securely
class ImageUploader {
    private $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    private $max_size = 5 * 1024 * 1024; // 5MB
    private $upload_dir = 'uploads/';
    
    public function __construct() {
        // Create uploads directory if it doesn't exist
        if (!is_dir($this->upload_dir)) {
            mkdir($this->upload_dir, 0755, true);
        }
        
        // Create subdirectories for different image types
        $subdirs = ['products', 'categories', 'banners'];
        foreach ($subdirs as $subdir) {
            $path = $this->upload_dir . $subdir . '/';
            if (!is_dir($path)) {
                mkdir($path, 0755, true);
            }
        }
    }
    
    public function upload($file, $type = 'products') {
        try {
            // Validate file
            if (!$this->validateFile($file)) {
                return ['success' => false, 'error' => 'Invalid file'];
            }
            
            // Generate unique filename
            $filename = $this->generateFilename($file['name']);
            $path = $this->upload_dir . $type . '/' . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $path)) {
                // Create thumbnail if needed
                $this->createThumbnail($path, 300, 300);
                
                return [
                    'success' => true,
                    'filename' => $filename,
                    'path' => $path,
                    'url' => $path,
                    'size' => filesize($path)
                ];
            }
            
            return ['success' => false, 'error' => 'Failed to move uploaded file'];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function validateFile($file) {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Upload error: ' . $file['error']);
        }
        
        // Check file size
        if ($file['size'] > $this->max_size) {
            throw new Exception('File too large. Maximum size: 5MB');
        }
        
        // Check file type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime_type, $this->allowed_types)) {
            throw new Exception('Invalid file type. Allowed: JPG, PNG, GIF, WEBP');
        }
        
        // Check for malicious content
        if (!$this->isImageSecure($file['tmp_name'])) {
            throw new Exception('File appears to be malicious');
        }
        
        return true;
    }
    
    private function generateFilename($original_name) {
        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $basename = bin2hex(random_bytes(8)); // 16 character random string
        return $basename . '_' . time() . '.' . $extension;
    }
    
    private function isImageSecure($filepath) {
        // Simple check for valid image
        $size = @getimagesize($filepath);
        return $size !== false;
    }
    
    private function createThumbnail($source_path, $width, $height) {
        $info = getimagesize($source_path);
        if (!$info) return false;
        
        list($original_width, $original_height, $type) = $info;
        
        switch ($type) {
            case IMAGETYPE_JPEG:
                $source = imagecreatefromjpeg($source_path);
                break;
            case IMAGETYPE_PNG:
                $source = imagecreatefrompng($source_path);
                break;
            case IMAGETYPE_GIF:
                $source = imagecreatefromgif($source_path);
                break;
            case IMAGETYPE_WEBP:
                $source = imagecreatefromwebp($source_path);
                break;
            default:
                return false;
        }
        
        // Calculate thumbnail dimensions
        $ratio = $original_width / $original_height;
        if ($width / $height > $ratio) {
            $new_width = $height * $ratio;
            $new_height = $height;
        } else {
            $new_height = $width / $ratio;
            $new_width = $width;
        }
        
        // Create thumbnail
        $thumbnail = imagecreatetruecolor($width, $height);
        
        // Add white background for transparent images
        $white = imagecolorallocate($thumbnail, 255, 255, 255);
        imagefill($thumbnail, 0, 0, $white);
        
        // Copy and resize image
        imagecopyresampled(
            $thumbnail, $source,
            ($width - $new_width) / 2, ($height - $new_height) / 2,
            0, 0,
            $new_width, $new_height,
            $original_width, $original_height
        );
        
        // Save thumbnail
        $thumbnail_path = dirname($source_path) . '/thumb_' . basename($source_path);
        
        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($thumbnail, $thumbnail_path, 85);
                break;
            case IMAGETYPE_PNG:
                imagepng($thumbnail, $thumbnail_path, 8);
                break;
            case IMAGETYPE_GIF:
                imagegif($thumbnail, $thumbnail_path);
                break;
            case IMAGETYPE_WEBP:
                imagewebp($thumbnail, $thumbnail_path, 85);
                break;
        }
        
        // Free memory
        imagedestroy($source);
        imagedestroy($thumbnail);
        
        return true;
    }
    
    public function deleteFile($filepath) {
        if (file_exists($filepath) && is_file($filepath)) {
            // Delete thumbnail if exists
            $thumbnail = dirname($filepath) . '/thumb_' . basename($filepath);
            if (file_exists($thumbnail)) {
                unlink($thumbnail);
            }
            return unlink($filepath);
        }
        return false;
    }
}

// Usage example in add_product.php
require_once 'upload_handler.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['product_image'])) {
    $uploader = new ImageUploader();
    $result = $uploader->upload($_FILES['product_image'], 'products');
    
    if ($result['success']) {
        // Save image path to database
        $image_url = $result['path'];
        // Continue with product insertion...
    } else {
        $error = $result['error'];
    }
}
?>