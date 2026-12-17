#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/src/Cli.php';
require_once __DIR__ . '/src/Common.php';
require_once __DIR__ . '/src/LinuxConnector.php';
require_once __DIR__ . '/src/WindowsConnector.php';
require_once __DIR__ . '/src/App.php';

exit(App::main($argv));
