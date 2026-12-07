#!/usr/bin/env php
<?php

// SensioLabs training: checks that a trainee's computer is ready before day 1.
// PHP 5.3 syntax on purpose: an old PHP must print its version, not a parse error.

error_reporting(E_ALL);
ini_set('default_socket_timeout', '8');

define('MIN_PHP', '8.4.1'); // required by Symfony 8.2
define('MIN_COMPOSER', '2.10.3'); // the latest release three months before this script's last update (2026-12)
define('MIN_MEMORY', '128M'); // PHP's default
define('NET_TIMEOUT', 8); // seconds, per site
define('PROXY_LOGIN_FIX', 'Put the login in the proxy URL: HTTPS_PROXY=http://user:password@host:port, or ask your IT team for a proxy without authentication');
define('IS_WINDOWS', DIRECTORY_SEPARATOR === '\\');

// Extension => what needs it.
$requiredExtensions = array(
    'ctype' => 'Symfony',
    'iconv' => 'Symfony',
    'pcre' => 'Symfony',
    'session' => 'Symfony',
    'simplexml' => 'Symfony',
    'tokenizer' => 'Symfony',
    'xml' => 'Symfony FrameworkBundle',
    'dom' => 'PHPUnit',
    'filter' => 'PHPUnit',
    'libxml' => 'PHPUnit',
    'xmlwriter' => 'PHPUnit',
    'mbstring' => 'PHPUnit',
    'intl' => 'locale-aware formatting and translations',
    'openssl' => 'Composer (HTTPS downloads)',
    'zip' => 'Composer (package archives)',
    'curl' => 'Composer and HttpClient',
    'sodium' => 'the secrets vault',
    'pdo_sqlite' => 'Doctrine with SQLite',
);
// Extensions => what needs them, in order of preference: the advice installs the first one PIE can install here.
$recommendedExtensions = array(
    'fileinfo' => 'MIME type guessing (file uploads, e-mail attachments)',
    'pcov|xdebug' => 'code coverage (Symfony Tests training)',
);
// Extension => its PIE package, and whether it publishes Windows builds (PIE cannot build one there). PHP ships the others.
$piePackages = array(
    'pcov' => array('pecl/pcov', false),
    'xdebug' => array('xdebug/xdebug', true),
);

// URL, method, what breaks without it, blocking.
$networkTargets = array(
    array('https://repo.packagist.org/packages.json', 'HEAD', 'Composer: package metadata', true),
    array('https://api.github.com/rate_limit', 'GET', 'Composer: package downloads', true),
    array('https://codeload.github.com/symfony/flex/legacy.zip/HEAD', 'HEAD', 'Composer: package downloads', true),
    array('https://raw.githubusercontent.com/symfony/recipes/flex/main/index.json', 'HEAD', 'Symfony Flex: recipes', true),
    array('https://data.jsdelivr.com/v1/packages/npm/@hotwired/stimulus/resolved', 'HEAD', 'AssetMapper: importmap:require', true),
    array('https://cdn.jsdelivr.net/npm/@hotwired/stimulus/+esm', 'HEAD', 'AssetMapper: importmap:install', true),
    array('https://github.com/', 'HEAD', 'git clone of the training project', false),
);
// Remote trainings, never blocking: URL, method, what needs it, what IT must allow (default: the host). The browser, not PHP, checks their certificates.
$remoteTargets = array(
    array('https://meet.google.com/', 'HEAD', 'Google Meet'),
    array('https://app.slack.com/', 'HEAD', 'Slack'),
    array('https://wss-primary.slack.com/', 'GET', 'Slack: live messages'),
    array('https://files.slack.com/', 'HEAD', 'Slack: shared files'),
    array('https://connexion.smartof.tech/', 'HEAD', 'SmartOF: attendance signing'),
    // A quick tunnel gets a random *.trycloudflare.com address: api.trycloudflare.com is a lasting one in the same domain.
    array('https://api.trycloudflare.com/health', 'HEAD', 'Cloudflare tunnels: apps the trainer shares', '*.trycloudflare.com'),
);
// Google's public STUN server: Meet sends audio and video over UDP 3478 and 19302-19309.
define('MEET_STUN_HOST', 'stun.l.google.com');
define('MEET_STUN_PORT', 19302);

$GLOBALS['counts'] = array('OK' => 0, 'WARN' => 0, 'FAIL' => 0, 'INFO' => 0);
$GLOBALS['failures'] = array();
$GLOBALS['shownFixes'] = array();

function section($title)
{
    echo PHP_EOL, $title, PHP_EOL, str_repeat('-', strlen($title)), PHP_EOL;
}

function report($status, $message, $fix = null)
{
    ++$GLOBALS['counts'][$status];
    if ($status === 'FAIL') {
        $key = $fix === null ? $message : $fix;
        if (!isset($GLOBALS['failures'][$key])) {
            $GLOBALS['failures'][$key] = array('fix' => $fix, 'messages' => array());
        }
        $GLOBALS['failures'][$key]['messages'][] = $message;
    }
    echo '  ', str_pad('['.$status.']', 7), $message, PHP_EOL;
    if ($fix !== null && !isset($GLOBALS['shownFixes'][$fix])) {
        $GLOBALS['shownFixes'][$fix] = true;
        echo '         -> ', $fix, PHP_EOL;
    }
}

function printVerdictAndExit()
{
    $counts = $GLOBALS['counts'];
    echo PHP_EOL, '=======================================', PHP_EOL;
    if ($counts['FAIL'] > 0) {
        echo 'NOT READY: ', count($GLOBALS['failures']), ' problem(s) to fix, ', $counts['WARN'], ' warning(s).', PHP_EOL, PHP_EOL;
        echo 'To fix, in this order (then run this script again):', PHP_EOL;
        $index = 0;
        foreach ($GLOBALS['failures'] as $failure) {
            $others = count($failure['messages']) - 1;
            echo '  ', ++$index, '. ', $failure['messages'][0], $others > 0 ? ' (and '.$others.' other check(s) with the same cause)' : '', PHP_EOL;
            if ($failure['fix'] !== null) {
                echo '     -> ', $failure['fix'], PHP_EOL;
            }
        }
        echo PHP_EOL;
    } elseif ($counts['WARN'] > 0) {
        echo 'READY, with ', $counts['WARN'], ' warning(s) worth reading.', PHP_EOL;
    } else {
        echo 'READY: every check passed.', PHP_EOL;
    }
    echo 'Send this whole output to your trainer.', PHP_EOL;

    exit($counts['FAIL'] > 0 ? 1 : 0);
}

