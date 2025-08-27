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

