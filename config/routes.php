<?php

declare(strict_types=1);

use App\Controllers\Admin\AlunoController;
use App\Controllers\Admin\ConfigController;
use App\Controllers\Admin\CursoController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\TarefaController;
use App\Controllers\Admin\TurmaController;
use App\Controllers\Admin\TrocaController;
use App\Controllers\Admin\ProfessorController;
use App\Controllers\Admin\UsuarioController;
use App\Controllers\Admin\VisitaController;
use App\Controllers\Admin\NoticiaController;
use App\Controllers\Admin\NotificacaoController;
use App\Controllers\Admin\AsaasController;
use App\Controllers\Admin\PreInscricaoController;
use App\Controllers\Admin\SessaoController;
use App\Controllers\Admin\TipoDocumentoController;
use App\Controllers\Admin\FuncaoController;
use App\Controllers\Admin\StorageController;
use App\Controllers\Admin\AcademicoController;
use App\Controllers\Admin\PermissaoController;
use App\Controllers\Admin\BannerAlunoController;
use App\Controllers\Admin\ChamadaController;
use App\Controllers\Admin\MaterialController;
use App\Controllers\Admin\DocumentoController;
use App\Controllers\Admin\DisciplinaObsController;
use App\Controllers\Admin\LeadController;
use App\Controllers\Admin\ProtocoloController as AdminProtocoloController;
use App\Controllers\Admin\RecursoAulaController;
use App\Controllers\Admin\AvaliacaoController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\FinanceiroController;
use App\Controllers\StudentController;
use App\Controllers\ProtocoloController;
use App\Controllers\ApiController;
use App\Core\Router;