function canRunCommands()
{
    $disabled = array_map('trim', explode(',', strtolower((string) ini_get('disable_functions'))));

    return function_exists('exec') && !in_array('exec', $disabled, true);
}

function run($command)
{
    $output = array();
    $code = 0;
    exec($command.' 2>&1', $output, $code);

    return array($code, trim(preg_replace('/\x1B\[[0-9;]*[A-Za-z]/', '', implode("\n", $output))));
}

function findSymfony()
{
    $candidates = array();
    $launcher = getenv('_');
    if (is_string($launcher) && preg_match('/^symfony(\.exe)?$/i', basename($launcher)) && is_file($launcher)) {
        $candidates[] = escapeshellarg($launcher);
    }
    if (IS_WINDOWS && is_file(getcwd().'\\symfony.exe')) {
        $candidates[] = escapeshellarg(getcwd().'\\symfony.exe');
    }
    $candidates[] = 'symfony';
    foreach ($candidates as $command) {
        list($code, $output) = run($command.' version --no-ansi');
        if ($code === 0 && preg_match('/version\s+v?(\d+\.\d+\.\d+)/i', $output, $m)) {
            return array($command, $m[1]);
        }
    }

    return array(null, null);
}

function homeDirectory()
{
    $home = getenv(IS_WINDOWS ? 'USERPROFILE' : 'HOME');

    return is_string($home) && $home !== '' ? rtrim($home, '\\/') : null;
}

function globAll($patterns)
{
    $found = array();
    foreach ($patterns as $pattern) {
        $matches = glob($pattern);
        if (is_array($matches)) {
            $found = array_merge($found, $matches);
        }
    }
    sort($found);

    return $found;
}

function vscodeExtensions($directory)
{
    $ids = array();
    $manifest = @file_get_contents($directory.DIRECTORY_SEPARATOR.'extensions.json');
    $entries = is_string($manifest) && function_exists('json_decode') ? json_decode($manifest, true) : null;
    if (is_array($entries)) {
        foreach ($entries as $entry) {
            if (isset($entry['identifier']['id'])) {
                $ids[] = strtolower($entry['identifier']['id']);
            }
        }

        return $ids;
    }
    foreach (globAll(array($directory.DIRECTORY_SEPARATOR.'*')) as $folder) {
        if (preg_match('/^(.+?)-\d+\.\d+\.\d+/', basename($folder), $m)) {
            $ids[] = strtolower($m[1]);
        }
    }

    return $ids;
}

function projectAround($directory)
{
    $directory = realpath($directory);
    while (is_string($directory)) {
        foreach (array('.php-version', 'composer.json', '.env', '.env.dist') as $marker) {
            if (is_file($directory.DIRECTORY_SEPARATOR.$marker)) {
                return $directory.DIRECTORY_SEPARATOR.$marker;
            }
        }
        $parent = dirname($directory);
        if ($parent === $directory) {
            return null;
        }
        $directory = $parent;
    }

    return null;
}

// A project around (.php-version, composer.json, .env) changes what the Symfony CLI does: rerun from an empty folder.
function relaunchFromEmptyFolder($symfony)
{
    $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sensiolabs-training-check-'.getmypid().'-'.mt_rand();
    $copy = $folder.DIRECTORY_SEPARATOR.basename(__FILE__);
    if (!@mkdir($folder) || !@copy(__FILE__, $copy)) {
        return null;
    }

    $notes = array();
    foreach (array_unique(array(projectAround(getcwd()), projectAround(dirname(__FILE__)))) as $marker) {
        if ($marker !== null) {
            $notes[] = 'Ignored '.$marker.': the checks ran from an empty temporary folder';
        }
    }
    $dotenvVariables = array_filter(explode(',', (string) getenv('SYMFONY_DOTENV_VARS')));
    if ($dotenvVariables !== array()) {
        $notes[] = 'Ignored '.implode(', ', $dotenvVariables).' (from a .env file): the Symfony CLI gives .env variables to PHP, but Composer and your terminal do not have them';
    }
    foreach ($dotenvVariables as $name) {
        putenv($name);
    }
    putenv('SYMFONY_DOTENV_VARS');
    // The Symfony CLI puts its private folder in PATH, which a trainee's terminal never has.
    $path = getenv('PATH');
    if (is_string($path)) {
        $entries = array();
        foreach (explode(PATH_SEPARATOR, $path) as $entry) {
            if (!preg_match('#[\\\\/](\.symfony5|symfony-cli)[\\\\/]tmp[\\\\/]#i', $entry)) {
                $entries[] = $entry;
            }
        }
        putenv('PATH='.implode(PATH_SEPARATOR, $entries));
    }
    // Never an empty value: on Windows, putenv() removes a variable set to "", and the copy would relaunch itself again.
    putenv('SENSIOLABS_TRAINING_CHECK_RELAUNCHED=1');
    putenv('SENSIOLABS_TRAINING_CHECK_NOTES='.implode('|', $notes));

    $workingDirectory = getcwd();
    chdir($folder);
    passthru($symfony.' php '.escapeshellarg(basename(__FILE__)), $code);
    chdir($workingDirectory);
    @unlink($copy);
    @rmdir($folder);

    return $code;
}

function toBytes($size)
{
    if (!preg_match('/^\s*(-?\d+)\s*([kmgt]?)/i', $size, $m)) {
        return 0;
    }
    $units = array('' => 1, 'k' => 1024, 'm' => 1048576, 'g' => 1073741824, 't' => 1099511627776);

    return (float) $m[1] * $units[strtolower($m[2])];
}

function iniFiles()
{
    $files = array();
    $main = php_ini_loaded_file();
    if (is_string($main) && is_file($main)) {
        $files[] = $main;
    }
    $scanned = php_ini_scanned_files();
    if (is_string($scanned)) {
        foreach (preg_split('/\s*,\s*/', trim($scanned), -1, PREG_SPLIT_NO_EMPTY) as $file) {
            if (is_file($file)) {
                $files[] = $file;
            }
        }
    }

    return $files;
}

