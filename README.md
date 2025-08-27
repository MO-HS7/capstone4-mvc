The following is a digest of the repository "capstone4-mvc".
This digest is designed to be easily parsed by Large Language Models.

--- SUMMARY ---
Repository: capstone4-mvc
Files Analyzed: 34
Total Text Size: 171.89 KB
Estimated Tokens (text only): ~40,216

--- DIRECTORY STRUCTURE ---
capstone4-mvc/
├── app/
│   ├── config/
│   │   ├── config.php
│   │   └── database.php
│   ├── controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── FileController.php
│   │   ├── MessageController.php
│   │   ├── ProjectController.php
│   │   ├── PublicationController.php
│   │   ├── SettingsController.php
│   │   └── UserController.php
│   ├── core/
│   │   ├── app.php
│   │   ├── Controller.php
│   │   ├── Database.php
│   │   ├── Model.php
│   │   └── Router.php
│   ├── middleware/
│   │   └── AuthMiddleware.php
│   ├── models/
│   │   ├── Message.php
│   │   ├── Project.php
│   │   ├── Publication.php
│   │   └── User.php
│   └── views/
│       ├── messages/
│       │   ├── index.php
│       │   └── view.php
│       ├── projects/
│       │   ├── create.php
│       │   ├── edit.php
│       │   └── index.php
│       ├── publications/
│       │   ├── create.php
│       │   ├── edit.php
│       │   └── index.php
│       ├── settings/
│       │   └── index.php
│       └── users/
│           └── index.php
├── routes/
│   └── web.php
├── .htaccess
├── capstone4-mvc.txt
└── README.md


--- FILE CONTENTS ---
============================================================
FILE: app/config/config.php
============================================================
<?php

return [
    'app_name' => 'Sheba Admin API',
    'app_version' => '1.0.0',
    'debug' => true,
    'timezone' => 'UTC',
    'jwt_secret' => 'your-secret-key-here-change-in-production',
    'jwt_expiry' => 86400, // 24 hours
    'cors' => [
        'allowed_origins' => ['*'],
        'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With']
    ],
    'upload' => [
        'max_size' => 10485760, // 10MB
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'],
        'upload_path' => 'uploads/'
    ]
];



============================================================
FILE: app/config/database.php
============================================================
<?php

return [
    'host' => 'localhost',
    'dbname' => 'sheba_admin',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ]
];


============================================================
FILE: app/controllers/AuthController.php
============================================================
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/User.php';

class AuthController extends Controller {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $data = $this->getRequestData();
        $this->validateRequired($data, ['login', 'password']);
        
        $login = $this->sanitizeInput($data['login']);
        $password = $data['password'];
        
        // Authenticate user
        $user = $this->userModel->authenticate($login, $password);
        
        if (!$user) {
            $this->errorResponse('Invalid credentials', 401);
        }
        
        // Create auth token
        $token = $this->userModel->createAuthToken($user['id']);
        
        // Log activity
        $this->logActivity($user['id'], 'login', 'user', $user['id'], 'User logged in successfully');
        
        // Return user data with token
        $userData = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'avatar' => $user['avatar'],
            'auth_token' => $token
        ];
        
        $this->successResponse($userData, 'Login successful');
    }
    
    public function logout() {
        $user = $this->getCurrentUser();
        
        if ($user) {
            $this->userModel->revokeToken($user['id']);
            $this->logActivity($user['id'], 'logout', 'user', $user['id'], 'User logged out');
        }
        
        $this->successResponse(null, 'Logout successful');
    }
    
    public function me() {
        $user = $this->getCurrentUser();
        
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        $userData = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'avatar' => $user['avatar'],
            'phone' => $user['phone'],
            'status' => $user['status'],
            'last_login' => $user['last_login'],
            'created_at' => $user['created_at']
        ];
        
        $this->successResponse($userData);
    }
    
    public function updateProfile() {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        $data = $this->getRequestData();
        $data = $this->sanitizeInput($data);
        
        // Validate email if provided
        if (isset($data['email']) && !$this->validateEmail($data['email'])) {
            $this->errorResponse('Invalid email format', 422);
        }
        
        // Check if email is already taken by another user
        if (isset($data['email']) && $data['email'] !== $user['email']) {
            $existingUser = $this->userModel->findByEmail($data['email']);
            if ($existingUser && $existingUser['id'] !== $user['id']) {
                $this->errorResponse('Email already exists', 422);
            }
        }
        
        $updated = $this->userModel->updateProfile($user['id'], $data);
        
        if ($updated) {
            $this->logActivity($user['id'], 'update', 'user', $user['id'], 'Profile updated');
            $this->successResponse(null, 'Profile updated successfully');
        } else {
            $this->errorResponse('Failed to update profile', 500);
        }
    }
    
    public function changePassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        $data = $this->getRequestData();
        $this->validateRequired($data, ['current_password', 'new_password']);
        
        // Verify current password
        if (!password_verify($data['current_password'], $user['password'])) {
            $this->errorResponse('Current password is incorrect', 422);
        }
        
        // Validate new password
        if (strlen($data['new_password']) < 6) {
            $this->errorResponse('New password must be at least 6 characters', 422);
        }
        
        $updated = $this->userModel->changePassword($user['id'], $data['new_password']);
        
        if ($updated) {
            $this->logActivity($user['id'], 'change_password', 'user', $user['id'], 'Password changed');
            $this->successResponse(null, 'Password changed successfully');
        } else {
            $this->errorResponse('Failed to change password', 500);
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
            // Log error but don't fail the main operation
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }
}



============================================================
FILE: app/controllers/DashboardController.php
============================================================
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../models/Publication.php';
require_once __DIR__ . '/../models/Message.php';

class DashboardController extends Controller {
    private $userModel;
    private $projectModel;
    private $publicationModel;
    private $messageModel;
    
    public function __construct() {
        $this->userModel = new User();
        $this->projectModel = new Project();
        $this->publicationModel = new Publication();
        $this->messageModel = new Message();
    }
    
