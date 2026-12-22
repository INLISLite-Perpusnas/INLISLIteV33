<?php if (!isset($routes)) {
	$routes = \Config\Services::routes(true);
}
$routes->group('web-visitor', ['namespace' => 'WebVisitor\Controllers'], function ($subroutes) {
	$subroutes->match(['get', 'post'], '/', 'WebVisitor::index', ['filter' => 'csrf']);
	$subroutes->match(['get', 'post'], 'index', 'WebVisitor::index', ['filter' => 'csrf']);
});