function extensionHint($name)
{
    $hint = iniHint($name);
    if ($hint !== null) {
        return $hint;
    }
    if (IS_WINDOWS) {
        $main = php_ini_loaded_file();

        return sprintf('Add the line "extension=%s" to %s', $name, is_string($main) ? $main : 'your php.ini');
    }

    return sprintf('Install the PHP "%s" extension with your package manager (Homebrew, apt, dnf...)', $name);
}

function iniHint($name)
{
    foreach (iniFiles() as $file) {
        $lines = @file($file);
        if ($lines === false) {
            continue;
        }
        foreach ($lines as $line) {
            if (!preg_match('/^\s*(;)?\s*(?:zend_)?extension\s*=\s*"?([^\s;#"]+)/i', $line, $m)) {
                continue;
            }
            $declared = strtolower(preg_replace(array('/^php_/i', '/\.(dll|so)$/i'), '', basename($m[2])));
            if ($declared !== $name) {
                continue;
            }
            if ($m[1] === ';') {
                return sprintf('Remove the ";" in front of "extension=%s" in %s', $m[2], $file);
            }

            return sprintf('"extension=%s" is in %s but PHP cannot load it: check that extension_dir (%s) contains it', $m[2], $file, ini_get('extension_dir'));
        }
    }

    return null;
}

// PIE builds with the php-config of the Symfony CLI's folder, and configure scripts break on a space in its path (macOS: "Application Support").
function pieBuildOptions()
{
    $cliFolderHasSpace = false;
    foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $entry) {
        $cliFolderHasSpace = $cliFolderHasSpace || (strpos($entry, ' ') !== false && preg_match('#[\\\\/](\.symfony5|symfony-cli)[\\\\/]tmp[\\\\/]#i', $entry));
    }
    if (IS_WINDOWS || !$cliFolderHasSpace || !defined('PHP_BINARY')) {
        return '';
    }
    $folder = dirname(PHP_BINARY);
    $suffix = substr(basename(PHP_BINARY), 3);
    $options = '';
    foreach (array('php-config' => '--with-php-config', 'phpize' => '--with-phpize-path') as $tool => $option) {
        foreach (array($tool.$suffix, $tool) as $name) {
            if (is_file($folder.DIRECTORY_SEPARATOR.$name)) {
                $options .= $option.'='.escapeshellarg($folder.DIRECTORY_SEPARATOR.$name).' ';
                break;
            }
        }
    }

    return $options;
}

function envValue($name)
{
    foreach (array(strtolower($name), strtoupper($name)) as $key) {
        $value = getenv($key);
        if (is_string($value) && $value !== '') {
            return $value;
        }
    }

    return null;
}

function parseProxy($value)
{
    if ($value === null) {
        return null;
    }
    $url = strpos($value, '://') === false ? 'http://'.$value : $value;
    $parts = parse_url($url);
    if ($parts === false || !isset($parts['host'])) {
        return array('invalid' => $value);
    }
    $scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : 'http';
    $port = isset($parts['port']) ? $parts['port'] : ($scheme === 'https' ? 443 : 80);
    $auth = null;
    if (isset($parts['user'])) {
        $auth = rawurldecode($parts['user']).':'.(isset($parts['pass']) ? rawurldecode($parts['pass']) : '');
    }

    return array(
        'stream' => ($scheme === 'https' ? 'ssl' : 'tcp').'://'.$parts['host'].':'.$port,
        'auth' => $auth,
        'display' => $scheme.'://'.($auth === null ? '' : '***@').$parts['host'].':'.$port,
    );
}

function bypassesProxy($host, $noProxy)
{
    if ($noProxy === null) {
        return false;
    }
    foreach (preg_split('/[\s,]+/', strtolower($noProxy), -1, PREG_SPLIT_NO_EMPTY) as $entry) {
        if ($entry === '*') {
            return true;
        }
        $entry = ltrim(preg_replace('/:\d+$/', '', $entry), '*.');
        if ($entry !== '' && ($host === $entry || substr($host, -strlen($entry) - 1) === '.'.$entry)) {
            return true;
        }
    }

    return false;
}

function windowsSystemProxy()
{
    list($code, $output) = run('reg query "HKCU\\Software\\Microsoft\\Windows\\CurrentVersion\\Internet Settings"');
    if ($code !== 0) {
        return null;
    }
    $values = array();
    foreach (explode("\n", $output) as $line) {
        if (preg_match('/^\s*(ProxyEnable|ProxyServer|AutoConfigURL)\s+REG_\w+\s+(.+?)\s*$/', $line, $m)) {
            $values[$m[1]] = $m[2];
        }
    }
    if (isset($values['AutoConfigURL'])) {
        return 'an automatic configuration script ('.$values['AutoConfigURL'].')';
    }
    if (isset($values['ProxyEnable'], $values['ProxyServer']) && hexdec($values['ProxyEnable']) === 1) {
        return $values['ProxyServer'];
    }

    return null;
}

function networkFix($error, $proxy, $host, $othersAnswer)
{
    $setProxy = IS_WINDOWS ? 'setx HTTPS_PROXY "http://host:port", then open a new terminal' : 'export HTTPS_PROXY=http://host:port in your shell profile';
    if ($othersAnswer) {
        return 'Other sites answer, so '.$host.' itself is probably down: run this script again later, and ask your IT team whether they block it if this stays';
    }
    if ($proxy === null && preg_match('/getaddrinfo|resolve|no such host|name or service not known/i', $error)) {
        return 'Your computer cannot look up internet names by itself, so your network probably requires a proxy. Ask your IT team for its address, then: '.$setProxy;
    }
    if ($proxy === null) {
        return 'Your network blocks direct access, so it probably requires a proxy. Ask your IT team for its address, then: '.$setProxy;
    }
    if (preg_match('/through proxy|the proxy cannot reach/i', $error)) {
        return 'The proxy refuses '.$host.': ask your IT team to allow it';
    }

    return 'Check the proxy address in HTTPS_PROXY ('.$proxy['display'].'), and ask your IT team to allow '.$host;
}

