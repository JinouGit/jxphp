<?php

use Core\Entity\Entity;

class Model
{
    public $db;
    public $table;
    public $tables = [];
    public $fields = '';
    public $join = '';
    public $limit = '';
    public $offset = '';
    public $params = [];
    public $whereClause = '';
    public $order = '';
    public $query = '';
    public $entity;

    public function __construct()
    {
        $db = new DbManager();
        $this->db = $db->db;
        $this->table = self::tableName(str_replace('Model', '', get_class($this)));
    }

    public static function tableName(string $name): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
    }

    protected function column(string $name): string
    {
        $columns = $this->db->query("DESCRIBE `$this->table`")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array($name, $columns, true)) {
            throw new InvalidArgumentException("Unknown column: $name");
        }
        return "`$this->table`.`$name`";
    }

    private function getAllColumns(string $table)
    {
        $query = "DESCRIBE $table";
        $result = $this->db->query($query)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($result as $value) {
            $this->fields .= $table . '.`' . $value['Field'] . '`, ';
        }
    }
    private function setData(string $table)
    {
        $query = "DESCRIBE $table";
        $result = $this->db->query($query)->fetchAll(PDO::FETCH_ASSOC);
        $data = [];
        foreach ($result as $value) {
            $methodName = 'get' . $this->camelCase($value['Field']);
            if (method_exists($this->entity, $methodName)) {
                $parameter = call_user_func_array([$this->entity, $methodName], []);
                if (gettype($parameter) === 'array') {
                    $convertedValue = json_encode($parameter);
                } else {
                    $convertedValue = $parameter;
                }
                $data[$value['Field']] = $convertedValue;
            }
        }
        return $data;
    }
    private function req(array $where = [], array $options = [], array $joinOptions = [])
    {
        $this->setFields($options);
        $this->addJoinTable($joinOptions);
        $this->setOrder($options);
        $this->setLimit($options);
        $this->setWhere($where);

        $this->setQuery("SELECT $this->fields FROM `$this->table` $this->join WHERE 1=1 $this->whereClause $this->order $this->limit");
        $statement = $this->db->prepare($this->query);
        $this->execute($statement);
        // Execute the prepared statement
        return $statement;
    }


    public function count(array $where = [], array $options = [], array $joinOptions = [])
    {
        $this->setFields($options);
        $this->addJoinTable($joinOptions);
        $this->setLimit($options);
        $this->setWhere($where);

        $this->setQuery("SELECT COUNT(*) as count FROM `$this->table` $this->join WHERE 1=1 $this->whereClause $this->limit");

        $statement = $this->db->prepare($this->query);

        $this->execute($statement);
        // Execute the prepared statement

        $data = $statement->fetch(PDO::FETCH_ASSOC);
        $this->tables = [];
        return $data;
        // return $this->fetch($statement);
    }


    public function execute(PDOStatement $statement)
    {
        $params = $this->convertParams();
        $this->fields = '';
        // $this->tables = [];
        $this->join = '';
        $this->limit = '';
        $this->offset = '';
        $this->params = [];
        $this->whereClause = '';
        $this->order = '';
        $this->query = '';
        return $statement->execute($params);
    }

    private function convertParams()
    {
        $params = [];
        foreach ($this->params as $value) {
            if ($value instanceof DateTime) {
                $value = $value->format('Y-m-d H:i:s');
            }
            $params[] = $value;
        }
        return $params;
    }

    protected function setfields(array $options)
    {
        if (!isset($options['fields'])) {
            $this->getAllColumns($this->table);
        } else {
            foreach ($options['fields'] as $value) {
                if (strpos($value, ' AS ')) {
                    $explodeField = explode(' AS ', $value);
                    $this->fields .= $this->table . '.`' . $explodeField[0] . '` AS ' . $explodeField[1] . ', ';
                } else {
                    $this->fields .= $this->table . '.`' . $value . '`, ';
                }
            }
        }
    }

    protected function setQuery(string $query = '')
    {
        $this->query = $query;
    }

    protected function setWhere(array $where)
    {
        $operators = ['=', '!=', '<', '>', '<=', '>=', 'LIKE'];

        foreach ($where as $key => $value) {
            // Raw SQL conditions: never put user input in here
            if ($key === 'where') {
                $this->whereClause .= ' AND ' . implode(' AND ', $value['conditions']);
                $this->params = array_merge($this->params, $value['params']);
                continue;
            }

            // 'status !=' => ['status', '!='], 'status' => ['status', '=']
            [$name, $operator] = array_pad(explode(' ', $key, 2), 2, '=');
            $column = $this->column($name);

            if ($operator === 'NOT IN' && !empty($value)) {
                $placeholders = implode(', ', array_fill(0, count($value), '?'));
                $this->whereClause .= " AND $column NOT IN ($placeholders)";
                $this->params = array_merge($this->params, array_values($value));
            } elseif (in_array($operator, $operators, true)) {
                $this->whereClause .= " AND $column $operator ?";
                $this->params[] = $value;
            } else {
                throw new InvalidArgumentException("Invalid condition: $key");
            }
        }
    }

    protected function setOrder(array $options)
    {
        if (!isset($options['order'])) return;
        $direction = strtoupper($options['order'][1]) === 'DESC' ? 'DESC' : 'ASC';
        $this->order = 'ORDER BY ' . $this->column($options['order'][0]) . ' ' . $direction;
    }

    protected function setLimit(array $options)
    {
        if (!isset($options['limit'])) return;
        $limit = max(0, (int) $options['limit']);
        $offset = max(0, (int) ($options['offset'] ?? 0));
        $this->limit = "LIMIT $offset, $limit";
    }

    protected function addJoinTable(mixed $joinOptions)
    {
        if (!empty($joinOptions)) {
            foreach ($joinOptions as $joinOption) {
                $this->tables[] = $joinOption['table'];
                $this->join .= $joinOption['type'] . ' ' . $joinOption['table'] . ' ON ';
                foreach ($joinOption['conditions'] as $condition) {
                    $this->join .= $condition . ' AND ';
                }
                $this->join = substr($this->join, 0, -5);
                $this->join .= ' ';
                if (isset($joinOption['fields'])) {
                    foreach ($joinOption['fields'] as $value) {
                        if (strpos($value, ' AS ')) {
                            $explodeField = explode(' AS ', $value);
                            $this->fields .= $joinOption['table'] . '.`' . $explodeField[0] . '` AS ' . $explodeField[1] . ', ';
                        } else {
                            $this->fields .= $joinOption['table'] . '.`' . $value . '`, ';
                        }
                    }
                } else {
                    $this->getAllColumns($joinOption['table']);
                }
            }
        }
        $this->fields = substr($this->fields, 0, -2);
    }

    private function camelCase(string $string)
    {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $string)));
    }

    public function find(array $where = [], array $options = [], array $join = [])
    {
        $sql = $this->req($where, $options, $join);
        return $this->fetch($sql);
    }
    public function findAll(array $where = [], array $options = [], array $join = [])
    {
        $sql = $this->req($where, $options, $join);
        return $this->fetchAll($sql);
    }

    public function fetch(PDOStatement $sql)
    {
        $data = $sql->fetch(PDO::FETCH_ASSOC);
        $entityName = $this->camelCase($this->table);
        if (!empty($data)) {
            $entity = $this->setEntities($entityName, $data);
            $this->tables = [];
            return $entity;
        } else {
            return new $entityName();
        }
    }
    public function fetchAll(PDOStatement $sql)
    {
        $entities = [];
        $datas = $sql->fetchAll(PDO::FETCH_ASSOC);
        $entityName = $this->camelCase($this->table);
        foreach ($datas as $data) {
            $entities[] = $this->setEntities($entityName, $data);
        }
        $this->tables = [];
        return $entities;
    }

    private function setEntities(string $entityName, mixed $data)
    {
        $entity = new $entityName();
        $data = $entity->setData($data);
        // $data = $entity->getDataReturn();

        foreach ($this->tables as $value) {
            $methodName = 'set' . $this->camelCase($value);
            if (method_exists($entity, $methodName)) {
                $entityName = $this->camelCase($value);
                $joinEntity = new $entityName();
                $data = $joinEntity->setData($data);
                // $data = $joinEntity->getDataReturn();
                $entity->$methodName($joinEntity);
            }
        }
        return $entity;
    }

    public function insert(mixed $entity)
    {
        $this->entity = $entity;
        // Let the database handle null values (auto id, default values)
        $data = array_filter($this->setData($this->table), fn($value) => $value !== null);
        unset($data['id']);

        $columns = '`' . implode('`, `', array_keys($data)) . '`';
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $this->params = array_values($data);

        $this->setQuery("INSERT INTO `$this->table` ($columns) VALUES ($placeholders)");
        $statement = $this->db->prepare($this->query);
        $this->execute($statement);

        // Reload the row to get the id and the default values
        $id = (int) $this->db->lastInsertId();
        $row = $this->db->query("SELECT * FROM `$this->table` WHERE id = $id")->fetch(PDO::FETCH_ASSOC);
        $entity->setData($row);

        return $this->db;
    }


    public function update(Entity $entity, array $where = [])
    {
        if ($entity->getId() == 0) return $this->insert($entity);
        $this->entity = $entity;
        $data = $this->setData($this->table);
        $set = '';
        foreach ($data as $key => $value) {
            $set .= "`$key` = ?, ";
            $this->params[] = $value;
        }
        $set = rtrim($set, ', ');
        $set .= " WHERE 1 = 1 ";
        if (isset($data['id'])) {
            $set .= "AND id = ? ";
            $this->params[] = $data['id'];
        }
        foreach ($where as $key => $value) {
            $set .= 'AND ' . $this->column($key) . ' = ? ';
            $this->params[] = $value;
        }
        $this->setQuery("UPDATE $this->table SET $set");
        $sql = $this->db->prepare($this->query);
        // Check if the update was successful
        return $this->execute($sql);
    }

    public function toArray(mixed $object)
    {
        if (gettype($object) == 'array') {
            return $object;
        } else {
            return get_object_vars($object);
        }
    }

    public function options(string $label): array
    {
        $column = $this->column($label);
        return $this->db->query("SELECT `id`, $column FROM `$this->table` ORDER BY $column")->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    
    public function delete(array $where = [])
    {
        $this->setWhere($where);
        if ($this->whereClause === '') {
            throw new InvalidArgumentException('delete() requires at least one condition');
        }
        $this->setQuery("DELETE FROM $this->table WHERE 1=1 $this->whereClause");
        $statement = $this->db->prepare($this->query);
        try {
            return $this->execute($statement);
        } catch (PDOException $error) {
            if ($error->getCode() !== '23000') throw $error;
            throw new UserException('Cet élément est utilisé ailleurs, il ne peut pas être supprimé.', 0, $error);
        }
    }
}
