<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Services\AuthService;
use App\Services\AvaliacaoService;
use App\Services\LogService;
use App\Support\Session;

final class AvaliacaoController extends Controller
{
    private const ROTA = '/admin/avaliacoes';

    private AvaliacaoService $service;
    private AuthService $auth;
    private LogService $logService;

    public function __construct()
    {
        $this->service = new AvaliacaoService();
        $this->auth = new AuthService();
        $this->logService = new LogService();
    }

    public function index(): void
    {
        $this->guard('consultar');

        $this->render('pages/admin/avaliacao/index', [
            'title' => 'Avaliações',
            'currentRoute' => self::ROTA,
            'avaliacoes' => $this->service->listar(),
            'podeInserir' => $this->auth->hasPermission(self::ROTA, 'inserir'),
        ], 'admin');
    }

    public function novo(): void
    {
        $this->guard('inserir');

        $this->render('pages/admin/avaliacao/novo', [
            'title' => 'Nova Avaliação',
            'currentRoute' => self::ROTA,
            'cursos' => $this->service->cursos(),
        ], 'admin');
    }

    public function ajaxDisciplinas(): void
    {
        if (!$this->auth->hasPermission(self::ROTA, 'inserir')) {
            $this->json(['erro' => 'Acesso negado.'], 403);
            return;
        }

        $idCurso = (int) ($_GET['id_curso'] ?? 0);

        $this->json($this->service->disciplinasPorCurso($idCurso));
    }

    public function lancar(): void
    {
        $this->guard('consultar');

        $avaliacao = $this->buscarAvaliacao((int) ($_GET['id'] ?? 0));
        if ($avaliacao === null) {
            return;
        }

        $this->render('pages/admin/avaliacao/lancar', [
            'title' => 'Lançar Notas',
            'currentRoute' => self::ROTA,
            'avaliacao' => $avaliacao,
            'alunos' => $this->service->alunosComNotas((int) ($avaliacao['id'] ?? 0)),
        ], 'admin');
    }

    public function salvarNotas(): void
    {
        $this->guard('inserir');

        $idAvaliacao = (int) $this->input('id_avaliacao', 0);
        $idAluno = (int) $this->input('id_aluno', 0);
        $nota1 = $this->parseNota($this->input('nota_1', null));
        $nota2 = $this->parseNota($this->input('nota_2', null));

        $avaliacao = $this->buscarAvaliacao($idAvaliacao);
        if ($avaliacao === null) {
            return;
        }

        $redirect = self::ROTA . '/' . $idAvaliacao . '/lancar';

        if ($idAluno <= 0) {
            Session::setFlash('flash', 'Selecione o aluno.');
            $this->redirect($redirect);
            return;
        }

        if ($nota1 === null || $nota1 < 0 || $nota1 > 10 || ($nota2 !== null && ($nota2 < 0 || $nota2 > 10))) {
            Session::setFlash('flash', 'Informe a nota 1 e, se for o caso, a nota 2 entre 0 e 10.');
            $this->redirect($redirect);
            return;
        }

        if (!$this->service->alunoPertenceAoCurso((int) ($avaliacao['id_curso'] ?? 0), $idAluno)) {
            Session::setFlash('flash', 'O aluno selecionado não pertence ao curso desta avaliação.');
            $this->redirect($redirect);
            return;
        }

        $idNota = $this->service->salvarNota($idAvaliacao, $idAluno, $nota1, $nota2);

        if ($idNota <= 0) {
            $erro = $this->service->lastError();
            Session::setFlash(
                'flash',
                $erro !== null && $erro !== ''
                    ? 'Erro ao salvar as notas: ' . $erro
                    : 'Não foi possível salvar as notas.'
            );
            $this->redirect($redirect);
            return;
        }

        $this->logService->log('criar', 'avaliacao_notas', $idNota, 'Notas lançadas para o aluno ' . $idAluno . '.');

        Session::setFlash('flash', 'Notas lançadas com sucesso.');
        $this->redirect($redirect);
    }

    public function notas(): void
    {
        $this->guard('consultar');

        $avaliacao = $this->buscarAvaliacao((int) ($_GET['id'] ?? 0));
        if ($avaliacao === null) {
            return;
        }

        $this->render('pages/admin/avaliacao/notas', [
            'title' => 'Notas dos Alunos',
            'currentRoute' => self::ROTA,
            'avaliacao' => $avaliacao,
            'alunos' => $this->service->alunosComNotas((int) ($avaliacao['id'] ?? 0)),
        ], 'admin');
    }

    private function buscarAvaliacao(int $id): ?array
    {
        if ($id <= 0) {
            Session::setFlash('flash', 'Avaliação inválida.');
            $this->redirect(self::ROTA);
            return null;
        }

        $avaliacao = $this->service->find($id);
        if ($avaliacao === null) {
            Session::setFlash('flash', 'Avaliação não encontrada.');
            $this->redirect(self::ROTA);
            return null;
        }

        return $avaliacao;
    }

    public function salvar(): void
    {
        $id = (int) $this->input('id', 0);
        $this->guard($id > 0 ? 'editar' : 'inserir');

        $idCurso = (int) $this->input('id_curso', 0);
        $idDisciplina = (int) $this->input('id_disciplina', 0);

        if ($idCurso <= 0 || $idDisciplina <= 0) {
            Session::setFlash('flash', 'Selecione o curso e a disciplina.');
            $this->redirect(self::ROTA . '/novo');
            return;
        }

        $idAvaliacao = $this->service->salvar($idCurso, $idDisciplina);

        if ($idAvaliacao <= 0) {
            $erro = $this->service->lastError();
            Session::setFlash(
                'flash',
                $erro !== null && $erro !== ''
                    ? 'Erro ao salvar a avaliação: ' . $erro
                    : 'Não foi possível salvar a avaliação. Verifique se a disciplina pertence ao curso selecionado.'
            );
            $this->redirect(self::ROTA . '/novo');
            return;
        }

        $this->logService->log('criar', 'avaliacao', $idAvaliacao, 'Avaliação criada.');

        Session::setFlash('flash', 'Avaliação criada com sucesso.');
        $this->redirect(self::ROTA);
    }

    private function parseNota(mixed $valor): ?float
    {
        if ($valor === null) {
            return null;
        }

        $valor = trim((string) $valor);
        if ($valor === '') {
            return null;
        }

        $valor = str_replace(',', '.', $valor);
        if (!is_numeric($valor)) {
            return null;
        }

        return round((float) $valor, 1);
    }

    private function guard(string $acao): void
    {
        if ($this->auth->hasPermission(self::ROTA, $acao)) {
            return;
        }

        Session::setFlash('flash', 'Acesso negado.');
        $this->redirect('/admin/login');
    }
}
