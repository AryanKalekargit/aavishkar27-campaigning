<?php
namespace App\Core;

class Response {
    public static function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    public static function redirect(string $url): void {
        header("Location: " . $url);
        exit;
    }

    public static function render(string $viewPath, array $data = [], ?string $layout = 'layouts/portal'): void {
        // Extract data for views
        extract($data);

        // Capture view content
        ob_start();
        $fullViewPath = __DIR__ . '/../../views/' . $viewPath . '.php';
        if (!file_exists($fullViewPath)) {
            echo "<div style='color:red;padding:2rem;'>View not found: " . htmlspecialchars($viewPath) . "</div>";
        } else {
            require $fullViewPath;
        }
        $content = ob_get_clean();

        // If no layout is specified, just output content
        if ($layout === null) {
            echo $content;
            return;
        }

        // Render inside layout
        $fullLayoutPath = __DIR__ . '/../../views/' . $layout . '.php';
        if (file_exists($fullLayoutPath)) {
            require $fullLayoutPath;
        } else {
            echo $content;
        }
    }
}
