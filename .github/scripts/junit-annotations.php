<?php

/*
 * Lit le rapport JUnit de PHPUnit et écrit chaque test raté sous forme d'« annotation » GitHub.
 * Les annotations s'affichent directement sur la page de la PR : pas besoin d'ouvrir les logs.
 * Usage : php .github/scripts/junit-annotations.php junit.xml
 */
$file = $argv[1] ?? 'junit.xml';
if (! is_file($file)) {
    echo "::error::Pas de rapport de tests ($file) : PHPUnit n'a pas pu démarrer.\n";
    exit(0);
}

$xml = simplexml_load_file($file);
foreach ($xml->xpath('//testcase[failure or error]') as $case) {
    $problem = $case->failure ?? $case->error;
    $message = trim(preg_replace('/\s+/', ' ', (string) $problem));
    $title = $case['class'].'::'.$case['name'];
    // GitHub limite la taille d'une annotation : on garde le début du message.
    printf("::error file=%s,line=%d,title=%s::%s\n", $case['file'], (int) $case['line'], $title, substr($message, 0, 900));
}