// PHP hides the proxy's answer to CONNECT: ask the proxy directly to tell a login request (407) from a refusal (403).
function proxyConnectStatus($proxy, $host)
{
    if (strpos($proxy['stream'], 'tcp://') !== 0) {
        return 0;
    }
    $socket = @stream_socket_client($proxy['stream'], $errno, $error, NET_TIMEOUT);
    if ($socket === false) {
        return 0;
    }
    stream_set_timeout($socket, NET_TIMEOUT);
    $request = 'CONNECT '.$host.':443 HTTP/1.1'."\r\n".'Host: '.$host.':443'."\r\n";
    if ($proxy['auth'] !== null) {
        $request .= 'Proxy-Authorization: Basic '.base64_encode($proxy['auth'])."\r\n";
    }
    fwrite($socket, $request."\r\n");
    $statusLine = (string) fgets($socket, 1024);
    fclose($socket);

    return preg_match('{^HTTP/\S+\s+(\d{3})}', $statusLine, $m) ? (int) $m[1] : 0;
}

// Sends a STUN binding request (RFC 5389) and waits for any answer: proof that UDP to that port gets through.
function stunAnswers($host, $port)
{
    $socket = @stream_socket_client('udp://'.$host.':'.$port, $errno, $error, 3);
    if ($socket === false) {
        return false;
    }
    $transactionId = '';
    for ($i = 0; $i < 12; ++$i) {
        $transactionId .= chr(mt_rand(0, 255));
    }
    @fwrite($socket, pack('nnN', 1, 0, 0x2112A442).$transactionId);
    stream_set_timeout($socket, 3);
    $answer = @fread($socket, 512);
    fclose($socket);

    return is_string($answer) && strlen($answer) >= 20 && substr($answer, 8, 12) === $transactionId;
}

function captureError($severity, $message)
{
    $GLOBALS['streamErrors'][] = preg_replace(array('/^\w+\([^)]*\):\s*/', '/^failed to open stream:\s*/i', '/\s+/'), array('', '', ' '), $message);

    return true;
}

function probe($url, $method, $proxy, $verify, $caFile)
{
    $http = array(
        'method' => $method,
        'timeout' => NET_TIMEOUT,
        'ignore_errors' => true,
        'follow_location' => 0,
        'user_agent' => 'SensioLabs-training-check',
    );
    if ($proxy !== null) {
        $http['proxy'] = $proxy['stream'];
        $http['request_fulluri'] = strpos($url, 'http://') === 0;
        if ($proxy['auth'] !== null) {
            $http['header'] = 'Proxy-Authorization: Basic '.base64_encode($proxy['auth']);
        }
    }
    $ssl = array('capture_peer_cert' => true, 'verify_peer' => $verify, 'verify_peer_name' => $verify);
    if (!$verify) {
        $ssl['allow_self_signed'] = true;
    } elseif ($caFile !== null) {
        $ssl[is_dir($caFile) ? 'capath' : 'cafile'] = $caFile;
    }
    $context = stream_context_create(array('http' => $http, 'ssl' => $ssl));

    $GLOBALS['streamErrors'] = array();
    set_error_handler('captureError');
    $stream = fopen($url, 'rb', false, $context);
    restore_error_handler();

    $result = array('code' => 0, 'issuer' => null, 'body' => '', 'error' => null, 'tls' => false);
    foreach ($GLOBALS['streamErrors'] as $error) {
        if (stripos($error, 'certificate') !== false) {
            $result['tls'] = true;
        }
    }
    if ($stream === false) {
        $result['error'] = $GLOBALS['streamErrors'] === array() ? 'connection failed' : implode(' / ', array_unique($GLOBALS['streamErrors']));

        return $result;
    }

    $meta = stream_get_meta_data($stream);
    if (isset($meta['wrapper_data']) && is_array($meta['wrapper_data'])) {
        foreach ($meta['wrapper_data'] as $header) {
            if (preg_match('{^HTTP/\S+\s+(\d{3})}', $header, $m)) {
                $result['code'] = (int) $m[1];
            }
        }
    }
    $options = stream_context_get_options($context);
    if (isset($options['ssl']['peer_certificate']) && function_exists('openssl_x509_parse')) {
        $cert = openssl_x509_parse($options['ssl']['peer_certificate']);
        if (isset($cert['issuer']['O'])) {
            $result['issuer'] = is_array($cert['issuer']['O']) ? implode(', ', $cert['issuer']['O']) : $cert['issuer']['O'];
        } elseif (isset($cert['issuer']['CN'])) {
            $result['issuer'] = is_array($cert['issuer']['CN']) ? implode(', ', $cert['issuer']['CN']) : $cert['issuer']['CN'];
        }
    }
    if ($method === 'GET') {
        $result['body'] = (string) stream_get_contents($stream, 65536);
    }
    fclose($stream);

    return $result;
}

// ---------------------------------------------------------------------------

$canRun = canRunCommands();
$script = basename(__FILE__);
// The Symfony CLI exports these to the PHP it starts; plain "php" does not have them.
$viaSymfonyPhp = getenv('SYMFONY_DOCKER_ENV') !== false || getenv('PHP_PEAR_PHP_BIN') !== false;
$relaunched = getenv('SENSIOLABS_TRAINING_CHECK_RELAUNCHED') === '1';
$relaunchFailure = null;
$relaunchNotes = getenv('SENSIOLABS_TRAINING_CHECK_NOTES');
$symfony = null;
$symfonyVersion = null;
if ($canRun) {
    list($symfony, $symfonyVersion) = findSymfony();
}
if ($viaSymfonyPhp && $symfony !== null && !$relaunched) {
    $code = relaunchFromEmptyFolder($symfony);
    if ($code === 0 || $code === 1) {
        exit($code);
    }
    // Any other code means that the copy did not run: check from here rather than stop.
    $relaunchFailure = $code;
}

echo 'SensioLabs training - workstation check', PHP_EOL;
echo '=======================================', PHP_EOL;
echo 'Date:   ', gmdate('Y-m-d H:i'), ' UTC', PHP_EOL;
echo 'System: ', PHP_OS, function_exists('php_uname') ? ' '.php_uname('r') : '', PHP_EOL;
echo 'PHP:    ', defined('PHP_BINARY') ? PHP_BINARY : 'unknown binary', PHP_EOL;

section('Symfony CLI');

