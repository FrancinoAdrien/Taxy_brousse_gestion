<?php

namespace App\Core;

require_once __DIR__ . '/helpers.php';

class View
{
    public static function render(string $view, array $data = [], string $layout = 'layouts/app'): void
    {
        $data['authUser'] = Auth::user();
        $data['flash'] = Flash::pull();
        $data['csrfField'] = Csrf::field();
        $data['currentPath'] = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        extract($data);
        ob_start();
        require __DIR__ . '/../views/' . $view . '.php';
        $content = ob_get_clean();

        require __DIR__ . '/../views/' . $layout . '.php';
    }
}
