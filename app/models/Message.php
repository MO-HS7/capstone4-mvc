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

