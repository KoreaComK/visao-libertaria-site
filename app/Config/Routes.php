<?php

namespace Config;

// Create a new instance of our RouteCollection class.
$routes = Services::routes();

/*
 * --------------------------------------------------------------------
 * Router Setup
 * --------------------------------------------------------------------
 */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Site');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
// Auto Routing desativado: todas as rotas devem ser declaradas explicitamente abaixo.
$routes->setAutoRoute(false);

/*
 * --------------------------------------------------------------------
 * Route Definitions
 * --------------------------------------------------------------------
 */

// Public pages (optional cookie login, no redirect when absent).
$routes->group('', ['filter' => 'authCookie:optional'], static function ($routes) {
    $routes->get('/', 'Site::index');
    $routes->get('site', 'Site::index');
    $routes->get('site/index', 'Site::index');
    $routes->get('links', 'Site::links');
    $routes->get('site/noticias', 'Site::noticias');
    $routes->get('site/pauta-imagem/(:segment)', 'Site::pautaImagem/$1');
    $routes->match(['get', 'post'], 'site/cadastre-se', 'Site::cadastrar');
    $routes->match(['get', 'post'], 'site/esqueci-senha', 'Site::esqueci');
    $routes->match(['get', 'post'], 'site/esqueci-senha/(:segment)', 'Site::esqueci/$1');
    $routes->get('site/confirmacao/(:segment)', 'Site::confirmacao/$1');
    $routes->get('site/videos', 'Site::videos');
    $routes->get('site/videos/(:segment)', 'Site::videos/$1');
    $routes->match(['get', 'post'], 'site/contato', 'Site::contato');
    $routes->get('site/pagina/(:segment)', 'Site::pagina/$1');
    $routes->get('site/escritor/(:any)', 'Site::escritor/$1');
    $routes->get('site/escritorList/(:any)', 'Site::escritorList/$1');
    $routes->get('site/colaborador/(:any)', 'Site::colaborador/$1');
    $routes->get('site/colaboradorList/(:any)', 'Site::colaboradorList/$1');
    $routes->get('colaboradores/pautas', static fn () => redirect()->to(site_url('site/noticias')));
});

// Login endpoint (AJAX and cookie flow).
$routes->match(['get', 'post'], 'site/login', 'Site::login', ['filter' => 'authCookie:optional']);

// External integrations / Cron (sem authCookie; ancapsubot/pauta tem exceção de CSRF em Filters.php).
$routes->post('ancapsubot/pauta', 'Ancapsubot::pauta');
$routes->get('cron', 'Cron::index');
$routes->get('cron/index/(:segment)', 'Cron::index/$1');
$routes->get('cron/listar-produzidos', 'Cron::listarProduzidos');
$routes->get('cron/listar-produzidos/(:segment)', 'Cron::listarProduzidos/$1');

// Protected actions outside /colaboradores.
$routes->group('site', ['filter' => 'authCookie'], static function ($routes) {
    $routes->get('logout', 'Site::logout');
    $routes->match(['get', 'post'], 'excluir', 'Site::excluir');
    $routes->get('excluir/(:segment)', 'Site::excluir/$1');
});

