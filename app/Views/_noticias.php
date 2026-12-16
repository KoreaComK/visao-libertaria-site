<?= $this->extend('layouts/_main'); ?>

<?= $this->section('content'); ?>

<?php if (isset($_SESSION['colaboradores']['id'])): ?>
	<div class="modal vl-noticias-loading-overlay" style="z-index:7000;" id="modal-loading" tabindex="-1"
		aria-labelledby="modal-loadingLabel" aria-hidden="true">
		<div class="position-absolute w-100 h-100 d-flex flex-column align-items-center justify-content-center">
			<div class="spinner-border vl-noticias-spinner" role="status">
				<span class="visually-hidden">Carregando…</span>
			</div>
		</div>
	</div>
<?php endif; ?>

<div class="container-fluid py-3 vl-site-noticias">
	<div class="container">

		<section class="pt-4 pb-4 margin-top-ultra">
			<div class="row">
				<div class="col-12">
					<nav class="custom-breadcrumb mb-4" aria-label="Migalhas de navegação">
						<ol class="breadcrumb d-flex align-items-center">
							<li class="breadcrumb-item">
								<a href="<?= site_url('site'); ?>">
									<i class="bi bi-house-fill pe-1" aria-hidden="true"></i>Home
								</a>
							</li>
							<li class="breadcrumb-item active" aria-current="page">
								<i class="bi bi-newspaper pe-1" aria-hidden="true"></i>Notícias
							</li>
						</ol>
					</nav>
				</div>
			</div>
		</section>

		<section class="mb-4">
			<div class="row">
				<div class="col-12">
					<div class="card border-secondary bg-dark text-light">
						<div class="card-header border-secondary">
							<h2 class="h5 card-title mb-0 text-white">
								<i class="bi bi-funnel pe-2" aria-hidden="true"></i>Filtros
							</h2>
						</div>
						<div class="card-body">
							<div class="vl-noticias-filtros-avancados">
								<button type="button" class="btn btn-link btn-sm text-decoration-none text-white-50 px-0 vl-noticias-filtros-toggle"
									id="btn-filtros-avancados"
									data-bs-toggle="collapse" data-bs-target="#collapse-filtros-noticias"
									aria-expanded="false" aria-controls="collapse-filtros-noticias">
									<span>Buscar notícias, categorias e ordenação</span>
									<i class="bi bi-chevron-down ms-1" aria-hidden="true"></i>
								</button>
								<div class="collapse" id="collapse-filtros-noticias">
									<form method="get" id="formFiltroNoticias" action="<?= site_url('site/noticias'); ?>" class="mt-3">
										<div class="row g-3 align-items-end">
											<div class="col-12 col-md-9">
												<label for="pesquisa" class="form-label">Buscar notícias</label>
												<div class="input-group input-group-sm">
													<span class="input-group-text bg-secondary border-secondary text-white"><i class="bi bi-search" aria-hidden="true"></i></span>
													<input type="text" class="form-control form-control-sm bg-dark text-light border-secondary" id="pesquisa" name="pesquisa"
														placeholder="Buscar por título, texto ou link…"
														value="<?= isset($_GET['pesquisa']) ? esc($_GET['pesquisa']) : ''; ?>">
												</div>
											</div>
											<div class="col-12 col-md-3 d-flex flex-column justify-content-end">
												<div class="vl-noticias-filtro-botoes d-flex flex-column flex-sm-row gap-2 w-100 align-items-stretch">
													<button type="submit" class="btn vl-noticias-btn-filtro text-nowrap">
														<i class="bi bi-search pe-2" aria-hidden="true"></i>Filtrar
													</button>
													<a href="<?= site_url('site/noticias'); ?>" id="vl-noticias-limpar" role="button" class="btn btn-outline-light text-nowrap">
														<i class="bi bi-x-lg pe-1" aria-hidden="true"></i>Limpar
													</a>
												</div>
											</div>
										</div>
									</form>

									<div class="vl-noticias-categorias mt-4 pt-3 border-top border-secondary">
										<p class="form-label mb-2">Categorias</p>
										<div class="d-flex flex-wrap gap-2 mb-3">
											<button type="button" class="btn btn-sm vl-noticias-chip is-active" id="btn-categorias-todas">Todas as categorias</button>
											<button type="button" class="btn btn-sm vl-noticias-chip" id="btn-categorias-limpar">Limpar todas as categorias</button>
										</div>
										<?php if (! empty($categoriasAtivas)): ?>
											<div class="d-flex flex-wrap gap-2" id="filtro-categorias-chips">
												<?php foreach ($categoriasAtivas as $categoria): ?>
													<button type="button" class="btn btn-sm vl-noticias-chip btn-filtro-categoria is-active"
														data-id="<?= (int) $categoria['id']; ?>">
														<?= esc($categoria['nome']); ?>
													</button>
												<?php endforeach; ?>
											</div>
										<?php else: ?>
											<p class="text-white-50 small mb-0">Nenhuma categoria ativa cadastrada.</p>
										<?php endif; ?>
									</div>

									<div class="vl-noticias-ordenacao mt-4 pt-3 border-top border-secondary">
										<p class="form-label mb-2">Ordenação</p>
										<div class="d-flex flex-wrap gap-2" id="filtro-ordenacao">
											<button type="button" class="btn btn-sm vl-noticias-chip btn-ordenacao is-active" data-ordenacao="recentes">
												Mais recentes
											</button>
											<button type="button" class="btn btn-sm vl-noticias-chip btn-ordenacao" data-ordenacao="curtidas">
												Mais relevantes
											</button>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>

		<section class="mb-4" id="sugerir-pauta">
			<div class="card border-secondary bg-dark text-light">
				<div class="card-header border-secondary">
					<h2 class="h5 card-title mb-0 text-white">
						<i class="bi bi-lightbulb pe-2" aria-hidden="true"></i>Sugerir pauta
					</h2>
				</div>
				<div class="card-body">
					<?php if (isset($_SESSION['colaboradores']['id'])): ?>
						<?php
						$mensagemLimitePauta = $limiteDiario === true
							? 'Você atingiu o limite diário de pautas. Tente novamente amanhã.'
							: 'Você atingiu o limite semanal de pautas. Tente novamente outro dia.';
						?>
						<div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
							<p class="mb-0 text-white-50">Envie o link de uma notícia para a equipe avaliar.</p>
							<button type="button" class="btn vl-noticias-btn-filtro text-nowrap flex-shrink-0" id="btn-sugerir-pauta"
								<?php if ($limiteDiario === false && $limiteSemanal === false): ?>
									data-bs-toggle="modal" data-bs-target="#modalSugerirPauta" data-bs-titulo-modal="Cadastre uma pauta"
								<?php else: ?>
									data-limite-pauta-msg="<?= esc($mensagemLimitePauta); ?>"
								<?php endif; ?>>
								Sugerir pauta
							</button>
						</div>
					<?php else: ?>
						<div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
							<p class="mb-0 text-white-50">Quer sugerir uma pauta ou colaborar?</p>
							<div class="d-flex flex-wrap gap-2 flex-shrink-0">
								<button type="button" class="btn vl-noticias-btn-filtro" data-bs-toggle="modal" data-bs-target="#header-login-modal">Entrar</button>
								<a href="<?= site_url('site/cadastre-se'); ?>" class="btn btn-outline-light">Cadastre-se</a>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</section>

		<div id="vl-noticias-list-root">
			<?= view('template/templatePautasListSite', [
				'pautasList' => $pautasList,
				'filtroCategoriasVazio' => $filtroCategoriasVazio ?? false,
			]); ?>
		</div>

		<div class="page-load-status">
			<div class="infinite-scroll-request d-flex justify-content-center mt-5 mb-5">
				<div class="spinner-border vl-noticias-spinner" role="status">
					<span class="visually-hidden">Carregando mais notícias…</span>
				</div>
			</div>
			<p class="infinite-scroll-last h6 text-white-50" role="status">Fim da lista</p>
			<p class="infinite-scroll-error h6 text-danger" role="alert">Não foi possível carregar mais páginas</p>
		</div>

	</div>
