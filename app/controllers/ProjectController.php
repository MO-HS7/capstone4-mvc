<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../models/User.php';

class ProjectController extends Controller {
    private $projectModel;
    private $userModel;
    
    public function __construct() {
        $this->projectModel = new Project();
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
            $status = $_GET['status'] ?? '';
            $priority = $_GET['priority'] ?? '';
            
            if ($search) {
                $projects = $this->projectModel->searchProjects($search, $status ?: null, $priority ?: null);
            } else {
                $projects = $this->projectModel->getAllWithUsers($limit, $offset);
            }
            
            $total = $this->projectModel->count();
            
            $response = [
                'projects' => $projects,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ];
            
            $this->successResponse($response);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load projects: ' . $e->getMessage(), 500);
        }
    }
    
    public function show($id) {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $project = $this->projectModel->findWithUsers($id);
            
            if (!$project) {
                $this->errorResponse('Project not found', 404);
            }
            
            $this->successResponse($project);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load project: ' . $e->getMessage(), 500);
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
            
            // Set default values
            $projectData = [
                'title' => $data['title'],
                'description' => $data['description'] ?? '',
                'status' => $data['status'] ?? 'planning',
                'priority' => $data['priority'] ?? 'medium',
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'budget' => $data['budget'] ?? null,
                'progress' => intval($data['progress'] ?? 0),
                'assigned_to' => $data['assigned_to'] ?? null,
                'created_by' => $user['id'],
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Validate assigned user exists
            if ($projectData['assigned_to']) {
                $assignedUser = $this->userModel->find($projectData['assigned_to']);
                if (!$assignedUser) {
                    $this->errorResponse('Assigned user not found', 422);
                }
            }
            
            $projectId = $this->projectModel->create($projectData);
            
            if ($projectId) {
                $this->logActivity($user['id'], 'create', 'project', $projectId, 'Created new project: ' . $data['title']);
                
                $project = $this->projectModel->findWithUsers($projectId);
                $this->successResponse($project, 'Project created successfully');
            } else {
                $this->errorResponse('Failed to create project', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to create project: ' . $e->getMessage(), 500);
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
            $project = $this->projectModel->find($id);
            if (!$project) {
                $this->errorResponse('Project not found', 404);
            }
            
            $data = $this->getRequestData();
            $data = $this->sanitizeInput($data);
            
            // Prepare update data
            $updateData = [];
            $allowedFields = ['title', 'description', 'status', 'priority', 'start_date', 'end_date', 'budget', 'progress', 'assigned_to'];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }
            
            if (empty($updateData)) {
                $this->errorResponse('No valid fields to update', 422);
            }
            
            // Validate assigned user exists
            if (isset($updateData['assigned_to']) && $updateData['assigned_to']) {
                $assignedUser = $this->userModel->find($updateData['assigned_to']);
                if (!$assignedUser) {
                    $this->errorResponse('Assigned user not found', 422);
                }
            }
            
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            
            $updated = $this->projectModel->update($id, $updateData);
            
            if ($updated) {
                $this->logActivity($user['id'], 'update', 'project', $id, 'Updated project: ' . ($data['title'] ?? $project['title']));
                
                $updatedProject = $this->projectModel->findWithUsers($id);
                $this->successResponse($updatedProject, 'Project updated successfully');
            } else {
                $this->errorResponse('Failed to update project', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to update project: ' . $e->getMessage(), 500);
        }
    }
    
    public function delete($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user || $user['role'] !== 'admin') {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $project = $this->projectModel->find($id);
            if (!$project) {
                $this->errorResponse('Project not found', 404);
            }
            
            $deleted = $this->projectModel->delete($id);
            
            if ($deleted) {
                $this->logActivity($user['id'], 'delete', 'project', $id, 'Deleted project: ' . $project['title']);
                $this->successResponse(null, 'Project deleted successfully');
            } else {
                $this->errorResponse('Failed to delete project', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to delete project: ' . $e->getMessage(), 500);
        }
    }
    
    public function updateProgress($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $project = $this->projectModel->find($id);
            if (!$project) {
                $this->errorResponse('Project not found', 404);
            }
            
            $data = $this->getRequestData();
            $this->validateRequired($data, ['progress']);
            
            $progress = max(0, min(100, intval($data['progress'])));
            
            $updated = $this->projectModel->updateProgress($id, $progress);
            
            if ($updated) {
                $this->logActivity($user['id'], 'update', 'project', $id, "Updated project progress to {$progress}%");
                
                $updatedProject = $this->projectModel->findWithUsers($id);
                $this->successResponse($updatedProject, 'Project progress updated successfully');
            } else {
                $this->errorResponse('Failed to update project progress', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to update project progress: ' . $e->getMessage(), 500);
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

