<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AvaliacaoRepository;

final class AvaliacaoService
{
    public function __construct(
        private readonly AvaliacaoRepository $repository = new AvaliacaoRepository(),
    ) {
    }

    public function listar(): array
    {
        return $this->repository->listar();
    }

    public function cursos(): array
    {
        return $this->repository->cursos();
    }

    public function disciplinasPorCurso(int $idCurso): array
    {
        return $this->repository->disciplinasPorCurso($idCurso);
    }

    public function find(int $id): ?array
    {
        return $this->repository->findById($id);
    }

    public function salvar(int $idCurso, int $idDisciplina): int
    {
        if ($idCurso <= 0 || $idDisciplina <= 0) {
            return 0;
        }

        $disciplinaPertenceAoCurso = false;
        foreach ($this->repository->disciplinasPorCurso($idCurso) as $disciplina) {
            if ((int) ($disciplina['id'] ?? 0) === $idDisciplina) {
                $disciplinaPertenceAoCurso = true;
                break;
            }
        }

        if (!$disciplinaPertenceAoCurso) {
            return 0;
        }

        return $this->repository->inserir($idCurso, $idDisciplina);
    }

    public function alunosPorCurso(int $idCurso): array
    {
        return $this->repository->alunosPorCurso($idCurso);
    }

    public function alunoPertenceAoCurso(int $idCurso, int $idAluno): bool
    {
        foreach ($this->repository->alunosPorCurso($idCurso) as $aluno) {
            if ((int) ($aluno['id'] ?? 0) === $idAluno) {
                return true;
            }
        }

        return false;
    }

    public function salvarNota(
        int $idAvaliacao,
        int $idAluno,
        float $nota1,
        ?float $nota2 = null,
        ?float $nota3 = null
    ): int {
        if ($idAvaliacao <= 0 || $idAluno <= 0) {
            return 0;
        }

        return $this->repository->salvarNota($idAvaliacao, $idAluno, $nota1, $nota2, $nota3);
    }

    public function alunosComNotas(int $idAvaliacao): array
    {
        return $this->repository->alunosComNotas($idAvaliacao);
    }

    public function listarDoAluno(int $idAluno): array
    {
        return $this->repository->listarDoAluno($idAluno);
    }

    public function criterio(int $idAvaliacao): ?int
    {
        return $this->repository->criterioPorAvaliacao($idAvaliacao);
    }

    public function salvarCriterio(int $idAvaliacao, int $criterio): int
    {
        return $this->repository->salvarCriterio($idAvaliacao, $criterio);
    }

    public function lastError(): ?string
    {
        return $this->repository->lastError();
    }
}
