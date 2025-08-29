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

