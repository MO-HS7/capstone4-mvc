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

