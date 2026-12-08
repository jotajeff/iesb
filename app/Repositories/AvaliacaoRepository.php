<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AvaliacaoRepository
{
    private static bool $schemaChecked = false;
    private ?string $lastError = null;

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    public function listar(): array
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO) {
            $this->lastError = 'Não foi possível conectar ao banco de dados.';
            return [];
        }

        $this->ensureSchema($pdo);

        try {
            $sql = 'SELECT a.id, a.id_curso, a.id_disciplina, a.created_at,
                           c.nome AS curso_nome, d.nome AS disciplina_nome
                    FROM avaliacao a
                    LEFT JOIN cursos c ON c.id = a.id_curso
                    LEFT JOIN disciplina d ON d.id = a.id_disciplina
                    ORDER BY a.id DESC';

            $stmt = $pdo->query($sql);

            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao listar: ' . $e->getMessage());
            return [];
        }
    }

    public function cursos(): array
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO) {
            $this->lastError = 'Não foi possível conectar ao banco de dados.';
            return [];
        }

        try {
            $stmt = $pdo->query('SELECT id, nome FROM cursos WHERE ativo = 1 ORDER BY nome ASC');

            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao listar cursos: ' . $e->getMessage());
            return [];
        }
    }

    public function disciplinasPorCurso(int $idCurso): array
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO || $idCurso <= 0) {
            if (!$pdo instanceof PDO) {
                $this->lastError = 'Não foi possível conectar ao banco de dados.';
            }
            return [];
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT id, nome FROM disciplina
                 WHERE id_curso = :id_curso AND ativo = 1
                 ORDER BY ordem ASC, nome ASC'
            );
            $stmt->bindValue(':id_curso', $idCurso, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao listar disciplinas: ' . $e->getMessage());
            return [];
        }
    }

    public function findById(int $id): ?array
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO || $id <= 0) {
            if (!$pdo instanceof PDO) {
                $this->lastError = 'Não foi possível conectar ao banco de dados.';
            }
            return null;
        }

        $this->ensureSchema($pdo);

        try {
            $stmt = $pdo->prepare(
                'SELECT a.id, a.id_curso, a.id_disciplina, a.created_at,
                        c.nome AS curso_nome, d.nome AS disciplina_nome
                 FROM avaliacao a
                 LEFT JOIN cursos c ON c.id = a.id_curso
                 LEFT JOIN disciplina d ON d.id = a.id_disciplina
                 WHERE a.id = :id LIMIT 1'
            );
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch();

            return is_array($row) ? $row : null;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao buscar: ' . $e->getMessage());
            return null;
        }
    }

    public function inserir(int $idCurso, int $idDisciplina): int
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO || $idCurso <= 0 || $idDisciplina <= 0) {
            if (!$pdo instanceof PDO) {
                $this->lastError = 'Não foi possível conectar ao banco de dados.';
            }
            return 0;
        }

        $this->ensureSchema($pdo);

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO avaliacao (id_curso, id_disciplina, created_at)
                 VALUES (:id_curso, :id_disciplina, NOW())'
            );
            $stmt->bindValue(':id_curso', $idCurso, PDO::PARAM_INT);
            $stmt->bindValue(':id_disciplina', $idDisciplina, PDO::PARAM_INT);
            $stmt->execute();

            return (int) $pdo->lastInsertId();
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao inserir: ' . $e->getMessage());
            return 0;
        }
    }

    public function alunosPorCurso(int $idCurso): array
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO || $idCurso <= 0) {
            if (!$pdo instanceof PDO) {
                $this->lastError = 'Não foi possível conectar ao banco de dados.';
            }
            return [];
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT DISTINCT a.id, a.nome
                 FROM alunos a
                 INNER JOIN matricula m ON m.id_aluno = a.id
                 WHERE m.id_curso = :id_curso AND m.ativo = 1 AND a.ativo = 1
                 ORDER BY a.nome ASC'
            );
            $stmt->bindValue(':id_curso', $idCurso, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao listar alunos do curso: ' . $e->getMessage());
            return [];
        }
    }

    public function salvarNota(int $idAvaliacao, int $idAluno, float $nota1, ?float $nota2 = null): int
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO || $idAvaliacao <= 0 || $idAluno <= 0) {
            if (!$pdo instanceof PDO) {
                $this->lastError = 'Não foi possível conectar ao banco de dados.';
            }
            return 0;
        }

        $nota1Db = number_format(round($nota1, 1), 1, '.', '');
        $nota2Db = $nota2 === null ? null : number_format(round($nota2, 1), 1, '.', '');

        $this->ensureNotasSchema($pdo);

        try {
            $stmt = $pdo->prepare(
                'SELECT id FROM avaliacao_notas WHERE id_avaliacao = :id_avaliacao AND id_aluno = :id_aluno LIMIT 1'
            );
            $stmt->bindValue(':id_avaliacao', $idAvaliacao, PDO::PARAM_INT);
            $stmt->bindValue(':id_aluno', $idAluno, PDO::PARAM_INT);
            $stmt->execute();
            $existente = $stmt->fetch();

            if (is_array($existente)) {
                $idNota = (int) ($existente['id'] ?? 0);

                if ($nota2Db === null) {
                    // Mantém a nota 2 já lançada quando apenas a nota 1 é enviada.
                    $update = $pdo->prepare('UPDATE avaliacao_notas SET nota_1 = :nota_1 WHERE id = :id');
                    $update->bindValue(':nota_1', $nota1Db, PDO::PARAM_STR);
                } else {
                    $update = $pdo->prepare(
                        'UPDATE avaliacao_notas SET nota_1 = :nota_1, nota_2 = :nota_2 WHERE id = :id'
                    );
                    $update->bindValue(':nota_1', $nota1Db, PDO::PARAM_STR);
                    $update->bindValue(':nota_2', $nota2Db, PDO::PARAM_STR);
                }

                $update->bindValue(':id', $idNota, PDO::PARAM_INT);
                $update->execute();

                return $idNota;
            }

            $insert = $pdo->prepare(
                'INSERT INTO avaliacao_notas (id_avaliacao, id_aluno, nota_1, nota_2, created_at)
                 VALUES (:id_avaliacao, :id_aluno, :nota_1, :nota_2, NOW())'
            );
            $insert->bindValue(':id_avaliacao', $idAvaliacao, PDO::PARAM_INT);
            $insert->bindValue(':id_aluno', $idAluno, PDO::PARAM_INT);
            $insert->bindValue(':nota_1', $nota1Db, PDO::PARAM_STR);
            $insert->bindValue(':nota_2', $nota2Db, $nota2Db === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $insert->execute();

            return (int) $pdo->lastInsertId();
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao salvar nota: ' . $e->getMessage());
            return 0;
        }
    }

    public function alunosComNotas(int $idAvaliacao): array
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO || $idAvaliacao <= 0) {
            if (!$pdo instanceof PDO) {
                $this->lastError = 'Não foi possível conectar ao banco de dados.';
            }
            return [];
        }

        $this->ensureNotasSchema($pdo);

        try {
            $stmt = $pdo->prepare(
                'SELECT a.id AS id_aluno, a.nome AS aluno_nome,
                        MAX(n.nota_1) AS nota_1, MAX(n.nota_2) AS nota_2, MAX(n.created_at) AS created_at
                 FROM avaliacao av
                 INNER JOIN matricula m ON m.id_curso = av.id_curso AND m.ativo = 1
                 INNER JOIN alunos a ON a.id = m.id_aluno AND a.ativo = 1
                 LEFT JOIN avaliacao_notas n ON n.id_avaliacao = av.id AND n.id_aluno = a.id
                 WHERE av.id = :id_avaliacao
                 GROUP BY a.id, a.nome
                 ORDER BY a.nome ASC'
            );
            $stmt->bindValue(':id_avaliacao', $idAvaliacao, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao listar notas dos alunos: ' . $e->getMessage());
            return [];
        }
    }

    public function listarDoAluno(int $idAluno): array
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO || $idAluno <= 0) {
            if (!$pdo instanceof PDO) {
                $this->lastError = 'Não foi possível conectar ao banco de dados.';
            }
            return [];
        }

        $this->ensureSchema($pdo);
        $this->ensureNotasSchema($pdo);

        try {
            $stmt = $pdo->prepare(
                'SELECT av.id, av.id_curso, av.id_disciplina, av.created_at,
                        c.nome AS curso_nome, d.nome AS disciplina_nome,
                        n.nota_1, n.nota_2
                 FROM avaliacao av
                 LEFT JOIN cursos c ON c.id = av.id_curso
                 LEFT JOIN disciplina d ON d.id = av.id_disciplina
                 LEFT JOIN avaliacao_notas n ON n.id_avaliacao = av.id AND n.id_aluno = :id_aluno
                 WHERE EXISTS (
                     SELECT 1 FROM matricula m
                     WHERE m.id_curso = av.id_curso AND m.id_aluno = :id_aluno_matricula AND m.ativo = 1
                 )
                 ORDER BY c.nome ASC, d.nome ASC, av.created_at DESC, av.id DESC'
            );
            $stmt->bindValue(':id_aluno', $idAluno, PDO::PARAM_INT);
            $stmt->bindValue(':id_aluno_matricula', $idAluno, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao listar avaliações do aluno: ' . $e->getMessage());
            return [];
        }
    }

    private function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaChecked) {
            return;
        }

        try {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS `avaliacao` ('
                . ' `id` INT(11) NOT NULL AUTO_INCREMENT,'
                . ' `id_curso` INT(11) NOT NULL,'
                . ' `id_disciplina` INT(11) NOT NULL,'
                . ' `created_at` DATETIME NOT NULL,'
                . ' PRIMARY KEY (`id`)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci'
            );
            self::$schemaChecked = true;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao garantir schema: ' . $e->getMessage());
        }
    }

    private static bool $notasSchemaChecked = false;

    private function ensureNotasSchema(PDO $pdo): void
    {
        if (self::$notasSchemaChecked) {
            return;
        }

        try {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS `avaliacao_notas` ('
                . ' `id` INT(11) NOT NULL AUTO_INCREMENT,'
                . ' `id_avaliacao` INT(11) NOT NULL,'
                . ' `id_aluno` INT(11) NOT NULL,'
                . ' `nota_1` DECIMAL(4,1) NOT NULL,'
                . ' `nota_2` DECIMAL(4,1) DEFAULT NULL,'
                . ' `created_at` DATETIME NOT NULL,'
                . ' PRIMARY KEY (`id`)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci'
            );

            // Aceita notas fracionadas (ex.: 7.5). Converte instalações antigas
            // que guardavam as notas como inteiros.
            $coluna1 = $pdo->query("SHOW COLUMNS FROM `avaliacao_notas` LIKE 'nota_1'")->fetch();
            if (is_array($coluna1) && !str_starts_with(strtolower((string) ($coluna1['Type'] ?? '')), 'decimal')) {
                $pdo->exec('ALTER TABLE `avaliacao_notas` MODIFY `nota_1` DECIMAL(4,1) NOT NULL');
            }

            // A nota 2 pode ser lançada posteriormente e também aceita frações.
            $coluna2 = $pdo->query("SHOW COLUMNS FROM `avaliacao_notas` LIKE 'nota_2'")->fetch();
            if (is_array($coluna2)
                && (!str_starts_with(strtolower((string) ($coluna2['Type'] ?? '')), 'decimal')
                    || strtoupper((string) ($coluna2['Null'] ?? 'NO')) === 'NO')) {
                $pdo->exec('ALTER TABLE `avaliacao_notas` MODIFY `nota_2` DECIMAL(4,1) DEFAULT NULL');
            }

            self::$notasSchemaChecked = true;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao garantir schema de notas: ' . $e->getMessage());
        }
    }
}
