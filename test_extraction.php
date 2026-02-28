<?php
// Direct test of extraction patterns

$text = "The tufted duck (or tufted pochard) (Aythya fuligula) is a small diving duck with a population of nearly one million birds, found in northern Eurasia. They are partially migratory. The scientific name is derived from Ancient Greek aithuia, an unidentified seabird mentioned by authors such as Hesychius and Aristotle, and Latin fuligo 'soot' and gula 'throat'. It is a game bird.

The only ducks that are similar are the greater scaup and lesser scaup, but these species lack the tuft and emit a different call.

In northern Europe breeding takes place between mid May and the end of July.

Their breeding habitat is close to marshes and lakes with plenty of vegetation to conceal the nest. They are also found on coastal lagoons, shorelines and sheltered ponds.

They overwinter in the milder south and west of Europe, southern Asia and all year in the British Isles.";

echo "=== TESTING LATIN NAME ===\n";
if (preg_match('/\(([A-Z][a-z]+\s+[a-z]+)\)\s+is\s+a/i', $text, $matches)) {
    echo "Found: " . $matches[1] . "\n";
} else {
    echo "NOT FOUND\n";
}

echo "\n=== TESTING SIMILAR SPECIES ===\n";
if (preg_match('/(?:only|similar)\s+(?:ducks?|birds?|species)\s+(?:that\s+)?(?:are|is)\s+(?:similar|like)\s+(?:are|is)\s+(?:the\s+)?([^,]+(?:,\s*[^,]+)*)[,.]/', $text, $matches)) {
    echo "Found: " . $matches[1] . "\n";
} else {
    echo "NOT FOUND\n";
}

echo "\n=== TESTING BREEDING SEASON ===\n";
if (preg_match('/breeding\s+takes\s+place\s+between\s+([^.]+)/i', $text, $matches)) {
    echo "Found: " . $matches[1] . "\n";
} else {
    echo "NOT FOUND\n";
}

echo "\n=== TESTING HABITAT ===\n";
if (preg_match('/(?:breeding\s+)?habitat\s+is\s+([^.]+)\./i', $text, $matches)) {
    echo "Found: " . $matches[1] . "\n";
} else {
    echo "NOT FOUND\n";
}

echo "\n=== TESTING UK DISTRIBUTION ===\n";
if (preg_match('/(?:all year|year-round|resident)\s+in\s+(?:the\s+)?(?:British Isles|UK|Britain)[^.]*\./i', $text, $matches)) {
    echo "Found: " . $matches[0] . "\n";
} else {
    echo "NOT FOUND\n";
}