    public function index() {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            // Get statistics from all models
            $userStats = $this->userModel->getUserStats();
            $projectStats = $this->projectModel->getProjectStats();
            $publicationStats = $this->publicationModel->getPublicationStats();
            $messageStats = $this->messageModel->getMessageStats();
            
            // Get recent activities
            $recentProjects = $this->projectModel->getRecentProjects(5);
            $recentPublications = $this->publicationModel->getRecentPublications(5);
            $recentMessages = $this->messageModel->getRecentMessages(5);
            $recentUserActivity = $this->userModel->getRecentActivity(5);
            
            // Compile dashboard data
            $dashboardData = [
                'statistics' => [
                    'users' => $userStats,
                    'projects' => $projectStats,
                    'publications' => $publicationStats,
                    'messages' => $messageStats
                ],
                'recent_activities' => [
                    'projects' => $recentProjects,
                    'publications' => $recentPublications,
                    'messages' => $recentMessages,
                    'user_activity' => $recentUserActivity
                ],
                'summary' => [
                    'total_users' => $userStats['total_users'],
                    'total_projects' => $projectStats['total_projects'],
                    'total_publications' => $publicationStats['total_publications'],
                    'unread_messages' => $messageStats['unread_messages'],
                    'active_projects' => $projectStats['projects_by_status']['in_progress'] ?? 0,
                    'published_publications' => $publicationStats['publications_by_status']['published'] ?? 0
                ]
            ];
            
            $this->successResponse($dashboardData);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load dashboard data: ' . $e->getMessage(), 500);
        }
    }
    
    public function getStats() {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $stats = [
                'users' => $this->userModel->getUserStats(),
                'projects' => $this->projectModel->getProjectStats(),
                'publications' => $this->publicationModel->getPublicationStats(),
                'messages' => $this->messageModel->getMessageStats()
            ];
            
            $this->successResponse($stats);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load statistics: ' . $e->getMessage(), 500);
        }
    }
    
    public function getRecentActivity() {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $limit = $_GET['limit'] ?? 10;
            $limit = min(50, max(1, intval($limit))); // Limit between 1 and 50
            
            $db = Database::getInstance();
            $sql = "SELECT al.*, u.name as user_name 
                    FROM activity_logs al 
                    LEFT JOIN users u ON al.user_id = u.id 
                    ORDER BY al.created_at DESC 
                    LIMIT ?";
            
            $activities = $db->fetchAll($sql, [$limit]);
            
            $this->successResponse($activities);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load recent activity: ' . $e->getMessage(), 500);
        }
    }
    
    public function getSystemInfo() {
        $user = $this->getCurrentUser();
        if (!$user || $user['role'] !== 'admin') {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $systemInfo = [
                'php_version' => PHP_VERSION,
                'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
                'database_version' => $this->getDatabaseVersion(),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
                'disk_space' => $this->getDiskSpace(),
                'server_time' => date('Y-m-d H:i:s'),
                'timezone' => date_default_timezone_get()
            ];
            
            $this->successResponse($systemInfo);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load system info: ' . $e->getMessage(), 500);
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
    
    private function getDatabaseVersion() {
        try {
            $db = Database::getInstance();
            $result = $db->fetch("SELECT VERSION() as version");
            return $result['version'] ?? 'Unknown';
        } catch (Exception $e) {
            return 'Unknown';
        }
    }
    
    private function getDiskSpace() {
        try {
            $bytes = disk_free_space('.');
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            
            for ($i = 0; $bytes > 1024; $i++) {
                $bytes /= 1024;
            }
            
            return round($bytes, 2) . ' ' . $units[$i];
        } catch (Exception $e) {
            return 'Unknown';
        }
    }
}



============================================================
FILE: app/controllers/FileController.php
============================================================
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



============================================================
FILE: app/controllers/MessageController.php
============================================================
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Message.php';
require_once __DIR__ . '/../models/User.php';

class MessageController extends Controller {
    private $messageModel;
    private $userModel;
    
    public function __construct() {
        $this->messageModel = new Message();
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
                $messages = $this->messageModel->searchMessages($search, $status ?: null, $priority ?: null);
            } else {
                $messages = $this->messageModel->getAllWithAssignee($limit, $offset);
            }
            
            $total = $this->messageModel->count();
            
            $response = [
                'messages' => $messages,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ];
            
            $this->successResponse($response);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load messages: ' . $e->getMessage(), 500);
        }
    }
    
    public function show($id) {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $message = $this->messageModel->findWithAssignee($id);
            
            if (!$message) {
                $this->errorResponse('Message not found', 404);
            }
            
            // Auto-mark as read if unread
            if ($message['status'] === 'unread') {
                $this->messageModel->markAsRead($id);
                $message['status'] = 'read';
            }
            
            $this->successResponse($message);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load message: ' . $e->getMessage(), 500);
        }
    }
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        // Allow public access for contact form submissions
        $data = $this->getRequestData();
        $this->validateRequired($data, ['subject', 'content', 'sender_name', 'sender_email']);
        
        try {
            $data = $this->sanitizeInput($data);
            
            // Validate email
            if (!$this->validateEmail($data['sender_email'])) {
                $this->errorResponse('Invalid email format', 422);
            }
            
            $messageData = [
                'subject' => $data['subject'],
                'content' => $data['content'],
                'sender_name' => $data['sender_name'],
                'sender_email' => $data['sender_email'],
                'sender_phone' => $data['sender_phone'] ?? null,
                'priority' => $data['priority'] ?? 'medium',
                'status' => 'unread',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $messageId = $this->messageModel->create($messageData);
            
            if ($messageId) {
                $message = $this->messageModel->findWithAssignee($messageId);
                $this->successResponse($message, 'Message sent successfully');
            } else {
                $this->errorResponse('Failed to send message', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to send message: ' . $e->getMessage(), 500);
        }
    }
    
    public function updateStatus($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $message = $this->messageModel->find($id);
            if (!$message) {
                $this->errorResponse('Message not found', 404);
            }
            
            $data = $this->getRequestData();
            $this->validateRequired($data, ['status']);
            
            $status = $data['status'];
            $updated = $this->messageModel->updateStatus($id, $status);
            
            if ($updated) {
                $this->logActivity($user['id'], 'update_status', 'message', $id, "Changed message status to: $status");
                
                $updatedMessage = $this->messageModel->findWithAssignee($id);
                $this->successResponse($updatedMessage, 'Message status updated successfully');
            } else {
                $this->errorResponse('Failed to update message status', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to update message status: ' . $e->getMessage(), 500);
        }
    }
    
    public function assign($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user || $user['role'] === 'viewer') {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $message = $this->messageModel->find($id);
            if (!$message) {
                $this->errorResponse('Message not found', 404);
            }
            
            $data = $this->getRequestData();
            $this->validateRequired($data, ['assigned_to']);
            
            $assignedUserId = $data['assigned_to'];
            
            // Validate assigned user exists
            $assignedUser = $this->userModel->find($assignedUserId);
            if (!$assignedUser) {
                $this->errorResponse('Assigned user not found', 422);
            }
            
            $updated = $this->messageModel->assignMessage($id, $assignedUserId);
            
            if ($updated) {
                $this->logActivity($user['id'], 'assign', 'message', $id, "Assigned message to: " . $assignedUser['name']);
                
                $updatedMessage = $this->messageModel->findWithAssignee($id);
                $this->successResponse($updatedMessage, 'Message assigned successfully');
            } else {
                $this->errorResponse('Failed to assign message', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to assign message: ' . $e->getMessage(), 500);
        }
    }
    
    public function reply($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user || $user['role'] === 'viewer') {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $message = $this->messageModel->find($id);
            if (!$message) {
                $this->errorResponse('Message not found', 404);
            }
            
            $data = $this->getRequestData();
            $this->validateRequired($data, ['reply_content']);
            
            $replyContent = $this->sanitizeInput($data['reply_content']);
            
            $updated = $this->messageModel->replyToMessage($id, $replyContent);
            
            if ($updated) {
                $this->logActivity($user['id'], 'reply', 'message', $id, 'Replied to message');
                
                $updatedMessage = $this->messageModel->findWithAssignee($id);
                $this->successResponse($updatedMessage, 'Reply sent successfully');
            } else {
                $this->errorResponse('Failed to send reply', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to send reply: ' . $e->getMessage(), 500);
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
            $message = $this->messageModel->find($id);
            if (!$message) {
                $this->errorResponse('Message not found', 404);
            }
            
            $deleted = $this->messageModel->delete($id);
            
            if ($deleted) {
                $this->logActivity($user['id'], 'delete', 'message', $id, 'Deleted message: ' . $message['subject']);
                $this->successResponse(null, 'Message deleted successfully');
            } else {
                $this->errorResponse('Failed to delete message', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to delete message: ' . $e->getMessage(), 500);
        }
    }
    
    public function getUnread() {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $unreadMessages = $this->messageModel->getUnreadMessages($user['id']);
            $this->successResponse($unreadMessages);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load unread messages: ' . $e->getMessage(), 500);
        }
    }
    
    public function markAllAsRead() {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $db = Database::getInstance();
            $sql = "UPDATE messages SET status = 'read', updated_at = NOW() WHERE status = 'unread'";
            
            if ($user['role'] !== 'admin') {
                $sql .= " AND (assigned_to = ? OR assigned_to IS NULL)";
                $stmt = $db->query($sql, [$user['id']]);
            } else {
                $stmt = $db->query($sql);
            }
            
            $affectedRows = $stmt->rowCount();
            
            $this->logActivity($user['id'], 'mark_all_read', 'message', null, "Marked $affectedRows messages as read");
            $this->successResponse(['affected_rows' => $affectedRows], 'All messages marked as read');
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to mark messages as read: ' . $e->getMessage(), 500);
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



============================================================
FILE: app/controllers/ProjectController.php
============================================================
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



============================================================
FILE: app/controllers/PublicationController.php
============================================================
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



============================================================
FILE: app/core/Controller.php
============================================================
<?php

class Controller {
    
    protected function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    protected function successResponse($data = null, $message = 'Success') {
        $response = [
            'success' => true,
            'message' => $message
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        $this->jsonResponse($response);
    }
    
    protected function errorResponse($message = 'Error', $statusCode = 400, $errors = null) {
        $response = [
            'success' => false,
            'message' => $message
        ];
        
        if ($errors !== null) {
            $response['errors'] = $errors;
        }
        
        $this->jsonResponse($response, $statusCode);
    }
    
    protected function getRequestData() {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        
        if (strpos($contentType, 'application/json') !== false) {
            $input = file_get_contents('php://input');
            return json_decode($input, true) ?? [];
        }
        
        return $_POST;
    }
    
    protected function validateRequired($data, $required) {
        $missing = [];
        
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            $this->errorResponse('Missing required fields: ' . implode(', ', $missing), 422);
        }
        
        return true;
    }
    
    protected function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([$this, 'sanitizeInput'], $data);
        }
        
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
    
    protected function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    protected function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
}



============================================================
FILE: app/core/Database.php
============================================================
<?php

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        $config = require_once __DIR__ . '/../config/database.php';
        
        try {
            $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
            $this->connection = new PDO($dsn, $config['username'], $config['password'], $config['options']);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception("Query failed: " . $e->getMessage());
        }
    }
    
    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    public function commit() {
        return $this->connection->commit();
    }
    
    public function rollback() {
        return $this->connection->rollback();
    }
}



============================================================
FILE: app/core/Model.php
============================================================
<?php

require_once __DIR__ . '/Database.php';

class Model {
    protected $db;
    protected $table;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = ?";
        return $this->db->fetch($sql, [$id]);
    }
    
    public function findAll($conditions = [], $limit = null, $offset = null) {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];
        
        if (!empty($conditions)) {
            $whereClause = [];
            foreach ($conditions as $field => $value) {
                $whereClause[] = "$field = ?";
                $params[] = $value;
            }
            $sql .= " WHERE " . implode(' AND ', $whereClause);
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
            if ($offset) {
                $sql .= " OFFSET $offset";
            }
        }
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function create($data) {
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        $this->db->query($sql, array_values($data));
        return $this->db->lastInsertId();
    }
    
    public function update($id, $data) {
        $fields = array_keys($data);
        $setClause = array_map(function($field) {
            return "$field = ?";
        }, $fields);
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $setClause) . " WHERE id = ?";
        
        $params = array_values($data);
        $params[] = $id;
        
        $stmt = $this->db->query($sql, $params);
        return $stmt->rowCount();
    }
    
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->query($sql, [$id]);
        return $stmt->rowCount();
    }
    
    public function count($conditions = []) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $params = [];
        
        if (!empty($conditions)) {
            $whereClause = [];
            foreach ($conditions as $field => $value) {
                $whereClause[] = "$field = ?";
                $params[] = $value;
            }
            $sql .= " WHERE " . implode(' AND ', $whereClause);
        }
        
        $result = $this->db->fetch($sql, $params);
        return $result['count'];
    }
}



============================================================
FILE: app/models/Message.php
============================================================
<?php

require_once __DIR__ . '/../core/Model.php';

class Message extends Model {
    protected $table = 'messages';
    
    public function getAllWithAssignee($limit = null, $offset = null) {
        $sql = "SELECT m.*, u.name as assigned_to_name, u.email as assigned_to_email
                FROM {$this->table} m
                LEFT JOIN users u ON m.assigned_to = u.id
                ORDER BY m.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
            if ($offset) {
                $sql .= " OFFSET $offset";
            }
        }
        
