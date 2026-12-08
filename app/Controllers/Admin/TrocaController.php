<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Services\AlunoService;
use App\Services\AuthService;
use App\Services\LogService;
use App\Services\TurmaService;
use App\Support\Session;

final class TrocaController extends Controller
{
    public function __construct(
        private readonly TurmaService $turmaService = new TurmaService(),
        private readonly AlunoService $alunoService = new AlunoService(),
        private readonly AuthService $authService = new AuthService(),
        private readonly LogService $logService = new LogService(),
    ) {
    }

    public function index(): void
    {
        $this->guard();

        $this->render('pages/admin/troca/index', [
            'title' => 'Troca de Turmas',
            'currentRoute' => '/admin/troca',
            'matriculas' => $this->turmaService->matriculasAtivas(),
            'turmas' => $this->turmaService->turmasAtivas(500),
            'trocas' => $this->turmaService->trocaHistorico(500),
        ], 'admin');
    }

    public function salvar(): void
    {
        $this->guard();

        $idMatricula = (int) $this->input('id_matricula', 0);
        $idTurmaDestino = (int) $this->input('id_turma_destino', 0);
        $motivo = preg_replace('/\s+/', ' ', trim((string) $this->input('motivo', ''))) ?? '';

        if ($idMatricula <= 0 || $idTurmaDestino <= 0) {
            $this->falhar('Selecione o aluno/matrícula e a turma de destino.');
            return;
        }

        if ($motivo === '' || mb_strlen($motivo) > 100) {
            $this->falhar('Informe o motivo da troca com até 100 caracteres.');
            return;
        }

        $matricula = $this->alunoService->findMatriculaById($idMatricula);

        if (!is_array($matricula) || (int) ($matricula['ativo'] ?? 0) !== 1) {
            $this->falhar('Matrícula ativa não encontrada.');
            return;
        }

        $idAluno = (int) ($matricula['id_aluno'] ?? 0);
        $idTurmaOrigem = (int) ($matricula['id_turma'] ?? 0);

        if ($idTurmaOrigem === $idTurmaDestino) {
            $this->falhar('A turma de destino deve ser diferente da turma atual.');
            return;
        }

        $turmaDestino = $this->turmaService->findTurma($idTurmaDestino);

        if (!is_array($turmaDestino) || (int) ($turmaDestino['ativo'] ?? 0) !== 1) {
            $this->falhar('Turma de destino não encontrada ou inativa.');
            return;
        }

        if ($this->alunoService->matriculaJaExiste($idAluno, $idTurmaDestino)) {
            $this->falhar('O aluno já possui matrícula ativa na turma de destino.');
            return;
        }

        if (!$this->turmaService->transferirMatricula($idMatricula, $idTurmaDestino, $motivo)) {
            $this->falhar('Não foi possível concluir a troca de turma.');
            return;
        }

        $descricao = 'Troca de turma: ' . (string) ($matricula['aluno_nome'] ?? ('aluno #' . $idAluno))
            . ' (' . (string) ($matricula['curso_nome'] ?? '-') . ' / ' . (string) ($matricula['turma_nome'] ?? '-') . ')'
            . ' -> ' . (string) ($turmaDestino['curso_nome'] ?? '-') . ' / ' . (string) ($turmaDestino['nome'] ?? '-');

        $this->logService->log('atualizar', 'matricula', $idMatricula, $descricao);

        Session::setFlash('flash', 'Troca de turma realizada com sucesso.');
        $this->redirect('/admin/troca');
    }

    private function guard(): void
    {
        if ($this->authService->isStaff()) {
            return;
        }

        Session::setFlash('flash', 'Faça login para acessar a troca de turmas.');
        $this->redirect('/admin/login');
    }

    private function falhar(string $mensagem): void
    {
        Session::setFlash('flash', $mensagem);
        $this->redirect('/admin/troca');
    }
}
