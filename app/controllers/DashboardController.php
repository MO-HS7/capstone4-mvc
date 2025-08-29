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