        return $this->db->fetchAll($sql);
    }
    
    public function findWithAssignee($id) {
        $sql = "SELECT m.*, u.name as assigned_to_name, u.email as assigned_to_email
                FROM {$this->table} m
                LEFT JOIN users u ON m.assigned_to = u.id
                WHERE m.id = ?";
        
        return $this->db->fetch($sql, [$id]);
    }
    
    public function getMessageStats() {
        $stats = [];
        
        // Total messages
        $stats['total_messages'] = $this->count();
        
        // Messages by status
        $sql = "SELECT status, COUNT(*) as count FROM {$this->table} GROUP BY status";
        $statusStats = $this->db->fetchAll($sql);
        $stats['messages_by_status'] = [];
        foreach ($statusStats as $status) {
            $stats['messages_by_status'][$status['status']] = $status['count'];
        }
        
        // Messages by priority
        $sql = "SELECT priority, COUNT(*) as count FROM {$this->table} GROUP BY priority";
        $priorityStats = $this->db->fetchAll($sql);
        $stats['messages_by_priority'] = [];
        foreach ($priorityStats as $priority) {
            $stats['messages_by_priority'][$priority['priority']] = $priority['count'];
        }
        
        // Unread messages
        $stats['unread_messages'] = $this->count(['status' => 'unread']);
        
        // High priority messages
        $stats['high_priority_messages'] = $this->count(['priority' => 'high']);
        
        // Messages today
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE DATE(created_at) = CURDATE()";
        $result = $this->db->fetch($sql);
        $stats['messages_today'] = $result['count'];
        
        return $stats;
    }
    
    public function getRecentMessages($limit = 5) {
        return $this->getAllWithAssignee($limit);
    }
    
    public function searchMessages($query, $status = null, $priority = null) {
        $sql = "SELECT m.*, u.name as assigned_to_name
                FROM {$this->table} m
                LEFT JOIN users u ON m.assigned_to = u.id
                WHERE (m.subject LIKE ? OR m.content LIKE ? OR m.sender_name LIKE ? OR m.sender_email LIKE ?)";
        
        $params = ["%$query%", "%$query%", "%$query%", "%$query%"];
        
        if ($status) {
            $sql .= " AND m.status = ?";
            $params[] = $status;
        }
        
        if ($priority) {
            $sql .= " AND m.priority = ?";
            $params[] = $priority;
        }
        
        $sql .= " ORDER BY m.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function markAsRead($id) {
        $data = [
            'status' => 'read',
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($id, $data);
    }
    
    public function assignMessage($id, $userId) {
        $data = [
            'assigned_to' => $userId,
            'status' => 'read',
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($id, $data);
    }
    
    public function replyToMessage($id, $replyContent) {
        $data = [
            'status' => 'replied',
            'reply_content' => $replyContent,
            'replied_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($id, $data);
    }
    
    public function getMessagesByAssignee($userId) {
        $sql = "SELECT * FROM {$this->table} WHERE assigned_to = ? ORDER BY created_at DESC";
        return $this->db->fetchAll($sql, [$userId]);
    }
    
    public function getUnreadMessages($userId = null) {
        $sql = "SELECT m.*, u.name as assigned_to_name
                FROM {$this->table} m
                LEFT JOIN users u ON m.assigned_to = u.id
                WHERE m.status = 'unread'";
        
        $params = [];
        
        if ($userId) {
            $sql .= " AND (m.assigned_to = ? OR m.assigned_to IS NULL)";
            $params[] = $userId;
        }
        
        $sql .= " ORDER BY m.priority DESC, m.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function updateStatus($id, $status) {
        $allowedStatuses = ['unread', 'read', 'replied', 'archived'];
        
        if (!in_array($status, $allowedStatuses)) {
            return false;
        }
        
        $data = [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($id, $data);
    }
    
    public function getMessagesByDateRange($startDate, $endDate) {
        $sql = "SELECT m.*, u.name as assigned_to_name
                FROM {$this->table} m
                LEFT JOIN users u ON m.assigned_to = u.id
                WHERE DATE(m.created_at) BETWEEN ? AND ?
                ORDER BY m.created_at DESC";
        
        return $this->db->fetchAll($sql, [$startDate, $endDate]);
    }
}



============================================================
FILE: app/models/Project.php
============================================================
<?php

require_once __DIR__ . '/../core/Model.php';

class Project extends Model {
    protected $table = 'projects';
    
    public function getAllWithUsers($limit = null, $offset = null) {
        $sql = "SELECT p.*, 
                       u1.name as assigned_to_name,
                       u2.name as created_by_name
                FROM {$this->table} p
                LEFT JOIN users u1 ON p.assigned_to = u1.id
                LEFT JOIN users u2 ON p.created_by = u2.id
                ORDER BY p.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
            if ($offset) {
                $sql .= " OFFSET $offset";
            }
        }
        
        return $this->db->fetchAll($sql);
    }
    
    public function findWithUsers($id) {
        $sql = "SELECT p.*, 
                       u1.name as assigned_to_name, u1.email as assigned_to_email,
                       u2.name as created_by_name, u2.email as created_by_email
                FROM {$this->table} p
                LEFT JOIN users u1 ON p.assigned_to = u1.id
                LEFT JOIN users u2 ON p.created_by = u2.id
                WHERE p.id = ?";
        
        return $this->db->fetch($sql, [$id]);
    }
    
    public function getProjectStats() {
        $stats = [];
        
        // Total projects
        $stats['total_projects'] = $this->count();
        
        // Projects by status
        $sql = "SELECT status, COUNT(*) as count FROM {$this->table} GROUP BY status";
        $statusStats = $this->db->fetchAll($sql);
        $stats['projects_by_status'] = [];
        foreach ($statusStats as $status) {
            $stats['projects_by_status'][$status['status']] = $status['count'];
        }
        
        // Projects by priority
        $sql = "SELECT priority, COUNT(*) as count FROM {$this->table} GROUP BY priority";
        $priorityStats = $this->db->fetchAll($sql);
        $stats['projects_by_priority'] = [];
        foreach ($priorityStats as $priority) {
            $stats['projects_by_priority'][$priority['priority']] = $priority['count'];
        }
        
        // Average progress
        $sql = "SELECT AVG(progress) as avg_progress FROM {$this->table} WHERE status != 'cancelled'";
        $result = $this->db->fetch($sql);
        $stats['average_progress'] = round($result['avg_progress'], 2);
        
        // Total budget
        $sql = "SELECT SUM(budget) as total_budget FROM {$this->table} WHERE budget IS NOT NULL";
        $result = $this->db->fetch($sql);
        $stats['total_budget'] = $result['total_budget'] ?? 0;
        
        return $stats;
    }
    
    public function getRecentProjects($limit = 5) {
        return $this->getAllWithUsers($limit);
    }
    
    public function searchProjects($query, $status = null, $priority = null) {
        $sql = "SELECT p.*, 
                       u1.name as assigned_to_name,
                       u2.name as created_by_name
                FROM {$this->table} p
                LEFT JOIN users u1 ON p.assigned_to = u1.id
                LEFT JOIN users u2 ON p.created_by = u2.id
                WHERE (p.title LIKE ? OR p.description LIKE ?)";
        
        $params = ["%$query%", "%$query%"];
        
        if ($status) {
            $sql .= " AND p.status = ?";
            $params[] = $status;
        }
        
        if ($priority) {
            $sql .= " AND p.priority = ?";
            $params[] = $priority;
        }
        
        $sql .= " ORDER BY p.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function updateProgress($id, $progress) {
        $data = [
            'progress' => max(0, min(100, $progress)),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Auto-complete project if progress reaches 100%
        if ($progress >= 100) {
            $data['status'] = 'completed';
        }
        
        return $this->update($id, $data);
    }
    
    public function getProjectsByUser($userId, $role = 'assigned_to') {
        $field = $role === 'created_by' ? 'created_by' : 'assigned_to';
        
        $sql = "SELECT p.*, 
                       u1.name as assigned_to_name,
                       u2.name as created_by_name
                FROM {$this->table} p
                LEFT JOIN users u1 ON p.assigned_to = u1.id
                LEFT JOIN users u2 ON p.created_by = u2.id
                WHERE p.$field = ?
                ORDER BY p.created_at DESC";
        
        return $this->db->fetchAll($sql, [$userId]);
    }
}



============================================================
FILE: app/models/Publication.php
============================================================
<?php

require_once __DIR__ . '/../core/Model.php';

class Publication extends Model {
    protected $table = 'publications';
    
    public function getAllWithAuthors($limit = null, $offset = null) {
        $sql = "SELECT p.*, u.name as author_name, u.email as author_email
                FROM {$this->table} p
                LEFT JOIN users u ON p.author_id = u.id
                ORDER BY p.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
            if ($offset) {
                $sql .= " OFFSET $offset";
            }
        }
        
        return $this->db->fetchAll($sql);
    }
    
    public function findWithAuthor($id) {
        $sql = "SELECT p.*, u.name as author_name, u.email as author_email
                FROM {$this->table} p
                LEFT JOIN users u ON p.author_id = u.id
                WHERE p.id = ?";
        
        return $this->db->fetch($sql, [$id]);
    }
    
    public function getPublicationStats() {
        $stats = [];
        
        // Total publications
        $stats['total_publications'] = $this->count();
        
        // Publications by status
        $sql = "SELECT status, COUNT(*) as count FROM {$this->table} GROUP BY status";
        $statusStats = $this->db->fetchAll($sql);
        $stats['publications_by_status'] = [];
        foreach ($statusStats as $status) {
            $stats['publications_by_status'][$status['status']] = $status['count'];
        }
        
        // Publications by type
        $sql = "SELECT type, COUNT(*) as count FROM {$this->table} GROUP BY type";
        $typeStats = $this->db->fetchAll($sql);
        $stats['publications_by_type'] = [];
        foreach ($typeStats as $type) {
            $stats['publications_by_type'][$type['type']] = $type['count'];
        }
        
        // Total downloads
        $sql = "SELECT SUM(download_count) as total_downloads FROM {$this->table}";
        $result = $this->db->fetch($sql);
        $stats['total_downloads'] = $result['total_downloads'] ?? 0;
        
        // Most downloaded
        $sql = "SELECT title, download_count FROM {$this->table} WHERE status = 'published' ORDER BY download_count DESC LIMIT 5";
        $stats['most_downloaded'] = $this->db->fetchAll($sql);
        
        return $stats;
    }
    
    public function getRecentPublications($limit = 5) {
        return $this->getAllWithAuthors($limit);
    }
    
    public function searchPublications($query, $type = null, $status = null) {
        $sql = "SELECT p.*, u.name as author_name
                FROM {$this->table} p
                LEFT JOIN users u ON p.author_id = u.id
                WHERE (p.title LIKE ? OR p.description LIKE ?)";
        
        $params = ["%$query%", "%$query%"];
        
        if ($type) {
            $sql .= " AND p.type = ?";
            $params[] = $type;
        }
        
        if ($status) {
            $sql .= " AND p.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY p.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function publish($id) {
        $data = [
            'status' => 'published',
            'published_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($id, $data);
    }
    
    public function incrementDownloadCount($id) {
        $sql = "UPDATE {$this->table} SET download_count = download_count + 1 WHERE id = ?";
        return $this->db->query($sql, [$id]);
    }
    
    public function getPublicationsByAuthor($authorId) {
        $sql = "SELECT * FROM {$this->table} WHERE author_id = ? ORDER BY created_at DESC";
        return $this->db->fetchAll($sql, [$authorId]);
    }
    
    public function getPublishedPublications($limit = null) {
        $sql = "SELECT p.*, u.name as author_name
                FROM {$this->table} p
                LEFT JOIN users u ON p.author_id = u.id
                WHERE p.status = 'published'
                ORDER BY p.published_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
        }
        
        return $this->db->fetchAll($sql);
    }
    
    public function handleFileUpload($file, $uploadDir = 'uploads/') {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        $allowedTypes = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'];
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($fileExtension, $allowedTypes)) {
            return false;
        }
        
        $fileName = uniqid() . '.' . $fileExtension;
        $filePath = $uploadDir . $fileName;
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            return [
                'file_path' => $filePath,
                'file_size' => $file['size'],
                'file_type' => $file['type'],
                'original_name' => $file['name']
            ];
        }
        
        return false;
    }
}



============================================================
FILE: app/models/User.php
============================================================
<?php

require_once __DIR__ . '/../core/Model.php';

class User extends Model {
    protected $table = 'users';
    
    public function authenticate($login, $password) {
        $sql = "SELECT * FROM {$this->table} WHERE email = ? AND status = 'active'";
        $user = $this->db->fetch($sql, [$login]);
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        
        return false;
    }
    
    public function createAuthToken($userId) {
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 86400); // 24 hours
        
        $sql = "UPDATE {$this->table} SET auth_token = ?, token_expires_at = ?, last_login = NOW() WHERE id = ?";
        $this->db->query($sql, [$token, $expiresAt, $userId]);
        
        return $token;
    }
    
    public function validateToken($token) {
        $sql = "SELECT * FROM {$this->table} WHERE auth_token = ? AND token_expires_at > NOW() AND status = 'active'";
        return $this->db->fetch($sql, [$token]);
    }
    
    public function revokeToken($userId) {
        $sql = "UPDATE {$this->table} SET auth_token = NULL, token_expires_at = NULL WHERE id = ?";
        return $this->db->query($sql, [$userId]);
    }
    
    public function findByEmail($email) {
        $sql = "SELECT * FROM {$this->table} WHERE email = ?";
        return $this->db->fetch($sql, [$email]);
    }
    
    public function updateProfile($userId, $data) {
        $allowedFields = ['name', 'email', 'phone', 'avatar'];
        $updateData = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (!empty($updateData)) {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            return $this->update($userId, $updateData);
        }
        
        return false;
    }
    
    public function changePassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $data = [
            'password' => $hashedPassword,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($userId, $data);
    }
    
    public function getUserStats() {
        $stats = [];
        
        // Total users
        $stats['total_users'] = $this->count();
        
        // Active users
        $stats['active_users'] = $this->count(['status' => 'active']);
        
        // Users by role
        $sql = "SELECT role, COUNT(*) as count FROM {$this->table} GROUP BY role";
        $roleStats = $this->db->fetchAll($sql);
        $stats['users_by_role'] = [];
        foreach ($roleStats as $role) {
            $stats['users_by_role'][$role['role']] = $role['count'];
        }
        
        // Recent logins (last 7 days)
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $result = $this->db->fetch($sql);
        $stats['recent_logins'] = $result['count'];
        
        return $stats;
    }
    
    public function getRecentActivity($limit = 10) {
        $sql = "SELECT u.name, u.email, u.last_login, u.status 
                FROM {$this->table} u 
                WHERE u.last_login IS NOT NULL 
                ORDER BY u.last_login DESC 
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$limit]);
    }
}



