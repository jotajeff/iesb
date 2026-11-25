<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Services\AuthService;
use App\Services\DisciplinaObsService;
use App\Services\LogService;
use App\Support\Session;

final class DisciplinaObsController extends Controller
{
    private const ROTA = '/admin/config/disciplina-obs';

    private DisciplinaObsService $service;
    private AuthService $auth;
    private LogService $logService;

    public function __construct()
    {
        $this->service = new DisciplinaObsService();
        $this->auth = new AuthService();
        $this->logService = new LogService();
    }

    public function index(): void
    {
        $this->guard('consultar');

        $this->render('pages/admin/config/disciplina_obs/index', [
            'title' => 'Observações de Disciplinas',
            'currentRoute' => self::ROTA,
            'observacoes' => $this->service->listar(),
            'podeInserir' => $this->auth->hasPermission(self::ROTA, 'inserir'),
            'podeEditar' => $this->auth->hasPermission(self::ROTA, 'editar'),
        ], 'admin');
    }

    public function editar(): void
    {
        // Aceita tanto a URL legada /editar?id=1 quanto a URL canônica
        // /editar/1, sem depender da injeção de parâmetros do Router.
        $id = $this->requestId();
        $this->guard($id > 0 ? 'editar' : 'inserir');

        $item = $id > 0 ? $this->service->find($id) : null;

        if ($id > 0 && $item === null) {
            $erro = $this->service->lastError();
            Session::setFlash(
                'flash',
                $erro !== null && $erro !== ''
                    ? 'Erro ao buscar a observação: ' . $erro
                    : 'Observação não encontrada.'
            );
            $this->redirect(self::ROTA);
            return;
        }

        $this->render('pages/admin/config/disciplina_obs/editar', [
            'title' => $id > 0 ? 'Editar Observação' : 'Nova Observação',
            'currentRoute' => self::ROTA,
            'item' => $item,
        ], 'admin');
    }

    public function salvar(): void
    {
        $id = (int) $this->input('id', 0);
        $this->guard($id > 0 ? 'editar' : 'inserir');

        $observacao = preg_replace('/\s+/', ' ', trim((string) $this->input('observacao', ''))) ?? '';
        $icone = trim((string) $this->input('icone', ''));

        if ($observacao === '' || mb_strlen($observacao) > 50) {
            Session::setFlash('flash', 'Informe uma observação com até 50 caracteres.');
            $this->redirectForm($id);
            return;
        }

        if ($icone === '' || mb_strlen($icone) > 50) {
            Session::setFlash('flash', 'Informe um ícone com até 50 caracteres.');
            $this->redirectForm($id);
            return;
        }

        $salvoId = $this->service->salvar($id, $observacao, $icone);

        if ($salvoId <= 0) {
            $erro = $this->service->lastError();
            Session::setFlash(
                'flash',
                $erro !== null && $erro !== ''
                    ? 'Erro ao salvar a observação: ' . $erro
                    : 'Erro ao salvar a observação.'
            );
            $this->redirectForm($id);
            return;
        }

        $acao = $id > 0 ? 'atualizar' : 'criar';
        $descricao = ($id > 0 ? 'Observação atualizada: ' : 'Observação criada: ') . $observacao;
        $this->logService->log($acao, 'disciplina_obs', $salvoId, $descricao);

        Session::setFlash('flash', $id > 0 ? 'Observação atualizada com sucesso.' : 'Observação criada com sucesso.');
        $this->redirect(self::ROTA);
    }

    private function guard(string $acao): void
    {
        if ($this->auth->hasPermission(self::ROTA, $acao)) {
            return;
        }

        Session::setFlash('flash', 'Acesso negado.');
        $this->redirect('/admin/login');
    }

    private function redirectForm(int $id): void
    {
        $this->redirect($id > 0 ? self::ROTA . '/editar?id=' . $id : self::ROTA . '/novo');
    }

    private function requestId(): int
    {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            return $id;
        }

        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if (preg_match('#/admin/config/disciplina-obs/editar/(\d+)$#', $path, $matches) === 1) {
            return (int) $matches[1];
        }

        return 0;
    }
}
