<?php
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';

require_once __DIR__ . '/../app/Core/Request.php';
require_once __DIR__ . '/../app/Core/Router.php';

$router = new \App\Core\Router();
$router->get('/', function() { echo "MATCHED ROOT!"; });

$reflector = new ReflectionClass($router);
$method = $reflector->getMethod('resolvePath');
$method->setAccessible(true);
$uri = $method->invoke($router);
echo "Resolved URI: " . var_export($uri, true) . "\n";

ob_start();
$router->dispatch();
$output = ob_get_clean();
echo "Output: " . $output . "\n";
echo "Response code: " . http_response_code() . "\n";
