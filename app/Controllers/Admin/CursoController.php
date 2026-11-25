<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Services\CursoPagamentoService;
use App\Services\CursoService;
use App\Services\ConfigService;
use App\Services\DisciplinaObsService;
use App\Services\ImageService;
use App\Services\LogService;
use App\Services\AuthService;
use App\Support\Session;

final class CursoController extends Controller
{
    private CursoService $cursoService;
    private ConfigService $configService;
    private LogService $logService;
    private CursoPagamentoService $pagamentoService;
    private ImageService $imageService;

    public function __construct()
    {
        $this->cursoService = new CursoService();
        $this->configService = new ConfigService();
        $this->logService = new LogService();
        $this->pagamentoService = new CursoPagamentoService();
        $this->imageService = new ImageService();
    }

    public function index(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Faça login como admin, operador ou professor para acessar os cursos.');
            $this->redirect('/admin/login');
        }

        $authUser = Session::get('user');
        if ((new AuthService())->isProfessor()) {
            $this->redirect('/admin/professores/turmas');
            return;
        }

        $order = strtolower(trim((string) ($_GET['order'] ?? 'desc')));
        if ($order !== 'asc') {
            $order = 'desc';
        }
        $nivelSelecionado = (int) ($_GET['nivel'] ?? 0);
        if ($nivelSelecionado < 0) {
            $nivelSelecionado = 0;
        }

        try {
            $this->cursoService->sincronizarSlugs();
        } catch (\Throwable $e) {
            error_log('[CURSOS] Erro em sincronizarSlugs: ' . $e->getMessage());
        }