// The training runs PHP and Composer through the Symfony CLI: checked any other way, the results would not apply.
if (!$viaSymfonyPhp) {
    if ($canRun && $symfony === null) {
        report('FAIL', 'The Symfony CLI was not found: the training runs PHP, Composer and the web server through it', 'Install it from https://symfony.com/download, open a new terminal, then run: symfony php '.$script);
    } else {
        report('FAIL', 'Started with "php" instead of "symfony php": the training runs PHP and Composer through the Symfony CLI', 'Run it again with: symfony php '.$script);
    }
    printVerdictAndExit();
}

if (!$canRun) {
    report('FAIL', 'exec() is disabled: the Symfony CLI and Composer cannot be checked', 'Remove exec from disable_functions in '.(is_string(php_ini_loaded_file()) ? php_ini_loaded_file() : 'php.ini'));
} elseif ($symfony === null) {
    report('FAIL', 'The Symfony CLI started this script, but PHP cannot call it', 'Add the folder that contains the symfony command to your PATH, then open a new terminal');
} else {
    report('OK', 'Symfony CLI '.$symfonyVersion);
}
report('OK', 'Started with "symfony php": the checks below describe the PHP that the training uses');
if ($relaunchFailure !== null) {
    report('INFO', 'Could not rerun from an empty folder (exit code '.$relaunchFailure.'): a project around this folder may change the results below');
}
foreach (array_filter(explode('|', (string) $relaunchNotes)) as $note) {
    report('INFO', $note);
}

section('PHP');

if (version_compare(PHP_VERSION, MIN_PHP, '>=')) {
    report('OK', 'PHP '.PHP_VERSION);
} else {
    report('FAIL', 'PHP '.PHP_VERSION.' is too old: Symfony 8 needs PHP '.MIN_PHP.' or later', 'Install PHP 8.4 or later (https://www.php.net/downloads), then check with "symfony local:php:list" that the Symfony CLI uses it');
}

$iniFile = php_ini_loaded_file();
if (is_string($iniFile)) {
    report('OK', 'php.ini: '.$iniFile);
} elseif (IS_WINDOWS) {
    report('FAIL', 'No php.ini is loaded, so no optional extension is enabled', 'Copy php.ini-development to php.ini in '.(defined('PHP_BINARY') ? dirname(PHP_BINARY) : 'the PHP folder'));
} else {
    report('WARN', 'No php.ini is loaded: PHP runs with its built-in defaults');
}

$missingExtensions = 0;
foreach ($requiredExtensions as $name => $reason) {
    if (!extension_loaded($name)) {
        ++$missingExtensions;
        report('FAIL', 'Extension '.$name.' is missing (needed by '.$reason.')', extensionHint($name));
    }
}
if ($missingExtensions === 0) {
    report('OK', 'Required extensions: all '.count($requiredExtensions).' loaded');
}
foreach ($recommendedExtensions as $names => $reason) {
    $alternatives = explode('|', $names);
    $found = false;
    $hint = null;
    $piePackage = null;
    foreach ($alternatives as $name) {
        $found = $found || extension_loaded($name);
        $hint = $hint !== null ? $hint : iniHint($name);
        if ($piePackage === null && isset($piePackages[$name]) && (!IS_WINDOWS || $piePackages[$name][1])) {
            $piePackage = $piePackages[$name][0];
        }
    }
    if ($found) {
        continue;
    }
    if ($hint === null && $piePackage !== null) {
        $hint = 'Run: symfony pie install '.pieBuildOptions().$piePackage.(IS_WINDOWS ? '' : ' (PIE builds it, and offers to install the build tools it lacks)');
    }
    report('WARN', 'Extension '.implode(' or ', $alternatives).' is missing (needed for '.$reason.')', $hint !== null ? $hint : extensionHint($alternatives[0]));
}

if (extension_loaded('pdo_sqlite')) {
    try {
        $pdo = new PDO('sqlite::memory:');
        $statement = $pdo->query('SELECT sqlite_version()');
        report('OK', 'SQLite '.$statement->fetchColumn());
    } catch (Exception $e) {
        report('FAIL', 'SQLite does not work: '.$e->getMessage(), 'Reinstall PHP with its pdo_sqlite extension, or send this output to your trainer');
    }
}

$memory = (string) ini_get('memory_limit');
if ($memory === '-1' || toBytes($memory) >= toBytes(MIN_MEMORY)) {
    report('OK', 'memory_limit = '.$memory);
} else {
    report('FAIL', 'memory_limit = '.$memory.', at least '.MIN_MEMORY.' is needed', 'Set "memory_limit = '.MIN_MEMORY.'" (or more) in '.(is_string($iniFile) ? $iniFile : 'php.ini'));
}

if (!function_exists('proc_open')) {
    report('FAIL', 'proc_open() is disabled: Composer and the Symfony local server need it', 'Remove proc_open from disable_functions in '.(is_string($iniFile) ? $iniFile : 'php.ini'));
}

// ---------------------------------------------------------------------------

$httpProxyValue = PHP_SAPI === 'cli' ? envValue('http_proxy') : null;
$httpsProxyValue = envValue('https_proxy');
$noProxy = envValue('no_proxy');
$httpsProxy = parseProxy($httpsProxyValue);
$httpProxy = parseProxy($httpProxyValue);

section('Network');

$probeProxy = null;
if ($httpsProxy !== null && isset($httpsProxy['invalid'])) {
    report('FAIL', 'HTTPS_PROXY is not a valid proxy URL', 'Use the form http://host:port or http://user:password@host:port');
} elseif ($httpsProxy !== null) {
    $probeProxy = $httpsProxy;
    report('INFO', 'HTTPS proxy (HTTPS_PROXY): '.$httpsProxy['display'].($noProxy !== null ? ', except '.$noProxy : ''));
} elseif ($httpProxy !== null && !isset($httpProxy['invalid'])) {
    $probeProxy = $httpProxy;
    report('WARN', 'HTTP_PROXY is set ('.$httpProxy['display'].') but HTTPS_PROXY is not: Composer sends HTTPS requests without a proxy', 'Set HTTPS_PROXY to the same value as HTTP_PROXY'.(IS_WINDOWS ? ' (setx HTTPS_PROXY "<value>", then open a new terminal)' : '').'. The checks below already go through HTTP_PROXY.');
} else {
    report('INFO', 'No proxy configured (HTTPS_PROXY is not set)');
}

