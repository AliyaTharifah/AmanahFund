<?php
declare(strict_types=1);

class Controller
{
    protected function view(string $viewPath, array $data = [], string $layout = 'main'): void
    {
        extract($data, EXTR_SKIP);
        $flash = Session::getFlash();
        $currentUser = Session::user();

        $viewFile = APP_PATH . '/views/' . $viewPath . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View tidak ditemukan: {$viewPath}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === 'none') {
            echo $content;
            Session::clearOld();
            return;
        }

        $layoutFile = APP_PATH . '/views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException("Layout tidak ditemukan: {$layout}");
        }

        require $layoutFile;
        Session::clearOld();
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . url($path));
        exit;
    }

    protected function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    protected function model(string $name): object
    {
        $file = APP_PATH . '/models/' . $name . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Model tidak ditemukan: {$name}");
        }
        require_once $file;
        return new $name();
    }
}