return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/home', [HomeController::class, 'index']);
    $router->post('/leads', [HomeController::class, 'salvarLead']);
    $router->get('/sobre', [PageController::class, 'sobre']);
    $router->get('/cursos', [PageController::class, 'cursos']);
    $router->get('/cursos/{slug}', [PageController::class, 'cursos']);
    $router->get('/curso/{slug}', [PageController::class, 'cursoDetalhe']);
    $router->get('/curso/{slug}/inscricao', [PageController::class, 'inscricao']);
    $router->post('/inscricao/salvar', [PageController::class, 'salvarInscricao']);
    $router->get('/eventos', [PageController::class, 'eventos']);
    $router->get('/parcerias', [PageController::class, 'parcerias']);
    $router->get('/noticias', [PageController::class, 'noticias']);
    $router->get('/noticias/{slug}', [PageController::class, 'noticias']);
    $router->get('/privacidade', [PageController::class, 'privacidade']);
    $router->get('/sitemap.xml', [PageController::class, 'sitemap']);
    $router->get('/pre-inscricao', [PageController::class, 'preInscricao']);
    $router->post('/pre-inscricao', [PageController::class, 'enviarPreInscricao']);

    $router->get('/financeiro/parcela/{id}', [FinanceiroController::class, 'parcela']);
    $router->post('/financeiro/parcela/{id}/continuar', [FinanceiroController::class, 'continuarParcela']);
    $router->get('/financeiro/{token}', [FinanceiroController::class, 'portal']);
    $router->post('/financeiro/{token}/continuar', [FinanceiroController::class, 'continuar']);

    $router->get('/admin/login', [AuthController::class, 'adminLoginForm']);
    $router->post('/admin/login', [AuthController::class, 'adminLogin']);
    $router->get('/admin/solicitar-redefinicao', [AuthController::class, 'mostrarSolicitarRedefinicaoStaff']);
    $router->post('/admin/solicitar-redefinicao', [AuthController::class, 'solicitarRedefinicaoStaff']);
    $router->get('/admin/redefinir-senha', [AuthController::class, 'mostrarRedefinirSenhaStaff']);
    $router->post('/admin/redefinir-senha', [AuthController::class, 'redefinirSenhaStaff']);

    $router->get('/admin', [DashboardController::class, 'index']);
    $router->get('/admin/dashboard', [DashboardController::class, 'index']);
    $router->get('/admin/logs', [DashboardController::class, 'logs']);
    $router->get('/admin/logs/recursos', [RecursoAulaController::class, 'index']);
    $router->get('/admin/logs/recursos/aluno', [RecursoAulaController::class, 'aluno']);
    $router->get('/admin/logs/recursos/ranking', [RecursoAulaController::class, 'ranking']);
    $router->get('/admin/dbase', [DashboardController::class, 'dbase']);
    $router->get('/admin/permissoes', [PermissaoController::class, 'index']);
    $router->post('/admin/permissoes/modulo/salvar', [PermissaoController::class, 'salvarModulo']);
    $router->post('/admin/permissoes/funcao/salvar', [PermissaoController::class, 'salvarFuncao']);
    $router->post('/admin/permissoes/salvar', [PermissaoController::class, 'salvarPermissoes']);
    $router->get('/admin/asaas', [AsaasController::class, 'index']);
    $router->get('/admin/asaas/webhook-test', [AsaasController::class, 'webhookTest']);
    $router->get('/admin/asaas/webhook-logs', [AsaasController::class, 'webhookLogs']);
    $router->get('/admin/asaas/webhook-log-detalhe', [AsaasController::class, 'webhookLogDetalhe']);

    $router->get('/admin/cursos', [CursoController::class, 'index']);
    $router->get('/admin/cursos/novo', [CursoController::class, 'novo']);
    $router->post('/admin/cursos/salvar', [CursoController::class, 'salvar']);
    $router->get('/admin/cursos/show', [CursoController::class, 'show']);
    $router->post('/admin/cursos/alternar-bolsa', [CursoController::class, 'alternarBolsa']);
    $router->get('/admin/cursos/editar', [CursoController::class, 'editar']);
    $router->get('/admin/cursos/edit', [CursoController::class, 'editar']);
    $router->get('/admin/cursos/edit.php', [CursoController::class, 'editar']);
    $router->post('/admin/cursos/atualizar', [CursoController::class, 'atualizar']);
    $router->get('/admin/cursos/upload', [CursoController::class, 'uploadForm']);
    $router->post('/admin/cursos/upload', [CursoController::class, 'uploadImagem']);
    $router->post('/admin/cursos/excluir-imagem', [CursoController::class, 'excluirImagemCard']);
    $router->get('/admin/cursos/detalhes', [CursoController::class, 'detalhes']);
    $router->post('/admin/cursos/detalhes/salvar', [CursoController::class, 'salvarDetalhe']);
    $router->get('/admin/cursos/disciplinas', [CursoController::class, 'disciplinas']);
    $router->post('/admin/cursos/salvar-disciplina', [CursoController::class, 'salvarDisciplina']);
    $router->get('/admin/cursos/importar-disciplinas', [CursoController::class, 'importarDisciplinas']);
    $router->post('/admin/cursos/importar-disciplinas', [CursoController::class, 'processarImportarDisciplinas']);
    $router->get('/admin/cursos/ementa', [CursoController::class, 'ementa']);
    $router->post('/admin/cursos/salvar-ementa', [CursoController::class, 'salvarEmenta']);
    $router->post('/admin/cursos/alternar-ementa', [CursoController::class, 'alternarEmenta']);
    $router->get('/admin/cursos/corpo-docente', [CursoController::class, 'corpoDocente']);
    $router->post('/admin/cursos/salvar-corpo-docente', [CursoController::class, 'salvarCorpoDocente']);
    $router->post('/admin/cursos/remover-corpo-docente', [CursoController::class, 'removerCorpoDocente']);
    $router->get('/admin/cursos/coordenador', [CursoController::class, 'coordenador']);
    $router->post('/admin/cursos/salvar-coordenador', [CursoController::class, 'salvarCoordenador']);
    $router->post('/admin/cursos/remover-coordenador', [CursoController::class, 'removerCoordenador']);
    $router->get('/admin/cursos/galeria', [CursoController::class, 'galeria']);
    $router->post('/admin/cursos/upload-galeria', [CursoController::class, 'uploadGaleria']);
    $router->post('/admin/cursos/deletar-galeria', [CursoController::class, 'deletarGaleria']);
    $router->get('/admin/cursos/definir-valor', [CursoController::class, 'definirValor']);
    $router->post('/admin/cursos/salvar-pagamento', [CursoController::class, 'salvarPagamento']);
    $router->get('/admin/cursos/cursos-turma', [CursoController::class, 'cursosTurma']);

    $router->get('/admin/academico/matrizes', [AcademicoController::class, 'matrizes']);
    $router->get('/admin/academico/modulos', [AcademicoController::class, 'modulos']);
    $router->get('/admin/academico/matrizes/form', [AcademicoController::class, 'matrizForm']);
    $router->post('/admin/academico/matrizes/salvar', [AcademicoController::class, 'salvarMatriz']);
    $router->get('/admin/academico/matrizes/detalhe', [AcademicoController::class, 'matrizDetalhe']);
    $router->post('/admin/academico/matrizes/desativar', [AcademicoController::class, 'desativarMatriz']);
    $router->post('/admin/academico/modulos/salvar', [AcademicoController::class, 'salvarModulo']);
    $router->post('/admin/academico/modulos/desativar', [AcademicoController::class, 'desativarModulo']);
    $router->post('/admin/academico/disciplinas/salvar', [AcademicoController::class, 'salvarDisciplinaDaMatriz']);
    $router->post('/admin/academico/disciplinas/salvar-lote', [AcademicoController::class, 'salvarDisciplinasEmLote']);
    $router->post('/admin/academico/disciplinas/desativar', [AcademicoController::class, 'desativarDisciplinaDaMatriz']);
    $router->get('/admin/academico/situacao', [AcademicoController::class, 'situacaoAcademica']);
    $router->post('/admin/academico/situacao/salvar', [AcademicoController::class, 'salvarSituacaoDisciplina']);

    $router->get('/admin/professores', [ProfessorController::class, 'index']);
    $router->get('/admin/professores/novo', [ProfessorController::class, 'novo']);
    $router->post('/admin/professores/salvar', [ProfessorController::class, 'salvar']);
    $router->get('/admin/professores/editar', [ProfessorController::class, 'editar']);
    $router->post('/admin/professores/atualizar', [ProfessorController::class, 'atualizar']);
    $router->get('/admin/professores/endereco', [ProfessorController::class, 'endereco']);
    $router->post('/admin/professores/salvar-endereco', [ProfessorController::class, 'salvarEndereco']);
    $router->get('/admin/professores/vincular', [ProfessorController::class, 'vincular']);
    $router->post('/admin/professores/salvar-vinculo', [ProfessorController::class, 'salvarVinculo']);
    $router->get('/admin/professores/buscar-cep', [ProfessorController::class, 'buscarCep']);
    $router->get('/admin/professores/perfil', [ProfessorController::class, 'perfil']);
    $router->get('/admin/professores/turmas', [ProfessorController::class, 'turmas']);
    $router->get('/admin/professores/social', [ProfessorController::class, 'social']);
    $router->post('/admin/professores/salvar-social', [ProfessorController::class, 'salvarSocial']);
    $router->post('/admin/professores/deletar-social', [ProfessorController::class, 'deletarSocial']);
    $router->get('/admin/professores/curriculo', [ProfessorController::class, 'curriculo']);
    $router->post('/admin/professores/salvar-curriculo', [ProfessorController::class, 'salvarCurriculo']);
    $router->get('/admin/professores/videos', [ProfessorController::class, 'videos']);
    $router->post('/admin/professores/salvar-video', [ProfessorController::class, 'salvarVideo']);
    $router->post('/admin/professores/deletar-video', [ProfessorController::class, 'deletarVideo']);
    $router->get('/admin/professores/drive', [ProfessorController::class, 'drive']);
    $router->post('/admin/professores/salvar-drive', [ProfessorController::class, 'salvarDrive']);
    $router->get('/admin/professores/fotos', [ProfessorController::class, 'fotos']);
    $router->post('/admin/professores/upload-foto', [ProfessorController::class, 'uploadFoto']);
    $router->post('/admin/professores/deletar-foto', [ProfessorController::class, 'deletarFoto']);
    $router->get('/admin/professores/detalhe', [ProfessorController::class, 'detalhe']);
    $router->get('/admin/professores/documentos', [ProfessorController::class, 'documentos']);
    $router->post('/admin/professores/documentos/enviar', [ProfessorController::class, 'uploadDocumento']);
    $router->get('/admin/professores/documentos/visualizar', [ProfessorController::class, 'visualizarDocumento']);
    $router->get('/admin/professores/documentos/baixar', [ProfessorController::class, 'baixarDocumento']);
    $router->post('/admin/professores/documentos/excluir', [ProfessorController::class, 'excluirDocumento']);

    $router->get('/admin/usuarios', [UsuarioController::class, 'index']);
    $router->get('/admin/usuarios/novo', [UsuarioController::class, 'novo']);
    $router->post('/admin/usuarios/salvar', [UsuarioController::class, 'salvar']);
    $router->get('/admin/usuarios/editar', [UsuarioController::class, 'editar']);
    $router->post('/admin/usuarios/atualizar', [UsuarioController::class, 'atualizar']);
    $router->get('/admin/usuarios/fotos', [UsuarioController::class, 'fotos']);
    $router->post('/admin/usuarios/upload-foto', [UsuarioController::class, 'uploadFoto']);
    $router->post('/admin/usuarios/deletar-foto', [UsuarioController::class, 'deletarFoto']);

    $router->get('/admin/alunos', [AlunoController::class, 'index']);
    $router->get('/admin/alunos/novo', [AlunoController::class, 'novo']);
    $router->get('/admin/alunos/editar', [AlunoController::class, 'editar']);
    $router->post('/admin/alunos/salvar', [AlunoController::class, 'salvar']);
    $router->post('/admin/alunos/atualizar', [AlunoController::class, 'atualizar']);
    $router->get('/admin/alunos/lote', [AlunoController::class, 'lote']);
    $router->post('/admin/alunos/lote/importar', [AlunoController::class, 'importarLote']);
    $router->get('/admin/alunos/show', [AlunoController::class, 'show']);
    $router->get('/admin/alunos/financeiro/manutencao', [AlunoController::class, 'financeiroManutencao']);
    $router->post('/admin/alunos/financeiro/manutencao/criar', [AlunoController::class, 'criarParcelasFinanceiro']);
    $router->get('/admin/alunos/matricula', [AlunoController::class, 'matricula']);
    $router->post('/admin/alunos/matricular', [AlunoController::class, 'matricular']);
    $router->get('/admin/alunos/troca-historico', [AlunoController::class, 'trocaHistorico']);
    $router->get('/admin/alunos/troca', [AlunoController::class, 'troca']);
    $router->post('/admin/alunos/trocar', [AlunoController::class, 'trocar']);
    $router->post('/admin/alunos/restaurar-senha', [AlunoController::class, 'restaurarSenha']);
    $router->post('/admin/alunos/matricula/cancelar', [AlunoController::class, 'cancelarMatricula']);
    $router->post('/admin/alunos/parcela/pagar', [AlunoController::class, 'lancarParcelaPaga']);
    $router->post('/admin/alunos/parcela/reagendar', [AlunoController::class, 'reagendarParcela']);
    $router->post('/admin/alunos/financeiro/manutencao/excluir', [AlunoController::class, 'excluirParcelasFinanceiro']);
    $router->post('/admin/alunos/financeiro/migrar-recorrencia', [AlunoController::class, 'migrarFinanceiroParaRecorrencia']);
    $router->post('/admin/alunos/financeiro/reenviar-link', [AlunoController::class, 'reenviarLinkFinanceiro']);
    $router->post('/admin/alunos/compartilhar-documento', [AlunoController::class, 'compartilharDocumento']);
    $router->post('/admin/alunos/upload-documento', [AlunoController::class, 'uploadDocumento']);
    $router->post('/admin/alunos/liberar-documentos', [AlunoController::class, 'liberarDocumentosPublicos']);

    $router->get('/admin/tarefas', [TarefaController::class, 'index']);
    $router->get('/admin/tarefas/lista', [TarefaController::class, 'lista']);
    $router->get('/admin/tarefas/novo', [TarefaController::class, 'novo']);
    $router->post('/admin/tarefas/salvar', [TarefaController::class, 'salvar']);
    $router->get('/admin/tarefas/show', [TarefaController::class, 'show']);
    $router->get('/admin/tarefas/editar', [TarefaController::class, 'editar']);
    $router->post('/admin/tarefas/atualizar', [TarefaController::class, 'atualizar']);
    $router->post('/admin/tarefas/comentario', [TarefaController::class, 'comentario']);

    $router->get('/admin/turmas', [TurmaController::class, 'index']);
    $router->get('/admin/turmas/geracao', [TurmaController::class, 'geracao']);
    $router->post('/admin/turmas/geracao/confirmar', [TurmaController::class, 'geracaoConfirmar']);
    $router->get('/admin/matriculas', [TurmaController::class, 'matriculas']);
    $router->get('/admin/matriculas/notificacao', [TurmaController::class, 'matriculasNotificacao']);
    $router->post('/admin/matriculas/notificacao/reenviar', [TurmaController::class, 'reenviarNotificacaoMatricula']);
    $router->get('/admin/turmas/show', [TurmaController::class, 'show']);
    $router->get('/admin/turmas/novo', [TurmaController::class, 'novo']);
    $router->get('/admin/turmas/editar', [TurmaController::class, 'editar']);
    $router->post('/admin/turmas/salvar', [TurmaController::class, 'salvar']);
    $router->post('/admin/turmas/atualizar', [TurmaController::class, 'atualizar']);
    $router->get('/admin/turmas/ver-video', [TurmaController::class, 'verVideo']);
    $router->get('/admin/turmas/ver-drive', [TurmaController::class, 'verDrive']);
    $router->post('/admin/turmas/disciplinas/salvar', [TurmaController::class, 'salvarDisciplinaTurma']);
    $router->post('/admin/turmas/disciplinas/desativar', [TurmaController::class, 'desativarDisciplinaTurma']);
    $router->post('/admin/turmas/modulos/professor', [TurmaController::class, 'vincularProfessorModulo']);
    $router->post('/admin/turmas/disciplinas-matricula/salvar', [TurmaController::class, 'salvarDisciplinasMatricula']);

    $router->get('/admin/troca', [TrocaController::class, 'index']);
    $router->post('/admin/troca/trocar', [TrocaController::class, 'salvar']);

    $router->get('/admin/modalidade', [ConfigController::class, 'modalidade']);
    $router->get('/admin/modalidade/edit', [ConfigController::class, 'editModalidade']);
    $router->post('/admin/modalidade/update', [ConfigController::class, 'updateModalidade']);

    $router->get('/admin/segmento', [ConfigController::class, 'segmento']);
    $router->get('/admin/segmento/edit', [ConfigController::class, 'editSegmento']);
    $router->post('/admin/segmento/update', [ConfigController::class, 'updateSegmento']);

    $router->get('/admin/setor', [ConfigController::class, 'setor']);
    $router->get('/admin/setor/edit', [ConfigController::class, 'editSetor']);
    $router->post('/admin/setor/update', [ConfigController::class, 'updateSetor']);

    $router->get('/admin/nivel',            [ConfigController::class, 'nivel']);
    $router->get('/admin/nivel/edit',        [ConfigController::class, 'editNivel']);
    $router->post('/admin/nivel/update',      [ConfigController::class, 'updateNivel']);
    $router->get('/admin/tipos-documentos', [TipoDocumentoController::class, 'index']);
    $router->get('/admin/tipos-documentos/novo', [TipoDocumentoController::class, 'novo']);
    $router->post('/admin/tipos-documentos/salvar', [TipoDocumentoController::class, 'salvar']);
    $router->get('/admin/tipos-documentos/editar', [TipoDocumentoController::class, 'editar']);
    $router->post('/admin/tipos-documentos/atualizar', [TipoDocumentoController::class, 'atualizar']);
    $router->get('/admin/tipos-documentos/excluir', [TipoDocumentoController::class, 'excluir']);

    $router->get('/admin/funcoes-docente',            [ConfigController::class, 'funcoesDocente']);
    $router->get('/admin/funcoes-docente/edit',        [ConfigController::class, 'editFuncaoDocente']);
    $router->post('/admin/funcoes-docente/update',      [ConfigController::class, 'updateFuncaoDocente']);

    $router->get('/admin/funcao', [FuncaoController::class, 'index']);
    $router->get('/admin/funcao/usuario', [FuncaoController::class, 'usuario']);
    $router->post('/admin/funcao/salvar', [FuncaoController::class, 'salvar']);

    $router->get('/admin/config/carousel', [ConfigController::class, 'carousel']);
    $router->get('/admin/config/carousel/editar', [ConfigController::class, 'editCarousel']);
    $router->get('/admin/config/carousel/editar/{id}', [ConfigController::class, 'editCarousel']);
    $router->post('/admin/config/carousel/salvar', [ConfigController::class, 'updateCarousel']);
    $router->post('/admin/config/carousel/atualizar', [ConfigController::class, 'updateCarousel']);
    $router->post('/admin/config/carousel/deletar', [ConfigController::class, 'deleteCarouselItem']);

    $router->get('/admin/config/noticias', [NoticiaController::class, 'index']);
    $router->get('/admin/config/noticias/editar', [NoticiaController::class, 'editar']);
    $router->post('/admin/config/noticias/salvar', [NoticiaController::class, 'salvar']);
    $router->post('/admin/config/noticias/deletar', [NoticiaController::class, 'deletar']);

    $router->get('/admin/leads', [LeadController::class, 'index']);
    $router->get('/admin/leads/editar', [LeadController::class, 'editar']);
    $router->post('/admin/leads/atualizar', [LeadController::class, 'atualizar']);

    $router->get('/admin/preinscricao', [PreInscricaoController::class, 'index']);
    $router->get('/admin/preinscricao/kanban', [PreInscricaoController::class, 'kanban']);
    $router->get('/admin/preinscricao/acordos', [PreInscricaoController::class, 'acordos']);
    $router->get('/admin/preinscricao/detalhe', [PreInscricaoController::class, 'detalhe']);
    $router->post('/admin/preinscricao/comentario', [PreInscricaoController::class, 'comentario']);
    $router->post('/admin/preinscricao/atualizar-situacao', [PreInscricaoController::class, 'atualizarSituacao']);
    $router->post('/admin/preinscricao/acordo', [PreInscricaoController::class, 'salvarAcordo']);
    $router->post('/admin/preinscricao/acordo/enviar-email', [PreInscricaoController::class, 'enviarEmailAcordo']);

    $router->get('/admin/sessao', [SessaoController::class, 'index']);
    $router->get('/admin/sessao/novo', [SessaoController::class, 'novo']);
    $router->get('/admin/sessao/editar', [SessaoController::class, 'editar']);
    $router->post('/admin/sessao/salvar', [SessaoController::class, 'salvar']);
    $router->post('/admin/sessao/deletar', [SessaoController::class, 'deletar']);
    $router->get('/admin/sessao/imagem', [SessaoController::class, 'imagem']);
    $router->post('/admin/sessao/upload-imagem', [SessaoController::class, 'uploadImagem']);
    $router->post('/admin/sessao/deletar-imagem', [SessaoController::class, 'deletarImagem']);

    $router->get('/admin/notificacoes', [NotificacaoController::class, 'index']);
    $router->get('/admin/notificacoes/leitura', [NotificacaoController::class, 'leitura']);
    $router->get('/admin/notificacoes/clone', [NotificacaoController::class, 'clone']);
    $router->post('/admin/notificacoes/salvar', [NotificacaoController::class, 'salvar']);
    $router->post('/admin/notificacoes/marcar-lida', [NotificacaoController::class, 'marcarLida']);
    $router->post('/admin/notificacoes/alternar-ativo', [NotificacaoController::class, 'alternarAtivo']);

    $router->get('/admin/config/categoria', [ConfigController::class, 'categoria']);
    $router->get('/admin/config/categoria/edit', [ConfigController::class, 'editCategoria']);
    $router->post('/admin/config/categoria/update', [ConfigController::class, 'updateCategoria']);

    $router->get('/admin/config/disciplina-obs', [DisciplinaObsController::class, 'index']);
    $router->get('/admin/config/disciplina-obs/novo', [DisciplinaObsController::class, 'editar']);
    $router->get('/admin/config/disciplina-obs/editar', [DisciplinaObsController::class, 'editar']);
    $router->get('/admin/config/disciplina-obs/editar/{id}', [DisciplinaObsController::class, 'editar']);
    $router->post('/admin/config/disciplina-obs/salvar', [DisciplinaObsController::class, 'salvar']);
    $router->post('/admin/config/disciplina-obs/atualizar', [DisciplinaObsController::class, 'salvar']);

    $router->get('/admin/config/cliente', [ConfigController::class, 'cliente']);
    $router->get('/admin/config/cliente/editar', [ConfigController::class, 'editCliente']);
    $router->post('/admin/config/cliente/atualizar', [ConfigController::class, 'updateCliente']);

    $router->get('/admin/config/email', [ConfigController::class, 'email']);
    $router->post('/admin/config/email/enviar', [ConfigController::class, 'emailEnviar']);

    $router->get('/admin/config/banner-aluno', [BannerAlunoController::class, 'index']);
    $router->get('/admin/config/banner-aluno/novo', [BannerAlunoController::class, 'novo']);
    $router->get('/admin/config/banner-aluno/editar', [BannerAlunoController::class, 'editar']);
    $router->post('/admin/config/banner-aluno/salvar', [BannerAlunoController::class, 'salvar']);

    $router->get('/admin/chamadas', [ChamadaController::class, 'index']);
    $router->get('/admin/chamadas/novo', [ChamadaController::class, 'novo']);
    $router->get('/admin/chamadas/relatorio', [ChamadaController::class, 'relatorio']);
    $router->get('/admin/chamadas/relatorio/excel', [ChamadaController::class, 'relatorioExcel']);
    $router->get('/admin/chamadas/lancamento', [ChamadaController::class, 'lancamento']);
    $router->post('/admin/chamadas/lancamento/registrar', [ChamadaController::class, 'registrarPresenca']);
    $router->post('/admin/chamadas/lancamento/encerrar', [ChamadaController::class, 'encerrarLancamento']);
    $router->get('/admin/chamadas/editar', [ChamadaController::class, 'editar']);
    $router->post('/admin/chamadas/atualizar', [ChamadaController::class, 'atualizar']);
    $router->get('/admin/chamadas/upload', [ChamadaController::class, 'upload']);
    $router->post('/admin/chamadas/upload-origem', [ChamadaController::class, 'uploadOrigem']);
    $router->post('/admin/chamadas/gerar', [ChamadaController::class, 'gerar']);
    $router->post('/admin/chamadas/alterar-status', [ChamadaController::class, 'alterarStatus']);

    $router->get('/admin/avaliacoes', [AvaliacaoController::class, 'index']);
    $router->get('/admin/avaliacoes/novo', [AvaliacaoController::class, 'novo']);
    $router->get('/admin/avaliacoes/disciplinas', [AvaliacaoController::class, 'ajaxDisciplinas']);
    $router->get('/admin/avaliacoes/{id}/lancar', [AvaliacaoController::class, 'lancar']);
    $router->get('/admin/avaliacoes/{id}/notas', [AvaliacaoController::class, 'notas']);
    $router->get('/admin/avaliacoes/{id}/criterio', [AvaliacaoController::class, 'criterio']);
    $router->post('/admin/avaliacoes/criterio/salvar', [AvaliacaoController::class, 'salvarCriterio']);
    $router->post('/admin/avaliacoes/salvar-notas', [AvaliacaoController::class, 'salvarNotas']);
    $router->post('/admin/avaliacoes/salvar', [AvaliacaoController::class, 'salvar']);

    $router->get('/admin/material', [MaterialController::class, 'index']);
    $router->get('/admin/material/novo', [MaterialController::class, 'novo']);
    $router->get('/admin/material/editar', [MaterialController::class, 'editar']);
    $router->get('/admin/material/ajax-disciplinas', [MaterialController::class, 'ajaxDisciplinas']);
    $router->post('/admin/material/salvar', [MaterialController::class, 'salvar']);
    $router->post('/admin/material/atualizar', [MaterialController::class, 'atualizar']);

    $router->get('/admin/documentos', [DocumentoController::class, 'index']);
    $router->get('/admin/documentos/novo', [DocumentoController::class, 'novo']);
    $router->get('/admin/documentos/ajax-alunos', [DocumentoController::class, 'ajaxAlunos']);
    $router->post('/admin/documentos/enviar', [DocumentoController::class, 'upload']);

    $router->get('/admin/protocolos', [AdminProtocoloController::class, 'index']);
    $router->get('/admin/protocolos/show', [AdminProtocoloController::class, 'show']);
    $router->post('/admin/protocolos/responder', [AdminProtocoloController::class, 'responder']);
    $router->post('/admin/protocolos/status', [AdminProtocoloController::class, 'status']);
    $router->post('/admin/protocolos/prioridade', [AdminProtocoloController::class, 'prioridade']);
    $router->post('/admin/protocolos/assumir', [AdminProtocoloController::class, 'assumir']);
    $router->post('/admin/material/deletar', [MaterialController::class, 'deletar']);
    $router->get('/admin/chamadas/ajax-professores', [ChamadaController::class, 'ajaxProfessores']);
    $router->get('/admin/chamadas/ajax-disciplinas', [ChamadaController::class, 'ajaxDisciplinas']);

    $router->get('/admin/visitas', [VisitaController::class, 'index']);
    $router->get('/admin/visitas/mensal', [VisitaController::class, 'mensal']);
    $router->get('/admin/visitas/analytics', [VisitaController::class, 'analytics']);
    $router->get('/admin/visitas/paginas', [VisitaController::class, 'paginas']);
    $router->get('/admin/visitas/cursos', [VisitaController::class, 'cursos']);
    $router->get('/admin/visitas/referer', [VisitaController::class, 'referer']);

    $router->get('/admin/storage', [StorageController::class, 'index']);
    $router->get('/admin/storage/callback', [StorageController::class, 'callback']);
    $router->post('/admin/storage/disconnect', [StorageController::class, 'disconnect']);
    $router->post('/admin/storage/estrutura', [StorageController::class, 'estrutura']);

    $router->get('/aluno/login', [AuthController::class, 'alunoLoginForm']);
    $router->post('/aluno/login', [AuthController::class, 'alunoLogin']);
    $router->get('/aluno/solicitar-redefinicao', [AuthController::class, 'mostrarSolicitarRedefinicao']);
    $router->post('/aluno/solicitar-redefinicao', [AuthController::class, 'solicitarRedefinicao']);
    $router->get('/aluno/redefinir-senha', [AuthController::class, 'mostrarRedefinirSenha']);
    $router->post('/aluno/redefinir-senha', [AuthController::class, 'redefinirSenha']);
    $router->get('/aluno', [StudentController::class, 'dashboard']);
    $router->get('/aluno/cursos', [StudentController::class, 'cursos']);
    $router->get('/aluno/financeiro', [StudentController::class, 'financeiro']);
    $router->get('/aluno/show', [StudentController::class, 'show']);
    $router->get('/aluno/materiais', [StudentController::class, 'materiais']);
    $router->get('/aluno/professor', [StudentController::class, 'professor']);
    $router->get('/aluno/video', [StudentController::class, 'video']);
    $router->post('/aluno/video/confirmar', [StudentController::class, 'confirmarVisualizacaoVideo']);
    $router->get('/aluno/drive', [StudentController::class, 'drive']);
    $router->get('/aluno/detalhes', [StudentController::class, 'detalhes']);
    $router->post('/aluno/matricular-curso', [StudentController::class, 'enrollCurso']);
    $router->get('/aluno/logs', [StudentController::class, 'logs']);
    $router->get('/aluno/perfil', [StudentController::class, 'perfil']);
    $router->post('/aluno/perfil/atualizar', [StudentController::class, 'atualizarPerfil']);
    $router->get('/aluno/endereco', [StudentController::class, 'endereco']);
    $router->post('/aluno/endereco/atualizar', [StudentController::class, 'atualizarEndereco']);
    $router->get('/aluno/buscar-cep', [StudentController::class, 'buscarCep']);
    $router->post('/aluno/foto', [StudentController::class, 'foto']);
    $router->post('/aluno/matricular', [StudentController::class, 'enroll']);
    $router->get('/aluno/notificacoes', [StudentController::class, 'notificacoes']);
    $router->post('/aluno/notificacoes/marcar-lida', [StudentController::class, 'marcarLida']);
    $router->post('/aluno/chamada/presenca', [StudentController::class, 'registrarPresencaChamada']);
    $router->get('/aluno/chamadas', [StudentController::class, 'chamadas']);
    $router->get('/aluno/avaliacoes', [StudentController::class, 'avaliacoes']);
    $router->get('/aluno/calendario', [StudentController::class, 'calendario']);

    $router->get('/aluno/protocolos', [ProtocoloController::class, 'index']);
    $router->get('/aluno/protocolos/novo', [ProtocoloController::class, 'novo']);
    $router->post('/aluno/protocolos/criar', [ProtocoloController::class, 'criar']);
    $router->get('/aluno/protocolos/show', [ProtocoloController::class, 'show']);
    $router->post('/aluno/protocolos/mensagem', [ProtocoloController::class, 'mensagem']);
    $router->get('/aluno/documentos', [StudentController::class, 'documentos']);
    $router->get('/aluno/secretaria', [StudentController::class, 'secretaria']);
    $router->post('/aluno/documentos/enviar', [StudentController::class, 'uploadDocumento']);
    $router->get('/aluno/documentos/visualizar', [StudentController::class, 'visualizarDocumento']);
    $router->get('/aluno/documentos/baixar', [StudentController::class, 'baixarDocumento']);
    $router->post('/aluno/documentos/excluir', [StudentController::class, 'excluirDocumento']);
    $router->get('/aluno/noticia', [StudentController::class, 'noticia']);

    $router->get('/area-do-aluno', [StudentController::class, 'dashboard']);
    $router->post('/logout', [AuthController::class, 'logout']);

    /* =============================================
       APIs externas
       ============================================= */
    $router->get('/api/cursos-home', [ApiController::class, 'cursosHome']);
    $router->get('/api/cursos-ativos', [ApiController::class, 'cursosAtivos']);
};
