<?php

header('Content-Type: ' . $tipoMime);
header('Content-Disposition: attachment; filename="' . str_replace('"', '', basename((string) $nomeFile)) . '"');
header('Content-Length: ' . strlen($contenuto));
header('X-Content-Type-Options: nosniff');
echo $contenuto;
