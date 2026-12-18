<?php
if (!defined('_ECRIRE_INC_VERSION')) {
    return;
}

/** One-time editorial migration; internal identifiers and mail credentials stay stable. */
function provenix_rebrand_derivara()
{
    include_spip('inc/config');
    include_spip('inc/provenix_articles');
    include_spip('action/editer_article');
    include_spip('action/editer_rubrique');

    $rename = static function ($text) {
        $text = str_ireplace('info@getprovenix.com', 'niringiyimanaelie@gmail.com', (string) $text);
        $text = str_ireplace(['https://www.getprovenix.com', 'https://getprovenix.com', 'http://www.getprovenix.com', 'http://getprovenix.com'], 'https://derivara.com', $text);
        return str_ireplace('Provenix', 'Derivara', $text);
    };

    $content = lire_config('provenix_contenu', []);
    foreach ($content as $key => $value) {
        if (is_string($value)) {
            $content[$key] = $rename($value);
        }
    }
    $content['contact_email'] = 'niringiyimanaelie@gmail.com';
    foreach (['inc_header_004', 'inc_footer_002'] as $key) {
        if (strcasecmp(trim($content[$key] ?? '', '. '), 'Derivara') === 0) {
            $content[$key] = 'Derivara';
        }
    }
    unset($content['inc_header_003'], $content['inc_footer_001']);
    ecrire_config('provenix_contenu', $content);

    foreach (provenix_article_plan()['articles'] as $article) {
        $id = (int) lire_config('provenix_articles/' . $article['role'], 0);
        if (!$id) {
            continue;
        }
        $row = sql_fetsel('*', 'spip_articles', 'id_article=' . $id);
        if (!$row) {
            continue;
        }
        $changes = [];
        foreach (array_keys($article['fields']) as $field) {
            $value = (string) ($row[$field] ?? '');
            if (($renamed = $rename($value)) !== $value) {
                $changes[$field] = $renamed;
            }
        }
        if ($changes && ($error = article_modifier($id, $changes))) {
            throw new RuntimeException('Could not update article ' . $id . ': ' . $error);
        }
    }

    foreach (lire_config('provenix_sections', []) as $id) {
        $id = (int) $id;
        $row = sql_fetsel('titre,descriptif,texte', 'spip_rubriques', 'id_rubrique=' . $id);
        if (!$row) {
            continue;
        }
        $changes = [];
        foreach ($row as $field => $value) {
            if (($renamed = $rename($value)) !== (string) $value) {
                $changes[$field] = $renamed;
            }
        }
        if ($changes && ($error = rubrique_modifier($id, $changes))) {
            throw new RuntimeException('Could not update section ' . $id . ': ' . $error);
        }
    }

    foreach (['nom_site', 'slogan_site', 'descriptif_site'] as $key) {
        $value = (string) lire_config($key, '');
        if (($renamed = $rename($value)) !== $value) {
            ecrire_config($key, $renamed);
        }
    }
    unset($GLOBALS['provenix_article_cache']);
    include_spip('inc/invalideur');
    suivre_invalideur('1');
}
