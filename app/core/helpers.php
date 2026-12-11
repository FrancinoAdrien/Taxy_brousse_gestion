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