        $this->render('pages/admin/cursos/index', [
            'title' => 'Cursos IESB',
            'currentRoute' => '/admin/cursos',
            'courses' => $this->cursoService->cursos($order, 200, $nivelSelecionado),
            'order' => $order,
            'niveis' => $this->configService->niveis(),
            'nivelSelecionado' => $nivelSelecionado,
            'idsComDetalhe' => $this->cursoService->idsCursosComDetalhe(),
            'idsComTurma' => $this->cursoService->idsCursosComTurma(),
        ], 'admin');
    }

    public function novo(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $this->render('pages/admin/cursos/new', [
            'title' => 'Novo Curso',
            'currentRoute' => '/admin/cursos/novo',
            'modalidades' => $this->configService->modalidades(),
            'segmentos' => $this->configService->segmentos(),
            'niveis' => $this->configService->niveis(),
        ], 'admin');
    }

    public function salvar(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $nome = (string) $this->input('nome', '');
        $dataCurso = (string) $this->input('data_curso', '');
        $horario = (string) $this->input('horario', '');
        $localCurso = (string) $this->input('local_curso', '');
        $linkIngresso = (string) $this->input('link_ingresso', '');
        $cursoCalendario = (string) $this->input('curso_calendario', '');
        $ativo = $this->normalizeAtivo((string) $this->input('ativo', '1'));
        $exibirHome = $this->normalizeExibirHome((string) $this->input('exibir_home', '0'));
        $confirmado = $this->normalizeConfirmado((string) $this->input('confirmado', '0'));
        $modalidadeId = (int) $this->input('modalidade_id', 0);
        $segmentoId = (int) $this->input('segmento_id', 0);
        $nivelId = (int) $this->input('nivel_id', 0);
        $cargaHoraria = (int) $this->input('carga_horaria', 0);
        $publicoAlvo = (string) $this->input('publico_alvo', '');

        if ($nome === '' || $localCurso === '') {
            Session::setFlash('flash', 'Preencha ao menos nome e local do curso.');
            $this->redirect('/admin/cursos/novo');
            return;
        }

        $cursoId = $this->cursoService->criarCurso($nome, $dataCurso, $horario, $localCurso, $linkIngresso, $cursoCalendario, $ativo, $exibirHome, $confirmado, '', $modalidadeId, $segmentoId, $nivelId, $cargaHoraria, $publicoAlvo);
        $this->logService->log('criar', 'curso', $cursoId, "Curso criado: $nome");
        Session::setFlash('flash', 'Curso criado com sucesso.');
        $this->redirect('/admin/cursos');
    }

    public function editar(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $id = (int) ($this->input('id', 0) ?: ($_GET['id'] ?? 0));
        $course = $this->cursoService->findCurso($id);

        if (!$course) {
            Session::setFlash('flash', 'Curso nao encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $this->render('pages/admin/cursos/edit', [
            'title' => 'Editar Curso',
            'currentRoute' => '/admin/cursos/editar',
            'course' => $course,
            'modalidades' => $this->configService->modalidades(),
            'segmentos' => $this->configService->segmentos(),
            'niveis' => $this->configService->niveis(),
        ], 'admin');
    }

    public function atualizar(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $id = (int) $this->input('id', 0);
        $nome = (string) $this->input('nome', '');
        $dataCurso = (string) $this->input('data_curso', '');
        $horario = (string) $this->input('horario', '');
        $localCurso = (string) $this->input('local_curso', '');
        $linkIngresso = (string) $this->input('link_ingresso', '');
        $cursoCalendario = (string) $this->input('curso_calendario', '');
        $ativo = $this->normalizeAtivo((string) $this->input('ativo', '1'));
        $exibirHome = $this->normalizeExibirHome((string) $this->input('exibir_home', '0'));
        $confirmado = $this->normalizeConfirmado((string) $this->input('confirmado', '0'));
        $modalidadeId = (int) $this->input('modalidade_id', 0);
        $segmentoId = (int) $this->input('segmento_id', 0);
        $nivelId = (int) $this->input('nivel_id', 0);
        $cargaHoraria = (int) $this->input('carga_horaria', 0);
        $publicoAlvo = (string) $this->input('publico_alvo', '');

        if ($nome === '' || $localCurso === '') {
            Session::setFlash('flash', 'Preencha ao menos nome e local do curso.');
            $this->redirect('/admin/cursos/editar?id=' . $id);
            return;
        }

        $existingCourse = $this->cursoService->findCurso($id);
        if (!$existingCourse) {
            Session::setFlash('flash', 'Curso nao encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $imagemCard = (string) ($existingCourse['imagem_card'] ?? '');
        $this->cursoService->atualizarCurso($id, $nome, $dataCurso, $horario, $localCurso, $linkIngresso, $cursoCalendario, $ativo, $exibirHome, $confirmado, $imagemCard, $modalidadeId, $segmentoId, $nivelId, $cargaHoraria, $publicoAlvo);
        $this->logService->log('atualizar', 'curso', $id, "Curso atualizado: $nome");
        Session::setFlash('flash', 'Curso atualizado com sucesso.');
        $this->redirect('/admin/cursos');
    }

    public function show(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $id = (int) ($_GET['id'] ?? 0);
        $course = $this->cursoService->findCurso($id);

        if (!$course) {
            Session::setFlash('flash', 'Curso nao encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $disciplinas = [];
        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare('SELECT d.id, d.nome, d.carga_horaria, d.ordem, d.ativo, d.created_at, (SELECT COUNT(*) FROM ementa e WHERE e.id_disciplina = d.id AND e.ativo = 1) AS tem_ementa FROM disciplina d WHERE d.id_curso = :id_curso ORDER BY d.ordem ASC');
                $stmt->bindValue(':id_curso', $id, \PDO::PARAM_INT);
                $stmt->execute();
                $disciplinas = $stmt->fetchAll() ?: [];
            }
        } catch (\Throwable) {
            $disciplinas = [];
        }

        $corpoDocente = [];
        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare(
                    'SELECT cd.id, cd.id_funcao, cd.ativo AS vinculo_ativo,'
                    . ' u.id AS usuario_id, u.nome AS usuario_nome,'
                    . ' f.nome AS funcao_nome'
                    . ' FROM corpo_docente cd'
                    . ' JOIN usuarios u ON cd.id_usuario = u.id'
                    . ' JOIN funcoes_docente f ON cd.id_funcao = f.id'
                    . ' WHERE cd.id_curso = :id_curso'
                    . ' ORDER BY u.nome ASC'
                );
                $stmt->bindValue(':id_curso', $id, \PDO::PARAM_INT);
                $stmt->execute();
                $corpoDocente = $stmt->fetchAll() ?: [];
            }
        } catch (\Throwable) {
            $corpoDocente = [];
        }

        $coordenadores = [];
        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare(
                    'SELECT tc.id, tc.id_turma, tc.id_usuario,'
                    . ' t.nome AS turma_nome, u.nome AS usuario_nome'
                    . ' FROM turma_coordenador tc'
                    . ' JOIN turmas t ON tc.id_turma = t.id'
                    . ' JOIN usuarios u ON tc.id_usuario = u.id'
                    . ' WHERE t.id_curso = :id_curso'
                    . ' ORDER BY t.nome ASC, u.nome ASC'
                );
                $stmt->bindValue(':id_curso', $id, \PDO::PARAM_INT);
                $stmt->execute();
                $coordenadores = $stmt->fetchAll() ?: [];
            }
        } catch (\Throwable) {
            $coordenadores = [];
        }

        $galeriaImagens = $this->imageService->listarPorFk('cursos', $id);

        $this->render('pages/admin/cursos/show', [
            'title' => $course['nome'] ?? 'Curso',
            'currentRoute' => '/admin/cursos/show',
            'course' => $course,
            'detalhe' => $this->cursoService->findDetalheByCurso($id),
            'pagamentos' => $this->pagamentoService->listarPorCurso($id),
            'disciplinas' => $disciplinas,
            'corpoDocente' => $corpoDocente,
            'coordenadores' => $coordenadores,
            'galeriaImagens' => $galeriaImagens,
        ], 'admin');
    }

    public function disciplinas(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) ($_GET['id_curso'] ?? 0);
        $disciplinaId = (int) ($_GET['id'] ?? 0);

        $course = $this->cursoService->findCurso($cursoId);
        if (!$course) {
            Session::setFlash('flash', 'Curso não encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $disciplina = null;
        if ($disciplinaId > 0) {
            try {
                $pdo = \App\Core\Database::connection();
                if ($pdo instanceof \PDO) {
                    $stmt = $pdo->prepare('SELECT id, nome, carga_horaria, ordem, observacao, ativo FROM disciplina WHERE id = :id AND id_curso = :id_curso LIMIT 1');
                    $stmt->bindValue(':id', $disciplinaId, \PDO::PARAM_INT);
                    $stmt->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                    $stmt->execute();
                    $disciplina = $stmt->fetch() ?: null;
                }
            } catch (\Throwable) {
                $disciplina = null;
            }
        }

        $this->render('pages/admin/cursos/disciplinas', [
            'title' => 'Disciplinas — ' . ($course['nome'] ?? ''),
            'currentRoute' => '/admin/cursos/disciplinas',
            'course' => $course,
            'disciplina' => $disciplina,
            'observacoes' => (new DisciplinaObsService())->listar(),
        ], 'admin');
    }

    public function salvarDisciplina(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) $this->input('id_curso', 0);
        $disciplinaId = (int) $this->input('id', 0);
        $nome = trim((string) $this->input('nome', ''));
        $cargaHoraria = (int) $this->input('carga_horaria', 0);
        $ordem = (int) $this->input('ordem', 0);
        $observacao = (int) $this->input('observacao', 0);
        $ativo = (string) $this->input('ativo', '1');

        if ($cursoId <= 0 || $nome === '') {
            Session::setFlash('flash', 'Preencha o nome da disciplina.');
            $this->redirect('/admin/cursos/disciplinas?id_curso=' . $cursoId);
            return;
        }

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $check = $pdo->prepare('SELECT id FROM disciplina WHERE id_curso = :id_curso AND ordem = :ordem' . ($disciplinaId > 0 ? ' AND id != :id' : ''));
                $check->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                $check->bindValue(':ordem', $ordem, \PDO::PARAM_INT);
                if ($disciplinaId > 0) {
                    $check->bindValue(':id', $disciplinaId, \PDO::PARAM_INT);
                }
                $check->execute();
                if ($check->fetch()) {
                    Session::setFlash('flash', 'Já existe uma disciplina com esta ordem neste curso.');
                    $this->redirect('/admin/cursos/disciplinas?id_curso=' . $cursoId . ($disciplinaId > 0 ? '&id=' . $disciplinaId : ''));
                    return;
                }

                if ($disciplinaId > 0) {
                    $stmt = $pdo->prepare('UPDATE disciplina SET nome = :nome, carga_horaria = :carga_horaria, ordem = :ordem, observacao = :observacao, ativo = :ativo WHERE id = :id AND id_curso = :id_curso');
                    $stmt->bindValue(':nome', $nome, \PDO::PARAM_STR);
                    $stmt->bindValue(':carga_horaria', $cargaHoraria, \PDO::PARAM_INT);
                    $stmt->bindValue(':ordem', $ordem, \PDO::PARAM_INT);
                    $stmt->bindValue(':observacao', $observacao > 0 ? $observacao : null, $observacao > 0 ? \PDO::PARAM_INT : \PDO::PARAM_NULL);
                    $stmt->bindValue(':ativo', $ativo, \PDO::PARAM_STR);
                    $stmt->bindValue(':id', $disciplinaId, \PDO::PARAM_INT);
                    $stmt->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                    $stmt->execute();
                    $this->logService->log('atualizar', 'disciplina', $disciplinaId, "Disciplina atualizada: $nome");
                } else {
                    $stmt = $pdo->prepare('INSERT INTO disciplina (id_curso, nome, carga_horaria, ordem, observacao, ativo) VALUES (:id_curso, :nome, :carga_horaria, :ordem, :observacao, :ativo)');
                    $stmt->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                    $stmt->bindValue(':nome', $nome, \PDO::PARAM_STR);
                    $stmt->bindValue(':carga_horaria', $cargaHoraria, \PDO::PARAM_INT);
                    $stmt->bindValue(':ordem', $ordem, \PDO::PARAM_INT);
                    $stmt->bindValue(':observacao', $observacao > 0 ? $observacao : null, $observacao > 0 ? \PDO::PARAM_INT : \PDO::PARAM_NULL);
                    $stmt->bindValue(':ativo', $ativo, \PDO::PARAM_STR);
                    $stmt->execute();
                    $this->logService->log('criar', 'disciplina', (int) $pdo->lastInsertId(), "Disciplina criada: $nome");
                }
            }
            Session::setFlash('flash', 'Disciplina salva com sucesso.');
        } catch (\Throwable $e) {
            error_log('[DISCIPLINA] Erro: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao salvar disciplina.');
        }

        $this->redirect('/admin/cursos/disciplinas?id_curso=' . $cursoId);
    }

    public function importarDisciplinas(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) ($_GET['id_curso'] ?? 0);
        $course = $this->cursoService->findCurso($cursoId);
        if (!$course) {
            Session::setFlash('flash', 'Curso não encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $this->render('pages/admin/cursos/importar', [
            'title' => 'Importar disciplinas — ' . ($course['nome'] ?? ''),
            'currentRoute' => '/admin/cursos/disciplinas',
            'course' => $course,
        ], 'admin');
    }

    public function processarImportarDisciplinas(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
            return;
        }

        $cursoId = (int) $this->input('id_curso', 0);
        $course = $this->cursoService->findCurso($cursoId);
        if (!$course) {
            Session::setFlash('flash', 'Curso não encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        if (!isset($_FILES['planilha']) || ($_FILES['planilha']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Session::setFlash('flash', 'Nenhum arquivo enviado ou erro no upload.');
            $this->redirect('/admin/cursos/importar-disciplinas?id_curso=' . $cursoId);
            return;
        }

        $tmp = (string) ($_FILES['planilha']['tmp_name'] ?? '');
        $nomeArquivo = (string) ($_FILES['planilha']['name'] ?? '');
        $ext = strtolower(pathinfo($nomeArquivo, PATHINFO_EXTENSION));

        try {
            if ($ext === 'csv') {
                $linhas = $this->lerCsv($tmp);
            } else {
                $linhas = $this->lerXlsx($tmp);
            }
        } catch (\Throwable $e) {
            error_log('[IMPORTAR DISCIPLINA] Erro ao ler planilha: ' . $e->getMessage());
            Session::setFlash('flash', 'Não foi possível ler a planilha.');
            $this->redirect('/admin/cursos/importar-disciplinas?id_curso=' . $cursoId);
            return;
        }

        if (count($linhas) < 2) {
            Session::setFlash('flash', 'A planilha está vazia ou contém apenas o cabeçalho.');
            $this->redirect('/admin/cursos/importar-disciplinas?id_curso=' . $cursoId);
            return;
        }

        $cabecalho = $linhas[0] ?? [];
        $mapa = [];
        foreach ($cabecalho as $letra => $nomeCol) {
            $mapa[strtolower(trim((string) $nomeCol))] = $letra;
        }

        if (!isset($mapa['nome']) || !isset($mapa['ordem'])) {
            Session::setFlash('flash', 'Cabeçalho inválido. Inclua ao menos as colunas "nome" e "ordem".');
            $this->redirect('/admin/cursos/importar-disciplinas?id_curso=' . $cursoId);
            return;
        }

        $pdo = \App\Core\Database::connection();
        if (!$pdo instanceof \PDO) {
            Session::setFlash('flash', 'Erro de conexão com o banco de dados.');
            $this->redirect('/admin/cursos/importar-disciplinas?id_curso=' . $cursoId);
            return;
        }

        $inseridos = 0;
        $ignorados = 0;
        $stmt = $pdo->prepare('INSERT INTO disciplina (id_curso, nome, carga_horaria, ordem, ativo, created_at, updated_at) VALUES (:id_curso, :nome, :carga_horaria, :ordem, :ativo, NOW(), NOW())');

        try {
            $pdo->beginTransaction();
            for ($i = 1; $i < count($linhas); $i++) {
                $linha = $linhas[$i];
                $nome = trim((string) ($linha[$mapa['nome']] ?? ''));
                if ($nome === '') {
                    $ignorados++;
                    continue;
                }
                $carga = (int) ($linha[$mapa['carga_horaria']] ?? 0);
                $ordem = (int) ($linha[$mapa['ordem']] ?? 0);
                $ativo = isset($mapa['ativo']) ? (int) ($linha[$mapa['ativo']] ?? 1) : 1;
                if ($ativo !== 0 && $ativo !== 1) {
                    $ativo = 1;
                }
                $stmt->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                $stmt->bindValue(':nome', $nome, \PDO::PARAM_STR);
                $stmt->bindValue(':carga_horaria', $carga, \PDO::PARAM_INT);
                $stmt->bindValue(':ordem', $ordem, \PDO::PARAM_INT);
                $stmt->bindValue(':ativo', $ativo, \PDO::PARAM_INT);
                $stmt->execute();
                $inseridos++;
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[IMPORTAR DISCIPLINA] Erro: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao importar: ' . $e->getMessage());
            $this->redirect('/admin/cursos/importar-disciplinas?id_curso=' . $cursoId);
            return;
        }

        $this->logService->log('importar', 'disciplina', $cursoId, "Importação de disciplinas: $inseridos inserida(s), $ignorados linha(s) ignorada(s).");

        Session::setFlash('flash', "Importação concluída: $inseridos disciplina(s) inserida(s), $ignorados linha(s) ignorada(s).");
        $this->redirect('/admin/cursos/disciplinas?id_curso=' . $cursoId);
    }

    private function lerCsv(string $caminho): array
    {
        $linhas = [];
        if (($h = fopen($caminho, 'r')) !== false) {
            while (($data = fgetcsv($h, 0, ',')) !== false) {
                $linha = [];
                foreach ($data as $idx => $valor) {
                    $linha[$this->letraColuna($idx)] = $valor;
                }
                $linhas[] = $linha;
            }
            fclose($h);
        }
        return $linhas;
    }

    private function letraColuna(int $indice): string
    {
        $letra = '';
        $n = $indice;
        while ($n >= 0) {
            $letra = chr(65 + ($n % 26)) . $letra;
            $n = intdiv($n, 26) - 1;
        }
        return $letra;
    }

    private function lerXlsx(string $caminho): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($caminho) !== true) {
            throw new \RuntimeException('Arquivo xlsx inválido.');
        }

        $shared = [];
        $sharedIdx = $zip->locateName('xl/sharedStrings.xml');
        if ($sharedIdx !== false) {
            $xml = simplexml_load_string($zip->getFromIndex($sharedIdx));
            if ($xml !== false) {
                foreach ($xml->si as $si) {
                    $shared[] = trim((string) $si->t);
                }
            }
        }

        $sheetIdx = $zip->locateName('xl/worksheets/sheet1.xml');
        if ($sheetIdx === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nome = $zip->getNameIndex($i);
                if (str_starts_with($nome, 'xl/worksheets/sheet') && str_ends_with($nome, '.xml')) {
                    $sheetIdx = $i;
                    break;
                }
            }
        }

        $linhas = [];
        if ($sheetIdx !== false) {
            $xml = simplexml_load_string($zip->getFromIndex($sheetIdx));
            if ($xml === false || !isset($xml->sheetData)) {
                $zip->close();
                throw new \RuntimeException('Não foi possível interpretar a planilha.');
            }
            foreach ($xml->sheetData->row as $row) {
                $cells = [];
                foreach ($row->c as $c) {
                    $ref = (string) $c['r'];
                    $col = preg_replace('/\d/', '', $ref);
                    $tipo = (string) $c['t'];
                    if ($tipo === 's') {
                        $val = isset($c->v) ? ($shared[(int) $c->v] ?? '') : '';
                    } elseif ($tipo === 'inlineStr') {
                        $val = isset($c->is) ? trim((string) $c->is->t) : '';
                    } else {
                        $val = isset($c->v) ? (string) $c->v : '';
                    }
                    $cells[$col] = $val;
                }
                ksort($cells);
                $linhas[] = $cells;
            }
        }

        $zip->close();
        return $linhas;
    }

    public function corpoDocente(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) ($_GET['id_curso'] ?? 0);
        $course = $this->cursoService->findCurso($cursoId);
        if (!$course) {
            Session::setFlash('flash', 'Curso não encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $professores = [];
        $funcoes = [];
        $vinculados = [];

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare("SELECT u.id, u.nome FROM usuarios u INNER JOIN usuario_liga_funcao ulf ON ulf.id_usuario = u.id AND ulf.ativo = 1 INNER JOIN usuarios_funcao uf ON uf.id = ulf.id_funcao AND uf.ativo = 1 WHERE LOWER(uf.nome) = 'professor' AND u.ativo = 1 ORDER BY u.nome ASC");
                $stmt->execute();
                $professores = $stmt->fetchAll() ?: [];

                $stmt = $pdo->prepare('SELECT id, nome FROM funcoes_docente WHERE ativo = :ativo ORDER BY nome ASC');
                $stmt->bindValue(':ativo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                $funcoes = $stmt->fetchAll() ?: [];

                $stmt = $pdo->prepare('SELECT id_usuario FROM corpo_docente WHERE id_curso = :id_curso AND ativo = :ativo');
                $stmt->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                $stmt->bindValue(':ativo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                foreach ($stmt->fetchAll() as $row) {
                    $vinculados[(int) $row['id_usuario']] = true;
                }
            }
        } catch (\Throwable) {
        }

        $this->render('pages/admin/cursos/corpo-docente', [
            'title' => 'Corpo Docente — ' . ($course['nome'] ?? ''),
            'currentRoute' => '/admin/cursos/corpo-docente',
            'course' => $course,
            'professores' => $professores,
            'funcoes' => $funcoes,
            'vinculados' => $vinculados,
        ], 'admin');
    }

    public function salvarCorpoDocente(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) $this->input('id_curso', 0);
        $usuarios = (array) $this->input('usuarios', []);
        $funcao = (int) $this->input('id_funcao', 0);

        if ($cursoId <= 0 || empty($usuarios) || $funcao <= 0) {
            Session::setFlash('flash', 'Selecione ao menos um professor e uma função.');
            $this->redirect('/admin/cursos/corpo-docente?id_curso=' . $cursoId);
            return;
        }

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare('INSERT INTO corpo_docente (id_curso, id_usuario, id_funcao) VALUES (:id_curso, :id_usuario, :id_funcao)');
                foreach ($usuarios as $userId) {
                    $userId = (int) $userId;
                    if ($userId <= 0) continue;
                    $stmt->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                    $stmt->bindValue(':id_usuario', $userId, \PDO::PARAM_INT);
                    $stmt->bindValue(':id_funcao', $funcao, \PDO::PARAM_INT);
                    $stmt->execute();
                }
                $this->logService->log('criar', 'corpo_docente', $cursoId, count($usuarios) . ' docente(s) vinculado(s) ao curso ' . $cursoId);
            }
            Session::setFlash('flash', 'Docente(s) vinculado(s) com sucesso.');
        } catch (\Throwable $e) {
            error_log('[CORPO DOCENTE] Erro: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao vincular docente(s).');
        }

        $this->redirect('/admin/cursos/show?id=' . $cursoId);
    }

    public function removerCorpoDocente(): void
    {
        if (!$this->isStaff()) {
            http_response_code(403);
            echo json_encode(['erro' => 'Acesso negado.']);
            return;
        }

        $id = (int) ($this->input('id', 0) ?: ($_POST['id'] ?? 0));

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID inválido.']);
            return;
        }

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare('DELETE FROM corpo_docente WHERE id = :id');
                $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
                $stmt->execute();
                $this->logService->log('excluir', 'corpo_docente', $id, 'Vínculo docente removido');
            }
            echo json_encode(['sucesso' => true]);
        } catch (\Throwable $e) {
            error_log('[CORPO DOCENTE] Erro ao remover: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao remover vínculo.']);
        }
    }

    public function coordenador(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) ($_GET['id_curso'] ?? 0);
        $course = $this->cursoService->findCurso($cursoId);
        if (!$course) {
            Session::setFlash('flash', 'Curso não encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $turmas = [];
        $coordenadores = [];
        $vinculados = [];

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare('SELECT id, nome FROM turmas WHERE id_curso = :id_curso AND ativo = :ativo ORDER BY nome ASC');
                $stmt->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                $stmt->bindValue(':ativo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                $turmas = $stmt->fetchAll() ?: [];

                $stmt = $pdo->prepare(
                    'SELECT u.id, u.nome FROM usuarios u'
                    . ' INNER JOIN usuario_liga_funcao ulf ON ulf.id_usuario = u.id AND ulf.ativo = 1'
                    . ' INNER JOIN usuarios_funcao uf ON uf.id = ulf.id_funcao AND uf.ativo = 1'
                    . ' WHERE ulf.id_funcao = :id_funcao AND u.ativo = 1'
                    . ' ORDER BY u.nome ASC'
                );
                $stmt->bindValue(':id_funcao', 5, \PDO::PARAM_INT);
                $stmt->execute();
                $coordenadores = $stmt->fetchAll() ?: [];

                $stmt = $pdo->prepare(
                    'SELECT tc.id_turma, tc.id_usuario FROM turma_coordenador tc'
                    . ' INNER JOIN turmas t ON t.id = tc.id_turma'
                    . ' WHERE t.id_curso = :id_curso'
                );
                $stmt->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                $stmt->execute();
                foreach ($stmt->fetchAll() as $row) {
                    $vinculados[(int) $row['id_turma'] . '-' . (int) $row['id_usuario']] = true;
                }
            }
        } catch (\Throwable) {
        }

        $this->render('pages/admin/cursos/coordenador', [
            'title' => 'Coordenação — ' . ($course['nome'] ?? ''),
            'currentRoute' => '/admin/cursos/coordenador',
            'course' => $course,
            'turmas' => $turmas,
            'coordenadores' => $coordenadores,
            'vinculados' => $vinculados,
        ], 'admin');
    }

    public function salvarCoordenador(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) $this->input('id_curso', 0);
        $turmaId = (int) $this->input('id_turma', 0);
        $usuarioId = (int) $this->input('id_usuario', 0);

        if ($cursoId <= 0 || $turmaId <= 0 || $usuarioId <= 0) {
            Session::setFlash('flash', 'Selecione a turma e o coordenador.');
            $this->redirect('/admin/cursos/coordenador?id_curso=' . $cursoId);
            return;
        }

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare('SELECT 1 FROM turmas WHERE id = :id_turma AND id_curso = :id_curso AND ativo = :ativo LIMIT 1');
                $stmt->bindValue(':id_turma', $turmaId, \PDO::PARAM_INT);
                $stmt->bindValue(':id_curso', $cursoId, \PDO::PARAM_INT);
                $stmt->bindValue(':ativo', 1, \PDO::PARAM_INT);
                $stmt->execute();
                if (!$stmt->fetchColumn()) {
                    Session::setFlash('flash', 'Turma inválida para este curso.');
                    $this->redirect('/admin/cursos/coordenador?id_curso=' . $cursoId);
                    return;
                }

                $stmt = $pdo->prepare(
                    'SELECT 1 FROM usuario_liga_funcao ulf'
                    . ' INNER JOIN usuarios u ON u.id = ulf.id_usuario AND u.ativo = 1'
                    . ' INNER JOIN usuarios_funcao uf ON uf.id = ulf.id_funcao AND uf.ativo = 1'
                    . ' WHERE ulf.id_usuario = :id_usuario AND ulf.id_funcao = :id_funcao AND ulf.ativo = 1 LIMIT 1'
                );
                $stmt->bindValue(':id_usuario', $usuarioId, \PDO::PARAM_INT);
                $stmt->bindValue(':id_funcao', 5, \PDO::PARAM_INT);
                $stmt->execute();
                if (!$stmt->fetchColumn()) {
                    Session::setFlash('flash', 'O usuário selecionado não possui a função de coordenador.');
                    $this->redirect('/admin/cursos/coordenador?id_curso=' . $cursoId);
                    return;
                }

                $stmt = $pdo->prepare('SELECT id FROM turma_coordenador WHERE id_turma = :id_turma AND id_usuario = :id_usuario LIMIT 1');
                $stmt->bindValue(':id_turma', $turmaId, \PDO::PARAM_INT);
                $stmt->bindValue(':id_usuario', $usuarioId, \PDO::PARAM_INT);
                $stmt->execute();
                if ($stmt->fetchColumn()) {
                    Session::setFlash('flash', 'Este coordenador já está vinculado à turma.');
                    $this->redirect('/admin/cursos/coordenador?id_curso=' . $cursoId);
                    return;
                }

                $stmt = $pdo->prepare('INSERT INTO turma_coordenador (id_turma, id_usuario, created_at) VALUES (:id_turma, :id_usuario, NOW())');
                $stmt->bindValue(':id_turma', $turmaId, \PDO::PARAM_INT);
                $stmt->bindValue(':id_usuario', $usuarioId, \PDO::PARAM_INT);
                $stmt->execute();
                $this->logService->log('criar', 'turma_coordenador', $turmaId, 'Coordenador ' . $usuarioId . ' vinculado à turma ' . $turmaId);
            }
            Session::setFlash('flash', 'Coordenador vinculado com sucesso.');
        } catch (\Throwable $e) {
            error_log('[COORDENADOR] Erro ao vincular: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao vincular coordenador.');
        }

        $this->redirect('/admin/cursos/show?id=' . $cursoId);
    }

    public function removerCoordenador(): void
    {
        if (!$this->isStaff()) {
            http_response_code(403);
            echo json_encode(['erro' => 'Acesso negado.']);
            return;
        }

        $id = (int) ($this->input('id', 0) ?: ($_POST['id'] ?? 0));

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID inválido.']);
            return;
        }

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare('DELETE FROM turma_coordenador WHERE id = :id');
                $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
                $stmt->execute();
                $this->logService->log('excluir', 'turma_coordenador', $id, 'Vínculo de coordenador removido');
            }
            echo json_encode(['sucesso' => true]);
        } catch (\Throwable $e) {
            error_log('[COORDENADOR] Erro ao remover: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao remover vínculo.']);
        }
    }

    public function galeria(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) ($_GET['id'] ?? 0);
        $course = $this->cursoService->findCurso($cursoId);

        if (!$course) {
            Session::setFlash('flash', 'Curso não encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $imagens = $this->imageService->listarPorFk('cursos', $cursoId);

        $this->render('pages/admin/cursos/galeria', [
            'title' => 'Galeria — ' . ($course['nome'] ?? ''),
            'currentRoute' => '/admin/cursos/galeria',
            'course' => $course,
            'imagens' => $imagens,
        ], 'admin');
    }

    public function uploadGaleria(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) $this->input('id_curso', 0);
        $legenda = trim((string) $this->input('legenda', ''));

        if ($cursoId <= 0) {
            Session::setFlash('flash', 'Parâmetros inválidos.');
            $this->redirect('/admin/cursos');
            return;
        }

        $path = '';
        $file = $_FILES['imagem'] ?? null;

        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($ext, $allowed, true)) {
                $filename = 'curso-' . $cursoId . '-' . time() . '-' . mt_rand(100, 999) . '.' . $ext;
                $destDir = dirname(__DIR__, 3) . '/public/assets/img/cursos';
                if (!is_dir($destDir)) {
                    mkdir($destDir, 0755, true);
                }
                $destPath = $destDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $path = 'assets/img/cursos/' . $filename;
                }
            }
        }

        if ($path === '') {
            Session::setFlash('flash', 'Erro ao fazer upload. Verifique o formato e tamanho.');
            $this->redirect('/admin/cursos/galeria?id=' . $cursoId);
            return;
        }

        $this->imageService->salvar('cursos', $cursoId, $path, $legenda ?: null);
        $this->logService->log('criar', 'imagem', 0, 'Imagem adicionada à galeria do curso ' . $cursoId);

        Session::setFlash('flash', 'Imagem salva com sucesso.');
        $this->redirect('/admin/cursos/galeria?id=' . $cursoId);
    }

    public function deletarGaleria(): void
    {
        if (!$this->isStaff()) {
            http_response_code(403);
            echo json_encode(['erro' => 'Acesso negado.']);
            return;
        }

        $id = (int) ($this->input('id', 0) ?: ($_POST['id'] ?? 0));

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID inválido.']);
            return;
        }

        $this->imageService->deletar($id);
        $this->logService->log('deletar', 'imagem', $id, 'Imagem removida da galeria de curso');
        echo json_encode(['sucesso' => true]);
    }

    public function ementa(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $disciplinaId = (int) ($_GET['id_disciplina'] ?? 0);

        $disciplina = null;
        $ementa = null;

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare('SELECT d.id, d.nome, d.id_curso FROM disciplina d WHERE d.id = :id LIMIT 1');
                $stmt->bindValue(':id', $disciplinaId, \PDO::PARAM_INT);
                $stmt->execute();
                $disciplina = $stmt->fetch() ?: null;

                if ($disciplina) {
                    $stmt = $pdo->prepare('SELECT id, ementa, ativo FROM ementa WHERE id_disciplina = :id_disciplina ORDER BY id DESC LIMIT 1');
                    $stmt->bindValue(':id_disciplina', $disciplinaId, \PDO::PARAM_INT);
                    $stmt->execute();
                    $ementa = $stmt->fetch() ?: null;
                }
            }
        } catch (\Throwable $e) {
            error_log('[EMENTA] Erro: ' . $e->getMessage());
        }

        if (!$disciplina) {
            Session::setFlash('flash', 'Disciplina não encontrada.');
            $this->redirect('/admin/cursos');
            return;
        }

        $this->render('pages/admin/cursos/ementa', [
            'title' => 'Ementa — ' . ($disciplina['nome'] ?? ''),
            'currentRoute' => '/admin/cursos/ementa',
            'disciplina' => $disciplina,
            'ementa' => $ementa,
        ], 'admin');
    }

    public function salvarEmenta(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $disciplinaId = (int) $this->input('id_disciplina', 0);
        $ementaId = (int) $this->input('id', 0);
        $conteudo = (string) $this->input('ementa', '');

        if ($disciplinaId <= 0) {
            Session::setFlash('flash', 'Disciplina inválida.');
            $this->redirect('/admin/cursos');
            return;
        }

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                if ($ementaId > 0) {
                    $stmt = $pdo->prepare('UPDATE ementa SET ementa = :ementa WHERE id = :id');
                    $stmt->bindValue(':ementa', $conteudo, \PDO::PARAM_STR);
                    $stmt->bindValue(':id', $ementaId, \PDO::PARAM_INT);
                    $stmt->execute();
                    $this->logService->log('atualizar', 'ementa', $ementaId, 'Ementa atualizada');
                } else {
                    $stmt = $pdo->prepare('INSERT INTO ementa (id_disciplina, ementa, created_at) VALUES (:id_disciplina, :ementa, :created_at)');
                    $stmt->bindValue(':id_disciplina', $disciplinaId, \PDO::PARAM_INT);
                    $stmt->bindValue(':ementa', $conteudo, \PDO::PARAM_STR);
                    $stmt->bindValue(':created_at', time(), \PDO::PARAM_INT);
                    $stmt->execute();
                    $this->logService->log('criar', 'ementa', (int) $pdo->lastInsertId(), 'Ementa criada');
                }
            }
            Session::setFlash('flash', 'Ementa salva com sucesso.');
        } catch (\Throwable $e) {
            error_log('[EMENTA] Erro salvar: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao salvar ementa.');
        }

        $this->redirect('/admin/cursos/ementa?id_disciplina=' . $disciplinaId);
    }

    public function alternarEmenta(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $ementaId = (int) $this->input('id', 0);
        $disciplinaIdInput = (int) $this->input('id_disciplina', 0);
        $disciplinaId = 0;

        if ($ementaId <= 0) {
            Session::setFlash('flash', 'Ementa inválida.');
            $this->redirect('/admin/cursos');
            return;
        }

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare('SELECT id, id_disciplina, ativo FROM ementa WHERE id = :id LIMIT 1');
                $stmt->bindValue(':id', $ementaId, \PDO::PARAM_INT);
                $stmt->execute();
                $row = $stmt->fetch() ?: null;

                if ($row) {
                    $disciplinaId = (int) ($row['id_disciplina'] ?? 0);
                    $novoAtivo = (int) ($row['ativo'] ?? 1) === 1 ? 0 : 1;

                    $stmt = $pdo->prepare('UPDATE ementa SET ativo = :ativo WHERE id = :id');
                    $stmt->bindValue(':ativo', $novoAtivo, \PDO::PARAM_INT);
                    $stmt->bindValue(':id', $ementaId, \PDO::PARAM_INT);
                    $stmt->execute();

                    $this->logService->log('atualizar', 'ementa', $ementaId, $novoAtivo === 1 ? 'Ementa ativada' : 'Ementa inativada');
                    Session::setFlash('flash', $novoAtivo === 1 ? 'Ementa ativada com sucesso.' : 'Ementa inativada com sucesso.');
                } else {
                    Session::setFlash('flash', 'Ementa não encontrada.');
                }
            } else {
                Session::setFlash('flash', 'Sem conexão com o banco de dados.');
            }
        } catch (\Throwable $e) {
            error_log('[EMENTA] Erro ao alternar ativo: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao alterar o status da ementa.');
        }

        if ($disciplinaId <= 0) {
            $disciplinaId = $disciplinaIdInput;
        }

        $this->redirect('/admin/cursos/ementa?id_disciplina=' . ($disciplinaId > 0 ? $disciplinaId : 0));
    }

    public function alternarBolsa(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) $this->input('id', 0);
        if ($cursoId <= 0) {
            Session::setFlash('flash', 'Curso inválido.');
            $this->redirect('/admin/cursos');
            return;
        }

        $bolsa = (int) $this->input('bolsa', 0) === 1 ? 1 : 0;

        try {
            $pdo = \App\Core\Database::connection();
            if ($pdo instanceof \PDO) {
                $stmt = $pdo->prepare('UPDATE cursos SET bolsa = :bolsa WHERE id = :id');
                $stmt->bindValue(':bolsa', $bolsa, \PDO::PARAM_INT);
                $stmt->bindValue(':id', $cursoId, \PDO::PARAM_INT);
                $stmt->execute();

                $this->logService->log('atualizar', 'curso', $cursoId, $bolsa === 1 ? 'Bolsa de Estudos exibida' : 'Bolsa de Estudos ocultada');
                Session::setFlash('flash', $bolsa === 1 ? 'Bolsa de Estudos disponível para exibição.' : 'Bolsa de Estudos ocultada.');
            } else {
                Session::setFlash('flash', 'Sem conexão com o banco de dados.');
            }
        } catch (\Throwable $e) {
            error_log('[CURSO] Erro ao alternar bolsa: ' . $e->getMessage());
            Session::setFlash('flash', 'Erro ao alterar a exibição da Bolsa de Estudos.');
        }

        $this->redirect('/admin/cursos/show?id=' . $cursoId);
    }

    public function detalhes(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $id = (int) ($_GET['id'] ?? 0);
        $course = $this->cursoService->findCurso($id);

        if (!$course) {
            Session::setFlash('flash', 'Curso nao encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $detalhe = $this->cursoService->findDetalheByCurso($id);

        $this->render('pages/admin/cursos/detalhes', [
            'title' => 'Detalhes do Curso - ' . ($course['nome'] ?? ''),
            'currentRoute' => '/admin/cursos/detalhes',
            'course' => $course,
            'detalhe' => $detalhe,
        ], 'admin');
    }

    public function salvarDetalhe(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursoId = (int) $this->input('curso_id', 0);
        $detalheId = (int) $this->input('detalhe_id', 0);

        // O conteúdo do CKEditor é enviado em base64 (campo detalhe_b64) para não
        // ser bloqueado pelo ModSecurity (406 Not Acceptable) ao conter HTML.
        $detalheB64 = (string) $this->input('detalhe_b64', '');
        if ($detalheB64 !== '') {
            $decodificado = base64_decode(strtr($detalheB64, ' ', '+'), false);
            $detalheTexto = is_string($decodificado) ? $decodificado : '';
        } else {
            $detalheTexto = (string) $this->input('detalhe', '');
        }

        if ($cursoId <= 0) {
            Session::setFlash('flash', 'Curso inválido.');
            $this->redirect('/admin/cursos');
            return;
        }

        $payload = [
            'id_curso' => $cursoId,
            'detalhe' => $detalheTexto,
            'ativo' => 1,
        ];

        if ($detalheId > 0) {
            $this->cursoService->atualizarDetalhe($detalheId, $payload);
            $this->logService->log('atualizar', 'detalhe', $detalheId, "Detalhe atualizado para o curso #$cursoId");
            Session::setFlash('flash', 'Detalhe atualizado com sucesso.');
        } else {
            $novoId = $this->cursoService->salvarDetalhe($payload);
            $this->logService->log('criar', 'detalhe', $novoId, "Detalhe criado para o curso #$cursoId");
            Session::setFlash('flash', 'Detalhe criado com sucesso.');
        }

        $this->redirect('/admin/cursos');
    }

    public function uploadForm(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $id = (int) ($_GET['id'] ?? 0);
        $course = $this->cursoService->findCurso($id);

        if (!$course) {
            Session::setFlash('flash', 'Curso nao encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $this->render('pages/admin/cursos/upload', [
            'title' => 'Upload Imagem - ' . ($course['nome'] ?? ''),
            'currentRoute' => '/admin/cursos/upload',
            'course' => $course,
        ], 'admin');
    }

    public function uploadImagem(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $id = (int) ($this->input('id', 0) ?: ($_GET['id'] ?? 0));
        $curso = $this->cursoService->findCurso($id);

        if (!$curso) {
            Session::setFlash('flash', 'Curso nao encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $file = $_FILES['imagem_card'] ?? null;

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            Session::setFlash('flash', 'Erro ao enviar o arquivo.');
            $this->redirect('/admin/cursos/upload?id=' . $id);
            return;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($ext, $allowed, true)) {
            Session::setFlash('flash', 'Formato nao permitido. Use jpg, png, gif ou webp.');
            $this->redirect('/admin/cursos/upload?id=' . $id);
            return;
        }

        $slug = trim((string) ($curso['slug'] ?? ''));
        if ($slug === '') {
            $slug = CursoService::slugify((string) ($curso['nome'] ?? 'curso'));
        }
        $filename = $slug . '-' . $id . '.' . $ext;

        $destDir = dirname(__DIR__, 3) . '/public/assets/img/cursos';
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $destPath = $destDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            Session::setFlash('flash', 'Falha ao salvar a imagem.');
            $this->redirect('/admin/cursos/upload?id=' . $id);
            return;
        }

        $this->cursoService->atualizarImagem($id, 'assets/img/cursos/' . $filename);
        $this->logService->log('upload_imagem', 'curso', $id, "Imagem do card enviada: $filename");
        Session::setFlash('flash', 'Imagem do card atualizada com sucesso.');
        $this->redirect('/admin/cursos');
    }

    public function excluirImagemCard(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
            return;
        }

        $id = (int) ($this->input('id', 0) ?: ($_GET['id'] ?? 0));
        $curso = $this->cursoService->findCurso($id);
        if (!$curso) {
            Session::setFlash('flash', 'Curso não encontrado.');
            $this->redirect('/admin/cursos');
            return;
        }

        $imagem = (string) ($curso['imagem_card'] ?? '');
        if ($imagem !== '') {
            $caminho = dirname(__DIR__, 3) . '/public/' . ltrim($imagem, '/');
            if (is_file($caminho)) {
                @unlink($caminho);
            }
            $this->cursoService->atualizarImagem($id, '');
            $this->logService->log('excluir_imagem', 'curso', $id, "Imagem do card excluída: $imagem");
        }

        Session::setFlash('flash', 'Imagem do card excluída com sucesso.');
        $this->redirect('/admin/cursos/upload?id=' . $id);
    }

    public function definirValor(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $idCurso = (int) ($_GET['id'] ?? 0);
        $curso = $this->cursoService->findCurso($idCurso);

        if (!$curso) {
            Session::setFlash('flash', 'Curso não encontrado.');
            $this->redirect('/admin/cursos');
        }

        $pagamentos = $this->pagamentoService->listarPorCurso($idCurso);

        $this->render('pages/admin/cursos/definir_valor', [
            'title' => 'Pagamento — ' . ($curso['nome'] ?? ''),
            'currentRoute' => '/admin/cursos',
            'curso' => $curso,
            'pagamentos' => $pagamentos,
        ], 'admin');
    }

    public function salvarPagamento(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $idCurso = (int) $this->input('id_curso', 0);
        $curso = $this->cursoService->findCurso($idCurso);

        if (!$curso) {
            Session::setFlash('flash', 'Curso não encontrado.');
            $this->redirect('/admin/cursos');
        }

        $idPagamento = (int) $this->input('id', 0);
        $descricao = trim((string) $this->input('descricao', ''));
        $tipo = (string) $this->input('tipo', '');
        $parcelas = max(1, (int) $this->input('parcelas', 1));
        $valor = (float) str_replace(',', '.', (string) $this->input('valor', '0'));
        $descontoPercentual = max(0.0, min(100.0, (float) str_replace(',', '.', (string) $this->input('desconto_percentual', '0'))));
        $descontoDataLimite = trim((string) $this->input('desconto_data_limite', ''));
        $ativo = (string) $this->input('ativo', '1');

        if ($descontoDataLimite !== '' && \DateTime::createFromFormat('Y-m-d', $descontoDataLimite) === false) {
            $descontoDataLimite = '';
        }

        if ($descricao === '') {
            Session::setFlash('flash', 'Informe a descrição.');
            $this->redirect('/admin/cursos/definir-valor?id=' . $idCurso);
        }

        $result = $this->pagamentoService->salvar([
            'id' => $idPagamento,
            'id_curso' => $idCurso,
            'descricao' => $descricao,
            'tipo' => $tipo,
            'parcelas' => $parcelas,
            'valor' => $valor,
            'desconto_percentual' => $descontoPercentual,
            'desconto_data_limite' => $descontoDataLimite !== '' ? $descontoDataLimite : null,
            'ativo' => $ativo,
        ]);

        if ($result <= 0) {
            Session::setFlash('flash', 'Erro ao salvar forma de pagamento.');
            $this->redirect('/admin/cursos/definir-valor?id=' . $idCurso);
        }

        $this->logService->log($idPagamento > 0 ? 'atualizar' : 'criar', 'cursos_pagamento', $result, ($idPagamento > 0 ? 'Pagamento atualizado' : 'Pagamento criado') . ' para o curso #' . $idCurso);
        Session::setFlash('flash', 'Forma de pagamento salva com sucesso.');
        $this->redirect('/admin/cursos/definir-valor?id=' . $idCurso);
    }

    public function cursosTurma(): void
    {
        if (!$this->isStaff()) {
            Session::setFlash('flash', 'Acesso negado.');
            $this->redirect('/admin/login');
        }

        $cursosTurmas = $this->cursoService->listarCursosTurmas();

        $this->render('pages/admin/cursos/cursos_turma', [
            'title' => 'Cursos-turma',
            'currentRoute' => '/admin/cursos/cursos-turma',
            'cursosTurmas' => $cursosTurmas,
        ], 'admin');
    }

    private function normalizeAtivo(string $value): int
    {
        $normalized = strtoupper(trim($value));
        return $normalized === 'N' || $normalized === '0' ? 0 : 1;
    }

    private function normalizeConfirmado(string $value): int
    {
        $normalized = strtoupper(trim($value));
        return $normalized === 'S' || $normalized === '1' ? 1 : 0;
    }

    private function normalizeExibirHome(string $value): int
    {
        $normalized = strtoupper(trim($value));
        return $normalized === 'S' || $normalized === '1' ? 1 : 0;
    }

    private function isStaff(): bool
    {
        return (new \App\Services\AuthService())->isStaff();
    }
}