// Protected collaborator area.
$routes->group('colaboradores', ['namespace' => 'App\Controllers\Colaboradores', 'filter' => 'authCookie'], static function ($routes) {
    // Perfil
    $routes->get('/', 'Perfil::index');
    $routes->get('perfil', 'Perfil::index');
    $routes->post('perfil/atualizarPerfil', 'Perfil::atualizarPerfil');
    $routes->post('perfil/removerAvatar', 'Perfil::removerAvatar');
    $routes->post('perfil/trocarSenha', 'Perfil::trocarSenha');
    $routes->post('perfil/marcarRecadosLidos', 'Perfil::marcarRecadosLidos');
    $routes->get('perfil/recadosMais', 'Perfil::recadosMais');
    $routes->post('perfil/salvarRemuneracao', 'Perfil::salvarRemuneracao');
    $routes->get('perfil/downloadRemuneracao/(:num)', 'Perfil::downloadRemuneracao/$1');
    $routes->match(['get', 'post'], 'perfil/fechadas/(:num)', 'Perfil::fechadas/$1');

    // Pautas
    $routes->post('pautas/verificaPautaCadastrada', 'Pautas::verificaPautaCadastrada');
    $routes->post('pautas/cadastrar', 'Pautas::cadastrar');
    $routes->post('pautas/cadastrar/(:segment)', 'Pautas::cadastrar/$1');
    $routes->post('pautas/verificaImagem', 'Pautas::verificaImagem');
    $routes->match(['get', 'post'], 'pautas/detalhe/(:segment)', 'Pautas::detalhe/$1');
    $routes->get('pautas/detalhamento/(:segment)', 'Pautas::detalhamento/$1');
    $routes->get('pautas/resumo/(:segment)', 'Pautas::resumo/$1');
    $routes->post('pautas/excluir/(:segment)', 'Pautas::excluir/$1');
    $routes->match(['get', 'post'], 'pautas/fechar', 'Pautas::fechar');
    $routes->get('pautas/pautasReservadasResumo', 'Pautas::pautasReservadasResumo');
    $routes->get('pautas/pautasList', 'Pautas::pautasList');
    $routes->match(['get', 'post'], 'pautas/fechadas', 'Pautas::fechadas');
    $routes->match(['get', 'post'], 'pautas/fechadas/(:num)', 'Pautas::fechadas/$1');
    $routes->get('pautas/pautasFechadasList', 'Pautas::pautasFechadasList');
    $routes->post('pautas/curtir/(:segment)', 'Pautas::curtir/$1');
    $routes->match(['get', 'post'], 'pautas/comentarios/(:segment)', 'Pautas::comentarios/$1');

    // Artigos
    $routes->get('artigos/dashboard', 'Artigos::dashboard');
    $routes->get('artigos/cadastrar', 'Artigos::cadastrar');
    $routes->get('artigos/cadastrar/(:segment)', 'Artigos::cadastrar/$1');
    $routes->post('artigos/artigosTextoHistorico/(:segment)', 'Artigos::artigosTextoHistorico/$1');
    $routes->get('artigos/historicos/(:segment)', 'Artigos::historicos/$1');
    $routes->get('artigos/artigosTextoHistoricosList/(:segment)', 'Artigos::artigosTextoHistoricosList/$1');
    $routes->post('artigos/salvar', 'Artigos::salvar');
    $routes->post('artigos/salvar/(:segment)', 'Artigos::salvar/$1');
    $routes->get('artigos/meusArtigos', 'Artigos::meusArtigos');
    $routes->get('artigos/meusArtigosList', 'Artigos::meusArtigosList');
    $routes->post('artigos/descartar/(:segment)', 'Artigos::descartar/$1');
    $routes->post('artigos/reverter/(:segment)', 'Artigos::reverter/$1');
    $routes->post('artigos/verificaPautaEscrita', 'Artigos::verificaPautaEscrita');
    $routes->post('artigos/verificaPautaEscrita/(:segment)', 'Artigos::verificaPautaEscrita/$1');
    $routes->post('artigos/contarPalavrasTexto', 'Artigos::contarPalavrasTexto');
    $routes->post('artigos/submeter/(:segment)', 'Artigos::submeter/$1');
    $routes->get('artigos/artigosList', 'Artigos::artigosList');
    $routes->get('artigos/artigosColaborar', 'Artigos::artigosColaborar');
    $routes->get('artigos/artigosColaborarList', 'Artigos::artigosColaborarList');
    $routes->get('artigos/artigosProduzindo', 'Artigos::artigosProduzindo');
    $routes->get('artigos/artigosProduzindo/(:segment)', 'Artigos::artigosProduzindo/$1');
    $routes->match(['get', 'post'], 'artigos/buscaArtigoJSON/(:segment)', 'Artigos::buscaArtigoJSON/$1');
    $routes->post('artigos/marcar/(:segment)', 'Artigos::marcar/$1');
    $routes->post('artigos/desmarcar/(:segment)', 'Artigos::desmarcar/$1');
    $routes->post('artigos/revisar/(:segment)', 'Artigos::revisar/$1');
    $routes->post('artigos/produzir', 'Artigos::produzir');
    $routes->post('artigos/produzir/(:segment)', 'Artigos::produzir/$1');
    $routes->get('artigos/detalhamento/(:segment)', 'Artigos::detalhamento/$1');
    $routes->post('artigos/salvarAudio/(:segment)', 'Artigos::salvarAudio/$1');
    $routes->post('artigos/geraDescricaoVideo/(:segment)', 'Artigos::geraDescricaoVideo/$1');
    $routes->post('artigos/publicar', 'Artigos::publicar');
    $routes->post('artigos/publicar/(:segment)', 'Artigos::publicar/$1');
    $routes->match(['get', 'post'], 'artigos/comentarios/(:segment)', 'Artigos::comentarios/$1');

    // Admin
    $routes->get('admin/dashboard', 'Admin::dashboard');
    $routes->match(['get', 'post'], 'admin/configuracoes', 'Admin::configuracoes');
    $routes->get('admin/contatos', 'Admin::contatos');
    $routes->get('admin/contatoDetalhe/(:segment)', 'Admin::contatoDetalhe/$1');
    $routes->post('admin/contatoResposta/(:segment)', 'Admin::contatoResposta/$1');
    $routes->get('admin/contatosList', 'Admin::contatosList');
    $routes->post('admin/contatosExcluir/(:segment)', 'Admin::contatosExcluir/$1');
    $routes->post('admin/contatosExcluirLote', 'Admin::contatosExcluirLote');
    $routes->match(['get', 'post'], 'admin/layout', 'Admin::layout');
    $routes->match(['get', 'post'], 'admin/regras', 'Admin::regras');
    $routes->match(['get', 'post'], 'admin/permissoes', 'Admin::permissoes');
    $routes->match(['get', 'post'], 'admin/permissoes/(:num)', 'Admin::permissoes/$1');
    $routes->get('admin/permissoesList', 'Admin::permissoesList');
    $routes->get('admin/historico', 'Admin::historico');
    $routes->match(['get', 'post'], 'admin/financeiro', 'Admin::financeiro');
    $routes->match(['get', 'post'], 'admin/financeiro/(:segment)', 'Admin::financeiro/$1');
    $routes->match(['get', 'post'], 'admin/financeiro/(:segment)/(:segment)', 'Admin::financeiro/$1/$2');
    $routes->get('admin/pagamentosList', 'Admin::pagamentosList');
    $routes->get('admin/estaticas', 'Admin::estaticas');
    $routes->get('admin/estaticas/(:segment)', 'Admin::estaticas/$1');
    $routes->post('admin/geraUrlAmigavel', 'Admin::geraUrlAmigavel');
    $routes->get('admin/estaticasList', 'Admin::estaticasList');
    $routes->post('admin/estaticasGravar', 'Admin::estaticasGravar');
    $routes->post('admin/estaticasGravar/(:segment)', 'Admin::estaticasGravar/$1');
    $routes->post('admin/paginasExcluir/(:segment)', 'Admin::paginasExcluir/$1');
    $routes->get('admin/categorias', 'Admin::categorias');
    $routes->get('admin/categorias/(:num)', 'Admin::categorias/$1');
    $routes->get('admin/categoriasList', 'Admin::categoriasList');
    $routes->post('admin/categoriasGravar', 'Admin::categoriasGravar');
    $routes->post('admin/categoriasGravar/(:num)', 'Admin::categoriasGravar/$1');
    $routes->post('admin/categoriasExcluir/(:num)', 'Admin::categoriasExcluir/$1');
    $routes->post('admin/categoriasReativar/(:num)', 'Admin::categoriasReativar/$1');
    $routes->post('admin/categoriasDesvincularPautas/(:num)', 'Admin::categoriasDesvincularPautas/$1');
    $routes->get('admin/artigos', 'Admin::artigos');
    $routes->get('admin/artigoEditar/(:segment)', 'Admin::artigoEditar/$1');
    $routes->post('admin/artigoInformacoesAdicionais/(:segment)', 'Admin::artigoInformacoesAdicionais/$1');
});

/*
 * --------------------------------------------------------------------
 * Additional Routing
 * --------------------------------------------------------------------
 *
 * There will often be times that you need additional routing and you
 * need it to be able to override any defaults in this file. Environment
 * based routes is one such time. require() additional route files here
 * to make that happen.
 *
 * You will have access to the $routes object within that file without
 * needing to reload it.
 */
if (is_file(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php')) {
    require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}
