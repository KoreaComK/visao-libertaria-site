<!DOCTYPE html>
<html lang="pt-BR">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="csrf-header" content="<?= esc(csrf_header(), 'attr'); ?>">
	<meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr'); ?>">
	<link rel="stylesheet" href="<?= site_url('public/vendor/bootstrap/bootstrap.min.css'); ?>">
	<link rel="stylesheet" href="<?= site_url('public/vendor/bootstrap-icons/bootstrap-icons.min.css'); ?>">

	<script src="<?= site_url('public/vendor/bootstrap/bootstrap.bundle.min.js'); ?>"></script>
	<script src="<?= site_url('public/vendor/jquery/jquery.min.js'); ?>"></script>
	<script src="<?= site_url('public/js/csrf-ajax.js'); ?>"></script>


	<meta property="og:type" content="website" />
	<meta property="og:url" content="<?= current_url(true); ?>" />
	<meta name="theme-color" content="#F3C921">

	<meta name="twitter:card" content="summary_large_image">
	<meta property="twitter:domain" content="<?= site_url(); ?>">
	<meta property="twitter:url" content="<?= current_url(true); ?>">
	<meta name="twitter:title" content="<?= esc($_SESSION['site_config']['texto_nome'] ?? '', 'attr'); ?>">
	<meta name="twitter:description" content="<?= esc($_SESSION['site_config']['texto_rodape'] ?? '', 'attr'); ?>">
	<meta name="twitter:image"
		content="<?= (file_exists('public/assets/favicon.ico')) ? (site_url('public/assets/favicon.ico')) : ('https://yt3.googleusercontent.com/ytc/AIf8zZSU5BzsyFkBIMmIdu0lPTvOEIu6c2h3V_DRrviXcA=s176-c-k-c0x00ffffff-no-rj'); ?>">
	<meta property="og:title" content="<?= esc($_SESSION['site_config']['texto_nome'] ?? '', 'attr'); ?>" />
	<meta property="og:image"
		content="<?= (file_exists('public/assets/favicon.ico')) ? (site_url('public/assets/favicon.ico')) : ('https://yt3.googleusercontent.com/ytc/AIf8zZSU5BzsyFkBIMmIdu0lPTvOEIu6c2h3V_DRrviXcA=s176-c-k-c0x00ffffff-no-rj'); ?>" />
	<meta property="og:description" content="<?= esc($_SESSION['site_config']['texto_rodape'] ?? '', 'attr'); ?>" />

	<!-- Font Awesome -->
	<link rel="stylesheet" href="<?= site_url('public/vendor/font-awesome/css/all.min.css'); ?>">
	<!-- Google Fonts -->
	<link href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700&display=swap" rel="stylesheet" />
	<!-- MDB -->
	<link rel="stylesheet" href="<?= site_url('public/vendor/mdb/mdb.min.css'); ?>">
	<link rel="stylesheet" href="<?= site_url('public/css/theme-tokens.css'); ?>">
	<link rel="stylesheet" href="<?= site_url('public/css/theme-dark.css'); ?>">
	<link rel="stylesheet" href="<?= site_url('public/css/layout-shared.css'); ?>">

	<style type="text/css">
		.artigo-list-image {
			width: 8rem;
			height: auto;
		}


		@media screen and (max-width: 720px) {
			.artigo-list-image {
				display: none;
			}
		}

		.corpo-listar .table thead.listagem-site-thead th {
			position: sticky;
			top: 0;
			z-index: 2;
			background-color: var(--bs-secondary-bg) !important;
			color: var(--bs-body-color);
			font-weight: 600;
			font-size: 0.7rem;
			letter-spacing: 0.04em;
			text-transform: uppercase;
			border-bottom: 1px solid var(--bs-border-color) !important;
			box-shadow: 0 1px 0 rgba(0, 0, 0, 0.06);
			vertical-align: middle;
		}

		[data-bs-theme="dark"] .corpo-listar .table thead.listagem-site-thead th,
		[data-mdb-theme="dark"] .corpo-listar .table thead.listagem-site-thead th {
			box-shadow: 0 1px 0 rgba(255, 255, 255, 0.08);
		}
	</style>
	<?php
	if (file_exists('public/assets/estilos.css')):
		?>
		<link rel="stylesheet" href="<?= site_url('public/assets/estilos.css'); ?>" crossorigin="anonymous">
		<?php
	endif;
	?>
	<title>
		<?= esc($_SESSION['site_config']['texto_nome'] ?? ''); ?>
	</title>
	<link rel="icon" type="image/x-icon"
		href="<?= (file_exists('public/assets/favicon.ico')) ? (site_url('public/assets/favicon.ico')) : ('https://yt3.googleusercontent.com/ytc/AIf8zZSU5BzsyFkBIMmIdu0lPTvOEIu6c2h3V_DRrviXcA=s176-c-k-c0x00ffffff-no-rj'); ?>">


	<link rel="stylesheet"
		href="<?= site_url('public/vendor/bootstrap-toaster/bootstrap-toaster.min.css'); ?>">

