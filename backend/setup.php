<?php
// Run by set-password.bat on your own computer, never on the web.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);

function ask(string $question): string {
    while (true) {
        echo $question . ': ';
        $answer = fgets(STDIN);
        if ($answer === false) exit("\nStopped.\n");
        if (trim($answer) !== '') return trim($answer);
    }
}

// Type a secret without showing it on the screen
function askSecret(string $question): string {
    if (!stream_isatty(STDIN)) return ask($question);
    if (PHP_OS_FAMILY !== 'Windows') {
        shell_exec('stty -echo');
        $answer = ask($question);
        shell_exec('stty echo');
        echo "\n";
        return $answer;
    }
    echo $question . ': ';
    $answer = shell_exec('powershell -NoProfile -Command "$p = Read-Host -AsSecureString; '
        . '[Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes([Net.NetworkCredential]::new(\'\', $p).Password))"');
    $lines = preg_split('/\R/', trim((string) $answer));
    return (string) base64_decode(end($lines));
}

function newPassword(): string {
    while (true) {
        $password = askSecret('Choose a staff password (10 characters or more)');
        if (strlen($password) < 10) { echo "That is too short.\n"; continue; }
        if (strlen($password) > 72) { echo "That is too long.\n"; continue; }
        if (askSecret('Type it again') === $password) return password_hash($password, PASSWORD_BCRYPT);
        echo "Those were different. Try again.\n";
    }
}

function writeConfig(string $file, array $config): void {
    $text = "<?php\n// Private. Do not share this file or put it on GitHub.\nreturn " . var_export($config, true) . ";\n";
    if (file_put_contents($file, $text) === false) exit("Could not write $file\n");
}

if (($argv[1] ?? '') === 'password') {
    $file = "$root/backend/config.php";
    $config = is_file($file) ? require $file : [];
    $config['staff_password'] = newPassword();
    writeConfig($file, $config);
    exit("\nSaved. The staff page is at backend/staff.php in your shop's address.\n");
}

exit("Use set-password.bat.\n");
