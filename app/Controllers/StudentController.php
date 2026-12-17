<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Repositories\LinkRepository;
use App\Repositories\StorageDriveRepository;
use App\Services\AlunoService;
use App\Services\AvaliacaoService;
use App\Services\CursoService;
use App\Services\LogService;
use App\Services\TurmaService;
use App\Services\AuthService;
use App\Services\AcordoPagamentoService;
use App\Services\CourseService;
use App\Services\CursoParcelaService;
use App\Services\EnrollmentService;
use App\Services\IpLocationService;
use App\Services\MatriculaService;
use App\Services\NoticiaService;
use App\Services\Storage\StorageException;
use App\Services\Storage\StorageService;
use App\Support\Session;

final class StudentController extends Controller
{
    private AuthService $auth;
    private AlunoService $alunoService;
    private CursoService $cursoService;
    private LogService $logService;
    private TurmaService $turmaService;
    private CourseService $courses;
    private EnrollmentService $enrollments;
    private NoticiaService $noticiaService;
    private CursoParcelaService $parcelaService;
    private AcordoPagamentoService $acordoService;
    private MatriculaService $matriculaService;
    private AvaliacaoService $avaliacaoService;

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->alunoService = new AlunoService();
        $this->cursoService = new CursoService();
        $this->logService = new LogService();
        $this->turmaService = new TurmaService();
        $this->courses = new CourseService();
        $this->enrollments = new EnrollmentService();
        $this->noticiaService = new NoticiaService();
        $this->parcelaService = new CursoParcelaService();
        $this->acordoService = new AcordoPagamentoService();
        $this->matriculaService = new MatriculaService();
        $this->avaliacaoService = new AvaliacaoService();
    }

    public function dashboard(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para acessar o painel.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $cursosAtivos = $this->cursoService->cursosAtivos();
        $cursosMatriculados = $this->alunoService->cursosDoAluno($studentId);
        $idsMatriculados = array_map(static fn (array $m): int => (int) ($m['curso_id'] ?? 0), $cursosMatriculados);

        $cursosDisponiveis = array_values(array_filter(
            $cursosAtivos,
            static fn (array $c): bool => !in_array((int) $c['id'], $idsMatriculados, true)
        ));

        $notificacaoCount = 0;
        $pdo = Database::connection();
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT COUNT(*) AS total FROM notificacao n'
                    . ' WHERE ('
                    . ' (n.tipo_destino = \'aluno\' AND n.id_destino = :aluno_id)'
                    . ' OR (n.tipo_destino = \'turma\' AND n.id_destino IN ('
                    . '   SELECT m.id_turma FROM matricula m WHERE m.id_aluno = :aluno_id2 AND m.status NOT IN (\'cancelado\',\'concluido\')'
                    . ' ))'
                    . ' )'
                    . ' AND n.ativo = :ativo'
                    . ' AND n.id NOT IN (SELECT nl.id_notificacao FROM notificacao_leitura_aluno nl WHERE nl.id_aluno = :aluno_id3)'
                );
                $stmt->bindValue(':aluno_id', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':aluno_id2', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':aluno_id3', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':ativo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                $notificacaoCount = (int) ($stmt->fetch()['total'] ?? 0);
            } catch (\Throwable) {
                $notificacaoCount = 0;
            }
        }

        $temEndereco = false;
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare('SELECT 1 FROM endereco WHERE tipo = :tipo AND id_fk = :id_fk LIMIT 1');
                $stmt->bindValue(':tipo', 'aluno', \PDO::PARAM_STR);
                $stmt->bindValue(':id_fk', $studentId, \PDO::PARAM_INT);
                $stmt->execute();
                $temEndereco = (bool) $stmt->fetch();
            } catch (\Throwable) {
                $temEndereco = false;
            }
        }

        $documentosPendentes = [];
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT t.id, t.descricao, d.id AS documento_id, d.status'
                    . ' FROM documento_tipo t'
                    . ' LEFT JOIN documento d ON d.id_tipo = t.id'
                    . ' AND d.id_grupo = :documento_grupo'
                    . ' AND d.id_registro = :documento_aluno'
                    . ' AND d.ativo = 1'
                    . ' LEFT JOIN documento d_novo ON d_novo.id_tipo = d.id_tipo'
                    . ' AND d_novo.id_grupo = :novo_grupo'
                    . ' AND d_novo.id_registro = :novo_aluno'
                    . ' AND d_novo.ativo = 1'
                    . ' AND (d_novo.versao > d.versao OR (d_novo.versao = d.versao AND d_novo.id > d.id))'
                    . ' WHERE t.id_grupo = :tipo_grupo'
                    . ' AND t.obrigatorio = 1'
                    . ' AND t.ativo = 1'
                    . ' AND d_novo.id IS NULL'
                    . ' ORDER BY t.ordem ASC, t.descricao ASC'
                );
                $stmt->bindValue(':documento_grupo', StorageService::GROUP_ALUNOS, \PDO::PARAM_INT);
                $stmt->bindValue(':documento_aluno', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':novo_grupo', StorageService::GROUP_ALUNOS, \PDO::PARAM_INT);
                $stmt->bindValue(':novo_aluno', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':tipo_grupo', StorageService::GROUP_ALUNOS, \PDO::PARAM_INT);
                $stmt->execute();

                foreach ($stmt->fetchAll() ?: [] as $documento) {
                    $status = (string) ($documento['status'] ?? '');
                    if ((int) ($documento['documento_id'] ?? 0) === 0 || in_array($status, ['rejeitado', 'substituido', 'nao_enviado'], true)) {
                        $documentosPendentes[] = (string) ($documento['descricao'] ?? 'Documento');
                    }
                }
            } catch (\Throwable $e) {
                error_log('[STUDENT DASHBOARD DOCS] Erro: ' . $e->getMessage());
                $documentosPendentes = [];
            }
        }

        $avisoParcela = null;
        $avisoParcelaDias = 0;
        if ($pdo instanceof \PDO && $studentId === 77) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT cp.id, cp.numero_parcela, cp.data_vencimento, cp.valor, c.nome AS curso_nome'
                    . ' FROM curso_parcela cp'
                    . ' LEFT JOIN cursos c ON c.id = cp.id_curso'
                    . ' WHERE cp.id_aluno = :id_aluno'
                    . ' AND cp.status IN (\'PENDENTE\', \'AGUARDANDO\')'
                    . " AND cp.status <> 'CANCELADO'"
                    . ' AND cp.ativo = 1'
                    . ' AND cp.data_vencimento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 10 DAY)'
                    . ' ORDER BY cp.data_vencimento ASC'
                    . ' LIMIT 1'
                );
                $stmt->bindValue(':id_aluno', $studentId, \PDO::PARAM_INT);
                $stmt->execute();
                $avisoParcela = $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                error_log('[STUDENT DASHBOARD PARCELA] Erro: ' . $e->getMessage());
                $avisoParcela = null;
            }

            if (is_array($avisoParcela)) {
                try {
                    $hoje = new \DateTime('today');
                    $vencimento = new \DateTime((string) ($avisoParcela['data_vencimento'] ?? ''));
                    $avisoParcelaDias = (int) $hoje->diff($vencimento)->days;
                } catch (\Throwable) {
                    $avisoParcelaDias = 0;
                }
            }
        }

        $banners = [];
        if ($pdo instanceof \PDO) {
            try {
                $condicoes = ['id_curso IS NULL'];
                $params = [':ativo' => 1];
                foreach ($idsMatriculados as $i => $cursoId) {
                    if ((int) $cursoId <= 0) {
                        continue;
                    }
                    $key = ':curso_' . $i;
                    $condicoes[] = 'id_curso = ' . $key;
                    $params[$key] = (int) $cursoId;
                }

                $sql = 'SELECT id, banner, texto, link, id_curso FROM banner_aluno'
                    . ' WHERE ativo = :ativo AND (' . implode(' OR ', $condicoes) . ')'
                    . ' ORDER BY id DESC';

                $stmt = $pdo->prepare($sql);
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value, \PDO::PARAM_INT);
                }
                $stmt->execute();
                $banners = $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                error_log('[STUDENT DASHBOARD BANNER] Erro: ' . $e->getMessage());
                $banners = [];
            }
        }

        $chamadaAberta = null;
        if ($pdo instanceof \PDO) {
            $chamadaAberta = $this->chamadaAbertaDoAluno($studentId);
        }

        $pendenciaFinanceira = null;
        $pendenciasFinanceiras = 0;
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    "SELECT cp.id, cp.numero_parcela, cp.data_vencimento, cp.valor, c.nome AS curso_nome"
                    . ' FROM curso_parcela cp'
                    . ' LEFT JOIN cursos c ON c.id = cp.id_curso'
                    . ' WHERE cp.id_aluno = :aluno AND cp.ativo = 1'
                    . " AND cp.status NOT IN ('RECEBIDO', 'CONFIRMADO', 'CANCELADO')"
                    . ' AND cp.data_vencimento IS NOT NULL AND cp.data_vencimento < CURDATE()'
                    . ' ORDER BY cp.data_vencimento ASC'
                );
                $stmt->bindValue(':aluno', $studentId, \PDO::PARAM_INT);
                $stmt->execute();
                $rowsParcela = $stmt->fetchAll() ?: [];
                $pendenciasFinanceiras = count($rowsParcela);
                $pendenciaFinanceira = $rowsParcela[0] ?? null;
            } catch (\Throwable $e) {
                error_log('[STUDENT DASHBOARD PENDENCIA] Erro: ' . $e->getMessage());
                $pendenciaFinanceira = null;
                $pendenciasFinanceiras = 0;
            }
        }

        $this->render('pages/aluno/dashboard', [
            'title' => 'Área do Aluno',
            'currentRoute' => '/area-do-aluno',
            'cursosDisponiveis' => $cursosDisponiveis,
            'cursosMatriculados' => $cursosMatriculados,
            'matriculaDB' => $this->alunoService->matriculaDoAluno($studentId),
            'notificacaoCount' => $notificacaoCount,
            'temEndereco' => $temEndereco,
            'documentosPendentes' => $documentosPendentes,
            'noticias' => $this->noticiaService->listPublicados(),
            'banners' => $banners,
            'chamadaAberta' => $chamadaAberta,
            'alunoNome' => (string) ($user['name'] ?? ''),
            'avisoParcela' => $avisoParcela,
            'avisoParcelaDias' => $avisoParcelaDias,
            'pendenciaFinanceira' => $pendenciaFinanceira,
            'pendenciasFinanceiras' => $pendenciasFinanceiras,
        ], 'aluno');
    }

    public function noticia(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para acessar as notícias.');
            $this->redirect('/aluno/login');
        }

        $slug = trim((string) ($_GET['slug'] ?? ''));
        $noticia = $slug !== '' ? $this->noticiaService->findBySlug($slug) : null;

        if ($noticia === null) {
            Session::setFlash('flash', 'Notícia não encontrada.');
            $this->redirect('/aluno');
            return;
        }

        $this->render('pages/aluno/noticia', [
            'title' => (string) ($noticia['titulo'] ?? 'Notícia'),
            'currentRoute' => '/aluno/noticia',
            'noticia' => $noticia,
            'noticias' => $this->noticiaService->listPublicados(),
        ], 'aluno');
    }

    public function chamadas(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $chamadaAberta = $this->chamadaAbertaDoAluno($studentId);
        $historico = [];
        $pdo = Database::connection();

        if ($pdo instanceof \PDO) {
            try {
$stmt = $pdo->prepare(
                    'SELECT c.id, c.data_aula, c.hora_inicio, c.hora_fim, c.status AS chamada_status,'
                    . ' t.nome AS turma_nome, cu.nome AS curso_nome, d.nome AS disciplina_nome,'
                    . ' COALESCE(uprof.nome, uprof2.nome) AS professor_nome, cp.presenca, cp.updated_at'
                    . ' FROM chamada c'
                    . ' JOIN turma_disciplina td ON td.id = c.id_turma_disciplina'
                    . ' JOIN disciplina d ON d.id = td.id_disciplina'
                    . ' JOIN turmas t ON t.id = td.id_turma'
                    . ' LEFT JOIN cursos cu ON cu.id = t.id_curso'
                    . ' LEFT JOIN usuarios uprof ON uprof.id = c.id_usuario_professor'
                    . ' LEFT JOIN usuarios uprof2 ON uprof2.id = td.id_usuario_professor'
                    . ' LEFT JOIN matricula mm ON mm.id_turma = td.id_turma'
                    . ' AND mm.id_aluno = :aluno_matricula AND mm.ativo = 1'
                    . ' LEFT JOIN chamada_presenca cp ON cp.id_chamada = c.id AND cp.id_matricula = mm.id'
                    . ' WHERE EXISTS ('
                    . ' SELECT 1 FROM matricula m2'
                    . ' WHERE m2.id_turma = td.id_turma AND m2.id_aluno = :aluno_where AND m2.ativo = 1'
                    . ')'
                    . ' ORDER BY c.data_aula ASC, c.id ASC'
                    . ' LIMIT 50'
                );
                $stmt->bindValue(':aluno_matricula', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':aluno_where', $studentId, \PDO::PARAM_INT);
                $stmt->execute();
                $historico = $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                error_log('[STUDENT CHAMADAS] Erro histórico: ' . $e->getMessage());
                $historico = [];
            }
        }

        $this->render('pages/aluno/chamadas', [
            'title' => 'Chamadas',
            'currentRoute' => '/aluno/chamadas',
            'chamadaAberta' => $chamadaAberta,
            'historico' => $historico,
            'alunoNome' => (string) ($user['name'] ?? ''),
        ], 'aluno');
    }

    public function avaliacoes(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $this->render('pages/aluno/avaliacao', [
            'title' => 'Avaliações',
            'currentRoute' => '/aluno/avaliacoes',
            'avaliacoes' => $this->avaliacaoService->listarDoAluno($studentId),
            'alunoNome' => (string) ($user['name'] ?? ''),
        ], 'aluno');
    }

    public function calendario(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $linhas = [];
        $pdo = Database::connection();
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT c.id, c.data_aula, c.hora_inicio, c.hora_fim, c.status AS chamada_status, td.id_turma,'
                    . ' d.nome AS disciplina_nome, cp.presenca'
                    . ' FROM chamada c'
                    . ' JOIN turma_disciplina td ON td.id = c.id_turma_disciplina'
                    . ' JOIN disciplina d ON d.id = td.id_disciplina'
                    . ' LEFT JOIN matricula mm ON mm.id_turma = td.id_turma'
                    . ' AND mm.id_aluno = :aluno_matricula AND mm.ativo = 1'
                    . ' LEFT JOIN chamada_presenca cp ON cp.id_chamada = c.id AND cp.id_matricula = mm.id'
                    . ' WHERE EXISTS ('
                    . ' SELECT 1 FROM matricula m2'
                    . ' WHERE m2.id_turma = td.id_turma AND m2.id_aluno = :aluno_where AND m2.ativo = 1'
                    . ')'
                    . ' ORDER BY c.data_aula ASC, c.id ASC'
                );
                $stmt->bindValue(':aluno_matricula', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':aluno_where', $studentId, \PDO::PARAM_INT);
                $stmt->execute();
                $linhas = $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                error_log('[STUDENT CALENDARIO] Erro: ' . $e->getMessage());
                $linhas = [];
            }
        }

        $calendario = [];
        foreach ($linhas as $l) {
            $data = (string) ($l['data_aula'] ?? '');
            if ($data === '') {
                continue;
            }
            $dt = date_create($data);
            if (!$dt) {
                continue;
            }
            $ano = (int) $dt->format('Y');
            $mes = (int) $dt->format('n');
            $dia = (int) $dt->format('j');
            $calendario[$ano][$mes][$dia][] = [
                'id' => (int) ($l['id'] ?? 0),
                'status' => (string) ($l['chamada_status'] ?? ''),
                'disciplina' => (string) ($l['disciplina_nome'] ?? ''),
                'presenca' => (string) ($l['presenca'] ?? ''),
                'hora_inicio' => (string) ($l['hora_inicio'] ?? ''),
                'hora_fim' => (string) ($l['hora_fim'] ?? ''),
            ];
        }
        ksort($calendario);
        foreach ($calendario as &$meses) {
            ksort($meses);
        }
        unset($meses);

        $this->render('pages/aluno/calendario', [
            'title' => 'Calendário',
            'currentRoute' => '/aluno/calendario',
            'calendario' => $calendario,
        ], 'aluno');
    }

    private function chamadaAbertaDoAluno(int $studentId): ?array
    {
        $pdo = Database::connection();
        if (!$pdo instanceof \PDO || $studentId <= 0) {
            return null;
        }

        try {
            $stmt = $pdo->prepare(
                "SELECT c.id, c.id_turma_disciplina, c.data_aula, c.numero_aula, c.hora_inicio, c.hora_fim, c.conteudo, c.status,"
                . ' t.nome AS turma_nome, cu.nome AS curso_nome, d.nome AS disciplina_nome,'
                . ' COALESCE(uprof.nome, uprof2.nome) AS professor_nome,'
                . " (SELECT cp.presenca FROM chamada_presenca cp"
                . ' JOIN matricula m3 ON m3.id = cp.id_matricula'
                . ' WHERE cp.id_chamada = c.id AND m3.id_aluno = :aluno_presenca LIMIT 1) AS presenca_atual'
                . ' FROM chamada c'
                . ' JOIN turma_disciplina td ON td.id = c.id_turma_disciplina'
                . ' JOIN disciplina d ON d.id = td.id_disciplina'
                . ' JOIN turmas t ON t.id = td.id_turma'
                . ' LEFT JOIN cursos cu ON cu.id = t.id_curso'
                . ' LEFT JOIN usuarios uprof ON uprof.id = c.id_usuario_professor'
                . ' LEFT JOIN usuarios uprof2 ON uprof2.id = td.id_usuario_professor'
                . " WHERE c.status = 'ABERTA'"
                . ' AND c.modo = 2'
                . ' AND c.data_aula = CURDATE()'
                . ' AND EXISTS ('
                . ' SELECT 1 FROM matricula m'
                . ' WHERE m.id_turma = td.id_turma'
                . ' AND m.id_aluno = :aluno_chamada'
                . ' AND m.ativo = 1'
                . ')'
                . ' ORDER BY c.data_aula DESC, c.id DESC'
                . ' LIMIT 1'
            );
            $stmt->bindValue(':aluno_presenca', $studentId, \PDO::PARAM_INT);
            $stmt->bindValue(':aluno_chamada', $studentId, \PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch() ?: null;
            return is_array($row) ? $row : null;
        } catch (\Throwable $e) {
            error_log('[STUDENT CHAMADA ABERTA] Erro: ' . $e->getMessage());
            return null;
        }
    }

    private function ensureColunasPresenca(\PDO $pdo): void
    {
        try {
            $stmt = $pdo->query('SHOW COLUMNS FROM chamada_presenca');
            $colunas = $stmt->fetchAll(\PDO::FETCH_COLUMN);
            if (!in_array('ip', $colunas, true)) {
                $pdo->exec('ALTER TABLE chamada_presenca ADD COLUMN ip VARCHAR(45) DEFAULT NULL AFTER presenca');
            }
            if (!in_array('responsavel', $colunas, true)) {
                $pdo->exec('ALTER TABLE chamada_presenca ADD COLUMN responsavel VARCHAR(50) DEFAULT NULL AFTER ip');
            }
        } catch (\Throwable $e) {
            error_log('[STUDENT CHAMADA] Erro ao garantir colunas de presença: ' . $e->getMessage());
        }
    }

    public function registrarPresencaChamada(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
            return;
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);
        $idChamada = (int) $this->input('id_chamada', 0);
        $presenca = trim((string) $this->input('presenca', ''));

        if ($idChamada <= 0 || !in_array($presenca, ['PRESENTE', 'AUSENTE', 'JUSTIFICADA'], true)) {
            Session::setFlash('flash', 'Dados inválidos para registrar presença.');
            $this->redirect('/aluno');
            return;
        }

        $pdo = Database::connection();
        if (!$pdo instanceof \PDO) {
            Session::setFlash('flash', 'Erro ao registrar presença.');
            $this->redirect('/aluno');
            return;
        }

        try {
            $stmt = $pdo->prepare(
                "SELECT c.id, c.id_turma_disciplina FROM chamada c"
                . ' JOIN turma_disciplina td ON td.id = c.id_turma_disciplina'
                . " WHERE c.id = :id AND c.status = 'ABERTA'"
                . ' AND c.modo = 2'
                . ' AND c.data_aula = CURDATE()'
                . ' AND c.hora_inicio IS NOT NULL AND c.hora_fim IS NOT NULL'
                . ' AND NOW() BETWEEN TIMESTAMP(c.data_aula, c.hora_inicio) AND TIMESTAMP(c.data_aula, c.hora_fim)'
                . ' AND EXISTS ('
                . ' SELECT 1 FROM matricula m'
                . ' WHERE m.id_turma = td.id_turma'
                . ' AND m.id_aluno = :aluno'
                . ' AND m.ativo = 1'
                . ') LIMIT 1'
            );
            $stmt->bindValue(':id', $idChamada, \PDO::PARAM_INT);
            $stmt->bindValue(':aluno', $studentId, \PDO::PARAM_INT);
            $stmt->execute();
            $chamada = $stmt->fetch() ?: null;

            if (!$chamada) {
                Session::setFlash('flash', 'Chamada indisponível ou fora do horário.');
                $this->redirect('/aluno');
                return;
            }

            $idTurmaDisciplina = (int) ($chamada['id_turma_disciplina'] ?? 0);

            $stmt = $pdo->prepare(
                'SELECT m.id FROM matricula m'
                . ' JOIN turma_disciplina td ON td.id = :id_td AND td.id_turma = m.id_turma'
                . ' WHERE m.id_aluno = :aluno AND m.ativo = 1 LIMIT 1'
            );
            $stmt->bindValue(':id_td', $idTurmaDisciplina, \PDO::PARAM_INT);
            $stmt->bindValue(':aluno', $studentId, \PDO::PARAM_INT);
            $stmt->execute();
            $idMatricula = (int) ($stmt->fetchColumn() ?: 0);

            if ($idMatricula <= 0) {
                Session::setFlash('flash', 'Matrícula na disciplina não encontrada.');
                $this->redirect('/aluno');
                return;
            }

            $stmt = $pdo->prepare(
                'SELECT id FROM chamada_presenca WHERE id_chamada = :id_chamada AND id_matricula = :id_matricula LIMIT 1'
            );
            $stmt->bindValue(':id_chamada', $idChamada, \PDO::PARAM_INT);
            $stmt->bindValue(':id_matricula', $idMatricula, \PDO::PARAM_INT);
            $stmt->execute();
            $idPresenca = (int) ($stmt->fetchColumn() ?: 0);

            $this->ensureColunasPresenca($pdo);

            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $ip = mb_substr($ip, 0, 45);

            if ($idPresenca > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE chamada_presenca SET presenca = :presenca, ip = :ip, responsavel = :responsavel, updated_at = NOW() WHERE id = :id'
                );
                $stmt->bindValue(':presenca', $presenca, \PDO::PARAM_STR);
                $stmt->bindValue(':ip', $ip, \PDO::PARAM_STR);
                $stmt->bindValue(':responsavel', 'aluno', \PDO::PARAM_STR);
                $stmt->bindValue(':id', $idPresenca, \PDO::PARAM_INT);
                $stmt->execute();
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO chamada_presenca (id_chamada, id_matricula, presenca, ip, responsavel, created_at)'
                    . ' VALUES (:id_chamada, :id_matricula, :presenca, :ip, :responsavel, NOW())'
                );
                $stmt->bindValue(':id_chamada', $idChamada, \PDO::PARAM_INT);
                $stmt->bindValue(':id_matricula', $idMatricula, \PDO::PARAM_INT);
                $stmt->bindValue(':presenca', $presenca, \PDO::PARAM_STR);
                $stmt->bindValue(':ip', $ip, \PDO::PARAM_STR);
                $stmt->bindValue(':responsavel', 'aluno', \PDO::PARAM_STR);
                $stmt->execute();
            }

            $this->logService->log(
                $idPresenca > 0 ? 'atualizar' : 'criar',
                'chamada_presenca',
                $idPresenca > 0 ? $idPresenca : 0,
                'Presença ' . $presenca . ' registrada na chamada #' . $idChamada . ' pelo aluno'
            );

            Session::setFlash('flash', 'Presença registrada como ' . ucfirst(strtolower($presenca)) . '.');
        } catch (\Throwable $e) {
            error_log('[STUDENT CHAMADA PRESENCA] Erro: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao registrar a presença.');
        }

        $this->redirect('/aluno');
    }

    public function cursos(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para acessar seus cursos.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $this->render('pages/aluno/cursos', [
            'title' => 'Meus Cursos',
            'currentRoute' => '/aluno/cursos',
            'matriculaDB' => $this->alunoService->matriculaDoAluno($studentId),
            'cursosMatriculados' => $this->alunoService->cursosDoAluno($studentId),
        ], 'aluno');
    }

    public function materiais(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para acessar os materiais.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $cursos = [];
        foreach ($this->alunoService->cursosDoAluno($studentId) as $curso) {
            $idCurso = (int) ($curso['curso_id'] ?? 0);
            if ($idCurso <= 0) {
                continue;
            }
            if (!isset($cursos[$idCurso])) {
                $cursos[$idCurso] = [
                    'id' => $idCurso,
                    'nome' => (string) ($curso['curso_nome'] ?? 'Curso'),
                    'turmas' => [],
                ];
            }
            $idTurma = (int) ($curso['turma_id'] ?? 0);
            if ($idTurma > 0) {
                $cursos[$idCurso]['turmas'][$idTurma] = (string) ($curso['turma_nome'] ?? '');
            }
        }

        $cursoId = (int) ($_GET['curso_id'] ?? 0);
        if ($cursoId <= 0 || !isset($cursos[$cursoId])) {
            $cursoId = (int) (array_key_first($cursos) ?? 0);
        }

        $tipos = ['todos', 'video', 'drive', 'excel', 'doc', 'link'];
        $tipoFiltro = (string) ($_GET['tipo'] ?? 'todos');
        if (!in_array($tipoFiltro, $tipos, true)) {
            $tipoFiltro = 'todos';
        }
        $disciplinaBruta = trim((string) ($_GET['disciplina_id'] ?? ''));
        $disciplinaFiltro = ctype_digit($disciplinaBruta) ? (int) $disciplinaBruta : -1;

        $materiais = $cursoId > 0
            ? $this->materiaisDoCurso($studentId, array_keys($cursos[$cursoId]['turmas']))
            : [];

        $disciplinas = [];
        $pdoDisciplinas = Database::connection();
        if ($pdoDisciplinas instanceof \PDO && $cursoId > 0) {
            try {
                $stmtDisciplinas = $pdoDisciplinas->prepare(
                    'SELECT id, nome FROM disciplina WHERE id_curso = :id_curso AND ativo = 1 ORDER BY ordem ASC, nome ASC'
                );
                $stmtDisciplinas->execute([':id_curso' => $cursoId]);
                foreach ($stmtDisciplinas->fetchAll() ?: [] as $disciplina) {
                    $disciplinas[(int) ($disciplina['id'] ?? 0)] = (string) ($disciplina['nome'] ?? 'Disciplina');
                }
            } catch (\Throwable $e) {
                error_log('[STUDENT MATERIAIS] Erro ao listar disciplinas: ' . $e->getMessage());
            }
        }
        foreach ($materiais as $material) {
            $idDisciplina = (int) ($material['id_disciplina'] ?? 0);
            $disciplinas[$idDisciplina] = $idDisciplina > 0
                ? (string) ($material['disciplina_nome'] ?? $disciplinas[$idDisciplina] ?? 'Disciplina')
                : 'Secretaria';
        }
        uksort($disciplinas, static fn (int $a, int $b): int => $a === 0 ? -1 : ($b === 0 ? 1 : strcmp((string) $disciplinas[$a], (string) $disciplinas[$b])));

        if ($disciplinaFiltro >= 0 && !isset($disciplinas[$disciplinaFiltro])) {
            $disciplinaFiltro = -1;
        }

        $materiaisFiltrados = array_values(array_filter(
            $materiais,
            static function (array $material) use ($disciplinaFiltro, $tipoFiltro): bool {
                if ($disciplinaFiltro >= 0 && (int) ($material['id_disciplina'] ?? 0) !== $disciplinaFiltro) {
                    return false;
                }

                return $tipoFiltro === 'todos' || (string) ($material['tipo'] ?? '') === $tipoFiltro;
            }
        ));

        $this->render('pages/aluno/materiais', [
            'title' => 'Materiais',
            'currentRoute' => '/aluno/materiais',
            'cursos' => $cursos,
            'cursoSelecionado' => $cursoId,
            'disciplinas' => $disciplinas,
            'disciplinaSelecionada' => $disciplinaFiltro,
            'tipos' => $tipos,
            'tipoSelecionado' => $tipoFiltro,
            'materiais' => $materiaisFiltrados,
        ], 'aluno');
    }

    /** @param array<int, int> $turmaIds */
    private function materiaisDoCurso(int $studentId, array $turmaIds): array
    {
        $turmaIds = array_values(array_filter(
            array_map('intval', $turmaIds),
            static fn (int $id): bool => $id > 0
        ));
        if ($turmaIds === []) {
            return [];
        }

        $pdo = Database::connection();
        if (!$pdo instanceof \PDO) {
            return [];
        }

        $parametros = [];
        $marcadores = [];
        foreach ($turmaIds as $indice => $idTurma) {
            $marcador = ':turma' . $indice;
            $marcadores[] = $marcador;
            $parametros[$marcador] = $idTurma;
        }
        $listaTurmas = implode(', ', $marcadores);

        try {
            $stmt = $pdo->prepare(
                'SELECT m.id, m.titulo, m.link, m.tipo, m.extra, m.id_disciplina, m.created_at,'
                . ' d.nome AS disciplina_nome'
                . ' FROM material m'
                . ' LEFT JOIN disciplina d ON d.id = m.id_disciplina'
                . ' WHERE m.id_fk IN (' . $listaTurmas . ') AND m.ativo = 1'
                . ' ORDER BY m.id_disciplina ASC, d.nome ASC, m.created_at DESC'
            );
            $stmt->execute($parametros);
            $materiais = $stmt->fetchAll() ?: [];

            $stmtLinks = $pdo->prepare(
                'SELECT lin.id, lin.titulo, lin.link, \'link\' AS tipo, lin.extra, lin.id_disciplina, lin.created_at,'
                . ' d.nome AS disciplina_nome'
                . ' FROM link lin'
                . ' LEFT JOIN disciplina d ON d.id = lin.id_disciplina'
                . ' WHERE lin.id_fk IN (' . $listaTurmas . ') AND lin.ativo = 1'
                . ' ORDER BY lin.id_disciplina ASC, d.nome ASC, lin.created_at DESC'
            );
            $stmtLinks->execute($parametros);
            $links = $stmtLinks->fetchAll() ?: [];

            $materiais = array_merge($materiais, $links);

            $visualizados = [];
            $stmtLogs = $pdo->prepare(
                'SELECT entidade_id FROM logs_auditoria'
                . ' WHERE usuario_id = :id_aluno AND perfil = \'aluno\''
                . ' AND acao = \'visualizar\' AND sucesso = 1'
                . ' AND entidade IN (\'video\', \'drive\', \'link\')'
            );
            $stmtLogs->execute([':id_aluno' => $studentId]);
            foreach ($stmtLogs->fetchAll() ?: [] as $log) {
                $visualizados[(int) ($log['entidade_id'] ?? 0)] = true;
            }
            foreach ($materiais as &$material) {
                $material['visualizado'] = isset($visualizados[(int) ($material['id'] ?? 0)]) ? 1 : 0;
            }
            unset($material);

            usort($materiais, static function (array $a, array $b): int {
                $da = (int) ($a['id_disciplina'] ?? 0);
                $db = (int) ($b['id_disciplina'] ?? 0);
                if ($da !== $db) {
                    return $da <=> $db;
                }
                $cmp = strcmp((string) ($a['disciplina_nome'] ?? ''), (string) ($b['disciplina_nome'] ?? ''));
                if ($cmp !== 0) {
                    return $cmp;
                }

                return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
            });

            return $materiais;
        } catch (\Throwable $e) {
            error_log('[STUDENT MATERIAIS] Erro: ' . $e->getMessage());
            return [];
        }
    }

    public function financeiro(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para acessar o financeiro.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $parcelas = $this->parcelaService->listarPorAluno($studentId);

        $parcelas = $this->garantirParcelasRestantes($parcelas);

        $parcelas = $this->marcarRecorrencia($parcelas);

        $this->render('pages/aluno/financeiro', [
            'title' => 'Financeiro',
            'currentRoute' => '/aluno/financeiro',
            'parcelas' => $parcelas,
            'cursosMatriculados' => $this->alunoService->cursosDoAluno($studentId),
        ], 'aluno');
    }

    /**
     * Garante a geração das parcelas restantes (2..N) quando a primeira
     * parcela do curso já estiver paga. Idempotente.
     *
     * @param array<int, array<string, mixed>> $parcelas
     * @return array<int, array<string, mixed>>
     */
    private function garantirParcelasRestantes(array $parcelas): array
    {
        $pdo = Database::connection();
        if (!$pdo instanceof \PDO) {
            return $parcelas;
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $processados = [];
        foreach ($parcelas as $parcela) {
            if ((int) ($parcela['numero_parcela'] ?? 0) !== 1) {
                continue;
            }
            if (!in_array((string) ($parcela['status'] ?? ''), ['RECEBIDO', 'CONFIRMADO'], true)) {
                continue;
            }

            // Matrículas criadas pelo administrativo têm o financeiro
            // controlado pelo ERP. O portal do aluno não deve reconstruir
            // parcelas removidas pela manutenção financeira, especialmente
            // quando o registro cancelado foi removido fisicamente.
            $idMatriculaParcela = (int) ($parcela['id_matricula'] ?? 0);
            if ($idMatriculaParcela > 0) {
                $matriculaAdministrativa = $this->alunoService->findMatriculaById($idMatriculaParcela);
                if (strtoupper((string) ($matriculaAdministrativa['origem'] ?? '')) === 'ADMIN') {
                    continue;
                }
            }

            // Reconciliação: garante a matrícula quando o webhook foi interrompido.
            if ((int) ($parcela['id_matricula'] ?? 0) <= 0) {
                try {
                    $this->matriculaService->reprocessarParcela($parcela);
                } catch (\Throwable $e) {
                    error_log('[STUDENT FINANCEIRO] Erro ao reprocessar parcela #' . (int) ($parcela['id'] ?? 0) . ': ' . $e->getMessage());
                }
            }

            $idAcordo = (int) ($parcela['id_acordo_pagamento'] ?? 0);
            if ($idAcordo > 0) {
                if (isset($processados['acordo_' . $idAcordo])) {
                    continue;
                }
                $processados['acordo_' . $idAcordo] = true;

                $acordo = $this->acordoService->findById($idAcordo);
                if ($acordo === null) {
                    continue;
                }

                // Backfill: propaga id_aluno/id_matricula para parcelas irmãs
                // geradas antes da correção (com id_aluno = 0).
                $this->parcelaService->vincularAlunoPorAcordo(
                    $idAcordo,
                    (int) ($parcela['id_aluno'] ?? 0),
                    (int) ($parcela['id_matricula'] ?? 0)
                );

                $this->parcelaService->gerarParcelasRestantes($parcela, $acordo);
                continue;
            }

            // Inscrição feita pelo site (sem acordo): usa o plano de pagamento.
            $idPagamento = (int) ($parcela['id_pagamento'] ?? 0);
            $idCurso = (int) ($parcela['id_curso'] ?? 0);
            if ($idPagamento > 0 && $idCurso > 0) {
                $chave = 'plano_' . $idPagamento . '_' . $idCurso;
                if (isset($processados[$chave])) {
                    continue;
                }
                $processados[$chave] = true;

                $this->parcelaService->gerarParcelasRestantesPorPlano($parcela);
            }
        }

        return $this->parcelaService->listarPorAluno($studentId);
    }

    /**
     * Enriquece cada parcela com o status da recorrência do acordo vinculado,
     * para o painel exibir "Cobrança automática ativa" quando aplicável.
     *
     * @param array<int, array<string, mixed>> $parcelas
     * @return array<int, array<string, mixed>>
     */
    private function marcarRecorrencia(array $parcelas): array
    {
        $cache = [];
        $origens = [];

        foreach ($parcelas as &$parcela) {
            $parcela['recorrencia_ativa'] = false;
            $parcela['status_recorrencia'] = '';

            $idAcordo = (int) ($parcela['id_acordo_pagamento'] ?? 0);
            if ($idAcordo > 0) {
                if (!array_key_exists($idAcordo, $cache)) {
                    $acordo = $this->acordoService->findById($idAcordo);
                    $cache[$idAcordo] = is_array($acordo) ? $acordo : false;
                }

                $acordo = $cache[$idAcordo];
                if (!is_array($acordo)) {
                    continue;
                }

                $status = strtoupper(trim((string) ($acordo['status_recorrencia'] ?? '')));
                $parcela['status_recorrencia'] = $status;
                $parcela['recorrencia_ativa'] = $status === 'ATIVA';
                continue;
            }

            // Inscrição direta (sem acordo): a parcela 1 é a dona da assinatura.
            $status = strtoupper(trim((string) ($parcela['status_recorrencia'] ?? '')));
            if ($status === '' && trim((string) ($parcela['asaas_subscription'] ?? '')) !== '') {
                $status = 'ATIVA';
            }
            $parcela['status_recorrencia'] = $status;
            $parcela['recorrencia_ativa'] = $status === 'ATIVA';

            if ($parcela['recorrencia_ativa']) {
                $origens[$this->chaveInscricao($parcela)] = true;
            }
        }
        unset($parcela);

        // Propaga a recorrência ativa para as demais parcelas da mesma inscrição.
        foreach ($parcelas as &$parcela) {
            if (!empty($parcela['recorrencia_ativa'])) {
                continue;
            }
            if ((int) ($parcela['id_acordo_pagamento'] ?? 0) > 0) {
                continue;
            }
            if (isset($origens[$this->chaveInscricao($parcela)])) {
                $parcela['recorrencia_ativa'] = true;
                $parcela['status_recorrencia'] = 'ATIVA';
            }
        }
        unset($parcela);

        return $parcelas;
    }

    /**
     * Chave que identifica uma inscrição direta (sem acordo).
     *
     * @param array<string, mixed> $parcela
     */
    private function chaveInscricao(array $parcela): string
    {
        return (int) ($parcela['id_pagamento'] ?? 0)
            . ':' . (int) ($parcela['id_curso'] ?? 0)
            . ':' . (int) ($parcela['id_aluno'] ?? 0);
    }

    public function show(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $matriculaId = (int) ($_GET['matricula_id'] ?? 0);

        $pdo = Database::connection();
        $matricula = null;
        $professores = [];
        $materiais = [];

        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT m.id AS matricula_id, m.status, m.data_matricula,'
                    . ' t.id AS turma_id, t.nome AS turma_nome, t.data_inicio, t.data_fim, t.id_estrutura AS estrutura_id,'
                    . ' c.id AS curso_id, c.nome AS curso_nome, c.local_curso, c.horario, c.imagem_card, c.tipo_curso AS curso_tipo,'
                    . ' ec.nome AS estrutura_nome'
                    . ' FROM matricula m'
                    . ' JOIN turmas t ON m.id_turma = t.id'
                    . ' LEFT JOIN cursos c ON t.id_curso = c.id'
                    . ' LEFT JOIN estrutura_curricular ec ON ec.id = t.id_estrutura'
                    . ' WHERE m.id = :id AND m.id_aluno = :id_aluno'
                );
                $stmt->bindValue(':id', $matriculaId, \PDO::PARAM_INT);
                $stmt->bindValue(':id_aluno', $studentId, \PDO::PARAM_INT);
                $stmt->execute();
                $matricula = $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                error_log('[STUDENT SHOW] Erro ao buscar matrícula: ' . $e->getMessage());
            }

            if (!$matricula) {
                Session::setFlash('flash', 'Matrícula não encontrada.');
                $this->redirect('/aluno/cursos');
                return;
            }

            $turmaId = (int) ($matricula['turma_id'] ?? 0);
            $cursoId = (int) ($matricula['curso_id'] ?? 0);

            $temJunction = false;
            try {
                $check = $pdo->query("SHOW TABLES LIKE 'turma_disciplina_professor'");
                $temJunction = $check->fetchColumn() !== false;
            } catch (\Throwable) {
                $temJunction = false;
            }

            try {
                $vinculos = 'SELECT td.id_turma, td.id_disciplina, td.id_usuario_professor AS id_professor'
                    . ' FROM turma_disciplina td'
                    . ' WHERE td.id_turma = :id_turma_direto AND td.ativo = 1'
                    . ' AND td.id_usuario_professor IS NOT NULL';
                if ($temJunction) {
                    $vinculos .= ' UNION SELECT td.id_turma, td.id_disciplina, tdp.id_usuario_professor AS id_professor'
                        . ' FROM turma_disciplina_professor tdp'
                        . ' INNER JOIN turma_disciplina td ON td.id = tdp.id_turma_disciplina'
                        . ' WHERE td.id_turma = :id_turma_junction AND td.ativo = 1 AND tdp.ativo = 1';
                }

                $stmt = $pdo->prepare(
                    'SELECT u.id, u.nome, u.email, u.telefone, u.titulacao, cr.id AS curriculo_id,'
                    . ' COALESCE((SELECT img.path FROM imagem img'
                    . ' WHERE img.tabela_fk = \'usuarios\' AND img.id_fk = u.id AND img.ativo = 1'
                    . ' ORDER BY img.id DESC LIMIT 1), u.foto) AS foto,'
                    . ' GROUP_CONCAT(DISTINCT d.nome ORDER BY d.nome SEPARATOR \'||\') AS disciplinas_nomes'
                    . ' FROM (' . $vinculos . ') vinculo'
                    . ' INNER JOIN usuarios u ON u.id = vinculo.id_professor AND u.tipo = \'professor\' AND u.ativo = 1'
                    . ' INNER JOIN disciplina d ON d.id = vinculo.id_disciplina AND d.ativo = 1'
                    . ' LEFT JOIN curriculo cr ON cr.id_fk = u.id AND cr.tipo = :tipo_curriculo AND cr.ativo = :ativo_curriculo'
                    . ' GROUP BY u.id, u.nome, u.email, u.telefone, cr.id, foto'
                    . ' ORDER BY u.nome ASC'
                );
                $stmt->bindValue(':id_turma_direto', $turmaId, \PDO::PARAM_INT);
                if ($temJunction) {
                    $stmt->bindValue(':id_turma_junction', $turmaId, \PDO::PARAM_INT);
                }
                $stmt->bindValue(':tipo_curriculo', 'professor', \PDO::PARAM_STR);
                $stmt->bindValue(':ativo_curriculo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                $professores = $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                error_log('[STUDENT SHOW] Erro ao buscar professores/disciplinas da turma: ' . $e->getMessage());
                $professores = [];
            }

            try {
                $stmt = $pdo->prepare(
                    'SELECT m.id, m.titulo, m.link, m.tipo, m.extra, m.id_disciplina, m.created_at,'
                    . ' d.nome AS disciplina_nome'
                    . ' FROM material m'
                    . ' LEFT JOIN disciplina d ON d.id = m.id_disciplina'
                    . ' WHERE m.id_fk = :id_fk AND m.ativo = :ativo'
                    . ' ORDER BY m.id_disciplina ASC, d.nome ASC, m.created_at DESC'
                );
                $stmt->bindValue(':id_fk', $turmaId, \PDO::PARAM_INT);
                $stmt->bindValue(':ativo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                $materiais = $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                error_log('[STUDENT SHOW] Erro ao buscar materiais: ' . $e->getMessage());
                $materiais = [];
            }

            $links = (new LinkRepository())->listarPorTurma($turmaId);
            if ($links !== []) {
                $materiais = array_merge($materiais, $links);
                usort($materiais, static function (array $a, array $b): int {
                    $da = (int) ($a['id_disciplina'] ?? 0);
                    $db = (int) ($b['id_disciplina'] ?? 0);
                    if ($da !== $db) {
                        return $da <=> $db;
                    }
                    $cmp = strcmp((string) ($a['disciplina_nome'] ?? ''), (string) ($b['disciplina_nome'] ?? ''));
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                    return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
                });
            }

            $idEstrutura = (int) ($matricula['estrutura_id'] ?? 0);
            $disciplinas = [];
            $modulosDisciplinas = [];

            if ($idEstrutura > 0) {
                $modulos = [];
                try {
                    $stmt = $pdo->prepare(
                        'SELECT em.id, em.nome, em.descricao, em.ordem, em.carga_horaria'
                        . ' FROM estrutura_modulo em'
                        . ' WHERE em.id_estrutura = :id_estrutura AND em.ativo = :modulo_ativo'
                        . ' ORDER BY em.ordem ASC, em.id ASC'
                    );
                    $stmt->bindValue(':id_estrutura', $idEstrutura, \PDO::PARAM_INT);
                    $stmt->bindValue(':modulo_ativo', 1, \PDO::PARAM_INT);
                    $stmt->execute();
                    $modulos = $stmt->fetchAll() ?: [];
                } catch (\Throwable $e) {
                    error_log('[STUDENT SHOW] Erro ao buscar módulos: ' . $e->getMessage());
                    $modulos = [];
                }

                foreach ($modulos as $modulo) {
                    $disciplinasDoModulo = [];
                    try {
                        $stmt = $pdo->prepare(
                            'SELECT d.id, d.nome, d.carga_horaria, ed.ordem,'
                            . ' e.ementa,'
                            . ' (SELECT GROUP_CONCAT(DISTINCT u2.nome ORDER BY u2.nome SEPARATOR \'||\')'
                            . ' FROM usuarios u2 WHERE u2.id IN ('
                            . ' SELECT tdp.id_usuario_professor FROM turma_disciplina_professor tdp'
                            . ' WHERE tdp.id_turma_disciplina = td.id AND tdp.ativo = 1'
                            . ' UNION SELECT td2.id_usuario_professor FROM turma_disciplina td2'
                            . ' WHERE td2.id = td.id AND td2.id_usuario_professor IS NOT NULL'
                            . ' )) AS professores_nomes'
                            . ' FROM estrutura_disciplina ed'
                            . ' INNER JOIN disciplina d ON d.id = ed.id_disciplina AND d.ativo = :disciplina_ativo'
                            . ' LEFT JOIN ementa e ON e.id_disciplina = d.id AND e.ativo = :ementa_ativo'
                            . ' LEFT JOIN turma_disciplina td ON td.id_turma = :id_turma AND td.id_disciplina = d.id AND td.ativo = :td_ativo'
                            . ' WHERE ed.id_modulo = :id_modulo AND ed.ativo = :ed_ativo'
                            . ' ORDER BY ed.ordem ASC, d.nome ASC'
                        );
                        $stmt->bindValue(':id_modulo', (int) ($modulo['id'] ?? 0), \PDO::PARAM_INT);
                        $stmt->bindValue(':id_turma', $turmaId, \PDO::PARAM_INT);
                        $stmt->bindValue(':disciplina_ativo', 1, \PDO::PARAM_INT);
                        $stmt->bindValue(':ementa_ativo', 1, \PDO::PARAM_INT);
                        $stmt->bindValue(':td_ativo', 1, \PDO::PARAM_INT);
                        $stmt->bindValue(':ed_ativo', 1, \PDO::PARAM_INT);
                        $stmt->execute();
                        $disciplinasDoModulo = $stmt->fetchAll() ?: [];
                    } catch (\Throwable $e) {
                        error_log('[STUDENT SHOW] Erro ao buscar disciplinas do módulo: ' . $e->getMessage());
                        $disciplinasDoModulo = [];
                    }
                    $modulosDisciplinas[] = [
                        'modulo' => $modulo,
                        'disciplinas' => $disciplinasDoModulo,
                    ];
                }
            } elseif ($cursoId > 0) {
                try {
                    $stmt = $pdo->prepare(
                        'SELECT d.id, d.nome, d.carga_horaria, d.ordem,'
                        . ' e.id AS ementa_id, e.ementa,'
                        . ' (SELECT GROUP_CONCAT(DISTINCT u2.nome ORDER BY u2.nome SEPARATOR \'||\')'
                        . ' FROM usuarios u2 WHERE u2.id IN ('
                        . ' SELECT tdp.id_usuario_professor FROM turma_disciplina_professor tdp'
                        . ' WHERE tdp.id_turma_disciplina = td.id AND tdp.ativo = 1'
                        . ' UNION SELECT td2.id_usuario_professor FROM turma_disciplina td2'
                        . ' WHERE td2.id = td.id AND td2.id_usuario_professor IS NOT NULL'
                        . ' )) AS professores_nomes'
                        . ' FROM disciplina d'
                        . ' LEFT JOIN ementa e ON e.id_disciplina = d.id AND e.ativo = :ementa_ativo'
                        . ' LEFT JOIN turma_disciplina td ON td.id_turma = :id_turma AND td.id_disciplina = d.id AND td.ativo = :td_ativo'
                        . ' WHERE d.id_curso = :id_curso AND d.ativo = :disciplina_ativo'
                        . ' ORDER BY d.ordem ASC, d.nome ASC'
                    );
                    $stmt->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                    $stmt->bindValue(':disciplina_ativo', 1, \PDO::PARAM_INT);
                    $stmt->bindValue(':ementa_ativo', 1, \PDO::PARAM_INT);
                    $stmt->bindValue(':id_turma', $turmaId, \PDO::PARAM_INT);
                    $stmt->bindValue(':td_ativo', 1, \PDO::PARAM_INT);
                    $stmt->execute();
                    $disciplinas = $stmt->fetchAll() ?: [];
                } catch (\Throwable $e) {
                    error_log('[STUDENT SHOW] Erro ao buscar disciplinas: ' . $e->getMessage());
                    $disciplinas = [];
                }
            }
        }

        $this->render('pages/aluno/show', [
            'title' => $matricula['curso_nome'] ?? 'Detalhes do Curso',
            'currentRoute' => '/aluno/cursos',
            'matricula' => $matricula,
            'professores' => $professores,
            'materiais' => $materiais,
            'disciplinas' => $disciplinas,
            'modulosDisciplinas' => $modulosDisciplinas,
        ], 'aluno');
    }

    public function professor(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $professorId = (int) ($_GET['id'] ?? 0);

        $pdo = Database::connection();
        $professor = null;
        $curriculo = null;

        if ($professorId > 0 && $pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT u.id, u.nome, u.email, u.telefone,'
                    . ' COALESCE((SELECT img.path FROM imagem img'
                    . ' WHERE img.tabela_fk = \'usuarios\' AND img.id_fk = u.id AND img.ativo = 1'
                    . ' ORDER BY img.id DESC LIMIT 1), u.foto) AS foto,'
                    . ' cr.id AS curriculo_id, cr.resumo AS curriculo_resumo, cr.conteudo AS curriculo_conteudo'
                    . ' FROM usuarios u'
                    . ' LEFT JOIN curriculo cr ON cr.id_fk = u.id AND cr.tipo = :tipo_curriculo AND cr.ativo = :ativo_curriculo'
                    . ' WHERE u.id = :id AND u.tipo = :tipo_usuario AND u.ativo = :ativo_usuario'
                );
                $stmt->bindValue(':id', $professorId, \PDO::PARAM_INT);
                $stmt->bindValue(':tipo_usuario', 'professor', \PDO::PARAM_STR);
                $stmt->bindValue(':ativo_usuario', 1, \PDO::PARAM_INT);
                $stmt->bindValue(':tipo_curriculo', 'professor', \PDO::PARAM_STR);
                $stmt->bindValue(':ativo_curriculo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                $professor = $stmt->fetch() ?: null;

                if ($professor && !empty($professor['curriculo_id'])) {
                    $curriculo = [
                        'resumo' => (string) ($professor['curriculo_resumo'] ?? ''),
                        'conteudo' => (string) ($professor['curriculo_conteudo'] ?? ''),
                    ];
                }
            } catch (\Throwable $e) {
                error_log('[STUDENT PROFESSOR] Erro ao buscar professor: ' . $e->getMessage());
                $professor = null;
            }
        }

        if (!$professor) {
            Session::setFlash('flash', 'Professor não encontrado.');
            $this->redirect('/aluno/cursos');
            return;
        }

        $this->render('pages/aluno/professor', [
            'title' => $professor['nome'] ?? 'Professor',
            'currentRoute' => '/aluno/cursos',
            'professor' => $professor,
            'curriculo' => $curriculo,
        ], 'aluno');
    }

    public function video(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $materialId = (int) ($_GET['id'] ?? 0);

        $pdo = Database::connection();
        $material = null;

        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT id, titulo, link, tipo, created_at'
                    . ' FROM material WHERE id = :id AND ativo = :ativo'
                );
                $stmt->bindValue(':id', $materialId, \PDO::PARAM_INT);
                $stmt->bindValue(':ativo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                $material = $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                error_log('[STUDENT VIDEO] Erro: ' . $e->getMessage());
            }
        }

        if (!$material) {
            Session::setFlash('flash', 'Vídeo não encontrado.');
            $this->redirect('/aluno/cursos');
            return;
        }

        $this->logService->log('visualizar', 'video', $materialId, "Aluno visualizou vídeo: {$material['titulo']}");

        $this->render('pages/aluno/video', [
            'title' => $material['titulo'] ?? 'Vídeo',
            'currentRoute' => '/aluno/cursos',
            'material' => $material,
        ], 'aluno');
    }

    public function confirmarVisualizacaoVideo(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $alunoId = (int) ($user['id'] ?? 0);
        $materialId = (int) $this->input('id_material', 0);

        if ($alunoId <= 0 || $materialId <= 0) {
            Session::setFlash('flash', 'Dados inválidos para registrar a visualização.');
            $this->redirect('/aluno/cursos');
            return;
        }

        $pdo = Database::connection();
        if (!$pdo instanceof \PDO) {
            Session::setFlash('flash', 'Erro ao registrar a visualização.');
            $this->redirect('/aluno/video?id=' . $materialId);
            return;
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT id, titulo FROM material WHERE id = :id AND tipo = :tipo AND ativo = 1 LIMIT 1'
            );
            $stmt->bindValue(':id', $materialId, \PDO::PARAM_INT);
            $stmt->bindValue(':tipo', 'video', \PDO::PARAM_STR);
            $stmt->execute();
            $material = $stmt->fetch() ?: null;

            if (!$material) {
                Session::setFlash('flash', 'Vídeo não encontrado.');
                $this->redirect('/aluno/cursos');
                return;
            }

            $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 50);

            $stmt = $pdo->prepare(
                'SELECT id FROM visualizacao'
                . ' WHERE id_material = :id_material AND id_aluno = :id_aluno AND ativo = 1 LIMIT 1'
            );
            $stmt->bindValue(':id_material', $materialId, \PDO::PARAM_INT);
            $stmt->bindValue(':id_aluno', $alunoId, \PDO::PARAM_INT);
            $stmt->execute();
            $jaVisualizado = $stmt->fetchColumn() !== false;

            if (!$jaVisualizado) {
                $stmt = $pdo->prepare(
                    'INSERT INTO visualizacao (id_material, id_aluno, ativo, ip, created_at)'
                    . ' VALUES (:id_material, :id_aluno, 1, :ip, NOW())'
                );
                $stmt->bindValue(':id_material', $materialId, \PDO::PARAM_INT);
                $stmt->bindValue(':id_aluno', $alunoId, \PDO::PARAM_INT);
                $stmt->bindValue(':ip', $ip, \PDO::PARAM_STR);
                $stmt->execute();
            }

            if (!$jaVisualizado) {
                $this->logService->log(
                    'confirmar',
                    'video',
                    $materialId,
                    "Aluno marcou o vídeo como visto: {$material['titulo']}"
                );
                Session::setFlash('flash', 'Vídeo marcado como visto. Registro acadêmico confirmado.');
            } else {
                Session::setFlash('flash', 'Você já marcou este vídeo como visto.');
            }
        } catch (\Throwable $e) {
            error_log('[STUDENT VIDEO] Erro ao confirmar visualização: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao registrar a visualização.');
        }

        $this->redirect('/aluno/video?id=' . $materialId);
    }

    public function drive(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $materialId = (int) ($_GET['id'] ?? 0);

        $pdo = Database::connection();
        $material = null;

        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT id, titulo, link, tipo, created_at'
                    . ' FROM material WHERE id = :id AND ativo = :ativo'
                );
                $stmt->bindValue(':id', $materialId, \PDO::PARAM_INT);
                $stmt->bindValue(':ativo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                $material = $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                error_log('[STUDENT DRIVE] Erro: ' . $e->getMessage());
            }
        }

        if (!$material) {
            Session::setFlash('flash', 'Documento não encontrado.');
            $this->redirect('/aluno/cursos');
            return;
        }

        $this->logService->log('visualizar', 'drive', $materialId, "Aluno visualizou documento do Drive: {$material['titulo']}");

        $this->render('pages/aluno/drive', [
            'title' => $material['titulo'] ?? 'Drive',
            'currentRoute' => '/aluno/cursos',
            'material' => $material,
        ], 'aluno');
    }

    public function detalhes(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $cursoId = (int) ($_GET['id'] ?? 0);
        $curso = $this->cursoService->findCurso($cursoId);

        if ($curso === null) {
            Session::setFlash('flash', 'Curso não encontrado.');
            $this->redirect('/aluno');
        }

        $this->render('pages/aluno/detalhes', [
            'title' => $curso['nome'] ?? 'Detalhes do Curso',
            'currentRoute' => '/aluno/detalhes',
            'curso' => $curso,
        ], 'aluno');
    }

    public function enrollCurso(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para se matricular.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);
        $cursoId = (int) $this->input('curso_id', 0);

        if ($cursoId <= 0) {
            Session::setFlash('flash', 'Curso inválido.');
            $this->redirect('/aluno');
        }

        $cursosMatriculados = $this->alunoService->cursosDoAluno($studentId);
        $idsMatriculados = array_map(static fn (array $m): int => (int) ($m['curso_id'] ?? 0), $cursosMatriculados);

        if (in_array($cursoId, $idsMatriculados, true)) {
            Session::setFlash('flash', 'Você já está matriculado neste curso.');
            $this->redirect('/aluno');
        }

        $turmas = $this->turmaService->turmasDoCurso($cursoId);

        if (empty($turmas)) {
            Session::setFlash('flash', 'Não há turmas disponíveis para este curso no momento.');
            $this->redirect('/aluno');
        }

        $matriculaId = $this->alunoService->criarMatricula($studentId, (int) $turmas[0]['id']);
        $this->logService->log('criar', 'matricula', $matriculaId, "Aluno matriculou-se no curso $cursoId");
        Session::setFlash('flash', 'Matrícula realizada com sucesso!');
        $this->redirect('/aluno');
    }

    public function perfil(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para acessar o perfil.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);
        $aluno = $this->alunoService->findAluno($studentId);

        $this->render('pages/aluno/perfil', [
            'title' => 'Meu Perfil',
            'currentRoute' => '/aluno/perfil',
            'aluno' => $aluno,
        ], 'aluno');
    }

    public function atualizarPerfil(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $nome = trim((string) $this->input('nome', ''));
        $cpf = trim((string) $this->input('cpf', ''));
        $dataNascimento = (string) $this->input('data_nascimento', '');
        $telefone = trim((string) $this->input('telefone', ''));
        $email = trim((string) $this->input('email', ''));
        $senha = (string) $this->input('senha', '');

        $this->alunoService->atualizarAluno($studentId, $nome, $cpf, $dataNascimento, $telefone, $email, 1, $senha ?: null);
        $this->logService->log('atualizar', 'aluno', $studentId, "Aluno atualizou o próprio perfil");

        Session::setFlash('flash', 'Perfil atualizado com sucesso.');
        $this->redirect('/aluno/perfil');
    }

    public function endereco(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para acessar o endereço.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $endereco = null;
        $pdo = Database::connection();
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare('SELECT id, cep, logradouro, numero, cidade, uf FROM endereco WHERE tipo = :tipo AND id_fk = :id_fk LIMIT 1');
                $stmt->bindValue(':tipo', 'aluno', \PDO::PARAM_STR);
                $stmt->bindValue(':id_fk', $studentId, \PDO::PARAM_INT);
                $stmt->execute();
                $endereco = $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                error_log('[STUDENT ENDERECO] Erro: ' . $e->getMessage());
            }
        }

        $this->render('pages/aluno/endereco', [
            'title' => 'Meu Endereço',
            'currentRoute' => '/aluno/endereco',
            'endereco' => $endereco,
        ], 'aluno');
    }

    public function atualizarEndereco(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $cep = preg_replace('/\D/', '', (string) $this->input('cep', ''));
        $logradouro = trim((string) $this->input('logradouro', ''));
        $numero = trim((string) $this->input('numero', ''));
        $cidade = trim((string) $this->input('cidade', ''));
        $uf = strtoupper(substr(trim((string) $this->input('uf', '')), 0, 2));

        if ($cep === '' || $logradouro === '' || $cidade === '' || $uf === '') {
            Session::setFlash('flash', 'Preencha CEP, logradouro, cidade e UF.');
            $this->redirect('/aluno/endereco');
            return;
        }

        $pdo = Database::connection();
        if (!$pdo instanceof \PDO) {
            Session::setFlash('flash', 'Erro de conexão com o banco de dados.');
            $this->redirect('/aluno/endereco');
            return;
        }

        try {
            $stmt = $pdo->prepare('SELECT id FROM endereco WHERE tipo = :tipo AND id_fk = :id_fk LIMIT 1');
            $stmt->bindValue(':tipo', 'aluno', \PDO::PARAM_STR);
            $stmt->bindValue(':id_fk', $studentId, \PDO::PARAM_INT);
            $stmt->execute();
            $existente = $stmt->fetch();

            if ($existente) {
                $update = $pdo->prepare('UPDATE endereco SET cep = :cep, logradouro = :logradouro, numero = :numero, cidade = :cidade, uf = :uf WHERE id = :id');
                $update->bindValue(':cep', $cep, \PDO::PARAM_STR);
                $update->bindValue(':logradouro', $logradouro, \PDO::PARAM_STR);
                $update->bindValue(':numero', $numero, \PDO::PARAM_STR);
                $update->bindValue(':cidade', $cidade, \PDO::PARAM_STR);
                $update->bindValue(':uf', $uf, \PDO::PARAM_STR);
                $update->bindValue(':id', (int) $existente['id'], \PDO::PARAM_INT);
                $update->execute();
                $this->logService->log('atualizar', 'endereco', (int) $existente['id'], "Aluno atualizou o endereço");
            } else {
                $insert = $pdo->prepare('INSERT INTO endereco (tipo, id_fk, cep, logradouro, numero, cidade, uf) VALUES (:tipo, :id_fk, :cep, :logradouro, :numero, :cidade, :uf)');
                $insert->bindValue(':tipo', 'aluno', \PDO::PARAM_STR);
                $insert->bindValue(':id_fk', $studentId, \PDO::PARAM_INT);
                $insert->bindValue(':cep', $cep, \PDO::PARAM_STR);
                $insert->bindValue(':logradouro', $logradouro, \PDO::PARAM_STR);
                $insert->bindValue(':numero', $numero, \PDO::PARAM_STR);
                $insert->bindValue(':cidade', $cidade, \PDO::PARAM_STR);
                $insert->bindValue(':uf', $uf, \PDO::PARAM_STR);
                $insert->execute();
                $this->logService->log('criar', 'endereco', (int) $pdo->lastInsertId(), "Aluno cadastrou o endereço");
            }
        } catch (\Throwable $e) {
            error_log('[STUDENT ENDERECO] Erro ao salvar: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao salvar o endereço.');
            $this->redirect('/aluno/endereco');
            return;
        }

        Session::setFlash('flash', 'Endereço salvo com sucesso.');
        $this->redirect('/aluno/endereco');
    }

    public function buscarCep(): void
    {
        ini_set('display_errors', '0');
        error_reporting(0);

        if (!$this->auth->checkRole('aluno')) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['erro' => 'Acesso negado.']);
            return;
        }

        $cep = preg_replace('/[^0-9]/', '', (string) ($_GET['cep'] ?? ''));

        if (strlen($cep) !== 8) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['erro' => 'CEP inválido']);
            return;
        }

        $url = "https://viacep.com.br/ws/{$cep}/json/";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode !== 200 || $response === '' || $response[0] !== '{') {
            http_response_code(502);
            header('Content-Type: application/json');
            echo json_encode(['erro' => 'Falha ao consultar ViaCEP']);
            return;
        }

        $data = json_decode($response, true);

        if (!is_array($data) || isset($data['erro'])) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['erro' => 'CEP não encontrado']);
            return;
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);
        $this->logService->log('consultar_cep', 'endereco', $studentId, "Consulta de CEP: $cep");

        header('Content-Type: application/json');
        echo json_encode([
            'logradouro' => $data['logradouro'] ?? '',
            'bairro' => $data['bairro'] ?? '',
            'cidade' => $data['localidade'] ?? '',
            'uf' => $data['uf'] ?? '',
        ]);
    }

    public function foto(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $file = $_FILES['foto'] ?? null;

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            Session::setFlash('flash', 'Erro ao enviar a foto.');
            $this->redirect('/aluno/perfil');
            return;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png'];

        if (!in_array($ext, $allowed, true)) {
            Session::setFlash('flash', 'Formato não permitido. Use jpg, jpeg ou png.');
            $this->redirect('/aluno/perfil');
            return;
        }

        if ($file['size'] > 1048576) {
            Session::setFlash('flash', 'A foto deve ter no máximo 1MB.');
            $this->redirect('/aluno/perfil');
            return;
        }

        $filename = 'aluno_' . $studentId . '_' . time() . '.' . $ext;
        $destDir = dirname(__DIR__, 2) . '/public/assets/img/alunos';
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $destPath = $destDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            Session::setFlash('flash', 'Falha ao salvar a foto.');
            $this->redirect('/aluno/perfil');
            return;
        }

        $filePath = 'assets/img/alunos/' . $filename;
        $this->alunoService->atualizarFotoAluno($studentId, $filePath);
        $this->logService->log('atualizar', 'aluno', $studentId, "Aluno atualizou a própria foto");

        Session::setFlash('flash', 'Foto atualizada com sucesso.');
        $this->redirect('/aluno/perfil');
    }

    public function logs(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $pdo = Database::connection();
        $entries = [];

        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT l.id, l.acao, l.entidade, l.descricao, l.ip, l.created_at, a.nome AS aluno_nome'
                    . ' FROM logs_auditoria l'
                    . ' LEFT JOIN alunos a ON a.id = l.usuario_id'
                    . ' WHERE l.usuario_id = :usuario_id AND l.perfil = :perfil'
                    . ' ORDER BY l.id DESC'
                    . ' LIMIT 100'
                );
                $stmt->bindValue(':usuario_id', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':perfil', 'aluno', \PDO::PARAM_STR);
                $stmt->execute();
                $entries = $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                error_log('[STUDENT LOGS] Erro: ' . $e->getMessage());
            }
        }

        $geo = new IpLocationService();
        $ipCache = [];
        foreach ($entries as &$log) {
            $ip = (string) ($log['ip'] ?? '127.0.0.1');
            if (!array_key_exists($ip, $ipCache)) {
                $ipCache[$ip] = $geo->resolve($ip);
            }
            $log['location'] = $ipCache[$ip];
        }
        unset($log);

        $this->render('pages/aluno/logs', [
            'title' => 'Meus Logs',
            'currentRoute' => '/aluno/logs',
            'entries' => $entries,
        ], 'aluno');
    }

    public function notificacoes(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $notificacoes = [];
        $pdo = Database::connection();
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT n.*, u.nome AS origem_nome,'
                    . ' t.nome AS destino_turma_nome,'
                    . ' nl.id IS NOT NULL AS lida'
                    . ' FROM notificacao n'
                    . ' LEFT JOIN usuarios u ON n.id_usuario_origem = u.id'
                    . ' LEFT JOIN turmas t ON n.tipo_destino = \'turma\' AND n.id_destino = t.id'
                    . ' LEFT JOIN notificacao_leitura_aluno nl ON nl.id_notificacao = n.id AND nl.id_aluno = :aluno_id'
                    . ' WHERE ('
                    . ' (n.tipo_destino = \'aluno\' AND n.id_destino = :aluno_id2)'
                    . ' OR (n.tipo_destino = \'turma\' AND n.id_destino IN ('
                    . '   SELECT m.id_turma FROM matricula m WHERE m.id_aluno = :aluno_id3 AND m.status NOT IN (\'cancelado\',\'concluido\')'
                    . ' ))'
                    . ' )'
                    . ' AND n.ativo = :ativo'
                    . ' ORDER BY n.created_at DESC'
                    . ' LIMIT 200'
                );
                $stmt->bindValue(':aluno_id', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':aluno_id2', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':aluno_id3', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':ativo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                $notificacoes = $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                error_log('[STUDENT NOTIFICACOES] Erro: ' . $e->getMessage());
                $notificacoes = [];
            }
        }

        $this->render('pages/aluno/notificacoes', [
            'title' => 'Notificações',
            'currentRoute' => '/aluno/notificacoes',
            'notificacoes' => $notificacoes,
        ], 'aluno');
    }

    public function marcarLida(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            $this->json(['erro' => 'Acesso negado.'], 403);
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);
        $notificacaoId = (int) $this->input('id', 0);

        if ($notificacaoId <= 0) {
            $this->json(['erro' => 'ID inválido.'], 400);
        }

        $pdo = Database::connection();
        if (!$pdo instanceof \PDO) {
            $this->json(['erro' => 'Erro de conexão.'], 500);
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT n.id FROM notificacao n'
                . ' WHERE n.ativo = :ativo AND ('
                . ' (n.tipo_destino = \'aluno\' AND n.id_destino = :aluno_id)'
                . ' OR (n.tipo_destino = \'turma\' AND n.id_destino IN ('
                . '   SELECT m.id_turma FROM matricula m WHERE m.id_aluno = :aluno_id2 AND m.status NOT IN (\'cancelado\',\'concluido\')'
                . ' ))'
                . ' )'
                . ' AND n.id = :id'
            );
            $stmt->bindValue(':id', $notificacaoId, \PDO::PARAM_INT);
            $stmt->bindValue(':ativo', 1, \PDO::PARAM_INT);
            $stmt->bindValue(':aluno_id', $studentId, \PDO::PARAM_INT);
            $stmt->bindValue(':aluno_id2', $studentId, \PDO::PARAM_INT);
            $stmt->execute();

            if (!$stmt->fetch()) {
                $this->json(['erro' => 'Notificação não encontrada para este aluno.'], 404);
            }

            $stmt = $pdo->prepare(
                'INSERT IGNORE INTO notificacao_leitura_aluno (id_notificacao, id_aluno) VALUES (:id_notificacao, :id_aluno)'
            );
            $stmt->bindValue(':id_notificacao', $notificacaoId, \PDO::PARAM_INT);
            $stmt->bindValue(':id_aluno', $studentId, \PDO::PARAM_INT);
            $stmt->execute();

            $this->logService->log('ler', 'notificacao', $notificacaoId, 'Notificação marcada como lida pelo aluno');

            $this->json(['sucesso' => true]);
        } catch (\Throwable $e) {
            error_log('[STUDENT MARCAR LIDA] Erro: ' . $e->getMessage());
            $this->json(['erro' => 'Erro ao marcar como lida.'], 500);
        }
    }

    public function documentos(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para acessar os documentos.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $grupoAlunos = StorageService::GROUP_ALUNOS;
        $pdo = Database::connection();

        $aluno = $this->alunoService->findAluno($studentId);
        $nomeAluno = (string) ($aluno['nome'] ?? '');

        $storage = new StorageService();
        $pasta = null;

        if ($pdo instanceof \PDO) {
            $storageDriveRepo = new StorageDriveRepository();
            $pasta = $storageDriveRepo->findByRegistro($grupoAlunos, $studentId);

            if ($pasta === null && $storage->isConnected()) {
                try {
                    $folderId = $storage->ensureRegistroFolder($grupoAlunos, (string) $studentId, $nomeAluno);
                    if ($folderId !== '') {
                        $storageDriveRepo->create([
                            'id_grupo' => $grupoAlunos,
                            'id_registro' => $studentId,
                            'folder_id' => $folderId,
                            'folder_name' => sprintf('%06d-%s', $studentId, $nomeAluno),
                            'folder_link' => $storage->generateViewLinkByFileId($folderId),
                            'tipo' => 'registro',
                            'nivel' => 2,
                        ]);
                        $pasta = $storageDriveRepo->findByRegistro($grupoAlunos, $studentId);
                    }
                } catch (StorageException $e) {
                    error_log('[STUDENT DOCUMENTOS] Erro ao criar pasta: ' . $e->getMessage());
                } catch (\Throwable $e) {
                    error_log('[STUDENT DOCUMENTOS] Erro ao criar pasta: ' . $e->getMessage());
                }
            }
        }

        $documentos = [];
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT t.id AS tipo_id, t.descricao AS tipo_descricao, t.obrigatorio, t.ordem,'
                    . ' d.id AS documento_id, d.nome_original, d.nome_drive, d.mime_type, d.tamanho, d.versao, d.created_at, d.file_id, d.status, d.observacao'
                    . ' FROM documento_tipo t'
                    . ' LEFT JOIN documento d ON d.id = ('
                    . '   SELECT d2.id FROM documento d2'
                    . '   WHERE d2.id_tipo = t.id AND d2.id_registro = :id_registro AND d2.ativo = 1'
                    . '   ORDER BY d2.versao DESC, d2.id DESC LIMIT 1'
                    . ' )'
                    . ' WHERE t.id_grupo = :id_grupo AND t.ativo = 1'
                    . ' ORDER BY t.ordem ASC, t.descricao ASC'
                );
                $stmt->bindValue(':id_registro', $studentId, \PDO::PARAM_INT);
                $stmt->bindValue(':id_grupo', $grupoAlunos, \PDO::PARAM_INT);
                $stmt->execute();
                $documentos = $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                error_log('[STUDENT DOCUMENTOS] Erro: ' . $e->getMessage());
                $documentos = [];
            }
        }

        $this->render('pages/aluno/documentos', [
            'title' => 'Meus Documentos',
            'currentRoute' => '/aluno/documentos',
            'documentos' => $documentos,
            'pasta' => $pasta,
            'storageConectado' => $storage->isConnected(),
            'storageErro' => $storage->isConnected() ? null : 'Storage não conectado.',
        ], 'aluno');
    }

    public function secretaria(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para acessar os documentos.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);

        $documentos = [];
        $pdo = Database::connection();
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT d.id, d.id_tipo, d.nome_original, d.nome_drive, d.mime_type, d.tamanho,'
                    . ' d.versao, d.status, d.created_at, d.file_id, t.descricao AS tipo_descricao'
                    . ' FROM documento d'
                    . ' LEFT JOIN documento_tipo t ON t.id = d.id_tipo'
                    . ' WHERE d.id_grupo = :id_grupo AND d.id_registro = :id_registro AND d.ativo = 1'
                    . ' ORDER BY d.created_at DESC, d.id DESC'
                );
                $stmt->bindValue(':id_grupo', 7, \PDO::PARAM_INT);
                $stmt->bindValue(':id_registro', $studentId, \PDO::PARAM_INT);
                $stmt->execute();
                $documentos = $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                error_log('[STUDENT SECRETARIA DOCS] Erro: ' . $e->getMessage());
                $documentos = [];
            }
        }

        $this->render('pages/aluno/secretaria', [
            'title' => 'Documentos da Secretaria',
            'currentRoute' => '/aluno/secretaria',
            'documentos' => $documentos,
        ], 'aluno');
    }

    public function uploadDocumento(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);
        $grupoAlunos = StorageService::GROUP_ALUNOS;

        $tipoId = (int) $this->input('id_tipo', 0);
        $file = $_FILES['arquivo'] ?? null;

        if ($tipoId <= 0 || !$file) {
            Session::setFlash('flash', 'Selecione o tipo de documento e o arquivo.');
            $this->redirect('/aluno/documentos');
            return;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            Session::setFlash('flash', 'Erro no upload do arquivo.');
            $this->redirect('/aluno/documentos');
            return;
        }

        $originalName = (string) ($file['name'] ?? '');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowed = ['pdf', 'png', 'jpg', 'jpeg'];

        if (!in_array($extension, $allowed, true)) {
            Session::setFlash('flash', 'Formato não permitido. Use PDF, PNG, JPG ou JPEG.');
            $this->redirect('/aluno/documentos');
            return;
        }

        if ((int) ($file['size'] ?? 0) > 20 * 1024 * 1024) {
            Session::setFlash('flash', 'O arquivo deve ter no máximo 20MB.');
            $this->redirect('/aluno/documentos');
            return;
        }

        $pdo = Database::connection();
        if (!$pdo instanceof \PDO) {
            Session::setFlash('flash', 'Erro de conexão com o banco de dados.');
            $this->redirect('/aluno/documentos');
            return;
        }

        $tipo = null;
        try {
            $stmt = $pdo->prepare('SELECT id, descricao FROM documento_tipo WHERE id = :id AND id_grupo = :id_grupo AND ativo = 1 LIMIT 1');
            $stmt->bindValue(':id', $tipoId, \PDO::PARAM_INT);
            $stmt->bindValue(':id_grupo', $grupoAlunos, \PDO::PARAM_INT);
            $stmt->execute();
            $tipo = $stmt->fetch() ?: null;
        } catch (\Throwable $e) {
            error_log('[STUDENT UPLOAD DOC] Erro: ' . $e->getMessage());
        }

        if (!$tipo) {
            Session::setFlash('flash', 'Tipo de documento inválido.');
            $this->redirect('/aluno/documentos');
            return;
        }

        $storageDriveRepo = new StorageDriveRepository();
        $pasta = $storageDriveRepo->findByRegistro($grupoAlunos, $studentId);

        if ($pasta === null) {
            Session::setFlash('flash', 'Pasta do aluno no Drive não encontrada. Fale com a secretaria.');
            $this->redirect('/aluno/documentos');
            return;
        }

        $storage = new StorageService();
        if (!$storage->isConnected()) {
            Session::setFlash('flash', 'Storage não conectado. Tente novamente mais tarde.');
            $this->redirect('/aluno/documentos');
            return;
        }

        $documentoAtual = null;
        try {
            $stmt = $pdo->prepare('SELECT id, versao, status FROM documento WHERE id_tipo = :id_tipo AND id_registro = :id_registro AND ativo = 1 ORDER BY versao DESC, id DESC LIMIT 1');
            $stmt->bindValue(':id_tipo', $tipoId, \PDO::PARAM_INT);
            $stmt->bindValue(':id_registro', $studentId, \PDO::PARAM_INT);
            $stmt->execute();
            $documentoAtual = $stmt->fetch() ?: null;
        } catch (\Throwable $e) {
            error_log('[STUDENT UPLOAD DOC] Erro: ' . $e->getMessage());
        }

        if ($documentoAtual !== null) {
            $statusAtual = (string) ($documentoAtual['status'] ?? '');
            if ($statusAtual === 'em_analise' || $statusAtual === 'aprovado') {
                Session::setFlash('flash', 'Este documento está em análise/aprovado e não pode ser substituído.');
                $this->redirect('/aluno/documentos');
                return;
            }
        }

        $versao = $documentoAtual !== null ? ((int) ($documentoAtual['versao'] ?? 1)) + 1 : 1;
        $timestamp = date('YmdHis');
        $tipoSigla = $this->tipoSigla((string) $tipo['descricao']);
        $nomeDrive = sprintf('%s_%s.%s', $tipoSigla, $timestamp, $extension);

        try {
            if ($documentoAtual !== null) {
                $documentoRepository = new \App\Repositories\DocumentoRepository();
                $documentoRepository->markSubstituido((int) $documentoAtual['id']);
            }

            $result = $storage->upload(
                $file,
                $grupoAlunos,
                $studentId,
                $tipoId,
                (string) ($pasta['folder_id'] ?? ''),
                $nomeDrive,
                'enviado'
            );

            $this->logService->log('upload', 'documento', (int) $result['id'], "Aluno enviou documento {$tipo['descricao']} (v{$versao})");
            Session::setFlash('flash', 'Documento enviado com sucesso.');
        } catch (StorageException $e) {
            error_log('[STUDENT UPLOAD DOC] Storage: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao enviar o documento: ' . $e->getMessage());
        } catch (\Throwable $e) {
            error_log('[STUDENT UPLOAD DOC] Erro: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao enviar o documento.');
        }

        $this->redirect('/aluno/documentos');
    }

    public function visualizarDocumento(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);
        $documentoId = (int) ($_GET['id'] ?? 0);

        $pdo = Database::connection();
        $documento = null;
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare('SELECT id, id_registro, nome_original FROM documento WHERE id = :id AND ativo = 1 LIMIT 1');
                $stmt->bindValue(':id', $documentoId, \PDO::PARAM_INT);
                $stmt->execute();
                $documento = $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                error_log('[STUDENT VIEW DOC] Erro: ' . $e->getMessage());
            }
        }

        if ($documento === null || (int) ($documento['id_registro'] ?? 0) !== $studentId) {
            Session::setFlash('flash', 'Documento não encontrado.');
            $this->redirect('/aluno/documentos');
            return;
        }

        try {
            $storage = new StorageService();
            $link = $storage->generateViewLink($documentoId);
            $this->logService->log('visualizar', 'documento', $documentoId, "Aluno visualizou documento: {$documento['nome_original']}");
            $this->redirect($link);
        } catch (StorageException $e) {
            Session::setFlash('flash', 'Erro ao visualizar o documento.');
            $this->redirect('/aluno/documentos');
        } catch (\Throwable $e) {
            Session::setFlash('flash', 'Erro ao visualizar o documento.');
            $this->redirect('/aluno/documentos');
        }
    }

    public function baixarDocumento(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);
        $documentoId = (int) ($_GET['id'] ?? 0);

        $pdo = Database::connection();
        $documento = null;
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare('SELECT id, id_registro, nome_original, mime_type, tamanho FROM documento WHERE id = :id AND ativo = 1 LIMIT 1');
                $stmt->bindValue(':id', $documentoId, \PDO::PARAM_INT);
                $stmt->execute();
                $documento = $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                error_log('[STUDENT DOWNLOAD DOC] Erro: ' . $e->getMessage());
            }
        }

        if ($documento === null || (int) ($documento['id_registro'] ?? 0) !== $studentId) {
            Session::setFlash('flash', 'Documento não encontrado.');
            $this->redirect('/aluno/documentos');
            return;
        }

        try {
            $storage = new StorageService();
            $conteudo = $storage->download($documentoId);

            $mime = (string) ($documento['mime_type'] ?? 'application/octet-stream');
            $nome = (string) ($documento['nome_original'] ?? 'documento');

            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . $this->safeFilename($nome) . '"');
            header('Content-Length: ' . strlen($conteudo));
            echo $conteudo;
            exit;
        } catch (StorageException $e) {
            Session::setFlash('flash', 'Erro ao baixar o documento.');
            $this->redirect('/aluno/documentos');
        } catch (\Throwable $e) {
            Session::setFlash('flash', 'Erro ao baixar o documento.');
            $this->redirect('/aluno/documentos');
        }
    }

    public function excluirDocumento(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);
        $documentoId = (int) $this->input('id', 0);

        $pdo = Database::connection();
        $documento = null;
        if ($pdo instanceof \PDO) {
            try {
                $stmt = $pdo->prepare('SELECT id, id_registro, status, nome_original FROM documento WHERE id = :id AND ativo = 1 LIMIT 1');
                $stmt->bindValue(':id', $documentoId, \PDO::PARAM_INT);
                $stmt->execute();
                $documento = $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                error_log('[STUDENT DELETE DOC] Erro: ' . $e->getMessage());
            }
        }

        if ($documento === null || (int) ($documento['id_registro'] ?? 0) !== $studentId) {
            Session::setFlash('flash', 'Documento não encontrado.');
            $this->redirect('/aluno/documentos');
            return;
        }

        $status = (string) ($documento['status'] ?? '');
        if (in_array($status, ['em_analise', 'aprovado', 'rejeitado'], true)) {
            Session::setFlash('flash', 'Este documento já foi analisado e não pode ser excluído.');
            $this->redirect('/aluno/documentos');
            return;
        }

        try {
            $storage = new StorageService();
            $storage->delete($documentoId);
            $this->logService->log('excluir', 'documento', $documentoId, "Aluno excluiu documento: {$documento['nome_original']}");
            Session::setFlash('flash', 'Documento excluído com sucesso.');
        } catch (StorageException $e) {
            Session::setFlash('flash', 'Erro ao excluir o documento.');
        } catch (\Throwable $e) {
            Session::setFlash('flash', 'Erro ao excluir o documento.');
        }

        $this->redirect('/aluno/documentos');
    }

    private function tipoSigla(string $descricao): string
    {
        $sigla = preg_replace('/[^A-Za-z0-9]/', '', $descricao);
        $sigla = strtoupper((string) $sigla);
        return $sigla !== '' ? $sigla : 'DOC';
    }

    private function safeFilename(string $name): string
    {
        $name = str_replace('"', '', $name);
        $name = preg_replace('/[^\w\.\- ]+/u', '_', $name);
        return trim((string) $name);
    }

    public function enroll(): void
    {
        if (!$this->auth->checkRole('aluno')) {
            Session::setFlash('flash', 'Faça login como aluno para se matricular.');
            $this->redirect('/aluno/login');
        }

        $user = Session::get('user');
        $studentId = (int) ($user['id'] ?? 0);
        $courseId = (int) $this->input('course_id', 0);

        $result = $this->enrollments->enroll($studentId, $courseId);
        if (($result['ok'] ?? false)) {
            $this->logService->log('criar', 'matricula', 0, "Aluno matriculou-se no curso $courseId");
        }
        Session::setFlash('flash', $result['message']);
        $this->redirect('/aluno');
    }
}