============================================================
FILE: .htaccess
============================================================
RewriteEngine On

RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d

RewriteRule ^(.*)$ public/index.php [L]


============================================================
FILE: capstone4-mvc.txt
============================================================
The following is a digest of the repository "capstone4-mvc".
This digest is designed to be easily parsed by Large Language Models.

--- SUMMARY ---
Repository: capstone4-mvc
Files Analyzed: 33
Total Text Size: 83.71 KB
Estimated Tokens (text only): ~20,049

--- DIRECTORY STRUCTURE ---
capstone4-mvc/
├── app/
│   ├── config/
│   │   ├── config.php
│   │   └── database.php
│   ├── controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── FileController.php
│   │   ├── MessageController.php
│   │   ├── ProjectController.php
│   │   ├── PublicationController.php
│   │   ├── SettingsController.php
│   │   └── UserController.php
│   ├── core/
│   │   ├── app.php
│   │   ├── Controller.php
│   │   ├── Database.php
│   │   ├── Model.php
│   │   └── Router.php
│   ├── middleware/
│   │   └── AuthMiddleware.php
│   ├── models/
│   │   ├── Message.php
│   │   ├── Project.php
│   │   ├── Publication.php
│   │   └── User.php
│   └── views/
│       ├── messages/
│       │   ├── index.php
│       │   └── view.php
│       ├── projects/
│       │   ├── create.php
│       │   ├── edit.php
│       │   └── index.php
│       ├── publications/
│       │   ├── create.php
│       │   ├── edit.php
│       │   └── index.php
│       ├── settings/
│       │   └── index.php
│       └── users/
│           └── index.php
├── routes/
│   └── web.php
├── .htaccess
└── README.md


--- FILE CONTENTS ---
============================================================
FILE: app/config/config.php
============================================================
<?php

return [
    'app_name' => 'Sheba Admin API',
    'app_version' => '1.0.0',
    'debug' => true,
    'timezone' => 'UTC',
    'jwt_secret' => 'your-secret-key-here-change-in-production',
    'jwt_expiry' => 86400, // 24 hours
    'cors' => [
        'allowed_origins' => ['*'],
        'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With']
    ],
    'upload' => [
        'max_size' => 10485760, // 10MB
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'],
        'upload_path' => 'uploads/'
    ]
];



============================================================
FILE: app/config/database.php
============================================================
<?php

return [
    'host' => 'localhost',
    'dbname' => 'sheba_admin',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
];



============================================================
FILE: app/controllers/AuthController.php
============================================================
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/User.php';

class AuthController extends Controller {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $data = $this->getRequestData();
        $this->validateRequired($data, ['login', 'password']);
        
        $login = $this->sanitizeInput($data['login']);
        $password = $data['password'];
        
        // Authenticate user
        $user = $this->userModel->authenticate($login, $password);
        
        if (!$user) {
            $this->errorResponse('Invalid credentials', 401);
        }
        
        // Create auth token
        $token = $this->userModel->createAuthToken($user['id']);
        
        // Log activity
        $this->logActivity($user['id'], 'login', 'user', $user['id'], 'User logged in successfully');
        
        // Return user data with token
        $userData = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'avatar' => $user['avatar'],
            'auth_token' => $token
        ];
        
        $this->successResponse($userData, 'Login successful');
    }
    
    public function logout() {
        $user = $this->getCurrentUser();
        
        if ($user) {
            $this->userModel->revokeToken($user['id']);
            $this->logActivity($user['id'], 'logout', 'user', $user['id'], 'User logged out');
        }
        
        $this->successResponse(null, 'Logout successful');
    }
    
    public function me() {
        $user = $this->getCurrentUser();
        
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        $userData = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'avatar' => $user['avatar'],
            'phone' => $user['phone'],
            'status' => $user['status'],
            'last_login' => $user['last_login'],
            'created_at' => $user['created_at']
        ];
        
        $this->successResponse($userData);
    }
    
    public function updateProfile() {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        $data = $this->getRequestData();
        $data = $this->sanitizeInput($data);
        
        // Validate email if provided
        if (isset($data['email']) && !$this->validateEmail($data['email'])) {
            $this->errorResponse('Invalid email format', 422);
        }
        
        // Check if email is already taken by another user
        if (isset($data['email']) && $data['email'] !== $user['email']) {
            $existingUser = $this->userModel->findByEmail($data['email']);
            if ($existingUser && $existingUser['id'] !== $user['id']) {
                $this->errorResponse('Email already exists', 422);
            }
        }
        
        $updated = $this->userModel->updateProfile($user['id'], $data);
        
        if ($updated) {
            $this->logActivity($user['id'], 'update', 'user', $user['id'], 'Profile updated');
            $this->successResponse(null, 'Profile updated successfully');
        } else {
            $this->errorResponse('Failed to update profile', 500);
        }
    }
    
    public function changePassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        $data = $this->getRequestData();
        $this->validateRequired($data, ['current_password', 'new_password']);
        
        // Verify current password
        if (!password_verify($data['current_password'], $user['password'])) {
            $this->errorResponse('Current password is incorrect', 422);
        }
        
        // Validate new password
        if (strlen($data['new_password']) < 6) {
            $this->errorResponse('New password must be at least 6 characters', 422);
        }
        
        $updated = $this->userModel->changePassword($user['id'], $data['new_password']);
        
        if ($updated) {
            $this->logActivity($user['id'], 'change_password', 'user', $user['id'], 'Password changed');
            $this->successResponse(null, 'Password changed successfully');
        } else {
            $this->errorResponse('Failed to change password', 500);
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
            // Log error but don't fail the main operation
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }
}



============================================================
FILE: app/controllers/DashboardController.php
============================================================
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../models/Publication.php';
require_once __DIR__ . '/../models/Message.php';

class DashboardController extends Controller {
    private $userModel;
    private $projectModel;
    private $publicationModel;
    private $messageModel;
    
