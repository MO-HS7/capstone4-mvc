<?php

class FileController extends Controller {
    
    public function upload() {
        try {
            // Check if file was uploaded
            if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'No file uploaded or upload error'
                ], 400);
            }
            
            $file = $_FILES['file'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
            $maxSize = 5 * 1024 * 1024; // 5MB
            
            // Validate file type
            if (!in_array($file['type'], $allowedTypes)) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Invalid file type. Only images and PDFs are allowed.'
                ], 400);
            }
            
            // Validate file size
            if ($file['size'] > $maxSize) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'File size too large. Maximum 5MB allowed.'
                ], 400);
            }
            
            // Create uploads directory if it doesn't exist
            $uploadDir = __DIR__ . '/../../public/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'File uploaded successfully',
                    'data' => [
                        'filename' => $filename,
                        'original_name' => $file['name'],
                        'url' => '/uploads/' . $filename,
                        'size' => $file['size'],
                        'type' => $file['type']
                    ]
                ]);
            } else {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Failed to save file'
                ], 500);
            }
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Upload failed: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function delete() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['filename'])) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Filename is required'
                ], 400);
            }
            
            $filename = basename($input['filename']); // Security: prevent directory traversal
            $filepath = __DIR__ . '/../../public/uploads/' . $filename;
            
            if (file_exists($filepath)) {
                if (unlink($filepath)) {
                    return $this->jsonResponse([
                        'success' => true,
                        'message' => 'File deleted successfully'
                    ]);
                } else {
                    return $this->jsonResponse([
                        'success' => false,
                        'message' => 'Failed to delete file'
                    ], 500);
                }
            } else {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'File not found'
                ], 404);
            }
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Delete failed: ' . $e->getMessage()
            ], 500);
        }
    }
}

