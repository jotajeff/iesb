<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class DisciplinaObsRepository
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
            $stmt = $pdo->query('SELECT id, observacao, icone FROM disciplina_obs ORDER BY id ASC');

            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[DISCIPLINA_OBS] Erro ao listar: ' . $e->getMessage());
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
            $stmt = $pdo->prepare('SELECT id, observacao, icone FROM disciplina_obs WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch();

            return is_array($row) ? $row : null;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[DISCIPLINA_OBS] Erro ao buscar: ' . $e->getMessage());
            return null;
        }
    }

    public function salvar(int $id, string $observacao, string $icone): int
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO) {
            $this->lastError = 'Não foi possível conectar ao banco de dados.';
            return 0;
        }

        $this->ensureSchema($pdo);

        try {
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE disciplina_obs SET observacao = :observacao, icone = :icone WHERE id = :id'
                );
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->bindValue(':observacao', $observacao, PDO::PARAM_STR);
                $stmt->bindValue(':icone', $icone, PDO::PARAM_STR);
                $stmt->execute();

                return $stmt->rowCount() > 0 || $this->findById($id) !== null ? $id : 0;
            }

            $stmt = $pdo->prepare(
                'INSERT INTO disciplina_obs (observacao, icone) VALUES (:observacao, :icone)'
            );
            $stmt->bindValue(':observacao', $observacao, PDO::PARAM_STR);
            $stmt->bindValue(':icone', $icone, PDO::PARAM_STR);
            $stmt->execute();

            return (int) $pdo->lastInsertId();
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[DISCIPLINA_OBS] Erro ao salvar: ' . $e->getMessage());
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
                'CREATE TABLE IF NOT EXISTS `disciplina_obs` ('
                . ' `id` INT NOT NULL AUTO_INCREMENT,'
                . ' `observacao` VARCHAR(50) NOT NULL,'
                . ' `icone` VARCHAR(50) NOT NULL,'
                . ' PRIMARY KEY (`id`)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci'
            );

            $coluna = $pdo->query("SHOW COLUMNS FROM `disciplina_obs` LIKE 'id'")->fetch();
            $extra = is_array($coluna) ? strtolower((string) ($coluna['Extra'] ?? '')) : '';

            if (!str_contains($extra, 'auto_increment')) {
                $chave = $pdo->query("SHOW KEYS FROM `disciplina_obs` WHERE Key_name = 'PRIMARY'")->fetch();
                if (!is_array($chave)) {
                    $pdo->exec('ALTER TABLE `disciplina_obs` ADD PRIMARY KEY (`id`)');
                }
                $pdo->exec('ALTER TABLE `disciplina_obs` MODIFY `id` INT NOT NULL AUTO_INCREMENT');
            }

            foreach (['observacao', 'icone'] as $nomeColuna) {
                $coluna = $pdo->query("SHOW COLUMNS FROM `disciplina_obs` LIKE '{$nomeColuna}'")->fetch();
                $tipo = is_array($coluna) ? strtolower((string) ($coluna['Type'] ?? '')) : '';
                if (preg_match('/^varchar\((\d+)\)/', $tipo, $matches) === 1
                    && (int) $matches[1] < 50) {
                    $pdo->exec("ALTER TABLE `disciplina_obs` MODIFY `{$nomeColuna}` VARCHAR(50) NOT NULL");
                }
            }

            self::$schemaChecked = true;
        } catch (\Throwable $e) {
            // A tabela já existe no banco de produção. Falhas de permissão
            // em CREATE/ALTER não devem ocultar o erro da operação principal.
            error_log('[DISCIPLINA_OBS] Erro ao garantir schema: ' . $e->getMessage());
        }
    }
}
