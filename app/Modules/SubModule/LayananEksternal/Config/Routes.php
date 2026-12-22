<?php if (!isset($routes)) {
	$routes = \Config\Services::routes(true);
}
$routes->group('layanan-eksternal', ['namespace' => 'LayananEksternal\Controllers'], function ($subroutes) {
	$subroutes->get('/', 'LayananEksternal::index');
	$subroutes->get('index', 'LayananEksternal::index');
	$subroutes->match(['get', 'post'], 'create', 'LayananEksternal::form', ['filter' => 'csrf']);
	$subroutes->match(['get', 'post'], 'edit/(:num)', 'LayananEksternal::form/$1', ['filter' => 'csrf']);
	$subroutes->post('delete/(:num)', 'LayananEksternal::delete/$1', ['filter' => 'csrf']);
});
