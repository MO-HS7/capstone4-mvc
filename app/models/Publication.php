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

