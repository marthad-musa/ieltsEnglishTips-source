<?php

namespace Model;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class Admin_activity extends Model {
  protected $table = 'admin_activity_log';

  public function record(
    string $entityType,
    int $entityId,
    string $entityName,
    string $status,
    int $createdBy
  ): void {
    try {
      $this->query(
        'INSERT INTO admin_activity_log
          (entity_type, entity_id, entity_name, status, created_by, created_at)
         VALUES
          (:entity_type, :entity_id, :entity_name, :status, :created_by, :created_at)',
        [
          'entity_type' => $entityType,
          'entity_id' => $entityId,
          'entity_name' => $entityName,
          'status' => $status,
          'created_by' => $createdBy > 0 ? $createdBy : null,
          'created_at' => date('Y-m-d H:i:s'),
        ]
      );
    } catch (\PDOException $error) {
      error_log('Admin activity could not be recorded: ' . $error->getMessage());
    }
  }

  public function recent(int $limit = 50): array {
    $limit = max(1, min(200, $limit));
    try {
      $rows = $this->query(
        'SELECT id, entity_type, entity_id, entity_name, status, created_by, created_at
         FROM admin_activity_log
         ORDER BY created_at DESC, id DESC
         LIMIT ' . $limit
      );
      return is_array($rows) ? $rows : [];
    } catch (\PDOException $error) {
      error_log('Admin activity log could not be loaded: ' . $error->getMessage());
      return [];
    }
  }

  public function schemaReady(): bool {
    try {
      $rows = $this->query(
        "SELECT COUNT(*) AS table_count
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = 'admin_activity_log'"
      );
      return !empty($rows) && (int)$rows[0]->table_count === 1;
    } catch (\PDOException $error) {
      error_log('Admin activity schema check failed: ' . $error->getMessage());
      return false;
    }
  }
}