    public function __construct() {
        $this->userModel = new User();
        $this->projectModel = new Project();
        $this->publicationModel = new Publication();
        $this->messageModel = new Message();
    }
    
    public function index() {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            // Get statistics from all models
            $userStats = $this->userModel->getUserStats();
            $projectStats = $this->projectModel->getProjectStats();
            $publicationStats = $this->publicationModel->getPublicationStats();
            $messageStats = $this->messageModel->getMessageStats();
            
            // Get recent activities
            $recentProjects = $this->projectModel->getRecentProjects(5);
            $recentPublications = $this->publicationModel->getRecentPublications(5);
            $recentMessages = $this->messageModel->getRecentMessages(5);
            $recentUserActivity = $this->userModel->getRecentActivity(5);
            
            // Compile dashboard data
            $dashboardData = [
                'statistics' => [
                    'users' => $userStats,
                    'projects' => $projectStats,
                    'publications' => $publicationStats,
                    'messages' => $messageStats
                ],
                'recent_activities' => [
                    'projects' => $recentProjects,
                    'publications' => $recentPublications,
                    'messages' => $recentMessages,
                    'user_activity' => $recentUserActivity
                ],
                'summary' => [
                    'total_users' => $userStats['total_users'],
                    'total_projects' => $projectStats['total_projects'],
                    'total_publications' => $publicationStats['total_publications'],
                    'unread_messages' => $messageStats['unread_messages'],
                    'active_projects' => $projectStats['projects_by_status']['in_progress'] ?? 0,
                    'published_publications' => $publicationStats['publications_by_status']['published'] ?? 0
                ]
            ];
            
            $this->successResponse($dashboardData);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load dashboard data: ' . $e->getMessage(), 500);
        }
    }
    
    public function getStats() {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $stats = [
                'users' => $this->userModel->getUserStats(),
                'projects' => $this->projectModel->getProjectStats(),
                'publications' => $this->publicationModel->getPublicationStats(),
                'messages' => $this->messageModel->getMessageStats()
            ];
            
            $this->successResponse($stats);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load statistics: ' . $e->getMessage(), 500);
        }
    }
    
    public function getRecentActivity() {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $limit = $_GET['limit'] ?? 10;
            $limit = min(50, max(1, intval($limit))); // Limit between 1 and 50
            
            $db = Database::getInstance();
            $sql = "SELECT al.*, u.name as user_name 
                    FROM activity_logs al 
                    LEFT JOIN users u ON al.user_id = u.id 
                    ORDER BY al.created_at DESC 
                    LIMIT ?";
            
            $activities = $db->fetchAll($sql, [$limit]);
            
            $this->successResponse($activities);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load recent activity: ' . $e->getMessage(), 500);
        }
    }
    
    public function getSystemInfo() {
        $user = $this->getCurrentUser();
        if (!$user || $user['role'] !== 'admin') {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $systemInfo = [
                'php_version' => PHP_VERSION,
                'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
                'database_version' => $this->getDatabaseVersion(),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
                'disk_space' => $this->getDiskSpace(),
                'server_time' => date('Y-m-d H:i:s'),
                'timezone' => date_default_timezone_get()
            ];
            
            $this->successResponse($systemInfo);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load system info: ' . $e->getMessage(), 500);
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
    
    private function getDatabaseVersion() {
        try {
            $db = Database::getInstance();
            $result = $db->fetch("SELECT VERSION() as version");
            return $result['version'] ?? 'Unknown';
        } catch (Exception $e) {
            return 'Unknown';
        }
    }
    
    private function getDiskSpace() {
        try {
            $bytes = disk_free_space('.');
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            
            for ($i = 0; $bytes > 1024; $i++) {
                $bytes /= 1024;
            }
            
            return round($bytes, 2) . ' ' . $units[$i];
        } catch (Exception $e) {
            return 'Unknown';
        }
    }
}



============================================================
FILE: app/controllers/FileController.php
============================================================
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



============================================================
FILE: app/controllers/MessageController.php
============================================================
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Message.php';
require_once __DIR__ . '/../models/User.php';

class MessageController extends Controller {
    private $messageModel;
    private $userModel;
    
    public function __construct() {
        $this->messageModel = new Message();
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
                $messages = $this->messageModel->searchMessages($search, $status ?: null, $priority ?: null);
            } else {
                $messages = $this->messageModel->getAllWithAssignee($limit, $offset);
            }
            
            $total = $this->messageModel->count();
            
            $response = [
                'messages' => $messages,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ];
            
            $this->successResponse($response);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load messages: ' . $e->getMessage(), 500);
        }
    }
    
    public function show($id) {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $message = $this->messageModel->findWithAssignee($id);
            
            if (!$message) {
                $this->errorResponse('Message not found', 404);
            }
            
            // Auto-mark as read if unread
            if ($message['status'] === 'unread') {
                $this->messageModel->markAsRead($id);
                $message['status'] = 'read';
            }
            
            $this->successResponse($message);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load message: ' . $e->getMessage(), 500);
        }
    }
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        // Allow public access for contact form submissions
        $data = $this->getRequestData();
        $this->validateRequired($data, ['subject', 'content', 'sender_name', 'sender_email']);
        
        try {
            $data = $this->sanitizeInput($data);
            
            // Validate email
            if (!$this->validateEmail($data['sender_email'])) {
                $this->errorResponse('Invalid email format', 422);
            }
            
            $messageData = [
                'subject' => $data['subject'],
                'content' => $data['content'],
                'sender_name' => $data['sender_name'],
                'sender_email' => $data['sender_email'],
                'sender_phone' => $data['sender_phone'] ?? null,
                'priority' => $data['priority'] ?? 'medium',
                'status' => 'unread',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $messageId = $this->messageModel->create($messageData);
            
            if ($messageId) {
                $message = $this->messageModel->findWithAssignee($messageId);
                $this->successResponse($message, 'Message sent successfully');
            } else {
                $this->errorResponse('Failed to send message', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to send message: ' . $e->getMessage(), 500);
        }
    }
    
    public function updateStatus($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $message = $this->messageModel->find($id);
            if (!$message) {
                $this->errorResponse('Message not found', 404);
            }
            
            $data = $this->getRequestData();
            $this->validateRequired($data, ['status']);
            
            $status = $data['status'];
            $updated = $this->messageModel->updateStatus($id, $status);
            
            if ($updated) {
                $this->logActivity($user['id'], 'update_status', 'message', $id, "Changed message status to: $status");
                
                $updatedMessage = $this->messageModel->findWithAssignee($id);
                $this->successResponse($updatedMessage, 'Message status updated successfully');
            } else {
                $this->errorResponse('Failed to update message status', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to update message status: ' . $e->getMessage(), 500);
        }
    }
    
    public function assign($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user || $user['role'] === 'viewer') {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $message = $this->messageModel->find($id);
            if (!$message) {
                $this->errorResponse('Message not found', 404);
            }
            
            $data = $this->getRequestData();
            $this->validateRequired($data, ['assigned_to']);
            
            $assignedUserId = $data['assigned_to'];
            
            // Validate assigned user exists
            $assignedUser = $this->userModel->find($assignedUserId);
            if (!$assignedUser) {
                $this->errorResponse('Assigned user not found', 422);
            }
            
            $updated = $this->messageModel->assignMessage($id, $assignedUserId);
            
            if ($updated) {
                $this->logActivity($user['id'], 'assign', 'message', $id, "Assigned message to: " . $assignedUser['name']);
                
                $updatedMessage = $this->messageModel->findWithAssignee($id);
                $this->successResponse($updatedMessage, 'Message assigned successfully');
            } else {
                $this->errorResponse('Failed to assign message', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to assign message: ' . $e->getMessage(), 500);
        }
    }
    
    public function reply($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user || $user['role'] === 'viewer') {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $message = $this->messageModel->find($id);
            if (!$message) {
                $this->errorResponse('Message not found', 404);
            }
            
            $data = $this->getRequestData();
            $this->validateRequired($data, ['reply_content']);
            
            $replyContent = $this->sanitizeInput($data['reply_content']);
            
            $updated = $this->messageModel->replyToMessage($id, $replyContent);
            
            if ($updated) {
                $this->logActivity($user['id'], 'reply', 'message', $id, 'Replied to message');
                
                $updatedMessage = $this->messageModel->findWithAssignee($id);
                $this->successResponse($updatedMessage, 'Reply sent successfully');
            } else {
                $this->errorResponse('Failed to send reply', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to send reply: ' . $e->getMessage(), 500);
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
            $message = $this->messageModel->find($id);
            if (!$message) {
                $this->errorResponse('Message not found', 404);
            }
            
            $deleted = $this->messageModel->delete($id);
            
            if ($deleted) {
                $this->logActivity($user['id'], 'delete', 'message', $id, 'Deleted message: ' . $message['subject']);
                $this->successResponse(null, 'Message deleted successfully');
            } else {
                $this->errorResponse('Failed to delete message', 500);
            }
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to delete message: ' . $e->getMessage(), 500);
        }
    }
    
    public function getUnread() {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $unreadMessages = $this->messageModel->getUnreadMessages($user['id']);
            $this->successResponse($unreadMessages);
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to load unread messages: ' . $e->getMessage(), 500);
        }
    }
    
    public function markAllAsRead() {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->errorResponse('Method not allowed', 405);
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->errorResponse('Unauthorized', 401);
        }
        
        try {
            $db = Database::getInstance();
            $sql = "UPDATE messages SET status = 'read', updated_at = NOW() WHERE status = 'unread'";
            
            if ($user['role'] !== 'admin') {
                $sql .= " AND (assigned_to = ? OR assigned_to IS NULL)";
                $stmt = $db->query($sql, [$user['id']]);
            } else {
                $stmt = $db->query($sql);
            }
            
            $affectedRows = $stmt->rowCount();
            
            $this->logActivity($user['id'], 'mark_all_read', 'message', null, "Marked $affectedRows messages as read");
            $this->successResponse(['affected_rows' => $affectedRows], 'All messages marked as read');
            
        } catch (Exception $e) {
            $this->errorResponse('Failed to mark messages as read: ' . $e->getMessage(), 500);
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



============================================================
FILE: app/controllers/ProjectController.php
============================================================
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



============================================================
FILE: app/controllers/PublicationController.php
============================================================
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



============================================================
FILE: app/core/Controller.php
============================================================
<?php

class Controller {
    
    protected function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    protected function successResponse($data = null, $message = 'Success') {
        $response = [
            'success' => true,
            'message' => $message
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        $this->jsonResponse($response);
    }
    
    protected function errorResponse($message = 'Error', $statusCode = 400, $errors = null) {
        $response = [
            'success' => false,
            'message' => $message
        ];
        
        if ($errors !== null) {
            $response['errors'] = $errors;
        }
        
        $this->jsonResponse($response, $statusCode);
    }
    
    protected function getRequestData() {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        
        if (strpos($contentType, 'application/json') !== false) {
            $input = file_get_contents('php://input');
            return json_decode($input, true) ?? [];
        }
        
        return $_POST;
    }
    
    protected function validateRequired($data, $required) {
        $missing = [];
        
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            $this->errorResponse('Missing required fields: ' . implode(', ', $missing), 422);
        }
        
        return true;
    }
    
    protected function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([$this, 'sanitizeInput'], $data);
        }
        
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
    
    protected function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    protected function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
}



============================================================
FILE: app/core/Database.php
============================================================
<?php

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        $config = require_once __DIR__ . '/../config/database.php';
        
        try {
            $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
            $this->connection = new PDO($dsn, $config['username'], $config['password'], $config['options']);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception("Query failed: " . $e->getMessage());
        }
    }
    
    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    public function commit() {
        return $this->connection->commit();
    }
    
    public function rollback() {
        return $this->connection->rollback();
    }
}



============================================================
FILE: app/core/Model.php
============================================================
<?php

require_once __DIR__ . '/Database.php';

class Model {
    protected $db;
    protected $table;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = ?";
        return $this->db->fetch($sql, [$id]);
    }
    
    public function findAll($conditions = [], $limit = null, $offset = null) {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];
        
        if (!empty($conditions)) {
            $whereClause = [];
            foreach ($conditions as $field => $value) {
                $whereClause[] = "$field = ?";
                $params[] = $value;
            }
            $sql .= " WHERE " . implode(' AND ', $whereClause);
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
            if ($offset) {
                $sql .= " OFFSET $offset";
            }
        }
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function create($data) {
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        $this->db->query($sql, array_values($data));
        return $this->db->lastInsertId();
    }
    
    public function update($id, $data) {
        $fields = array_keys($data);
        $setClause = array_map(function($field) {
            return "$field = ?";
        }, $fields);
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $setClause) . " WHERE id = ?";
        
        $params = array_values($data);
        $params[] = $id;
        
        $stmt = $this->db->query($sql, $params);
        return $stmt->rowCount();
    }
    
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->query($sql, [$id]);
        return $stmt->rowCount();
    }
    
    public function count($conditions = []) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $params = [];
        
        if (!empty($conditions)) {
            $whereClause = [];
            foreach ($conditions as $field => $value) {
                $whereClause[] = "$field = ?";
                $params[] = $value;
            }
            $sql .= " WHERE " . implode(' AND ', $whereClause);
        }
        
        $result = $this->db->fetch($sql, $params);
        return $result['count'];
    }
}



