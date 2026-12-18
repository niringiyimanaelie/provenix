<?php
/** Local-only regression checks for the editorial rebrand migration. */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit();
}
chdir(dirname(__DIR__));
require 'vendor/autoload.php';
require 'ecrire/inc_version.php';
include_spip('inc/config');
include_spip('inc/provenix_rebrand');
include_spip('provenix_site_fonctions');
if (strpos((string) lire_config('adresse_site'), 'http://localhost:') !== 0) {
    throw new RuntimeException('This check is restricted to the local preview.');
}
$GLOBALS['visiteur_session'] = sql_fetsel('*', 'spip_auteurs', "statut='0minirezo' AND webmestre='oui'");
function rebrand_check($ok, $label)
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
    echo 'PASS ' . $label . "\n";
}
$before = sql_allfetsel('*', 'spip_articles', '', '', 'id_article');
$ids = lire_config('provenix_articles');
$content = lire_config('provenix_contenu');
$url = lire_config('adresse_site');
provenix_rebrand_derivara();
rebrand_check($before === sql_allfetsel('*', 'spip_articles', '', '', 'id_article'), 'Repeated migration preserves article content, IDs, and publication status');
rebrand_check($ids === lire_config('provenix_articles'), 'Existing article bindings preserved');
rebrand_check($content === lire_config('provenix_contenu'), 'Repeated migration preserves shared content');
rebrand_check($url === lire_config('adresse_site'), 'Environment-specific site URL preserved');
rebrand_check(lire_config('nom_site') === 'Derivara', 'Site identity uses Derivara');
rebrand_check(provenix_valeur('contact_email') === 'niringiyimanaelie@gmail.com', 'Contact recipient is the chosen existing address');
foreach (json_decode(file_get_contents('plugins/provenix_site/initial-content.json'), true) as $key => $value) {
    rebrand_check(!preg_match('/provenix|getprovenix|\bPX\b/i', provenix_valeur($key)), 'No former branding in ' . $key);
}
