<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DisciplinaObsRepository;

final class DisciplinaObsService
{
    public function __construct(
        private readonly DisciplinaObsRepository $repository = new DisciplinaObsRepository(),
    ) {
    }

    public function listar(): array
    {
        return $this->repository->listar();
    }

    public function find(int $id): ?array
    {
        return $this->repository->findById($id);
    }

    public function salvar(int $id, string $observacao, string $icone): int
    {
        return $this->repository->salvar($id, trim($observacao), trim($icone));
    }

    public function lastError(): ?string
    {
        return $this->repository->lastError();
    }
}