============================================================
FILE: app/models/Message.php
============================================================
<?php

require_once __DIR__ . '/../core/Model.php';

class Message extends Model {
    protected $table = 'messages';
    
    public function getAllWithAssignee($limit = null, $offset = null) {
        $sql = "SELECT m.*, u.name as assigned_to_name, u.email as assigned_to_email
                FROM {$this->table} m
                LEFT JOIN users u ON m.assigned_to = u.id
                ORDER BY m.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
            if ($offset) {
                $sql .= " OFFSET $offset";
            }
        }
        
        return $this->db->fetchAll($sql);
    }
    
    public function findWithAssignee($id) {
        $sql = "SELECT m.*, u.name as assigned_to_name, u.email as assigned_to_email
                FROM {$this->table} m
                LEFT JOIN users u ON m.assigned_to = u.id
                WHERE m.id = ?";
        
        return $this->db->fetch($sql, [$id]);
    }
    
    public function getMessageStats() {
        $stats = [];
        
        // Total messages
        $stats['total_messages'] = $this->count();
        
        // Messages by status
        $sql = "SELECT status, COUNT(*) as count FROM {$this->table} GROUP BY status";
        $statusStats = $this->db->fetchAll($sql);
        $stats['messages_by_status'] = [];
        foreach ($statusStats as $status) {
            $stats['messages_by_status'][$status['status']] = $status['count'];
        }
        
        // Messages by priority
        $sql = "SELECT priority, COUNT(*) as count FROM {$this->table} GROUP BY priority";
        $priorityStats = $this->db->fetchAll($sql);
        $stats['messages_by_priority'] = [];
        foreach ($priorityStats as $priority) {
            $stats['messages_by_priority'][$priority['priority']] = $priority['count'];
        }
        
        // Unread messages
        $stats['unread_messages'] = $this->count(['status' => 'unread']);
        
        // High priority messages
        $stats['high_priority_messages'] = $this->count(['priority' => 'high']);
        
        // Messages today
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE DATE(created_at) = CURDATE()";
        $result = $this->db->fetch($sql);
        $stats['messages_today'] = $result['count'];
        
        return $stats;
    }
    
    public function getRecentMessages($limit = 5) {
        return $this->getAllWithAssignee($limit);
    }
    
    public function searchMessages($query, $status = null, $priority = null) {
        $sql = "SELECT m.*, u.name as assigned_to_name
                FROM {$this->table} m
                LEFT JOIN users u ON m.assigned_to = u.id
                WHERE (m.subject LIKE ? OR m.content LIKE ? OR m.sender_name LIKE ? OR m.sender_email LIKE ?)";
        
        $params = ["%$query%", "%$query%", "%$query%", "%$query%"];
        
        if ($status) {
            $sql .= " AND m.status = ?";
            $params[] = $status;
        }
        
        if ($priority) {
            $sql .= " AND m.priority = ?";
            $params[] = $priority;
        }
        
        $sql .= " ORDER BY m.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function markAsRead($id) {
        $data = [
            'status' => 'read',
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($id, $data);
    }
    
    public function assignMessage($id, $userId) {
        $data = [
            'assigned_to' => $userId,
            'status' => 'read',
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($id, $data);
    }
    
    public function replyToMessage($id, $replyContent) {
        $data = [
            'status' => 'replied',
            'reply_content' => $replyContent,
            'replied_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($id, $data);
    }
    
    public function getMessagesByAssignee($userId) {
        $sql = "SELECT * FROM {$this->table} WHERE assigned_to = ? ORDER BY created_at DESC";
        return $this->db->fetchAll($sql, [$userId]);
    }
    
    public function getUnreadMessages($userId = null) {
        $sql = "SELECT m.*, u.name as assigned_to_name
                FROM {$this->table} m
                LEFT JOIN users u ON m.assigned_to = u.id
                WHERE m.status = 'unread'";
        
        $params = [];
        
        if ($userId) {
            $sql .= " AND (m.assigned_to = ? OR m.assigned_to IS NULL)";
            $params[] = $userId;
        }
        
        $sql .= " ORDER BY m.priority DESC, m.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function updateStatus($id, $status) {
        $allowedStatuses = ['unread', 'read', 'replied', 'archived'];
        
        if (!in_array($status, $allowedStatuses)) {
            return false;
        }
        
        $data = [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($id, $data);
    }
    
    public function getMessagesByDateRange($startDate, $endDate) {
        $sql = "SELECT m.*, u.name as assigned_to_name
                FROM {$this->table} m
                LEFT JOIN users u ON m.assigned_to = u.id
                WHERE DATE(m.created_at) BETWEEN ? AND ?
                ORDER BY m.created_at DESC";
        
        return $this->db->fetchAll($sql, [$startDate, $endDate]);
    }
}



============================================================
FILE: app/models/Project.php
============================================================
<?php

require_once __DIR__ . '/../core/Model.php';

class Project extends Model {
    protected $table = 'projects';
    
    public function getAllWithUsers($limit = null, $offset = null) {
        $sql = "SELECT p.*, 
                       u1.name as assigned_to_name,
                       u2.name as created_by_name
                FROM {$this->table} p
                LEFT JOIN users u1 ON p.assigned_to = u1.id
                LEFT JOIN users u2 ON p.created_by = u2.id
                ORDER BY p.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
            if ($offset) {
                $sql .= " OFFSET $offset";
            }
        }
        
        return $this->db->fetchAll($sql);
    }
    
    public function findWithUsers($id) {
        $sql = "SELECT p.*, 
                       u1.name as assigned_to_name, u1.email as assigned_to_email,
                       u2.name as created_by_name, u2.email as created_by_email
                FROM {$this->table} p
                LEFT JOIN users u1 ON p.assigned_to = u1.id
                LEFT JOIN users u2 ON p.created_by = u2.id
                WHERE p.id = ?";
        
        return $this->db->fetch($sql, [$id]);
    }
    
    public function getProjectStats() {
        $stats = [];
        
        // Total projects
        $stats['total_projects'] = $this->count();
        
        // Projects by status
        $sql = "SELECT status, COUNT(*) as count FROM {$this->table} GROUP BY status";
        $statusStats = $this->db->fetchAll($sql);
        $stats['projects_by_status'] = [];
        foreach ($statusStats as $status) {
            $stats['projects_by_status'][$status['status']] = $status['count'];
        }
        
        // Projects by priority
        $sql = "SELECT priority, COUNT(*) as count FROM {$this->table} GROUP BY priority";
        $priorityStats = $this->db->fetchAll($sql);
        $stats['projects_by_priority'] = [];
        foreach ($priorityStats as $priority) {
            $stats['projects_by_priority'][$priority['priority']] = $priority['count'];
        }
        
        // Average progress
        $sql = "SELECT AVG(progress) as avg_progress FROM {$this->table} WHERE status != 'cancelled'";
        $result = $this->db->fetch($sql);
        $stats['average_progress'] = round($result['avg_progress'], 2);
        
        // Total budget
        $sql = "SELECT SUM(budget) as total_budget FROM {$this->table} WHERE budget IS NOT NULL";
        $result = $this->db->fetch($sql);
        $stats['total_budget'] = $result['total_budget'] ?? 0;
        
        return $stats;
    }
    
    public function getRecentProjects($limit = 5) {
        return $this->getAllWithUsers($limit);
    }
    
    public function searchProjects($query, $status = null, $priority = null) {
        $sql = "SELECT p.*, 
                       u1.name as assigned_to_name,
                       u2.name as created_by_name
                FROM {$this->table} p
                LEFT JOIN users u1 ON p.assigned_to = u1.id
                LEFT JOIN users u2 ON p.created_by = u2.id
                WHERE (p.title LIKE ? OR p.description LIKE ?)";
        
        $params = ["%$query%", "%$query%"];
        
        if ($status) {
            $sql .= " AND p.status = ?";
            $params[] = $status;
        }
        
        if ($priority) {
            $sql .= " AND p.priority = ?";
            $params[] = $priority;
        }
        
        $sql .= " ORDER BY p.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function updateProgress($id, $progress) {
        $data = [
            'progress' => max(0, min(100, $progress)),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Auto-complete project if progress reaches 100%
        if ($progress >= 100) {
            $data['status'] = 'completed';
        }
        
        return $this->update($id, $data);
    }
    
    public function getProjectsByUser($userId, $role = 'assigned_to') {
        $field = $role === 'created_by' ? 'created_by' : 'assigned_to';
        
        $sql = "SELECT p.*, 
                       u1.name as assigned_to_name,
                       u2.name as created_by_name
                FROM {$this->table} p
                LEFT JOIN users u1 ON p.assigned_to = u1.id
                LEFT JOIN users u2 ON p.created_by = u2.id
                WHERE p.$field = ?
                ORDER BY p.created_at DESC";
        
        return $this->db->fetchAll($sql, [$userId]);
    }
}



============================================================
FILE: app/models/Publication.php
============================================================
<?php

require_once __DIR__ . '/../core/Model.php';

class Publication extends Model {
    protected $table = 'publications';
    
    public function getAllWithAuthors($limit = null, $offset = null) {
        $sql = "SELECT p.*, u.name as author_name, u.email as author_email
                FROM {$this->table} p
                LEFT JOIN users u ON p.author_id = u.id
                ORDER BY p.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
            if ($offset) {
                $sql .= " OFFSET $offset";
            }
        }
        
        return $this->db->fetchAll($sql);
    }
    
    public function findWithAuthor($id) {
        $sql = "SELECT p.*, u.name as author_name, u.email as author_email
                FROM {$this->table} p
                LEFT JOIN users u ON p.author_id = u.id
                WHERE p.id = ?";
        
        return $this->db->fetch($sql, [$id]);
    }
    
    public function getPublicationStats() {
        $stats = [];
        
        // Total publications
        $stats['total_publications'] = $this->count();
        
        // Publications by status
        $sql = "SELECT status, COUNT(*) as count FROM {$this->table} GROUP BY status";
        $statusStats = $this->db->fetchAll($sql);
        $stats['publications_by_status'] = [];
        foreach ($statusStats as $status) {
            $stats['publications_by_status'][$status['status']] = $status['count'];
        }
        
        // Publications by type
        $sql = "SELECT type, COUNT(*) as count FROM {$this->table} GROUP BY type";
        $typeStats = $this->db->fetchAll($sql);
        $stats['publications_by_type'] = [];
        foreach ($typeStats as $type) {
            $stats['publications_by_type'][$type['type']] = $type['count'];
        }
        
        // Total downloads
        $sql = "SELECT SUM(download_count) as total_downloads FROM {$this->table}";
        $result = $this->db->fetch($sql);
        $stats['total_downloads'] = $result['total_downloads'] ?? 0;
        
        // Most downloaded
        $sql = "SELECT title, download_count FROM {$this->table} WHERE status = 'published' ORDER BY download_count DESC LIMIT 5";
        $stats['most_downloaded'] = $this->db->fetchAll($sql);
        
        return $stats;
    }
    
    public function getRecentPublications($limit = 5) {
        return $this->getAllWithAuthors($limit);
    }
    
    public function searchPublications($query, $type = null, $status = null) {
        $sql = "SELECT p.*, u.name as author_name
                FROM {$this->table} p
                LEFT JOIN users u ON p.author_id = u.id
                WHERE (p.title LIKE ? OR p.description LIKE ?)";
        
        $params = ["%$query%", "%$query%"];
        
        if ($type) {
            $sql .= " AND p.type = ?";
            $params[] = $type;
        }
        
        if ($status) {
            $sql .= " AND p.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY p.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function publish($id) {
        $data = [
            'status' => 'published',
            'published_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($id, $data);
    }
    
    public function incrementDownloadCount($id) {
        $sql = "UPDATE {$this->table} SET download_count = download_count + 1 WHERE id = ?";
        return $this->db->query($sql, [$id]);
    }
    
    public function getPublicationsByAuthor($authorId) {
        $sql = "SELECT * FROM {$this->table} WHERE author_id = ? ORDER BY created_at DESC";
        return $this->db->fetchAll($sql, [$authorId]);
    }
    
    public function getPublishedPublications($limit = null) {
        $sql = "SELECT p.*, u.name as author_name
                FROM {$this->table} p
                LEFT JOIN users u ON p.author_id = u.id
                WHERE p.status = 'published'
                ORDER BY p.published_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
        }
        
        return $this->db->fetchAll($sql);
    }
    
    public function handleFileUpload($file, $uploadDir = 'uploads/') {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        $allowedTypes = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'];
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($fileExtension, $allowedTypes)) {
            return false;
        }
        
        $fileName = uniqid() . '.' . $fileExtension;
        $filePath = $uploadDir . $fileName;
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            return [
                'file_path' => $filePath,
                'file_size' => $file['size'],
                'file_type' => $file['type'],
                'original_name' => $file['name']
            ];
        }
        
        return false;
    }
}



============================================================
FILE: app/models/User.php
============================================================
<?php

require_once __DIR__ . '/../core/Model.php';

class User extends Model {
    protected $table = 'users';
    
    public function authenticate($login, $password) {
        $sql = "SELECT * FROM {$this->table} WHERE email = ? AND status = 'active'";
        $user = $this->db->fetch($sql, [$login]);
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        
        return false;
    }
    
    public function createAuthToken($userId) {
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 86400); // 24 hours
        
        $sql = "UPDATE {$this->table} SET auth_token = ?, token_expires_at = ?, last_login = NOW() WHERE id = ?";
        $this->db->query($sql, [$token, $expiresAt, $userId]);
        
        return $token;
    }
    
    public function validateToken($token) {
        $sql = "SELECT * FROM {$this->table} WHERE auth_token = ? AND token_expires_at > NOW() AND status = 'active'";
        return $this->db->fetch($sql, [$token]);
    }
    
    public function revokeToken($userId) {
        $sql = "UPDATE {$this->table} SET auth_token = NULL, token_expires_at = NULL WHERE id = ?";
        return $this->db->query($sql, [$userId]);
    }
    
    public function findByEmail($email) {
        $sql = "SELECT * FROM {$this->table} WHERE email = ?";
        return $this->db->fetch($sql, [$email]);
    }
    
    public function updateProfile($userId, $data) {
        $allowedFields = ['name', 'email', 'phone', 'avatar'];
        $updateData = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (!empty($updateData)) {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            return $this->update($userId, $updateData);
        }
        
        return false;
    }
    
    public function changePassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $data = [
            'password' => $hashedPassword,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->update($userId, $data);
    }
    
    public function getUserStats() {
        $stats = [];
        
        // Total users
        $stats['total_users'] = $this->count();
        
        // Active users
        $stats['active_users'] = $this->count(['status' => 'active']);
        
        // Users by role
        $sql = "SELECT role, COUNT(*) as count FROM {$this->table} GROUP BY role";
        $roleStats = $this->db->fetchAll($sql);
        $stats['users_by_role'] = [];
        foreach ($roleStats as $role) {
            $stats['users_by_role'][$role['role']] = $role['count'];
        }
        
        // Recent logins (last 7 days)
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $result = $this->db->fetch($sql);
        $stats['recent_logins'] = $result['count'];
        
        return $stats;
    }
    
    public function getRecentActivity($limit = 10) {
        $sql = "SELECT u.name, u.email, u.last_login, u.status 
                FROM {$this->table} u 
                WHERE u.last_login IS NOT NULL 
                ORDER BY u.last_login DESC 
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$limit]);
    }
}