</head>

<body>
	<script
		src="<?= site_url('public/vendor/bootstrap-toaster/bootstrap-toaster.min.js'); ?>"></script>
	<script>
		let toast = {
			title: "",
			message: "",
			status: TOAST_STATUS.SUCCESS,
			timeout: 3000
		}
		Toast.setTheme(TOAST_THEME.LIGHT);
		Toast.enableTimers(TOAST_TIMERS.DISABLED);
		Toast.setMaxCount(10);
		Toast.enableQueue(true);
		function popMessage(titulo, mensagem, status) {
			toast.message = mensagem;
			toast.title = titulo;
			toast.status = status;
			Toast.create(toast);
		}
	</script>

	<div class="modal bg-light" style="opacity: 0.4; z-index:7000;" id="modal-loading" tabindex="-1"
		aria-labelledby="modal-loadingLabel" aria-hidden="true">
		<div class="position-absolute w-100 h-100 d-flex flex-column align-items-center justify-content-center">
			<div class="spinner-border" role="status">
				<span class="visually-hidden">Loading...</span>
			</div>
		</div>
	</div>

	<header>
		<div class="navbar-top d-lg-block navbar-expand-lg small">
			<div class="container">
				<div class="d-flex justify-content-between align-items-center my-2">
					<!-- Top bar left -->
					<ul class="nav">
						<?php if (isset($_SESSION) && $_SESSION['colaboradores']['id'] !== null): ?>
							<li class="nav-item">
								<a class="nav-link ps-0" href="<?= site_url('site'); ?>">Voltar ao site</a>
							</li>
						<?php endif; ?>
						<?php if (in_array('7', $_SESSION['colaboradores']['permissoes']) || in_array('8', $_SESSION['colaboradores']['permissoes']) || in_array('9', $_SESSION['colaboradores']['permissoes']) || in_array('10', $_SESSION['colaboradores']['permissoes'])): ?>
							<li class="nav-item">
								<a class="nav-link ps-0"
									href="<?= site_url('colaboradores/admin/dashboard'); ?>">Administração</a>
							</li>
						<?php endif; ?>
					</ul>
					<!-- Top bar right -->
					<div class="d-flex align-items-center">
						<!-- Dark mode options START -->
						<div class="nav-item dropdown mx-2">
							<!-- Switch button -->
							<span class="modeswitch dark-button btn-tertiary" aria-expanded="false"
								data-bs-toggle="dropdown" data-bs-display="static">
								<i class="fas fa-moon fa-2x"></i>
							</span>
							<span class="modeswitch light-button btn-tertiary" aria-expanded="false"
								data-bs-toggle="dropdown" data-bs-display="static">
								<i class="far fa-moon fa-2x"></i>
							</span>
						</div>
						<!-- Dark mode options END -->
					</div>
				</div>
			</div>
		</div>
		<nav class="navbar navbar-expand-lg shadow-0 bg-primary">
			<div class="container">
				<div>
					<a class="navbar-brand mt-2 mt-lg-0" href="<?= site_url('colaboradores/artigos/dashboard'); ?>">
						<img class="img-thumbnail rounded-circle mr-3" style="max-width: 3rem;"
							src="<?= (file_exists('public/assets/rodape.png')) ? (site_url('public/assets/rodape.png')) : ('https://yt3.googleusercontent.com/ytc/AIf8zZSU5BzsyFkBIMmIdu0lPTvOEIu6c2h3V_DRrviXcA=s176-c-k-c0x00ffffff-no-rj'); ?>"
							loading="lazy">
						<span class="lead fw-bold"><?= esc($_SESSION['site_config']['texto_nome'] ?? ''); ?></span>
					</a>
				</div>
				<button class="navbar-toggler collapsed" type="button" data-toggle="collapse" data-bs-toggle="collapse"
					data-bs-target="#menuPrincipal" data-target="#menuPrincipal" aria-controls="menuPrincipal"
					aria-expanded="false" aria-label="Toggle navigation">
					<i class="fas fa-bars"></i>
				</button>

				<div class="collapse navbar-collapse" id="menuPrincipal">
					<ul class="navbar-nav d-flex justify-content-center">
						<li class="nav-item active">
							<a class="nav-link" href="<?= site_url('colaboradores/artigos/dashboard'); ?>"><i
									class="fas fa-globe"></i> Dashboard</a>
						</li>
						<li class="nav-item dropdown">
							<a class="nav-link dropdown-toggle" href="#"><i class="fas fa-pen"
									id="menuArtigosColaboradores"></i>
								Artigos</a>
							<ul class="dropdown-menu bg-primary" aria-labelledby="menuArtigosColaboradores">
								<li> <a class="dropdown-item"
										href="<?= site_url('colaboradores/artigos/cadastrar'); ?>">Escrever novo</a>
								</li>
								<li> <a class="dropdown-item"
										href="<?= site_url('colaboradores/artigos/meusArtigos'); ?>">Meus artigos</a>
								</li>
								<?php if (in_array('3', $_SESSION['colaboradores']['permissoes']) || in_array('4', $_SESSION['colaboradores']['permissoes']) || in_array('5', $_SESSION['colaboradores']['permissoes']) || in_array('6', $_SESSION['colaboradores']['permissoes'])): ?>
									<li> <a class="dropdown-item"
											href="<?= site_url('colaboradores/artigos/artigosColaborar'); ?>">Colaborar com
											artigos</a>
									</li>
								<?php endif; ?>
								<?php if (in_array('7', $_SESSION['colaboradores']['permissoes'])): ?>
									<li> <a class="dropdown-item"
											href="<?= site_url('colaboradores/admin/artigos'); ?>">Gerenciar todos os
											artigos</a> </li>
								<?php endif; ?>
							</ul>
						</li>
						<?php if (isset($_SESSION) && isset($_SESSION['site_config']['paginas']['menu_colaborador'])): ?>
							<li class="nav-item dropdown">
								<a class="nav-link dropdown-toggle" href="#"><i class="far fa-file-lines"></i>
									Páginas</a>
								<ul class="dropdown-menu bg-primary" aria-labelledby="menuArtigosColaboradores">
									<?php foreach ($_SESSION['site_config']['paginas']['menu_colaborador'] as $pagina): ?>
										<li> <a class="dropdown-item"
												href="<?= site_url('site/pagina/' . rawurlencode((string) $pagina['link'])); ?>"><?= esc($pagina['titulo']); ?></a>
										</li>
									<?php endforeach; ?>
								</ul>
							</li>
						<?php endif; ?>
					</ul>
					<div class="navbar-nav align-items-center ms-auto menu-direita">
						<?php if (isset($_SESSION) && $_SESSION['colaboradores']['id'] !== null): ?>
							<?php $temRecados = isset($_SESSION['colaboradores']['notificacoes']) && (int) $_SESSION['colaboradores']['notificacoes'] > 0; ?>
							<ul class="navbar-nav">
								<li class="nav-item dropdown">
									<a class="nav-link dropdown-toggle" href="#" id="navbarDropdownMenuLink" role="button"
										data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
										<span class="position-relative d-inline-block">
											<img id="avatar_menu" src="<?= esc($_SESSION['colaboradores']['avatar'] ?? '', 'attr'); ?>" width="30"
												height="30" class="rounded-circle">
											<span class="avatar-recados-indicator position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle<?= $temRecados ? '' : ' d-none'; ?>">
												<span class="visually-hidden">Novos recados</span>
											</span>
										</span>
										<span class="apelido_colaborador">
											<?= esc($_SESSION['colaboradores']['nome'] ?? ''); ?>
										</span>
									</a>
									<div class="dropdown-menu bg-primary" aria-labelledby="navbarDropdownMenuLink">
										<a class="dropdown-item rounded-top"
											href="<?= site_url('colaboradores/perfil'); ?>">Meu
											Perfil</a>
										<a class="dropdown-item rounded-bottom"
											href="<?= site_url('site/logout'); ?>">Sair</a>
									</div>
								</li>
							</ul>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</nav>
	</header>

	<?= $this->renderSection('content'); ?>

	<footer class="mb-3 mt-5">
		<div class="container">
			<div class="text-center">Desenvolvido e mantido por <a class="text-reset btn-link font-light"
					href="https://github.com/KoreaComK/">KoreacomK</a> e a
				comunidade.
			</div>
		</div>
	</footer>

	<div class="modal fade" tabindex="-1" role="dialog" aria-labelledby="mySmallModalLabel" aria-hidden="true"
		id="mi-modal">
		<div class="modal-dialog modal-md modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="exampleModalLabel">ATENÇÃO!</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body">
					<p class="conteudo-modal"></p>
				</div>
				<div class="modal-footer d-flex justify-content-between">
					<button type="button" class="btn btn-default" data-bs-dismiss="modal" id="modal-btn-no">Não</button>
					<button type="button" class="btn btn-primary" id="modal-btn-si">Sim</button>
				</div>
			</div>
		</div>
	</div>
	<?php
	$colaboradorIdMenu = $_SESSION['colaboradores']['id'] ?? null;
	$semCarteiraBitcoin = $colaboradorIdMenu !== null && $colaboradorIdMenu !== ''
		&& ! colaborador_tem_carteira((int) $colaboradorIdMenu);
	$abrirModalCarteira = session()->getFlashdata('mostrar_modal_carteira');
	?>
	<?php if ($semCarteiraBitcoin): ?>
	<?= view('partials/modal_carteira_ausente'); ?>
	<?php endif; ?>
