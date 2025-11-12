<?php
class ContactModel
{
  private PDO $pdo;
  public function __construct(PDO $pdo)
  {
    $this->pdo = $pdo;
  }

  public function getPaginated(int $limit, int $offset, ?string $term = null): array
  {
    if ($term === null || $term === '') {
      $stmt = $this->pdo->prepare('SELECT * FROM contacts ORDER BY apellido, nombre LIMIT :lim OFFSET :off');
      $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
      $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
      $stmt->execute();
      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    $like1 = '%' . $term . '%';
    $like2 = $like1;
    $like3 = $like1;
    $stmt = $this->pdo->prepare('SELECT * FROM contacts WHERE nombre LIKE :n OR apellido LIKE :a OR telefono LIKE :t ORDER BY apellido, nombre LIMIT :lim OFFSET :off');
    $stmt->bindValue(':n', $like1, PDO::PARAM_STR);
    $stmt->bindValue(':a', $like2, PDO::PARAM_STR);
    $stmt->bindValue(':t', $like3, PDO::PARAM_STR);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function countAll(?string $term = null): int
  {
    if ($term === null || $term === '') {
      $stmt = $this->pdo->query('SELECT COUNT(*) FROM contacts');
      return (int) $stmt->fetchColumn();
    }
    $like1 = '%' . $term . '%';
    $like2 = $like1;
    $like3 = $like1;
    $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM contacts WHERE nombre LIKE :n OR apellido LIKE :a OR telefono LIKE :t');
    $stmt->bindValue(':n', $like1, PDO::PARAM_STR);
    $stmt->bindValue(':a', $like2, PDO::PARAM_STR);
    $stmt->bindValue(':t', $like3, PDO::PARAM_STR);
    $stmt->execute();
    return (int) $stmt->fetchColumn();
  }

  public function find(int $id): ?array
  {
    $stmt = $this->pdo->prepare('SELECT * FROM contacts WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
  }

  public function create(array $data): int
  {
    $stmt = $this->pdo->prepare('INSERT INTO contacts (nombre, apellido, telefono, email, direccion, notas, foto) VALUES (:nombre, :apellido, :telefono, :email, :direccion, :notas, :foto)');
    $stmt->execute([
      ':nombre' => $data['nombre'] ?? null,
      ':apellido' => $data['apellido'] ?? null,
      ':telefono' => $data['telefono'] ?? null,
      ':email' => $data['email'] ?? null,
      ':direccion' => $data['direccion'] ?? null,
      ':notas' => $data['notas'] ?? null,
      ':foto' => $data['foto'] ?? null,
    ]);
    return (int)$this->pdo->lastInsertId();
  }

  public function update(int $id, array $data): bool
  {
    $stmt = $this->pdo->prepare('UPDATE contacts SET nombre = :nombre, apellido = :apellido, telefono = :telefono, email = :email, direccion = :direccion, notas = :notas, foto = :foto WHERE id = :id');
    return $stmt->execute([
      ':nombre' => $data['nombre'] ?? null,
      ':apellido' => $data['apellido'] ?? null,
      ':telefono' => $data['telefono'] ?? null,
      ':email' => $data['email'] ?? null,
      ':direccion' => $data['direccion'] ?? null,
      ':notas' => $data['notas'] ?? null,
      ':foto' => $data['foto'] ?? null,
      ':id' => $id,
    ]);
  }

  public function delete(int $id): bool
  {
    $stmt = $this->pdo->prepare('DELETE FROM contacts WHERE id = :id');
    return $stmt->execute([':id' => $id]);
  }
}