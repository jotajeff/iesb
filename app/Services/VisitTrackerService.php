<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\VisitaRepository;
use PDO;

final class VisitTrackerService
{
    private ?IpLocationService $ipLocation = null;

    public function track(string $method, string $requestUri): void
    {
        if (strtoupper($method) !== 'GET') {
            return;
        }

        $path = (string) parse_url($requestUri, PHP_URL_PATH);
        if ($path === '') {
            $path = '/';
        }

        if ($this->shouldIgnorePath($path)) {
            return;
        }

        $pdo = Database::connection();
        if (!$pdo instanceof PDO) {
            return;
        }

        try {
            $paginaId = $this->findOrCreatePage($pdo, $path);
            if ($paginaId <= 0) {
                return;
            }

            $ip = $this->resolveIp();
            $today = date('Y-m-d');

            if ($this->alreadyVisitedToday($pdo, $paginaId, $ip, $today)) {
                return;
            }

            $referer = substr((string) ($_SERVER['HTTP_REFERER'] ?? ''), 0, 500);
            $utmSource = substr((string) ($_GET['utm_source'] ?? ''), 0, 100);
            $utmMedium = substr((string) ($_GET['utm_medium'] ?? ''), 0, 100);
            $utmCampaign = substr((string) ($_GET['utm_campaign'] ?? ''), 0, 150);
            $utmTerm = substr((string) ($_GET['utm_term'] ?? ''), 0, 150);
            $utmContent = substr((string) ($_GET['utm_content'] ?? ''), 0, 150);

            $sql = 'INSERT INTO visitas_paginas
                    (pagina_id, ip, user_agent, referer, utm_source, utm_medium, utm_campaign, utm_term, utm_content, endereco_pagina, data_visita, hora_visita)
                    VALUES (:pagina_id, :ip, :user_agent, :referer, :utm_source, :utm_medium, :utm_campaign, :utm_term, :utm_content, :endereco_pagina, :data_visita, :hora_visita)';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'pagina_id' => $paginaId,
                'ip' => $ip,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 256),
                'referer' => $referer,
                'utm_source' => $utmSource,
                'utm_medium' => $utmMedium,
                'utm_campaign' => $utmCampaign,
                'utm_term' => $utmTerm,
                'utm_content' => $utmContent,
                'endereco_pagina' => $this->fullUrl($requestUri),
                'data_visita' => $today,
                'hora_visita' => date('H:i:s'),
            ]);

            $this->scheduleGeo($ip);
        } catch (\Throwable) {
            // Tracking nunca deve derrubar a aplicação.
        }
    }

    /**
     * Preenche a geolocalizacao sem atrasar a resposta ao visitante: usa o
     * cache quando disponivel e, caso contrario, resolve apos a resposta.
     */
    private function scheduleGeo(string $ip): void
    {
        $location = $this->geo()->resolveCachedOnly($ip);
        if ($location !== null) {
            $this->persistGeo($ip, $location);
            return;
        }

        register_shutdown_function(function () use ($ip): void {
            try {
                $this->persistGeo($ip, $this->geo()->resolve($ip));
            } catch (\Throwable) {
                // Enriquecimento de geo nunca deve gerar erro ao visitante.
            }
        });
    }

    private function persistGeo(string $ip, array $location): void
    {
        $country = trim((string) ($location['country'] ?? ''));
        if ($country === '') {
            return;
        }

        (new VisitaRepository())->updateGeoForIp(
            $ip,
            (string) ($location['country_code'] ?? ''),
            $country,
            (string) ($location['city'] ?? '')
        );
    }

    private function geo(): IpLocationService
    {
        return $this->ipLocation ??= new IpLocationService();
    }

    private function shouldIgnorePath(string $path): bool
    {
        if (str_starts_with($path, '/assets/')) {
            return true;
        }

        $ignoredPrefixes = [
            '/admin',
            '/aluno',
        ];

        foreach ($ignoredPrefixes as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        $ignoredExact = ['/favicon.ico'];
        return in_array($path, $ignoredExact, true);
    }

    private function slugFromPath(string $path): string
    {
        if ($path === '/' || $path === '') {
            return 'home';
        }

        return trim($path, '/');
    }

    private function pageNameFromSlug(string $slug): string
    {
        if ($slug === 'home') {
            return 'Home';
        }

        $human = str_replace(['-', '_', '/'], ' ', $slug);
        return mb_convert_case($human, MB_CASE_TITLE, 'UTF-8');
    }

    private function findOrCreatePage(PDO $pdo, string $path): int
    {
        $slug = $this->slugFromPath($path);

        $findStmt = $pdo->prepare('SELECT id FROM paginas WHERE slug = :slug LIMIT 1');
        $findStmt->execute(['slug' => $slug]);
        $id = $findStmt->fetchColumn();

        $cursoNome = $this->cursoNomeFromInscricaoPath($pdo, $path);

        if ($id !== false) {
            $paginaId = (int) $id;
            if ($cursoNome !== null) {
                $updateStmt = $pdo->prepare('UPDATE paginas SET nome = :nome WHERE id = :id');
                $updateStmt->execute(['nome' => $cursoNome, 'id' => $paginaId]);
            }
            return $paginaId;
        }

        $nome = $this->pageNameFromSlug($slug);
        if ($cursoNome !== null) {
            $nome = $cursoNome;
        }

        $insertStmt = $pdo->prepare('INSERT INTO paginas (slug, nome, ativo) VALUES (:slug, :nome, 1)');
        $insertStmt->execute([
            'slug' => $slug,
            'nome' => $nome,
        ]);

        return (int) $pdo->lastInsertId();
    }

    private function cursoNomeFromInscricaoPath(PDO $pdo, string $path): ?string
    {
        if (preg_match('#^/curso/([^/]+)/inscricao$#', $path, $m) !== 1) {
            return null;
        }

        $segmento = rawurldecode((string) $m[1]);
        if ($segmento === '') {
            return null;
        }

        $stmt = ctype_digit($segmento)
            ? $pdo->prepare('SELECT nome FROM cursos WHERE id = :id LIMIT 1')
            : $pdo->prepare('SELECT nome FROM cursos WHERE slug = :slug LIMIT 1');
        $stmt->execute(ctype_digit($segmento) ? ['id' => (int) $segmento] : ['slug' => $segmento]);
        $nome = $stmt->fetchColumn();

        if (!is_string($nome) || trim($nome) === '') {
            return null;
        }

        return 'Inscrição — ' . trim($nome);
    }

    private function alreadyVisitedToday(PDO $pdo, int $paginaId, string $ip, string $date): bool
    {
        $sql = 'SELECT id FROM visitas_paginas WHERE pagina_id = :pagina_id AND ip = :ip AND data_visita = :data LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'pagina_id' => $paginaId,
            'ip' => $ip,
            'data' => $date,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    private function resolveIp(): string
    {
        $candidates = [
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? null,
            $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (!is_string($candidate) || $candidate === '') {
                continue;
            }

            $ip = trim(explode(',', $candidate)[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }

        return '0.0.0.0';
    }

    private function fullUrl(string $requestUri): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return sprintf('%s://%s%s', $scheme, $host, $requestUri);
    }
}