============================================================
FILE: .htaccess
============================================================
RewriteEngine On

RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d

RewriteRule ^(.*)$ public/index.php [L]


============================================================
FILE: README.md
============================================================
# Sheba Admin Backend API

A complete PHP backend API for the Sheba Admin Dashboard system built with MVC architecture.

## Features

- **Authentication System**: Token-based authentication with user roles
- **Project Management**: CRUD operations for projects with status tracking
- **Publication Management**: File upload and publication system
- **Message System**: Contact form and message management
- **Dashboard Analytics**: Statistics and activity tracking
- **RESTful API**: Clean API endpoints with JSON responses
- **Security**: CORS support, input validation, and SQL injection protection

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache with mod_rewrite enabled
- XAMPP (recommended for local development)

## Installation

### 1. Database Setup

1. Create a new MySQL database:
```sql
CREATE DATABASE sheba_admin;
```

2. Import the database schema:
```bash
mysql -u root -p sheba_admin < database/schema.sql
```

3. (Optional) Import sample data:
```bash
mysql -u root -p sheba_admin < database/seeds.sql
```

### 2. Configuration

1. Update database credentials in `app/config/database.php`:
```php
return [
    'host' => 'localhost',
    'dbname' => 'sheba_admin',
    'username' => 'root',
    'password' => '',
    // ...
];
```

2. Update JWT secret in `app/config/config.php` for production:
```php
'jwt_secret' => 'your-secure-secret-key-here',
```

