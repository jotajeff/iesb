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
        $this->ensureCriterioSchema($pdo);

        try {
            $sql = 'SELECT a.id, a.id_curso, a.id_disciplina, a.created_at,
                           c.nome AS curso_nome, d.nome AS disciplina_nome,
                           ac.criterio
                    FROM avaliacao a
                    LEFT JOIN cursos c ON c.id = a.id_curso
                    LEFT JOIN disciplina d ON d.id = a.id_disciplina
                    LEFT JOIN (
                        SELECT avaliacao_id, MAX(criterio) AS criterio
                        FROM avaliacao_criterio
                        GROUP BY avaliacao_id
                    ) ac ON ac.avaliacao_id = a.id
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
        $this->ensureCriterioSchema($pdo);

        try {
            $stmt = $pdo->prepare(
                'SELECT a.id, a.id_curso, a.id_disciplina, a.created_at,
                        c.nome AS curso_nome, d.nome AS disciplina_nome,
                        ac.criterio
                 FROM avaliacao a
                 LEFT JOIN cursos c ON c.id = a.id_curso
                 LEFT JOIN disciplina d ON d.id = a.id_disciplina
                 LEFT JOIN avaliacao_criterio ac ON ac.avaliacao_id = a.id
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

    public function salvarNota(
        int $idAvaliacao,
        int $idAluno,
        float $nota1,
        ?float $nota2 = null,
        ?float $nota3 = null
    ): int {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO || $idAvaliacao <= 0 || $idAluno <= 0) {
            if (!$pdo instanceof PDO) {
                $this->lastError = 'Não foi possível conectar ao banco de dados.';
            }
            return 0;
        }

        $nota1Db = number_format(round($nota1, 1), 1, '.', '');
        $nota2Db = $nota2 === null ? null : number_format(round($nota2, 1), 1, '.', '');
        $nota3Db = $nota3 === null ? '0.0' : number_format(round($nota3, 1), 1, '.', '');

        $this->ensureNotasSchema($pdo);

        try {
            $stmt = $pdo->prepare(
                'SELECT id FROM avaliacao_notas WHERE id_avaliacao = :id_avaliacao AND id_aluno = :id_aluno LIMIT 1'
            );
            $stmt->bindValue(':id_avaliacao', $idAvaliacao, PDO::PARAM_INT);
            $stmt->bindValue(':id_aluno', $idAluno, PDO::PARAM_INT);
            $stmt->execute();
            $existente = $stmt->fetch();

            $campos = ['nota_1 = :nota_1', 'nota_3 = :nota_3'];
            $parametros = [':nota_1' => $nota1Db, ':nota_3' => $nota3Db];
            if ($nota2Db !== null) {
                $campos[] = 'nota_2 = :nota_2';
                $parametros[':nota_2'] = $nota2Db;
            }

            if (is_array($existente)) {
                $idNota = (int) ($existente['id'] ?? 0);
                $parametros[':id'] = $idNota;
                $update = $pdo->prepare(
                    'UPDATE avaliacao_notas SET ' . implode(', ', $campos) . ' WHERE id = :id'
                );

                $update->execute($parametros);

                return $idNota;
            }

            $insert = $pdo->prepare(
                'INSERT INTO avaliacao_notas (id_avaliacao, id_aluno, nota_1, nota_2, nota_3, created_at)
                 VALUES (:id_avaliacao, :id_aluno, :nota_1, :nota_2, :nota_3, NOW())'
            );
            $insert->bindValue(':id_avaliacao', $idAvaliacao, PDO::PARAM_INT);
            $insert->bindValue(':id_aluno', $idAluno, PDO::PARAM_INT);
            $insert->bindValue(':nota_1', $nota1Db, PDO::PARAM_STR);
            $insert->bindValue(':nota_2', $nota2Db, $nota2Db === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $insert->bindValue(':nota_3', $nota3Db, PDO::PARAM_STR);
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
                        MAX(n.nota_1) AS nota_1, MAX(n.nota_2) AS nota_2, MAX(n.nota_3) AS nota_3,
                        MAX(n.created_at) AS created_at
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
        $this->ensureCriterioSchema($pdo);
        $this->ensureNotasSchema($pdo);

        try {
            $stmt = $pdo->prepare(
                'SELECT av.id, av.id_curso, av.id_disciplina, av.created_at,
                        c.nome AS curso_nome, d.nome AS disciplina_nome,
                        ac.criterio, n.nota_1, n.nota_2, n.nota_3
                 FROM avaliacao av
                 LEFT JOIN cursos c ON c.id = av.id_curso
                 LEFT JOIN disciplina d ON d.id = av.id_disciplina
                 LEFT JOIN avaliacao_criterio ac ON ac.avaliacao_id = av.id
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

    public function criterioPorAvaliacao(int $idAvaliacao): ?int
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO || $idAvaliacao <= 0) {
            if (!$pdo instanceof PDO) {
                $this->lastError = 'Não foi possível conectar ao banco de dados.';
            }
            return null;
        }

        $this->ensureCriterioSchema($pdo);

        try {
            $stmt = $pdo->prepare(
                'SELECT criterio FROM avaliacao_criterio WHERE avaliacao_id = :id LIMIT 1'
            );
            $stmt->bindValue(':id', $idAvaliacao, PDO::PARAM_INT);
            $stmt->execute();
            $criterio = $stmt->fetchColumn();

            return $criterio === false ? null : (int) $criterio;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao buscar critério: ' . $e->getMessage());
            return null;
        }
    }

    public function salvarCriterio(int $idAvaliacao, int $criterio): int
    {
        if ($idAvaliacao <= 0 || $criterio < 1 || $criterio > 3) {
            return 0;
        }

        $pdo = Database::connection();
        if (!$pdo instanceof PDO) {
            $this->lastError = 'Não foi possível conectar ao banco de dados.';
            return 0;
        }

        $this->ensureCriterioSchema($pdo);

        try {
            $stmt = $pdo->prepare(
                'SELECT id FROM avaliacao_criterio WHERE avaliacao_id = :id LIMIT 1'
            );
            $stmt->bindValue(':id', $idAvaliacao, PDO::PARAM_INT);
            $stmt->execute();
            $idCriterio = (int) $stmt->fetchColumn();

            if ($idCriterio > 0) {
                $update = $pdo->prepare(
                    'UPDATE avaliacao_criterio SET criterio = :criterio WHERE id = :id'
                );
                $update->bindValue(':criterio', $criterio, PDO::PARAM_INT);
                $update->bindValue(':id', $idCriterio, PDO::PARAM_INT);
                $update->execute();

                return $idCriterio;
            }

            $insert = $pdo->prepare(
                'INSERT INTO avaliacao_criterio (avaliacao_id, criterio) VALUES (:id, :criterio)'
            );
            $insert->bindValue(':id', $idAvaliacao, PDO::PARAM_INT);
            $insert->bindValue(':criterio', $criterio, PDO::PARAM_INT);
            $insert->execute();

            return (int) $pdo->lastInsertId();
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao salvar critério: ' . $e->getMessage());
            return 0;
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

    private static bool $criterioSchemaChecked = false;

    private function ensureCriterioSchema(PDO $pdo): void
    {
        if (self::$criterioSchemaChecked) {
            return;
        }

        try {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS `avaliacao_criterio` ('
                . ' `id` INT(11) NOT NULL AUTO_INCREMENT,'
                . ' `avaliacao_id` INT(11) NOT NULL,'
                . ' `criterio` TINYINT(1) NOT NULL,'
                . ' PRIMARY KEY (`id`)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci'
            );
            self::$criterioSchemaChecked = true;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[AVALIACAO] Erro ao garantir schema de critério: ' . $e->getMessage());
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
                . ' `nota_3` DECIMAL(4,1) NOT NULL DEFAULT 0,'
                . ' `created_at` DATETIME NOT NULL,'
                . ' PRIMARY KEY (`id`)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci'
            );

            $coluna3 = $pdo->query("SHOW COLUMNS FROM `avaliacao_notas` LIKE 'nota_3'")->fetch();
            if (!is_array($coluna3)) {
                $pdo->exec('ALTER TABLE `avaliacao_notas` ADD `nota_3` DECIMAL(4,1) NOT NULL DEFAULT 0');
            } else {
                $pdo->exec('UPDATE `avaliacao_notas` SET `nota_3` = 0 WHERE `nota_3` IS NULL');
                $pdo->exec('ALTER TABLE `avaliacao_notas` MODIFY `nota_3` DECIMAL(4,1) NOT NULL DEFAULT 0');
            }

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
