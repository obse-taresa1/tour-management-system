<?php
declare(strict_types=1);

namespace Tour\Models;

use Tour\Core\Database;

abstract class RecordModel
{
    protected const TABLE = '';
    protected const FIELDS = [];
    protected const FILTERS = [];
    protected const SEARCH = [];
    protected const PUBLIC_WHERE = [];

    public function __construct(protected Database $db) {}

    public function find(int $id, bool $lock = false): ?array
    {
        return $this->db->fetchOne('SELECT * FROM ' . static::TABLE . ' WHERE id = :id' . ($lock ? ' FOR UPDATE' : ''), ['id' => $id]);
    }

    public function all(array $filters, int $limit, int $offset, bool $public = false): array
    {
        $where = $public ? static::PUBLIC_WHERE : [];
        $params = [];
        foreach (static::FILTERS as $field) {
            if (isset($filters[$field])) {
                $where[] = $field . ' = :' . $field;
                $params[$field] = $filters[$field];
            }
        }
        if (isset($filters['search']) && static::SEARCH !== []) {
            $parts = [];
            foreach (static::SEARCH as $index => $field) {
                $key = 'search_' . $index;
                $parts[] = $field . " LIKE :" . $key . " ESCAPE '!'";
                $params[$key] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['search']) . '%';
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
        $sql = 'SELECT * FROM ' . static::TABLE . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY id LIMIT ' . $limit . ' OFFSET ' . $offset;
        return $this->db->fetchAll($sql, $params);
    }

    public function insert(array $data): int
    {
        $this->checkFields($data);
        $fields = array_keys($data);
        $this->db->execute('INSERT INTO ' . static::TABLE . ' (' . implode(', ', $fields) . ') VALUES (:'
            . implode(', :', $fields) . ')', $data);
        return (int) $this->db->connection()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->checkFields($data);
        $sets = array_map(static fn ($field) => $field . ' = :' . $field, array_keys($data));
        $this->db->execute('UPDATE ' . static::TABLE . ' SET ' . implode(', ', $sets) . ' WHERE id = :record_id',
            $data + ['record_id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM ' . static::TABLE . ' WHERE id = :id', ['id' => $id]);
    }

    private function checkFields(array $data): void
    {
        if ($data === [] || array_diff(array_keys($data), static::FIELDS) !== []) {
            throw new \LogicException('Invalid model fields.');
        }
    }
}
