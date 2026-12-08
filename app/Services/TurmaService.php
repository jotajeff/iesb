<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\TurmaRepository;

final class TurmaService
{
    public function __construct(
        private readonly TurmaRepository $repository = new TurmaRepository(),
    ) {
    }

    public function turmas(int $limit = 200, ?int $ativo = null): array
    {
        return $this->repository->list($limit, $ativo);
    }

    public function turmasAtivas(int $limit = 500): array
    {
        return $this->repository->listAtivas($limit);
    }

    public function turmasDoProfessor(int $professorId, int $limit = 200, ?int $ativo = null): array
    {
        return $this->repository->listForProfessor($professorId, $limit, $ativo);
    }

    public function matriculasAtivas(string $nome = ''): array
    {
        return $this->repository->listMatriculasAtivas($nome);
    }

    public function matriculasAtivasDoProfessor(int $professorId, string $nome = ''): array
    {
        return $this->repository->listMatriculasAtivasForProfessor($professorId, $nome);
    }

    public function professorPodeAcessarTurma(int $professorId, int $turmaId): bool
    {
        return $this->repository->professorCanAccessTurma($professorId, $turmaId);
    }

    public function findTurma(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        return $this->repository->findById($id);
    }

    public function findMatricula(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        return $this->repository->findMatriculaById($id);
    }

    public function criarTurma(string $nome, int $curso, string $dataInicio, int $ativo = 0, ?int $idEstrutura = null): int
    {
        $payload = [
            'nome' => trim($nome),
            'id_curso' => $curso > 0 ? $curso : null,
            'id_estrutura' => $idEstrutura,
            'data_inicio' => $dataInicio,
            'ativo' => $ativo ? 1 : 0,
        ];
        return $this->repository->save($payload);
    }

    public function atualizarTurma(int $id, string $nome, int $curso, string $dataInicio, int $ativo = 0, ?int $idEstrutura = null): void
    {
        $payload = [
            'id' => $id,
            'nome' => trim($nome),
            'id_curso' => $curso > 0 ? $curso : null,
            'id_estrutura' => $idEstrutura,
            'data_inicio' => $dataInicio,
            'ativo' => $ativo ? 1 : 0,
        ];
        $this->repository->save($payload);
    }

    public function trocaHistorico(int $limit = 200): array
    {
        return $this->repository->listTrocaHistorico($limit);
    }

    public function transferirMatricula(int $idMatricula, int $idTurmaDestino, string $motivo): bool
    {
        return $this->repository->transferirMatricula($idMatricula, $idTurmaDestino, $motivo);
    }

    public function turmasDoCurso(int $idCurso): array
    {
        return $this->repository->listByCurso($idCurso);
    }

    public function inscritosPorTurma(int $idTurma): array
    {
        return $this->repository->listInscritosPorTurma($idTurma);
    }
}
