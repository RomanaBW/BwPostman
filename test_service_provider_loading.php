<?php
// Testskript für Service Provider Klassen-Loading
// Prüft, ob alle benötigten Klassen nach dem Laden der provider.php verfügbar sind

defined('_JEXEC') or define('_JEXEC', 1);

$providerPath = __DIR__ . '/src/administrator/components/com_bwpostman/services/provider.php';

if (!file_exists($providerPath)) {
    die("Provider-Datei nicht gefunden: $providerPath\n");
}

echo "Lade Service Provider: $providerPath\n";

// Datei laden (das löst die require_once-Anweisungen aus)
require_once $providerPath;

echo "Provider geladen.\n\n";

// Jetzt prüfen, ob die Klassen existieren
$classes = [
    'BoldtWebservice\Component\BwPostman\MVC\BwPostmanMVCFactory',
    'BoldtWebservice\Component\BwPostman\Administrator\Extension\BwPostmanComponent',
    'BoldtWebservice\Component\BwPostman\Administrator\Service\BwFilesystemInterface',
    'BoldtWebservice\Component\BwPostman\Administrator\Service\BwFilesystemService',
    'BoldtWebservice\Component\BwPostman\Administrator\Service\BwLoggerInterface',
    'BoldtWebservice\Component\BwPostman\Administrator\Service\BwLoggerService',
    'BoldtWebservice\Component\BwPostman\Administrator\Service\BwUserStateInterface',
    'BoldtWebservice\Component\BwPostman\Administrator\Service\BwUserStateService',
];

$missing = [];
foreach ($classes as $class) {
    if (!class_exists($class) && !interface_exists($class)) {
        $missing[] = $class;
    } else {
        echo "✅ $class\n";
    }
}

if (empty($missing)) {
    echo "\n✅ Alle Klassen erfolgreich geladen!\n";
    exit(0);
} else {
    echo "\n❌ Fehlende Klassen:\n";
    foreach ($missing as $class) {
        echo " - $class\n";
    }
    exit(1);
}