</div>

<?php if (isset($_SESSION['colaboradores']['id'])):
	$pautaListPermissoes = $_SESSION['colaboradores']['permissoes'] ?? [];
	?>
	<div class="modal fade vl-noticias-pauta-modal" id="modalSugerirPauta" tabindex="-1" role="dialog" aria-labelledby="modalSugerirPautaTitulo"
		aria-hidden="true">
		<div class="modal-dialog modal-dialog-scrollable" role="document">
			<div class="modal-content border border-secondary shadow-lg" data-bs-theme="dark">
				<div class="modal-header border-secondary">
					<h5 class="modal-title text-white" id="modalSugerirPautaTitulo"></h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
				</div>
				<div class="modal-body">
					<form method="post" id="pautas_form" name="pautas_form" autocomplete="off">

						<div class="mb-3">
							<label for="link" class="form-label">Link da Notícia</label>
							<div class="input-group">
								<span class="input-group-text" aria-hidden="true"><i class="bi bi-link-45deg"></i></span>
								<input type="text" class="form-control" id="link" placeholder="Link da notícia para pauta"
									name="link" onblur="getInformationLink(this.value)"
									autocomplete="off" required>
							</div>
							<div class="form-text">Ao sair deste campo, os dados da URL são buscados automaticamente.</div>
						</div>

						<div class="mb-3">
							<label for="titulo" class="form-label">Título</label>
							<input type="hidden" id="pauta_antiga" name="pauta_antiga" value="N" />
							<input type="hidden" id="id_pauta" name="id_pauta" value="" />
							<input type="text" class="form-control" id="titulo" name="titulo" placeholder="Título da pauta"
								autocomplete="off" required>
						</div>

						<div class="mb-3">
							<label for="texto" class="form-label">Texto<?php if (! in_array('7', $pautaListPermissoes, false)): ?>
									<span class="text-muted"> Máx. <?= esc($config['pauta_tamanho_maximo']); ?> palavras. Mín. <?= esc($config['pauta_tamanho_minimo']); ?> palavras.</span><?php endif; ?>
									(<span class="text-muted" id="count_message"></span>)</label>
							<textarea class="form-control" name="texto" id="texto" autocomplete="off" required></textarea>
						</div>

						<div class="mb-3">
							<label for="imagem" class="form-label">Link da Imagem</label>
							<div class="input-group">
								<span class="input-group-text" aria-hidden="true"><i class="bi bi-link-45deg"></i></span>
								<input type="text" class="form-control" autocomplete="off" id="imagem" name="imagem"
									placeholder="Link da imagem da notícia" required>
							</div>
						</div>

						<div class="text-center preview_imagem_div mb-3 collapse">
							<img class="img-thumbnail img-preview-modal" src="" data-bs-toggle="tooltip" data-bs-placement="top"
								id="preview_imagem" alt="Pré-visualização da imagem da pauta" title="Pré-visualização da imagem da pauta" style="max-height: 200px;">
						</div>
					</form>
				</div>
				<div class="modal-footer border-secondary d-flex flex-wrap gap-2 justify-content-between">
					<button type="button" class="me-auto btn btn-outline-danger btn-excluir">Excluir pauta</button>
					<div class="d-flex flex-wrap gap-2 ms-auto">
						<button type="button" class="btn btn-secondary" id="btn-reset-modal-pauta" data-bs-dismiss="modal">Cancelar</button>
						<button type="button" class="btn btn-warning btn-enviar">Enviar</button>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="modal fade vl-noticias-pauta-modal" id="modalComentariosPauta" tabindex="-1" role="dialog" aria-labelledby="modalComentariosPautaTitulo"
		aria-hidden="true">
		<div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
			<div class="modal-content border border-secondary shadow-lg" data-bs-theme="dark">
				<div class="modal-header border-secondary">
					<h5 class="modal-title text-white" id="modalComentariosPautaTitulo">Comentários da Pauta</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
				</div>
				<div class="modal-body">
					<div class="card mb-3 border-secondary bg-dark text-light">
						<img src="" class="card-img-top modalImagem" alt="Imagem de destaque da pauta">
						<div class="card-body">
							<h5 class="card-title modalTitulo"></h5>
							<p class="card-text modalTexto"></p>
						</div>
					</div>

					<div class="row">
						<div class="col-12 text-center">
							<button class="btn btn-primary mt-3 mb-3 col-md-6" id="btn-comentarios" type="button">Atualizar
								Comentários</button>
						</div>
						<div class="col-12 d-flex justify-content-center">

							<div class="col-12 div-comentarios">
								<div class="col-12">
									<div class="mb-3">
										<label for="comentario" class="form-label">Seu comentário</label>
										<input type="hidden" id="idPauta" name="idPauta" />
										<input type="hidden" id="id_comentario" name="id_comentario" />
										<textarea id="comentario" name="comentario" class="form-control" rows="5"
											placeholder="Digite seu comentário aqui"></textarea>
									</div>
									<div class="mb-3 text-center">
										<button class="btn btn-primary mt-3 col-md-6" id="enviar-comentario"
											type="button">Enviar comentário</button>
									</div>
								</div>
								<div class="card m-3 div-list-comentarios"></div>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer border-secondary">
					<button type="button" class="btn btn-secondary" id="btn-fechar-modal-comentarios" data-bs-dismiss="modal">Fechar</button>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script defer src="<?= site_url('public/vendor/masonry/masonry.pkgd.min.js'); ?>"></script>
