<?php
// backend/app/core/Model.php

require_once __DIR__ . '/Database.php';

#[AllowDynamicProperties]
abstract class Model {
    protected $table;
    protected $fillable = [];
    protected $primaryKey = 'id';

    protected $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public static function create(array $data) {
        $instance = new static();
        return $instance->insert($data);
    }

    public static function __callStatic($method, $parameters) {
        return (new static)->$method(...$parameters);
    }
    
    /* 
     * public static function where($column, $value) 
     * Removed to avoid conflict with instance method where().
     * Handled by __callStatic now.
     */
    
    public static function find($id) {
        $instance = new static();
        return $instance->newQuery()->where($instance->primaryKey, $id)->first();
    }
    
    public static function all() {
        $instance = new static();
        return $instance->newQuery()->get();
    }

    public static function query() {
        return new static();
    }

    // --- Query Builder Helper (Simplified) ---
    protected $wheres = [];
    protected $orderBys = []; // Added
    protected $limit = null;

    public function newQuery() {
        $this->wheres = [];
        $this->orderBys = []; // Reset
        $this->limit = null;
        return $this;
    }

    /* 
     * Since this is a simple static -> instance proxy, 
     * chains like Device::where()->first() need careful handling.
     * In a real app, use a proper QueryBuilder class.
     * Here we treat the Model itself as the builder for simplicity.
     */

    public function where($column, $value, $operator = '=') {
        $this->wheres[] = ['col' => $column, 'val' => $value, 'op' => $operator];
        return $this;
    }

    public function first() {
        $sql = "SELECT * FROM " . $this->table;
        $params = [];
        
        if (!empty($this->wheres)) {
            $sql .= " WHERE ";
            $clauses = [];
            foreach ($this->wheres as $i => $w) {
                $clauses[] = "{$w['col']} {$w['op']} ?";
                $params[] = $w['val'];
            }
            $sql .= implode(' AND ', $clauses);
        }

        if (!empty($this->orderBys)) {
            $orders = [];
            foreach ($this->orderBys as $o) {
                $orders[] = "{$o['col']} {$o['dir']}";
            }
            $sql .= " ORDER BY " . implode(', ', $orders);
        }

        $sql .= " LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch();

        if ($res) {
            return $this->hydrate($res);
        }
        return null;
    }
    
    public function get() {
        $sql = "SELECT * FROM " . $this->table;
        $params = [];
        
        if (!empty($this->wheres)) {
            $sql .= " WHERE ";
            $clauses = [];
            foreach ($this->wheres as $i => $w) {
                $clauses[] = "{$w['col']} {$w['op']} ?";
                $params[] = $w['val'];
            }
            $sql .= implode(' AND ', $clauses);
        }
        
        if (!empty($this->orderBys)) {
            $orders = [];
            foreach ($this->orderBys as $o) {
                $orders[] = "{$o['col']} {$o['dir']}";
            }
            $sql .= " ORDER BY " . implode(', ', $orders);
        }
        
        if ($this->limit) {
            $sql .= " LIMIT " . $this->limit;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        
        $instances = [];
        foreach($rows as $row) {
            $instances[] = $this->hydrate($row);
        }
        return $instances;
    }

    public static function firstOrCreate(array $attributes, array $values = []) {
        $instance = new static();
        foreach ($attributes as $key => $val) {
            $instance->where($key, $val);
        }
        $model = $instance->first();
        
        if ($model) {
            return $model;
        }
        
        return static::create(array_merge($attributes, $values));
    }

    public static function updateOrCreate(array $attributes, array $values = []) {
        $instance = new static();
        foreach ($attributes as $key => $val) {
            $instance->where($key, $val);
        }
        $model = $instance->first();

        if ($model) {
            $model->update($values);
            return $model;
        }

        return static::create(array_merge($attributes, $values));
    }

    public function orderBy($column, $direction = 'ASC') {
        $this->orderBys[] = ['col' => $column, 'dir' => $direction];
        return $this;
    }

    public function latest($column = 'created_at') {
        return $this->orderBy($column, 'DESC');
    }
    
    public function limit($limit) {
        $this->limit = $limit;
        return $this;
    }

    public function update(array $data) {
        $pk = $this->primaryKey;
        if (!isset($this->$pk)) {
            return false;
        }
        
        // Filter data by fillable if defined and not empty
        if (!empty($this->fillable)) {
            $filtered = [];
            foreach ($data as $k => $v) {
                if (in_array($k, $this->fillable)) {
                    $filtered[$k] = $v;
                }
            }
            if (empty($filtered) && !empty($data)) {
                 // If filtering resulted in empty but data wasn't, maybe we shouldn't filter strict?
                 // For now, let's trust the fillable definition if it exists.
                 $data = $filtered;
            } else {
                 $data = $filtered;
            }
        }

        $sets = [];
        $params = [];
        foreach ($data as $col => $val) {
            $sets[] = "$col = ?";
            $params[] = $val;
        }
        
        if (empty($sets)) return true;

        $params[] = $this->$pk;

        $sql = "UPDATE " . $this->table . " SET " . implode(', ', $sets) . " WHERE $pk = ?";
        
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute($params);
        
        if ($result) {
            foreach ($data as $k => $v) {
                $this->$k = $v;
            }
        }
        
        return $result;
    }

    public function insert(array $data) {
        // Filter data by fillable if defined and not empty
        if (!empty($this->fillable)) {
            $filtered = [];
            foreach ($data as $k => $v) {
                if (in_array($k, $this->fillable)) {
                    $filtered[$k] = $v;
                }
            }
            $data = $filtered;
        }

        $cols = array_keys($data);
        $vals = array_values($data);
        
        if (empty($cols)) return null;
        
        $ph = array_fill(0, count($cols), '?');

        $sql = "INSERT INTO " . $this->table . " (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $ph) . ")";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($vals);
        
        $id = $this->pdo->lastInsertId();
        
        // Return fresh instance
        $data['id'] = $id;
        return $this->hydrate($data);
    }
    
    protected function hydrate($data) {
        $instance = new static();
        foreach ($data as $k => $v) {
            $instance->$k = $v;
        }
        return $instance;
    }

    // --- Relationships ---
    
    public function belongsTo($related, $foreignKey, $ownerKey = 'id') {
        $instance = new $related();
        return $instance->where($ownerKey, $this->{$foreignKey})->first();
    }

    public function hasMany($related, $foreignKey, $localKey = 'id') {
        $instance = new $related();
        return $instance->where($foreignKey, $this->{$localKey})->get();
    }

    public function delete($id = null) {
        $pk = $this->primaryKey;
        $idToDelete = $id ?? $this->{$pk} ?? null;
        
        if (!$idToDelete) {
            return false;
        }

        $sql = "DELETE FROM " . $this->table . " WHERE $pk = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$idToDelete]);
    }

    /**
     * Convert model to array for JSON serialization
     */
    public function toArray(): array {
        $result = [];
        foreach (get_object_vars($this) as $key => $value) {
            // Skip internal properties
            if (in_array($key, ['pdo', 'table', 'fillable', 'primaryKey', 'wheres', 'orderBys', 'limit'])) {
                continue;
            }
            $result[$key] = $value;
        }
        return $result;
    }
}
