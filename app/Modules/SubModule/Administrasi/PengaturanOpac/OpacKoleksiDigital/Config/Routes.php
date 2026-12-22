<?php if (!isset($routes)) {
	$routes = \Config\Services::routes(true);
}
$routes->group('master-opac-koleksi-digital', ['namespace' => 'OpacKoleksiDigital\Controllers'], function ($subroutes) {
	$subroutes->match(['get', 'post'], '/', 'OpacKoleksiDigital::index', ['filter' => 'csrf']);
	$subroutes->match(['get', 'post'], 'index', 'OpacKoleksiDigital::index', ['filter' => 'csrf']);
});