<script defer src="<?= site_url('public/vendor/infinite-scroll/infinite-scroll.pkgd.min.js'); ?>"></script>
<?php if (isset($_SESSION['colaboradores']['id'])): ?>
<script>
	document.addEventListener('DOMContentLoaded', function () {
		Toast.setTheme(TOAST_THEME.LIGHT);
	});
</script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
(function () {
	var listUrl = <?= json_encode(site_url('site/noticias')); ?>;
	var debounceMs = 380;
	var debounceTimer = null;
	var listAbort = null;
	var lastFetchedKey = null;
	var categoriasModo = 'todas';
	var categoriasIds = [];
	var ordenacaoNoticias = 'recentes';

	function destroyNoticiasListWidgets($wrap) {
		var $grid = $wrap.find('.pautas-list');
		if (!$grid.length) {
			return;
		}
		var inf = $grid.data('infiniteScroll');
		if (inf && typeof inf.destroy === 'function') {
			inf.destroy();
			$grid.removeData('infiniteScroll');
		} else if (typeof $grid.infiniteScroll === 'function') {
			try {
				$grid.infiniteScroll('destroy');
			} catch (e) { /* ignore */ }
		}
		if ($grid.data('masonry') && typeof $grid.masonry === 'function') {
			try {
				$grid.masonry('destroy');
			} catch (e2) { /* ignore */ }
		}
	}

	function initTooltipsIn($root) {
		($root && $root.length ? $root : $(document)).find('[data-bs-toggle="tooltip"]').each(function () {
			var el = this;
			if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) {
				return;
			}
			var existing = bootstrap.Tooltip.getInstance(el);
			if (existing) {
				existing.dispose();
			}
			new bootstrap.Tooltip(el);
		});
	}

	function initNoticiasMasonryIn($wrap) {
		var $grid = $wrap.find('.pautas-list');
		if (!$grid.length || typeof $grid.masonry !== 'function') {
			return;
		}
		$grid.masonry({
			itemSelector: '.card',
			horizontalOrder: true,
			gutter: 16,
			percentPosition: true
		});
		var msnry = $grid.data('masonry');
		if (msnry && typeof $grid.infiniteScroll === 'function') {
			$grid.infiniteScroll({
				path: '.next_page',
				append: '.card',
				history: false,
				outlayer: msnry,
				status: '.vl-site-noticias .page-load-status',
				scrollThreshold: 100
			});
			$grid.on('append.infiniteScroll', function (event, body, path, items) {
				initTooltipsIn($(items));
			});
		}
		initTooltipsIn($wrap);
	}

	$(document).on('click', '.vl-site-noticias .pautas-list [data-bs-toggle="tooltip"]', function () {
		var tip = typeof bootstrap !== 'undefined' && bootstrap.Tooltip ? bootstrap.Tooltip.getInstance(this) : null;
		if (tip) {
			tip.hide();
		}
	});

	function idsTodasCategorias() {
		var ids = [];
		$('.btn-filtro-categoria').each(function () {
			var id = parseInt($(this).attr('data-id'), 10);
			if (id) {
				ids.push(id);
			}
		});
		return ids;
	}

	function atualizarBotoesCategorias() {
		var todas = categoriasModo === 'todas';
		$('#btn-categorias-todas').toggleClass('is-active', todas);
		$('.btn-filtro-categoria').each(function () {
			var id = parseInt($(this).attr('data-id'), 10);
			var ativo = todas || (categoriasModo === 'ids' && categoriasIds.indexOf(id) !== -1);
			$(this).toggleClass('is-active', ativo);
		});
	}

	function atualizarBotoesOrdenacao() {
		$('.btn-ordenacao').each(function () {
			$(this).toggleClass('is-active', $(this).attr('data-ordenacao') === ordenacaoNoticias);
		});
	}

	function dadosFiltroNoticias(term) {
		var t = term == null ? '' : String(term).trim();
		var data = {
			pesquisa: t,
			categorias_modo: categoriasModo,
			ordenacao: ordenacaoNoticias
		};
		if (categoriasModo === 'ids' && categoriasIds.length > 0) {
			data.categorias = categoriasIds.slice().sort(function (a, b) { return a - b; }).join(',');
		}
		return data;
	}

	function chaveFiltro(term) {
		var d = dadosFiltroNoticias(term);
		return [d.pesquisa || '', d.categorias_modo || 'todas', d.categorias || '', d.ordenacao || 'recentes'].join('|');
	}

	function syncUrlFiltros(term) {
		var u = new URL(window.location.href);
		var d = dadosFiltroNoticias(term);
		if (d.pesquisa) {
			u.searchParams.set('pesquisa', d.pesquisa);
		} else {
			u.searchParams.delete('pesquisa');
		}
		if (d.categorias_modo && d.categorias_modo !== 'todas') {
			u.searchParams.set('categorias_modo', d.categorias_modo);
			if (d.categorias) {
				u.searchParams.set('categorias', d.categorias);
			} else {
				u.searchParams.delete('categorias');
			}
		} else {
			u.searchParams.delete('categorias_modo');
			u.searchParams.delete('categorias');
		}
		if (d.ordenacao && d.ordenacao !== 'recentes') {
			u.searchParams.set('ordenacao', d.ordenacao);
		} else {
			u.searchParams.delete('ordenacao');
		}
		u.searchParams.delete('page_noticias');
		u.searchParams.delete('partial');
		var qs = u.searchParams.toString();
		history.replaceState({}, '', u.pathname + (qs ? '?' + qs : ''));
	}

	function fetchNoticiasList(term, force) {
		var $root = $('#vl-noticias-list-root');
		if (!$root.length || typeof fetch !== 'function') {
			return;
		}
		var t = term == null ? '' : String(term).trim();
		var key = chaveFiltro(t);
		if (!force && lastFetchedKey !== null && lastFetchedKey === key) {
			return;
		}
		if (listAbort) {
			listAbort.abort();
		}
		listAbort = new AbortController();
		var d = dadosFiltroNoticias(t);
		var params = new URLSearchParams();
		if (d.pesquisa) {
			params.set('pesquisa', d.pesquisa);
		}
		params.set('categorias_modo', d.categorias_modo);
		if (d.categorias) {
			params.set('categorias', d.categorias);
		}
		if (d.ordenacao && d.ordenacao !== 'recentes') {
			params.set('ordenacao', d.ordenacao);
		}
		params.set('partial', '1');
		var url = listUrl + (listUrl.indexOf('?') >= 0 ? '&' : '?') + params.toString();
		fetch(url, {
			method: 'GET',
			credentials: 'same-origin',
			signal: listAbort.signal,
			headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
		})
			.then(function (res) {
				if (!res.ok) {
					throw new Error(String(res.status));
				}
				return res.text();
			})
			.then(function (html) {
				listAbort = null;
				lastFetchedKey = key;
				destroyNoticiasListWidgets($root);
				$root.html(html);
				initNoticiasMasonryIn($root);
				syncUrlFiltros(t);
			})
			.catch(function (err) {
				if (err && err.name === 'AbortError') {
					return;
				}
				listAbort = null;
				console.error('Notícias:', err);
			});
	}

	function scheduleFetchFromInput(force) {
		var $inp = $('#pesquisa');
		if (!$inp.length) {
			return;
		}
		clearTimeout(debounceTimer);
		debounceTimer = setTimeout(function () {
			debounceTimer = null;
			fetchNoticiasList($inp.val(), force);
		}, force ? 0 : debounceMs);
	}

	function restaurarCategoriasDaUrl() {
		var u = new URL(window.location.href);
		var modo = u.searchParams.get('categorias_modo') || 'todas';
		var ids = [];
		var raw = u.searchParams.get('categorias') || '';
		if (raw) {
			raw.split(',').forEach(function (part) {
				var n = parseInt(part, 10);
				if (n > 0) {
					ids.push(n);
				}
			});
		}
		if (modo === 'nenhuma') {
			categoriasModo = 'nenhuma';
			categoriasIds = [];
		} else if (modo === 'ids' && ids.length > 0) {
			categoriasModo = 'ids';
			categoriasIds = ids;
		} else {
			categoriasModo = 'todas';
			categoriasIds = idsTodasCategorias();
		}
		atualizarBotoesCategorias();
	}

	function restaurarOrdenacaoDaUrl() {
		var u = new URL(window.location.href);
		var valor = u.searchParams.get('ordenacao') || 'recentes';
		ordenacaoNoticias = valor === 'curtidas' ? 'curtidas' : 'recentes';
		atualizarBotoesOrdenacao();
	}

	function filtrosAvancadosAtivosNaUrl() {
		var u = new URL(window.location.href);
		var modo = u.searchParams.get('categorias_modo') || 'todas';
		var ordenacao = u.searchParams.get('ordenacao') || 'recentes';
		var pesquisa = (u.searchParams.get('pesquisa') || '').trim();
		return (modo !== 'todas') || (ordenacao === 'curtidas') || (pesquisa !== '');
	}

	function abrirFiltrosAvancadosSeNecessario() {
		var collapseEl = document.getElementById('collapse-filtros-noticias');
		if (!collapseEl || !filtrosAvancadosAtivosNaUrl()) {
			return;
		}
		if (window.bootstrap && bootstrap.Collapse) {
			bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false }).show();
		} else {
			collapseEl.classList.add('show');
			var btn = document.getElementById('btn-filtros-avancados');
			if (btn) {
				btn.setAttribute('aria-expanded', 'true');
			}
		}
	}

	$(document).ready(function () {
		var $root = $('#vl-noticias-list-root');
		if (!$root.length) {
			return;
		}
		restaurarCategoriasDaUrl();
		restaurarOrdenacaoDaUrl();
		abrirFiltrosAvancadosSeNecessario();
		initNoticiasMasonryIn($root);

		if (typeof fetch !== 'function') {
			return;
		}

		lastFetchedKey = chaveFiltro($('#pesquisa').val() != null ? String($('#pesquisa').val()).trim() : '');

		$('#pesquisa').on('keyup input', function () {
			scheduleFetchFromInput(false);
		});

		$('#formFiltroNoticias').on('submit', function (e) {
			e.preventDefault();
			clearTimeout(debounceTimer);
			debounceTimer = null;
			fetchNoticiasList($('#pesquisa').val(), true);
		});

		$('#vl-noticias-limpar').on('click', function (e) {
			e.preventDefault();
			$('#pesquisa').val('');
			categoriasModo = 'todas';
			categoriasIds = idsTodasCategorias();
			ordenacaoNoticias = 'recentes';
			atualizarBotoesCategorias();
			atualizarBotoesOrdenacao();
			clearTimeout(debounceTimer);
			debounceTimer = null;
			fetchNoticiasList('', true);
		});

		$(document).on('click', '.btn-ordenacao', function () {
			var valor = $(this).attr('data-ordenacao');
			if (valor !== 'curtidas' && valor !== 'recentes') {
				return;
			}
			if (ordenacaoNoticias === valor) {
				return;
			}
			ordenacaoNoticias = valor;
			atualizarBotoesOrdenacao();
			clearTimeout(debounceTimer);
			debounceTimer = null;
			fetchNoticiasList($('#pesquisa').val(), true);
		});

		$('#btn-categorias-todas').on('click', function () {
			categoriasModo = 'todas';
			categoriasIds = idsTodasCategorias();
			atualizarBotoesCategorias();
			clearTimeout(debounceTimer);
			debounceTimer = null;
			fetchNoticiasList($('#pesquisa').val(), true);
		});

		$('#btn-categorias-limpar').on('click', function () {
			categoriasModo = 'nenhuma';
			categoriasIds = [];
			atualizarBotoesCategorias();
			clearTimeout(debounceTimer);
			debounceTimer = null;
			fetchNoticiasList($('#pesquisa').val(), true);
		});

		$(document).on('click', '.btn-filtro-categoria', function () {
			var id = parseInt($(this).attr('data-id'), 10);
			if (!id) {
				return;
			}
			if (categoriasModo === 'todas') {
				categoriasModo = 'ids';
				categoriasIds = idsTodasCategorias();
			} else if (categoriasModo === 'nenhuma') {
				categoriasModo = 'ids';
				categoriasIds = [];
			}
			var pos = categoriasIds.indexOf(id);
			if (pos === -1) {
				categoriasIds.push(id);
			} else {
				categoriasIds.splice(pos, 1);
			}
			var todosIds = idsTodasCategorias();
			if (categoriasIds.length === 0) {
				categoriasModo = 'nenhuma';
			} else if (categoriasIds.length === todosIds.length) {
				categoriasModo = 'todas';
			} else {
				categoriasModo = 'ids';
			}
			atualizarBotoesCategorias();
			clearTimeout(debounceTimer);
			debounceTimer = null;
			fetchNoticiasList($('#pesquisa').val(), true);
		});
	});

	window.VL_refreshNoticiasListaNoticias = function () {
		var $root = $('#vl-noticias-list-root');
		if (!$root.length || typeof fetch !== 'function') {
			return;
		}
		fetchNoticiasList($('#pesquisa').val() != null ? String($('#pesquisa').val()).trim() : '', true);
	};
})();
<?php if (isset($_SESSION['colaboradores']['id'])): ?>
<?php
$pautaListAdminPerm7Modal = in_array('7', $pautaListPermissoes, false);
$pautaListAplicaLimitesModal = ! $pautaListAdminPerm7Modal;
$pautaListMinPalavrasModal = $pautaListAplicaLimitesModal ? (int) $config['pauta_tamanho_minimo'] : null;
$pautaListMaxPalavrasModal = $pautaListAplicaLimitesModal ? (int) $config['pauta_tamanho_maximo'] : null;
?>
(function () {
	function resetPautaFormUi() {
		$('#modalSugerirPauta #link').prop('disabled', false);
		var f = document.getElementById('pautas_form');
		if (f) {
			f.reset();
		}
		$('#modalSugerirPauta .img-preview-modal').attr('src', '');
		$('#modalSugerirPauta .preview_imagem_div').hide();
		$('#id_pauta').val('');
		if (window.VL_contagemPalavrasAtualizar) {
			window.VL_contagemPalavrasAtualizar();
		}
	}

	var exampleModal = document.getElementById('modalSugerirPauta');
	var modalComentarios = document.getElementById('modalComentariosPauta');

	if (exampleModal) {
		exampleModal.addEventListener('show.bs.modal', function (event) {
			var button = event.relatedTarget;
			var recipient = button ? button.getAttribute('data-bs-pautas-id') : null;
			var titulo = button ? button.getAttribute('data-bs-titulo-modal') : null;
			$('#modalSugerirPautaTitulo').text(titulo || 'Cadastre uma pauta');

			if (recipient != null && recipient !== '') {
				$('#modalSugerirPauta .btn-excluir').show();
				$.ajax({
					url: "<?= site_url('colaboradores/pautas/detalhe/'); ?>" + recipient,
					method: "POST",
					data: '',
					processData: false,
					contentType: false,
					cache: false,
					dataType: "json",
					beforeSend: function () { $('#modal-loading').show(); },
					complete: function () { $('#modal-loading').hide(); },
					success: function (retorno) {
						if (retorno.status) {
							$('#id_pauta').val(recipient);
							$('#titulo').val(retorno.titulo);
							$('#link').val(retorno.link);
							$('#link').prop('disabled', true);
							$('#texto').val(retorno.texto);
							$('#imagem').val(retorno.imagem);
							$('#pauta_antiga').val(retorno.pauta_antiga);
							$('#imagem').trigger('change');
							$('#texto').trigger('input');
						} else {
							popMessage('ATENÇÃO', retorno.mensagem, TOAST_STATUS.DANGER);
						}
					}
				});
			} else {
				resetPautaFormUi();
				$('#modalSugerirPauta .btn-excluir').hide();
			}
		});

		exampleModal.addEventListener('hide.bs.modal', function () {
			resetPautaFormUi();
		});
	}

	if (modalComentarios) {
		modalComentarios.addEventListener('show.bs.modal', function (event) {
			var button = event.relatedTarget;
			if (!button) {
				return;
			}
			$('.modalImagem').attr('src', button.getAttribute('data-bs-imagem') || '');
			$('.modalTexto').text(button.getAttribute('data-bs-texto') || '');
			$('.modalTitulo').text(button.getAttribute('data-bs-titulo') || '');
			$('#idPauta').val(button.getAttribute('data-bs-pautas-id') || '');
			if (typeof getComentarios === 'function') {
				getComentarios();
			}
		});
	}

	$('#modalSugerirPauta .btn-excluir').on('click', function () {
		var form = new FormData(document.getElementById('pautas_form'));
		var idPauta = $('#id_pauta').val();
		$.ajax({
			url: "<?= site_url('colaboradores/pautas/excluir/'); ?>" + idPauta,
			method: "POST",
			data: form,
			processData: false,
			contentType: false,
			cache: false,
			dataType: "json",
			beforeSend: function () { $('#modal-loading').show(); },
			complete: function () { $('#modal-loading').hide(); },
			success: function (retorno) {
				if (retorno.status) {
					popMessage('Sucesso!', retorno.mensagem, TOAST_STATUS.SUCCESS);
					var modalEl = document.getElementById('modalSugerirPauta');
					if (modalEl && typeof bootstrap !== 'undefined') {
						bootstrap.Modal.getOrCreateInstance(modalEl).hide();
					}
					if (typeof window.VL_refreshNoticiasListaNoticias === 'function') {
						window.VL_refreshNoticiasListaNoticias();
					}
				} else {
					popMessage('ATENÇÃO', retorno.mensagem, TOAST_STATUS.DANGER);
					if (typeof Toast !== 'undefined' && typeof toast !== 'undefined') {
						Toast.create(toast);
					}
				}
			}
		});
	});

	$('#btn-sugerir-pauta').on('click', function (e) {
		var mensagemLimite = $(this).attr('data-limite-pauta-msg');
		if (!mensagemLimite) {
			return;
		}
		e.preventDefault();
		popMessage('ATENÇÃO', mensagemLimite, TOAST_STATUS.WARNING);
	});

	$('#modalSugerirPauta #imagem').on('change', function () {
		$('#modalSugerirPauta .preview_imagem_div').show();
		var form = new FormData(document.getElementById('pautas_form'));
		$.ajax({
			url: "<?= site_url('colaboradores/pautas/verificaImagem'); ?>",
			method: "POST",
			data: form,
			processData: false,
			contentType: false,
			cache: false,
			dataType: "json",
			beforeSend: function () { $('#modal-loading').show(); },
			complete: function () { $('#modal-loading').hide(); },
			success: function (retorno) {
				if (retorno.status) {
					$('#preview_imagem').attr('src', $('#imagem').val());
				} else {
					$('#preview_imagem').attr('src', '<?= base_url('public/assets/imagem-default.png'); ?>');
					$('#imagem').val('<?= base_url('public/assets/imagem-default.png'); ?>');
					popMessage('ATENÇÃO', retorno.mensagem, TOAST_STATUS.DANGER);
				}
			}
		});
	});

	$('#modalSugerirPauta .btn-enviar').on('click', function () {
		var minPalavras = <?= json_encode($pautaListMinPalavrasModal); ?>;
		var maxPalavras = <?= json_encode($pautaListMaxPalavrasModal); ?>;
		if (minPalavras !== null || maxPalavras !== null) {
			var textoPauta = String($('#texto').val() || '').trim();
			var totalPalavras = textoPauta === '' ? 0 : textoPauta.split(/\s+/).length;
			if (minPalavras !== null && totalPalavras < minPalavras) {
				popMessage('ATENÇÃO', 'O texto precisa ter no mínimo ' + minPalavras + ' palavras.', TOAST_STATUS.WARNING);
				return;
			}
			if (maxPalavras !== null && totalPalavras > maxPalavras) {
				popMessage('ATENÇÃO', 'O texto pode ter no máximo ' + maxPalavras + ' palavras.', TOAST_STATUS.WARNING);
				return;
			}
		}

		var form = new FormData(document.getElementById('pautas_form'));
		var idPauta = '';
		if ($('#id_pauta').val() !== '') {
			idPauta = '/' + $('#id_pauta').val();
		}
		$.ajax({
			url: "<?= site_url('colaboradores/pautas/cadastrar'); ?>" + idPauta,
			method: "POST",
			data: form,
			processData: false,
			contentType: false,
			cache: false,
			dataType: "json",
			beforeSend: function () { $('#modal-loading').show(); },
			complete: function () { $('#modal-loading').hide(); },
			success: function (retorno) {
				if (retorno.status) {
					popMessage('Sucesso!', retorno.mensagem, TOAST_STATUS.SUCCESS);
					var modalEl = document.getElementById('modalSugerirPauta');
					if (modalEl && typeof bootstrap !== 'undefined') {
						bootstrap.Modal.getOrCreateInstance(modalEl).hide();
					}
					if (typeof window.VL_refreshNoticiasListaNoticias === 'function') {
						window.VL_refreshNoticiasListaNoticias();
					}
				} else {
					popMessage('ATENÇÃO', retorno.mensagem, TOAST_STATUS.DANGER);
				}
			}
		});
	});

	var vlImgDefaultPauta = <?= json_encode(base_url('public/assets/imagem-default.png')); ?>;

	function vlClearPautaCamposDependentes() {
		var $m = $('#modalSugerirPauta');
		$m.find('#titulo, #texto').val('');
		$m.find('#imagem').val('');
		$m.find('#pauta_antiga').val('N');
		$m.find('.preview_imagem_div').hide();
		$m.find('#preview_imagem').attr('src', vlImgDefaultPauta);
		if (window.VL_contagemPalavrasAtualizar) {
			window.VL_contagemPalavrasAtualizar();
		}
	}

	window.getInformationLink = function (link) {
		var $m = $('#modalSugerirPauta');
		var $linkInput = $m.find('#link');
		if ($linkInput.prop('disabled')) {
			return false;
		}

		vlClearPautaCamposDependentes();

		link = (link || '').trim().substring(0, 254);
		$linkInput.val(link);

		if (link === '') {
			return false;
		}

		var fd = new FormData();
		fd.append('link_pauta', link);
		var idP = $m.find('#id_pauta').val();
		if (idP) {
			fd.append('id_pauta', idP);
		}

		$.ajax({
			url: "<?= site_url('colaboradores/pautas/verificaPautaCadastrada'); ?>",
			method: "POST",
			data: fd,
			processData: false,
			contentType: false,
			cache: false,
			dataType: "json",
			beforeSend: function () { $('#modal-loading').show(); },
			complete: function () { $('#modal-loading').hide(); },
			success: function (retorno) {
				if (retorno.status) {
					$m.find('#titulo').val(retorno.titulo);
					$m.find('#imagem').val(retorno.imagem);
					$m.find('#texto').val(retorno.texto);
					$m.find('#preview_imagem').attr('src', retorno.imagem || vlImgDefaultPauta);
					$m.find('.preview_imagem_div').show();
					if (window.VL_contagemPalavrasAtualizar) {
						window.VL_contagemPalavrasAtualizar();
					}
					if (retorno.mensagem == null) {
						$m.find('#pauta_antiga').val('N');
					} else {
						$m.find('#pauta_antiga').val('S');
						popMessage('ATENÇÃO!', retorno.mensagem, TOAST_STATUS.INFO);
					}
					if (retorno.imagem === '') {
						$m.find('#imagem').val(vlImgDefaultPauta);
						$m.find('#preview_imagem').attr('src', vlImgDefaultPauta);
					}
				} else {
					vlClearPautaCamposDependentes();
					$m.find('#imagem').val(vlImgDefaultPauta);
					$m.find('#preview_imagem').attr('src', vlImgDefaultPauta);
					popMessage('ATENÇÃO', retorno.mensagem, TOAST_STATUS.DANGER);
				}
			}
		});
	};
})();
<?php endif; ?>
});
</script>
<?php if (isset($_SESSION['colaboradores']['id'])): ?>
<?php
	$pautaListPermissoesRodape = $_SESSION['colaboradores']['permissoes'] ?? [];
	$pautaListAdminPerm7 = in_array('7', $pautaListPermissoesRodape, false);
	$pautaListAplicaLimites = ! $pautaListAdminPerm7;
	$contagemPalavrasListModal = [
		'endpoint'         => site_url('colaboradores/artigos/contarPalavrasTexto'),
		'textareaSelector' => '#texto',
		'outputSelector'   => '#count_message',
		'debounceMs'       => 200,
		'submitSelector'   => null,
		'minPalavras'      => $pautaListAplicaLimites ? (int) $config['pauta_tamanho_minimo'] : null,
		'maxPalavras'      => $pautaListAplicaLimites ? (int) $config['pauta_tamanho_maximo'] : null,
	];
	$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