</body>

<script type="text/javascript">

	$(function () {
		$('.btn-tooltip').tooltip();
	});

	var darkMode;
	if (localStorage.getItem('dark-mode')) {
		darkMode = localStorage.getItem('dark-mode');
	} else {
		darkMode = 'dark';
	}

	localStorage.setItem('dark-mode', darkMode);

	if (localStorage.getItem('dark-mode') == 'dark') {
		$('body').attr('data-mdb-theme', 'dark');
		$('.dark-button').hide();
		$('.light-button').show();
	} else {
		$('.dark-button').show();
		$('.light-button').hide();
	}

	// Toggle dark UI
	$('.dark-button').on('click', function () {
		$('.dark-button').hide();
		$('.light-button').show();
		$('body').attr('data-mdb-theme', 'dark');
		localStorage.setItem('dark-mode', 'dark');
	});

	$('.light-button').on('click', function () {
		$('.light-button').hide();
		$('.dark-button').show();
		$('body').attr('data-mdb-theme', '');
		localStorage.setItem('dark-mode', 'light');
	});
</script>

<?php if ($semCarteiraBitcoin): ?>
<script>
	(function () {
		function destinoExigeCarteira(href) {
			if (!href) {
				return false;
			}
			var url;
			try {
				url = new URL(href, window.location.href);
			} catch (e) {
				return false;
			}
			var path = url.pathname.replace(/\/+$/, '');
			return path.endsWith('/colaboradores/artigos/cadastrar')
				|| path.endsWith('/colaboradores/artigos/artigosColaborar');
		}

		document.addEventListener('click', function (e) {
			var link = e.target.closest('a');
			if (!link || !destinoExigeCarteira(link.getAttribute('href'))) {
				return;
			}
			e.preventDefault();
			if (typeof mostrarModalCarteiraAusente === 'function') {
				mostrarModalCarteiraAusente();
			}
		});

		<?php if ($abrirModalCarteira): ?>
		if (typeof mostrarModalCarteiraAusente === 'function') {
			mostrarModalCarteiraAusente();
		}
		<?php endif; ?>
	})();
</script>
<?php endif; ?>

</html>