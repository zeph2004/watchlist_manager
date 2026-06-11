<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Repositories\UserRepository;

$userId = require_login();
$user = (new UserRepository(Database::connection()))->findById($userId);

json_response(['user' => $user]);