?>
<script>
	window.VL_CONTAGEM_PALAVRAS = <?= json_encode($contagemPalavrasListModal, $jsonFlags); ?>;
	window.VL_COMENTARIOS = <?= json_encode([
		'endpointPrefix'   => base_url('colaboradores/pautas/comentarios/'),
		'entityIdSelector' => '#idPauta',
		'autoLoad'         => false,
	], $jsonFlags); ?>;
	window.VL_CURTIDAS = <?= json_encode([
		'endpointPrefix' => base_url('colaboradores/pautas/curtir/'),
		'csrfHeader'     => csrf_header(),
		'csrfHash'       => csrf_hash(),
	], $jsonFlags); ?>;
</script>
<script defer src="<?= site_url('public/js/colaboradores-contagem-palavras.js'); ?>"></script>
<script defer src="<?= site_url('public/js/colaboradores-comentarios.js'); ?>"></script>
<script>
	document.addEventListener('DOMContentLoaded', function () {
		if (typeof window.VL_CONTAGEM_PALAVRAS_INIT === 'function') {
			window.VL_CONTAGEM_PALAVRAS_INIT();
		}
	});

	document.addEventListener('DOMContentLoaded', function () {
		var cfg = window.VL_CURTIDAS;

		function atualizarTooltipCurtida($wrap, texto) {
			var el = $wrap.get(0);
			var tip = typeof bootstrap !== 'undefined' && bootstrap.Tooltip ? bootstrap.Tooltip.getInstance(el) : null;
			if (tip) {
				tip.dispose();
			}
			$wrap.attr('title', texto);
			if (tip) {
				new bootstrap.Tooltip(el);
			}
		}

		function atualizarBotaoCurtida($btn, curtido, qtde) {
			var texto = curtido ? 'Descurtir' : 'Curtir';
			$btn.find('i').toggleClass('bi-heart-fill', curtido).toggleClass('bi-heart', !curtido);
			$btn.find('.vl-curtidas-qtde').text(qtde);
			$btn.attr('aria-pressed', curtido ? 'true' : 'false');
			$btn.attr('aria-label', texto + ', ' + qtde + (qtde === 1 ? ' curtida' : ' curtidas'));
			atualizarTooltipCurtida($btn.closest('.vl-curtida-wrap'), texto);
		}

		$(document).on('click', '.vl-btn-curtir', function () {
			var $btn = $(this);
			if (!cfg || $btn.prop('disabled') || $btn.data('enviando')) {
				return;
			}
			var curtido = $btn.attr('aria-pressed') === 'true';
			var headers = {};
			headers[cfg.csrfHeader] = cfg.csrfHash;
			$btn.data('enviando', true);
			$.ajax({
				url: cfg.endpointPrefix + encodeURIComponent($btn.attr('data-pautas-id')),
				method: 'POST',
				data: { acao: curtido ? 'descurtir' : 'curtir' },
				headers: headers,
				dataType: 'json'
			}).done(function (retorno) {
				if (retorno && retorno.status) {
					atualizarBotaoCurtida($btn, !!retorno.curtido, parseInt(retorno.qtde_curtidas, 10) || 0);
				} else {
					popMessage('ATENÇÃO', (retorno && retorno.mensagem) || 'Não foi possível registrar a curtida.', TOAST_STATUS.DANGER);
				}
			}).fail(function (xhr) {
				var msg = xhr.responseJSON && xhr.responseJSON.mensagem
					? xhr.responseJSON.mensagem
					: 'Não foi possível registrar a curtida.';
				popMessage('ATENÇÃO', msg, TOAST_STATUS.DANGER);
			}).always(function () {
				$btn.data('enviando', false);
			});
		});
	});
</script>
<?php endif; ?>
<?= $this->endSection(); ?>