$caFile = null;
foreach (array('SSL_CERT_FILE', 'SSL_CERT_DIR') as $variable) {
    $value = getenv($variable);
    if ($caFile === null && is_string($value) && $value !== '' && is_readable($value)) {
        $caFile = $value;
    }
}

$issuers = array();
$untrusted = array();
$networkSuccesses = 0;
$tlsFailures = 0;
$blockingFailures = 0;
if (!extension_loaded('openssl')) {
    report('FAIL', 'HTTPS checks skipped: the openssl extension is missing');
} else {
    foreach ($networkTargets as $target) {
        list($url, $method, $purpose, $blocking) = $target;
        $host = parse_url($url, PHP_URL_HOST);
        $proxy = $probeProxy !== null && !bypassesProxy($host, $noProxy) ? $probeProxy : null;
        $label = $host.' ('.$purpose.')';
        $failStatus = $blocking ? 'FAIL' : 'WARN';

        $result = probe($url, $method, $proxy, true, $caFile);
        if ($result['error'] !== null && $result['tls']) {
            $unverified = probe($url, $method, $proxy, false, null);
            if ($unverified['issuer'] !== null) {
                $issuers[$host] = $unverified['issuer'];
            }
            ++$tlsFailures;
            $blockingFailures += (int) $blocking;
            // Reported after the loop: the fix depends on whether every site shows the same authority.
            $untrusted[] = array($failStatus, $label.': the certificate'.($unverified['issuer'] !== null ? ' signed by "'.$unverified['issuer'].'"' : '').' is not trusted by PHP');
            continue;
        }
        if ($result['issuer'] !== null) {
            $issuers[$host] = $result['issuer'];
        }
        if ($result['error'] !== null && $proxy !== null && stripos($result['error'], 'through proxy') !== false) {
            $result['code'] = proxyConnectStatus($proxy, $host);
            if ($result['code'] === 407 || $result['code'] === 403) {
                $result['error'] = null;
            } elseif ($result['code'] > 0) {
                $result['error'] = 'the proxy cannot reach it (HTTP '.$result['code'].')';
            }
        }
        if ($result['error'] !== null) {
            $blockingFailures += (int) $blocking;
            report($failStatus, $label.': '.$result['error'], networkFix($result['error'], $proxy, $host, $networkSuccesses > 0));
            continue;
        }

        $code = $result['code'];
        if ($code === 407) {
            $blockingFailures += (int) $blocking;
            report($failStatus, $label.': the proxy asks for a login (HTTP 407)', PROXY_LOGIN_FIX);
        } elseif ($code >= 200 && $code < 400) {
            ++$networkSuccesses;
            if ($host === 'api.github.com' && function_exists('json_decode')) {
                $data = json_decode($result['body'], true);
                if (isset($data['resources']['core']['remaining']) && (int) $data['resources']['core']['remaining'] === 0) {
                    report('WARN', $label.': the GitHub API rate limit of your IP address is exhausted', 'Create a GitHub token and run: symfony composer config --global github-oauth.github.com <token>');
                    continue;
                }
            }
            report('OK', $label);
        } else {
            $blockingFailures += (int) $blocking;
            report($failStatus, $label.': '.($code === 403 ? 'refused' : 'unexpected answer').' (HTTP '.$code.')', $code === 403 ? 'A proxy or firewall probably blocks this site: ask your IT team to allow '.$host : 'The site may be down: run this script again later, and send its output to your trainer if this stays');
        }
    }
}

$distinctIssuers = array_unique(array_values($issuers));
$intercepted = count($issuers) >= 3 && count($distinctIssuers) === 1;
$iniTarget = is_string($iniFile) ? $iniFile : 'php.ini';
$caFix = $intercepted
    ? 'Ask your IT team for the "'.reset($distinctIssuers).'" root certificate (Base64 .pem/.crt), append it to a copy of https://curl.se/ca/cacert.pem, and set both "openssl.cafile" and "curl.cainfo" to that file in '.$iniTarget
    : 'PHP has no list of trusted authorities: download https://curl.se/ca/cacert.pem, then set both "openssl.cafile" and "curl.cainfo" to that file in '.$iniTarget;
foreach ($untrusted as $failure) {
    report($failure[0], $failure[1], $caFix);
}

$configuredCa = $caFile !== null ? $caFile : (string) ini_get('openssl.cafile');
if ($intercepted && $tlsFailures === 0 && ($configuredCa !== '' || !IS_WINDOWS)) {
    // Outside Windows, PHP and Composer read the same system list: if PHP trusts the proxy, Composer does too.
    report('INFO', 'Your network inspects HTTPS (certificates signed by "'.reset($distinctIssuers).'"), and '.($configuredCa !== '' ? $configuredCa : 'the system list of authorities').' trusts it');
} elseif ($intercepted) {
    report('WARN', 'Your network inspects HTTPS: every site presents a certificate signed by "'.reset($distinctIssuers).'"'.($tlsFailures === 0 ? ', which Windows trusts but Composer does not' : ''), $caFix);
}

if ($blockingFailures > 0 && $probeProxy === null && IS_WINDOWS && $canRun) {
    $systemProxy = windowsSystemProxy();
    if ($systemProxy !== null) {
        report('INFO', 'Windows uses the proxy '.$systemProxy.', but PHP, Composer and git only read the HTTPS_PROXY environment variable', 'Ask your IT team for the proxy address, then: setx HTTPS_PROXY "http://host:port" and setx HTTP_PROXY "http://host:port", then open a new terminal');
    }
}

// ---------------------------------------------------------------------------

section('Remote trainings (Google Meet, Slack, SmartOF, Cloudflare tunnels)');

