<?php

function pagination_links(array $result, string $baseUrl, array $query = []): string
{
    if ($result['last_page'] <= 1) {
        return '';
    }

    $html = '<nav aria-label="Pagination"><ul class="pagination">';
    for ($i = 1; $i <= $result['last_page']; $i++) {
        $query['page'] = $i;
        $url = $baseUrl . '?' . http_build_query($query);
        $active = $i === $result['page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . htmlspecialchars($url) . '">' . $i . '</a></li>';
    }
    $html .= '</ul></nav>';

    return $html;
}

function status_badge(string $status): string
{
    $map = [
        'en_attente' => 'warning text-dark',
        'confirmee' => 'success',
        'annulee' => 'danger',
        'terminee' => 'secondary',
    ];
    $class = $map[$status] ?? 'secondary';

    return '<span class="badge text-bg-' . $class . '">' . htmlspecialchars(str_replace('_', ' ', $status)) . '</span>';
}

function field_error(array $errors, string $field): string
{
    if (empty($errors[$field])) {
        return '';
    }

    return '<div class="invalid-feedback d-block">' . htmlspecialchars($errors[$field][0]) . '</div>';
}

function field_class(array $errors, string $field, string $base = 'form-control'): string
{
    return $base . (!empty($errors[$field]) ? ' is-invalid' : '');
}

/** Langue courante de l'interface (preference de l'utilisateur, chargee a la connexion). */
function current_locale(): string
{
    $locale = $_SESSION['locale'] ?? 'fr';
    return in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
}

/**
 * Traduit un libelle (fichiers app/lang/<langue>.php). Les arguments optionnels sont
 * inseres avec sprintf. Si la cle manque, on retombe sur le francais puis sur la cle.
 */
function __(string $key, ...$args): string
{
    static $cache = [];
    $locale = current_locale();
    foreach ([$locale, 'fr'] as $lang) {
        if (!isset($cache[$lang])) {
            $file = __DIR__ . '/../lang/' . $lang . '.php';
            $cache[$lang] = is_file($file) ? require $file : [];
        }
        if (isset($cache[$lang][$key])) {
            return $args ? vsprintf($cache[$lang][$key], $args) : $cache[$lang][$key];
        }
    }
    return $key;
}