### 3. Web Server Setup

#### For XAMPP:
1. Copy the project folder to `xampp/htdocs/`
2. Ensure Apache and MySQL are running
3. Access via: `http://localhost/capstone4-mvc/public/`

#### For Production:
1. Point your domain to the `public` directory
2. Ensure mod_rewrite is enabled
3. Set appropriate file permissions

## API Endpoints

### Authentication
- `POST /api/v1/auth/login` - User login
- `POST /api/v1/auth/logout` - User logout
- `GET /api/v1/auth/me` - Get current user
- `PUT /api/v1/auth/profile` - Update profile
- `PUT /api/v1/auth/password` - Change password

### Dashboard
- `GET /api/v1/dashboard` - Get dashboard data
- `GET /api/v1/dashboard/stats` - Get statistics
- `GET /api/v1/dashboard/activity` - Get recent activity

### Projects
- `GET /api/v1/projects` - List projects
- `GET /api/v1/projects/{id}` - Get project details
- `POST /api/v1/projects` - Create project
- `PUT /api/v1/projects/{id}` - Update project
- `DELETE /api/v1/projects/{id}` - Delete project
- `PUT /api/v1/projects/{id}/progress` - Update progress

### Publications
- `GET /api/v1/publications` - List publications
- `GET /api/v1/publications/{id}` - Get publication details
- `POST /api/v1/publications` - Create publication
- `PUT /api/v1/publications/{id}` - Update publication
- `DELETE /api/v1/publications/{id}` - Delete publication
- `PUT /api/v1/publications/{id}/publish` - Publish publication
- `GET /api/v1/publications/{id}/download` - Download file

### Messages
- `GET /api/v1/messages` - List messages
- `GET /api/v1/messages/{id}` - Get message details
- `POST /api/v1/messages` - Create message (public)
- `PUT /api/v1/messages/{id}/status` - Update status
- `PUT /api/v1/messages/{id}/assign` - Assign message
- `POST /api/v1/messages/{id}/reply` - Reply to message
- `DELETE /api/v1/messages/{id}` - Delete message

## Authentication

The API uses Bearer token authentication. Include the token in the Authorization header:

```
Authorization: Bearer your-auth-token-here
```

### Default Users

After running the seeds, you can login with:

- **Admin**: `admin@sheba.org` / `admin123`
- **Editor**: `editor@sheba.org` / `admin123`
- **Viewer**: `viewer@sheba.org` / `admin123`

## User Roles

- **Admin**: Full access to all features
- **Editor**: Can manage content and projects
- **Viewer**: Read-only access

## Error Handling

All API responses follow this format:

```json
{
  "success": true|false,
  "message": "Response message",
  "data": {...} // Only on success
}
```

HTTP status codes:
- `200` - Success
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `422` - Validation Error
- `500` - Server Error

## File Uploads

The API supports file uploads for publications. Supported formats:
- Documents: PDF, DOC, DOCX
- Images: JPG, JPEG, PNG, GIF

Maximum file size: 10MB (configurable)

## Security Features

- Password hashing with bcrypt
- SQL injection protection with PDO
- Input validation and sanitization
- CORS support for frontend integration
- Token-based authentication
- Activity logging

## Development

### Project Structure
```
capstone4-mvc/
├── app/
│   ├── config/          # Configuration files
│   ├── core/            # Core classes (Database, Model, Controller)
│   ├── controllers/     # API controllers
│   └── models/          # Data models
├── database/
│   ├── schema.sql       # Database schema
│   └── seeds.sql        # Sample data
├── public/
│   ├── index.php        # Main entry point
│   ├── .htaccess        # URL rewriting rules
│   └── uploads/         # File uploads directory
└── README.md
```

### Adding New Features

1. Create model in `app/models/`
2. Create controller in `app/controllers/`
3. Add routes in `public/index.php`
4. Update database schema if needed

## Troubleshooting

### Common Issues

1. **"Route not found" errors**
   - Ensure mod_rewrite is enabled
   - Check .htaccess files are present
   - Verify file permissions

2. **Database connection errors**
   - Check database credentials
   - Ensure MySQL is running
   - Verify database exists

3. **CORS errors**
   - Check CORS headers in .htaccess
   - Verify frontend URL is allowed

4. **File upload errors**
   - Check upload directory permissions
   - Verify file size limits
   - Ensure supported file types

## License

This project is licensed under the MIT License.

## Support

For support and questions, please contact the development team.

============================================================
FILE: README.md
============================================================
# Sheba Admin Backend API

A complete PHP backend API for the Sheba Admin Dashboard system built with MVC architecture.

## Features

- **Authentication System**: Token-based authentication with user roles
- **Project Management**: CRUD operations for projects with status tracking
- **Publication Management**: File upload and publication system
- **Message System**: Contact form and message management
- **Dashboard Analytics**: Statistics and activity tracking
- **RESTful API**: Clean API endpoints with JSON responses
- **Security**: CORS support, input validation, and SQL injection protection

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache with mod_rewrite enabled
- XAMPP (recommended for local development)

## Installation

### 1. Database Setup

1. Create a new MySQL database:
```sql
CREATE DATABASE sheba_admin;
```

2. Import the database schema:
```bash
mysql -u root -p sheba_admin < database/schema.sql
```

3. (Optional) Import sample data:
```bash
mysql -u root -p sheba_admin < database/seeds.sql
```

### 2. Configuration

1. Update database credentials in `app/config/database.php`:
```php
return [
    'host' => 'localhost',
    'dbname' => 'sheba_admin',
    'username' => 'root',
    'password' => '',
    // ...
];
```

2. Update JWT secret in `app/config/config.php` for production:
```php
'jwt_secret' => 'your-secure-secret-key-here',
```

### 3. Web Server Setup

#### For XAMPP:
1. Copy the project folder to `xampp/htdocs/`
2. Ensure Apache and MySQL are running
3. Access via: `http://localhost/capstone4-mvc/public/`

#### For Production:
1. Point your domain to the `public` directory
2. Ensure mod_rewrite is enabled
3. Set appropriate file permissions

## API Endpoints

### Authentication
- `POST /api/v1/auth/login` - User login
- `POST /api/v1/auth/logout` - User logout
- `GET /api/v1/auth/me` - Get current user
- `PUT /api/v1/auth/profile` - Update profile
- `PUT /api/v1/auth/password` - Change password

### Dashboard
- `GET /api/v1/dashboard` - Get dashboard data
- `GET /api/v1/dashboard/stats` - Get statistics
- `GET /api/v1/dashboard/activity` - Get recent activity

### Projects
- `GET /api/v1/projects` - List projects
- `GET /api/v1/projects/{id}` - Get project details
- `POST /api/v1/projects` - Create project
- `PUT /api/v1/projects/{id}` - Update project
- `DELETE /api/v1/projects/{id}` - Delete project
- `PUT /api/v1/projects/{id}/progress` - Update progress

### Publications
- `GET /api/v1/publications` - List publications
- `GET /api/v1/publications/{id}` - Get publication details
- `POST /api/v1/publications` - Create publication
- `PUT /api/v1/publications/{id}` - Update publication
- `DELETE /api/v1/publications/{id}` - Delete publication
- `PUT /api/v1/publications/{id}/publish` - Publish publication
- `GET /api/v1/publications/{id}/download` - Download file

### Messages
- `GET /api/v1/messages` - List messages
- `GET /api/v1/messages/{id}` - Get message details
- `POST /api/v1/messages` - Create message (public)
- `PUT /api/v1/messages/{id}/status` - Update status
- `PUT /api/v1/messages/{id}/assign` - Assign message
- `POST /api/v1/messages/{id}/reply` - Reply to message
- `DELETE /api/v1/messages/{id}` - Delete message

## Authentication

The API uses Bearer token authentication. Include the token in the Authorization header:

```
Authorization: Bearer your-auth-token-here
```

### Default Users

After running the seeds, you can login with:

- **Admin**: `admin@sheba.org` / `admin123`
- **Editor**: `editor@sheba.org` / `admin123`
- **Viewer**: `viewer@sheba.org` / `admin123`

## User Roles

- **Admin**: Full access to all features
- **Editor**: Can manage content and projects
- **Viewer**: Read-only access

## Error Handling

All API responses follow this format:

```json
{
  "success": true|false,
  "message": "Response message",
  "data": {...} // Only on success
}
```

HTTP status codes:
- `200` - Success
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `422` - Validation Error
- `500` - Server Error

## File Uploads

The API supports file uploads for publications. Supported formats:
- Documents: PDF, DOC, DOCX
- Images: JPG, JPEG, PNG, GIF

Maximum file size: 10MB (configurable)

## Security Features

- Password hashing with bcrypt
- SQL injection protection with PDO
- Input validation and sanitization
- CORS support for frontend integration
- Token-based authentication
- Activity logging

## Development

### Project Structure
```
capstone4-mvc/
├── app/
│   ├── config/          # Configuration files
│   ├── core/            # Core classes (Database, Model, Controller)
│   ├── controllers/     # API controllers
│   └── models/          # Data models
├── database/
│   ├── schema.sql       # Database schema
│   └── seeds.sql        # Sample data
├── public/
│   ├── index.php        # Main entry point
│   ├── .htaccess        # URL rewriting rules
│   └── uploads/         # File uploads directory
└── README.md
```

### Adding New Features

1. Create model in `app/models/`
2. Create controller in `app/controllers/`
3. Add routes in `public/index.php`
4. Update database schema if needed

## Troubleshooting

### Common Issues

1. **"Route not found" errors**
   - Ensure mod_rewrite is enabled
   - Check .htaccess files are present
   - Verify file permissions

2. **Database connection errors**
   - Check database credentials
   - Ensure MySQL is running
   - Verify database exists

3. **CORS errors**
   - Check CORS headers in .htaccess
   - Verify frontend URL is allowed

4. **File upload errors**
   - Check upload directory permissions
   - Verify file size limits
   - Ensure supported file types

## License

This project is licensed under the MIT License.

## Support

For support and questions, please contact the development team.