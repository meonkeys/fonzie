<?php

declare(strict_types=1);

return [
	'routes' => [
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
		['name' => 'inbox#index', 'url' => '/inbox', 'verb' => 'GET'],
		['name' => 'messages#create', 'url' => '/messages', 'verb' => 'POST'],
	],
];