if (extension_loaded('openssl')) {
    foreach ($remoteTargets as $target) {
        list($url, $method, $purpose) = $target;
        $host = parse_url($url, PHP_URL_HOST);
        $allow = isset($target[3]) ? $target[3] : $host;
        $proxy = $probeProxy !== null && !bypassesProxy($host, $noProxy) ? $probeProxy : null;
        $result = probe($url, $method, $proxy, false, null);
        if ($result['error'] !== null && $proxy !== null && stripos($result['error'], 'through proxy') !== false) {
            $result['code'] = proxyConnectStatus($proxy, $host);
            if ($result['code'] === 407) {
                $result['error'] = 'the proxy asks for a login (HTTP 407)';
            } elseif ($result['code'] > 0) {
                $result['error'] = 'the proxy '.($result['code'] === 403 ? 'refuses' : 'cannot reach').' it (HTTP '.$result['code'].')';
            }
        }
        if ($result['code'] >= 200 && $result['code'] < 400 && $result['error'] === null) {
            report('OK', $host.' ('.$purpose.')');
        } elseif ($result['code'] === 407) {
            report('WARN', $host.' ('.$purpose.'): '.$result['error'], PROXY_LOGIN_FIX);
        } else {
            // A browser may reach it through a system proxy that PHP does not see: the browser has the last word.
            report('WARN', $host.' ('.$purpose.'): '.($result['error'] !== null ? $result['error'] : 'HTTP '.$result['code']), 'Open '.rtrim($url, '/').' in your browser: if it does not open either, ask your IT team to allow '.$allow.' for the remote trainings');
        }
    }
}
if (function_exists('stream_socket_client') && stunAnswers(MEET_STUN_HOST, MEET_STUN_PORT)) {
    report('OK', 'Google Meet audio and video: UDP to Google gets through');
} else {
    report('WARN', 'Google Meet audio and video: UDP to Google gets no answer, so Meet falls back to TCP, which can lower the call quality', 'Ask your IT team to allow outbound UDP ports 3478 and 19302-19309 (Google Meet network requirements)');
}

// ---------------------------------------------------------------------------

section('Composer');

$composer = null;
if ($symfony === null) {
    report('INFO', 'Skipped: Composer is run through the Symfony CLI, which is missing');
} else {
    list($code, $output) = run($symfony.' composer --version --no-ansi --no-interaction');
    if ($code !== 0 || !preg_match('/Composer (?:version )?v?(\d+\.\d+\.\d+)/i', $output, $m)) {
        report('FAIL', '"symfony composer" does not work: '.substr($output, -300), 'Install Composer from https://getcomposer.org/download/, then open a new terminal');
    } elseif (version_compare($m[1], MIN_COMPOSER, '<')) {
        report('FAIL', 'Composer '.$m[1].' is too old ('.MIN_COMPOSER.' or later is needed)', 'Run: symfony composer self-update');
    } else {
        $composer = $symfony.' composer';
        report('OK', 'Composer '.$m[1]);
    }
}

if ($composer !== null) {
    echo '         Running "symfony composer diagnose", this can take a minute...', PHP_EOL;
    list($code, $output) = run($composer.' diagnose --no-ansi --no-interaction');

    $problems = array();
    $current = null;
    foreach (explode("\n", $output) as $line) {
        $line = rtrim($line);
        if (preg_match('/^Checking (.+?):\s*(.*)$/', $line, $m)) {
            $current = null;
            // composer.json and composer.lock belong to the project in the current folder, not to the workstation.
            if (strpos($m[1], 'composer.') !== 0 && preg_match('/\b(WARNING|FAIL)\b/', $m[2], $status)) {
                $current = count($problems);
                $problems[] = array('check' => $m[1], 'status' => $status[1], 'lines' => array());
            }
        } elseif (preg_match('/^(Composer version|PHP version|PHP binary path|OpenSSL version|curl version|zip):/', $line)) {
            $current = null;
        } elseif ($current !== null && $line !== '' && count($problems[$current]['lines']) < 4) {
            $problems[$current]['lines'][] = $line;
        }
    }

    $tlsDisabled = stripos($output, 'SSL/TLS protection disabled') !== false || stripos($output, 'configured to disable SSL/TLS') !== false;
    $insecureHttp = stripos($output, 'which is an insecure protocol') !== false;

    if ($tlsDisabled) {
        report('WARN', 'Composer runs with TLS disabled (disable-tls = true): downloads work, but without encryption', 'Make HTTPS work first (see Network above), then: symfony composer config --global --unset disable-tls');
    }
    if ($insecureHttp) {
        report('WARN', 'Composer allows plain HTTP (secure-http = false)', 'Make HTTPS work first (see Network above), then: symfony composer config --global --unset secure-http');
    }
    $httpsFailed = false;
    $countsBefore = $GLOBALS['counts']['WARN'] + $GLOBALS['counts']['FAIL'] + $GLOBALS['counts']['INFO'];
    foreach ($problems as $problem) {
        $httpsFailed = $httpsFailed || ($problem['status'] === 'FAIL' && strpos($problem['check'], 'https connectivity') === 0);
    }
    foreach ($problems as $problem) {
        $text = implode(' ', $problem['lines']);
        if ($tlsDisabled && stripos($text, 'disable SSL/TLS') !== false) {
            continue;
        }
        if (strpos($problem['check'], 'http connectivity') === 0 && !$httpsFailed && !$tlsDisabled) {
            report('WARN', 'composer diagnose cannot reach packagist over plain HTTP; Composer uses HTTPS, which works', 'Set HTTP_PROXY to the same value as HTTPS_PROXY to silence this');
            continue;
        }
        $message = 'composer diagnose, '.$problem['check'].': '.($text === '' ? strtolower($problem['status']) : $text);
        $networkCause = preg_match('/curl error (5|6|7|28|35|56|60)\b|CONNECT tunnel failed|SSL certificate|certificate verify|resolve host|timed out|Failed to connect/i', $text);
        if ($problem['check'] === 'pubkeys') {
            report('WARN', 'Composer has no public keys to verify its own updates', 'Only "self-update" needs them: run "symfony composer self-update --update-keys" and paste the keys from https://composer.github.io/pubkeys.html');
        } elseif ($networkCause && $blockingFailures > 0) {
            report('INFO', $message.' (same cause as the Network problems above)');
        } elseif ($networkCause) {
            report($problem['status'] === 'FAIL' ? 'FAIL' : 'WARN', $message, 'Composer cannot reach or does not trust this site although PHP can: apply the HTTPS_PROXY or certificate advice given in the Network section');
        } else {
            report($problem['status'] === 'FAIL' ? 'FAIL' : 'WARN', $message, 'Send this output to your trainer');
        }
    }
    if ($code > 2) {
        report('FAIL', 'composer diagnose stopped with code '.$code.': '.substr($output, -300), 'Send this output to your trainer');
    } elseif ($GLOBALS['counts']['WARN'] + $GLOBALS['counts']['FAIL'] + $GLOBALS['counts']['INFO'] === $countsBefore) {
        report('OK', 'composer diagnose: no problem');
    }
}

