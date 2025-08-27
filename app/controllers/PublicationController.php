<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Publication.php';
require_once __DIR__ . '/../models/User.php';

class PublicationController extends Controller {
    private $publicationModel;
    private $userModel;
    
    public function __construct() {
        $this->publicationModel = new Publication();
        $this->userModel = new User();
    }
    
    public function index() {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $page = max(1, intval($_GET['page'] ?? 1));
            $limit = min(50, max(1, intval($_GET['limit'] ?? 10)));
            $offset = ($page - 1) * $limit;
            
            $search = $_GET['search'] ?? '';
            $type = $_GET['type'] ?? '';
            $status = $_GET['status'] ?? '';
            
            if ($search) {
                $publications = $this->publicationModel->searchPublications($search, $type ?: null, $status ?: null);
            } else {
                $publications = $this->publicationModel->getAllWithAuthors($limit, $offset);
            }
            
            $total = $this->publicationModel->count();
            
            $response = [
                'publications' => $publications,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ];
            
            $this->successResponse($response);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load publications: ' . $e->getMessage(), 500);
        }
    }
    
    public function show($id) {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $publication = $this->publicationModel->findWithAuthor($id);
            
            if (!$publication) {
                $this->errorResponse('Publication not found', 404);
            }
            
            $this->successResponse($publication);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load publication: ' . $e->getMessage(), 500);
        }
    }
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $data = $this->getRequestData();
            $this->validateRequired($data, ['title']);
            
            $data = $this->sanitizeInput($data);
            
            // Handle file upload if present
            $fileData = null;
            if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                $fileData = $this->publicationModel->handleFileUpload($_FILES['file']);
                if (!$fileData) {
                    $this->errorResponse('File upload failed', 422);
                }
            }
            
            // Prepare publication data
            $publicationData = [
                'title' => $data['title'],
                'description' => $data['description'] ?? '',
                'type' => $data['type'] ?? 'document',
                'status' => $data['status'] ?? 'draft',
                'author_id' => $user['id'],
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Add file data if uploaded
            if ($fileData) {
                $publicationData['file_path'] = $fileData['file_path'];
                $publicationData['file_size'] = $fileData['file_size'];
                $publicationData['file_type'] = $fileData['file_type'];
            }
            
            // Set published_at if status is published
            if ($publicationData['status'] === 'published') {
                $publicationData['published_at'] = date('Y-m-d H:i:s');
            }
            
            $publicationId = $this->publicationModel->create($publicationData);
            
            if ($publicationId) {
                $this->logActivity($user['id'], 'create', 'publication', $publicationId, 'Created new publication: ' . $data['title']);
                
                $publication = $this->publicationModel->findWithAuthor($publicationId);
                $this->successResponse($publication, 'Publication created successfully');
            } else {
                $this->errorResponse('Failed to create publication', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to create publication: ' . $e->getMessage(), 500);
        }
    }
    
    public function update($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $publication = $this->publicationModel->find($id);
            if (!$publication) {
                $this->errorResponse('Publication not found', 404);
            }
            
            // Check if user can edit this publication
            if ($user['role'] !== 'admin' && $publication['author_id'] !== $user['id']) {
                $this->errorResponse('Forbidden', 403);
            }
            
            $data = $this->getRequestData();
            $data = $this->sanitizeInput($data);
            
            // Prepare update data
            $updateData = [];
            $allowedFields = ['title', 'description', 'type', 'status'];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }
            
            if (empty($updateData)) {
                $this->errorResponse('No valid fields to update', 422);
            }
            
            // Set published_at if status changed to published
            if (isset($updateData['status']) && $updateData['status'] === 'published' && $publication['status'] !== 'published') {
                $updateData['published_at'] = date('Y-m-d H:i:s');
            }
            
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            
            $updated = $this->publicationModel->update($id, $updateData);
            
            if ($updated) {
                $this->logActivity($user['id'], 'update', 'publication', $id, 'Updated publication: ' . ($data['title'] ?? $publication['title']));
                
                $updatedPublication = $this->publicationModel->findWithAuthor($id);
                $this->successResponse($updatedPublication, 'Publication updated successfully');
            } else {
                $this->errorResponse('Failed to update publication', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to update publication: ' . $e->getMessage(), 500);
        }
    }
    
    public function delete($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $publication = $this->publicationModel->find($id);
            if (!$publication) {
                $this->errorResponse('Publication not found', 404);
            }
            
            // Check if user can delete this publication
            if ($user['role'] !== 'admin' && $publication['author_id'] !== $user['id']) {
                $this->errorResponse('Forbidden', 403);
            }
            
            // Delete associated file if exists
            if ($publication['file_path'] && file_exists($publication['file_path'])) {
                unlink($publication['file_path']);
            }
            
            $deleted = $this->publicationModel->delete($id);
            
            if ($deleted) {
                $this->logActivity($user['id'], 'delete', 'publication', $id, 'Deleted publication: ' . $publication['title']);
                $this->successResponse(null, 'Publication deleted successfully');
            } else {
                $this->errorResponse('Failed to delete publication', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to delete publication: ' . $e->getMessage(), 500);
        }
    }
    
    public function publish($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $publication = $this->publicationModel->find($id);
            if (!$publication) {
                $this->errorResponse('Publication not found', 404);
            }
            
            // Check if user can publish this publication
            if ($user['role'] !== 'admin' && $user['role'] !== 'editor') {
                $this->errorResponse('Forbidden', 403);
            }
            
            $updated = $this->publicationModel->publish($id);
            
            if ($updated) {
                $this->logActivity($user['id'], 'publish', 'publication', $id, 'Published publication: ' . $publication['title']);
                
                $updatedPublication = $this->publicationModel->findWithAuthor($id);
                $this->successResponse($updatedPublication, 'Publication published successfully');
            } else {
                $this->errorResponse('Failed to publish publication', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to publish publication: ' . $e->getMessage(), 500);
        }
    }
    
    public function download($id) {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $publication = $this->publicationModel->find($id);
            if (!$publication) {
                $this->errorResponse('Publication not found', 404);
            }
            
            if (!$publication['file_path'] || !file_exists($publication['file_path'])) {
                $this->errorResponse('File not found', 404);
            }
            
            // Increment download count
            $this->publicationModel->incrementDownloadCount($id);
            
            // Log download activity
            $this->logActivity($user['id'], 'download', 'publication', $id, 'Downloaded publication: ' . $publication['title']);
            
            // Serve file for download
            $filePath = $publication['file_path'];
            $fileName = basename($filePath);
            
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $fileName . '"');
            header('Content-Length: ' . filesize($filePath));
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            
            readfile($filePath);
            exit;
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to download file: ' . $e->getMessage(), 500);
        }
    }
    
    private function getCurrentUser() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        
        if (strpos($authHeader, 'Bearer ') === 0) {
            $token = substr($authHeader, 7);
            return $this->userModel->validateToken($token);
        }
        
        return null;
    }
    
    private function logActivity($userId, $action, $entityType, $entityId, $description) {
        try {
            $db = Database::getInstance();
            $sql = "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            $db->query($sql, [$userId, $action, $entityType, $entityId, $description, $ipAddress, $userAgent]);
        } catch (Exception $e) {
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }
}

