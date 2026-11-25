<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class VisitaRepository
{
    private static bool $schemaReady = false;

    private function pdo(): ?PDO
    {
        $pdo = Database::connection();
        if (!$pdo instanceof PDO) {
            return null;
        }

        $this->ensureSchema($pdo);

        return $pdo;
    }

    /**
     * Garante as colunas de geolocalizacao persistidas na tabela de visitas.
     * Assim os relatorios filtram/agregam no banco sem chamadas HTTP por linha.
     */
    public function ensureSchema(?PDO $pdo = null): void
    {
        if (self::$schemaReady) {
            return;
        }

        $pdo ??= Database::connection();
        if (!$pdo instanceof PDO) {
            return;
        }

        try {
            $colunas = [
                'country_code' => 'VARCHAR(2) NULL',
                'country' => 'VARCHAR(100) NULL',
                'city' => 'VARCHAR(100) NULL',
            ];

            $existentes = [];
            $stmt = $pdo->query('SHOW COLUMNS FROM `visitas_paginas`');
            if ($stmt !== false) {
                foreach ($stmt->fetchAll() as $coluna) {
                    $existentes[(string) ($coluna['Field'] ?? '')] = true;
                }
            }

            foreach ($colunas as $nome => $definicao) {
                if (!isset($existentes[$nome])) {
                    $pdo->exec('ALTER TABLE `visitas_paginas` ADD COLUMN `' . $nome . '` ' . $definicao);
                }
            }
        } catch (\Throwable $e) {
            error_log('[VISITAS] Erro ao garantir schema de geolocalizacao: ' . $e->getMessage());
        }

        self::$schemaReady = true;
    }

    public function byDate(string $date, int $limit = 100): array
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return [];
        }

        $sql = 'SELECT v.id, v.ip, v.user_agent, v.referer, v.utm_source, v.utm_medium, v.utm_campaign,
                       v.endereco_pagina, v.data_visita, v.hora_visita, v.created_at,
                       v.country_code, v.country, v.city,
                       p.nome AS pagina_nome, p.slug AS pagina_slug
                FROM visitas_paginas v
                INNER JOIN paginas p ON p.id = v.pagina_id
                WHERE v.data_visita = :data_visita
                ORDER BY v.id DESC
                LIMIT :limit';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':data_visita', $date);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function recent(int $limit = 100): array
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return [];
        }

        $sql = 'SELECT v.id, v.ip, v.user_agent, v.referer, v.utm_source, v.utm_medium, v.utm_campaign,
                       v.endereco_pagina, v.data_visita, v.hora_visita, v.created_at,
                       v.country_code, v.country, v.city,
                       p.nome AS pagina_nome, p.slug AS pagina_slug
                FROM visitas_paginas v
                INNER JOIN paginas p ON p.id = v.pagina_id
                ORDER BY v.id DESC
                LIMIT :limit';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function byDayInMonth(int $month, int $year): array
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return [];
        }

        [$start, $end] = $this->monthRange($month, $year);

        $sql = 'SELECT data_visita, COUNT(*) AS total
                FROM visitas_paginas
                WHERE data_visita >= :start AND data_visita < :end
                GROUP BY data_visita
                ORDER BY data_visita ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':start', $start);
        $stmt->bindValue(':end', $end);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function inMonthWithPage(int $month, int $year): array
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return [];
        }

        [$start, $end] = $this->monthRange($month, $year);

        $sql = 'SELECT v.id, v.ip, v.user_agent, v.data_visita,
                       p.nome AS pagina_nome, p.slug AS pagina_slug
                FROM visitas_paginas v
                INNER JOIN paginas p ON p.id = v.pagina_id
                WHERE v.data_visita >= :start AND v.data_visita < :end
                ORDER BY v.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':start', $start);
        $stmt->bindValue(':end', $end);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function pageTotalsInMonth(int $month, int $year): array
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return [];
        }

        [$start, $end] = $this->monthRange($month, $year);

        $sql = 'SELECT p.nome AS pagina_nome, p.slug AS pagina_slug, COUNT(*) AS total
                FROM visitas_paginas v
                INNER JOIN paginas p ON p.id = v.pagina_id
                WHERE v.data_visita >= :start AND v.data_visita < :end
                GROUP BY p.id, p.nome, p.slug
                ORDER BY total DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':start', $start);
        $stmt->bindValue(':end', $end);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function pageTotalsBySlugPrefix(string $prefix): array
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return [];
        }

        $sql = 'SELECT p.nome AS pagina_nome, p.slug AS pagina_slug, COUNT(*) AS total
                FROM visitas_paginas v
                INNER JOIN paginas p ON p.id = v.pagina_id
                WHERE p.slug LIKE :prefix
                GROUP BY p.id, p.nome, p.slug
                ORDER BY total DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':prefix', $prefix . '%');
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function refererStats(?int $month = null, ?int $year = null): array
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return [];
        }

        $month = $month ?? (int) date('m');
        $year = $year ?? (int) date('Y');
        [$start, $end] = $this->monthRange($month, $year);

        $sql = 'SELECT referer, COUNT(*) AS total
                FROM visitas_paginas
                WHERE data_visita >= :start AND data_visita < :end AND referer != \'\'
                GROUP BY referer
                ORDER BY total DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':start', $start);
        $stmt->bindValue(':end', $end);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function utmStats(?int $month = null, ?int $year = null): array
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return [];
        }

        $month = $month ?? (int) date('m');
        $year = $year ?? (int) date('Y');
        [$start, $end] = $this->monthRange($month, $year);

        $sql = 'SELECT utm_source, utm_medium, utm_campaign, COUNT(*) AS total
                FROM visitas_paginas
                WHERE data_visita >= :start AND data_visita < :end AND utm_source != \'\'
                GROUP BY utm_source, utm_medium, utm_campaign
                ORDER BY total DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':start', $start);
        $stmt->bindValue(':end', $end);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    /**
     * Retorna as linhas de visitas de um periodo (ou todas) com IP e campos
     * usados nos relatorios, permitindo filtro por pais em memoria.
     */
    public function rowsInPeriod(?int $month = null, ?int $year = null, ?string $slugPrefix = null): array
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return [];
        }

        $sql = 'SELECT v.id, v.ip, v.user_agent, v.referer, v.utm_source, v.utm_medium, v.utm_campaign,
                       v.data_visita, v.country_code, v.country, v.city,
                       p.nome AS pagina_nome, p.slug AS pagina_slug
                FROM visitas_paginas v
                INNER JOIN paginas p ON p.id = v.pagina_id';
        $params = [];

        if ($month !== null && $year !== null) {
            [$start, $end] = $this->monthRange($month, $year);
            $sql .= ' WHERE v.data_visita >= :start AND v.data_visita < :end';
            $params[':start'] = $start;
            $params[':end'] = $end;

            if ($slugPrefix !== null && $slugPrefix !== '') {
                $sql .= ' AND p.slug LIKE :prefix';
                $params[':prefix'] = $slugPrefix . '%';
            }
        } elseif ($slugPrefix !== null && $slugPrefix !== '') {
            $sql .= ' WHERE p.slug LIKE :prefix';
            $params[':prefix'] = $slugPrefix . '%';
        }

        $sql .= ' ORDER BY v.id DESC';
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function updateGeoForIp(string $ip, string $countryCode, string $country, string $city): void
    {
        $ip = trim($ip);
        if ($ip === '') {
            return;
        }

        $pdo = $this->pdo();
        if ($pdo === null) {
            return;
        }

        try {
            $stmt = $pdo->prepare('UPDATE visitas_paginas
                                   SET country_code = :country_code, country = :country, city = :city
                                   WHERE ip = :ip');
            $stmt->bindValue(':country_code', substr(strtoupper($countryCode), 0, 2));
            $stmt->bindValue(':country', substr($country, 0, 100));
            $stmt->bindValue(':city', substr($city, 0, 100));
            $stmt->bindValue(':ip', $ip);
            $stmt->execute();
        } catch (\Throwable $e) {
            error_log('[VISITAS] Erro ao persistir geolocalizacao: ' . $e->getMessage());
        }
    }

    /**
     * IPs ainda sem geolocalizacao persistida (country NULL).
     *
     * @return string[]
     */
    public function ipsMissingGeo(int $limit = 500): array
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return [];
        }

        try {
            $stmt = $pdo->prepare('SELECT DISTINCT ip
                                   FROM visitas_paginas
                                   WHERE country IS NULL AND ip <> \'\'
                                   ORDER BY ip ASC
                                   LIMIT :limit');
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
            return is_array($rows) ? array_values(array_filter($rows, 'is_string')) : [];
        } catch (\Throwable $e) {
            error_log('[VISITAS] Erro ao listar IPs sem geo: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function monthRange(int $month, int $year): array
    {
        $month = max(1, min(12, $month));
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-d', strtotime($start . ' +1 month'));

        return [$start, $end];
    }
}
