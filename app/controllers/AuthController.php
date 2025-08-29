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