// ---------------------------------------------------------------------------

section('Tools');

if ($symfony !== null) {
    list($code, $output) = run($symfony.' check:requirements --no-ansi');
    $lines = array();
    $inErrors = false;
    foreach (explode("\n", $output) as $line) {
        if (stripos($line, 'mandatory requirements') !== false) {
            $inErrors = true;
        } elseif (stripos($line, 'Optional recommendations') !== false) {
            $inErrors = false;
        } elseif ($inErrors && preg_match('/^\s*\*\s*(.+)$/', $line, $m) && stripos($m[1], 'Vendor libraries') === false) {
            // "Vendor libraries must be installed" only means that the current folder is a project without vendor/.
            $lines[] = trim($m[1]);
        }
    }
    if ($code === 0 || ($lines === array() && stripos($output, 'Vendor libraries') !== false)) {
        report('OK', 'symfony check:requirements');
    } else {
        report('FAIL', 'symfony check:requirements: '.($lines === array() ? substr($output, -300) : implode(' / ', $lines)), 'Apply the advice that symfony check:requirements gives, or send this output to your trainer');
    }
}

if ($canRun) {
    list($code, $output) = run('git --version');
    if ($code === 0 && preg_match('/git version\s+(\S+)/', $output, $m)) {
        report('OK', 'git '.$m[1]);
    } else {
        report('WARN', 'git was not found: Composer falls back on it, and the training project is a git repository', 'Install it from https://git-scm.com/downloads');
    }
}

// ---------------------------------------------------------------------------

section('Editor');

$home = homeDirectory();
$localAppData = (string) getenv('LOCALAPPDATA');
$programFiles = (string) getenv('ProgramFiles');
$appData = (string) getenv('APPDATA');

$vscodeFound = globAll(IS_WINDOWS
    ? array($localAppData.'\\Programs\\Microsoft VS Code\\Code.exe', $programFiles.'\\Microsoft VS Code\\Code.exe')
    : array('/Applications/Visual Studio Code.app', $home.'/Applications/Visual Studio Code.app', '/usr/share/code/code', '/usr/bin/code', '/snap/bin/code')) !== array();
$extensions = $home === null ? array() : vscodeExtensions($home.DIRECTORY_SEPARATOR.'.vscode'.DIRECTORY_SEPARATOR.'extensions');
$vscodeFound = $vscodeFound || $extensions !== array();
$hasSymfonyLsp = in_array('symfony.language-tools', $extensions, true);
$hasPhpServer = in_array('bmewburn.vscode-intelephense-client', $extensions, true) || in_array('devsense.phptools-vscode', $extensions, true);

$phpstormFound = globAll(IS_WINDOWS
    ? array($programFiles.'\\JetBrains\\PhpStorm*', $localAppData.'\\Programs\\PhpStorm*', $localAppData.'\\JetBrains\\Toolbox\\apps\\PhpStorm*')
    : array('/Applications/PhpStorm*.app', $home.'/Applications/PhpStorm*.app', '/opt/phpstorm*', '/opt/PhpStorm*', '/snap/bin/phpstorm', $home.'/.local/share/JetBrains/Toolbox/apps/*phpstorm*', $home.'/.local/share/JetBrains/Toolbox/apps/*PhpStorm*')) !== array();
// Settings folders appear once PhpStorm has started; plugins live in them (or in ~/.local/share on Linux).
$phpstormSettings = globAll(IS_WINDOWS
    ? array($appData.'\\JetBrains\\PhpStorm*')
    : array($home.'/Library/Application Support/JetBrains/PhpStorm*', $home.'/.config/JetBrains/PhpStorm*', $home.'/.local/share/JetBrains/PhpStorm*'));
$phpstormFound = $phpstormFound || $phpstormSettings !== array();
$hasSymfonyPlugin = false;
foreach ($phpstormSettings as $folder) {
    foreach (globAll(array($folder.DIRECTORY_SEPARATOR.'plugins'.DIRECTORY_SEPARATOR.'*', $folder.DIRECTORY_SEPARATOR.'*')) as $plugin) {
        $hasSymfonyPlugin = $hasSymfonyPlugin || stripos(basename($plugin), 'symfony') !== false;
    }
}

$vscodeReady = $vscodeFound && $hasSymfonyLsp && $hasPhpServer;
$phpstormReady = $phpstormFound && $hasSymfonyPlugin;
$vscodeMissing = array();
if (!$hasSymfonyLsp) {
    $vscodeMissing[] = 'symfony.language-tools';
}
if (!$hasPhpServer) {
    $vscodeMissing[] = 'bmewburn.vscode-intelephense-client';
}
$vscodeFix = 'Run: code --install-extension '.implode(' --install-extension ', $vscodeMissing);
$phpstormFix = 'In PhpStorm: Settings > Plugins > Marketplace, install "Symfony Plugin"';

if ($vscodeReady) {
    report('OK', 'VS Code with Symfony Language Tools and a PHP language server');
} elseif ($vscodeFound) {
    report($phpstormReady ? 'INFO' : 'WARN', 'VS Code is installed without '.implode(' and ', $vscodeMissing).' (Symfony completion and navigation, PHP language server)', $vscodeFix);
}
if ($phpstormReady) {
    report('OK', 'PhpStorm with the Symfony Plugin');
} elseif ($phpstormFound) {
    report($vscodeReady ? 'INFO' : 'WARN', 'PhpStorm is installed without the Symfony Plugin'.($phpstormSettings === array() ? ' (or has never been started)' : ''), $phpstormFix);
}
if (!$vscodeFound && !$phpstormFound) {
    report('WARN', 'Neither VS Code nor PhpStorm was found', 'Install VS Code (https://code.visualstudio.com/) with the symfony.language-tools and bmewburn.vscode-intelephense-client extensions, or PhpStorm with the "Symfony Plugin"');
}

// ---------------------------------------------------------------------------

printVerdictAndExit();
