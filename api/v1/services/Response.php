<?php
/**
 * Standardized JSON API Response and Request Parser
 */
class Response {
    public static function handleCors(): void {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept, X-Requested-With, Origin');
        header('Access-Control-Max-Age: 86400');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit();
        }
    }

    public static function json($data = null, int $status = 200, array $meta = []): void {
        self::handleCors();
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);

        $response = [
            'success' => $status >= 200 && $status < 300,
            'status'  => $status,
            'data'    => $data
        ];

        if (!empty($meta)) {
            $response['meta'] = $meta;
        }

        echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit();
    }

    public static function error(string $message, int $status = 400, array $errors = []): void {
        self::handleCors();
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);

        $response = [
            'success' => false,
            'status'  => $status,
            'message' => $message
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit();
    }

    public static function paginate(array $items, int $page, int $limit, ?int $total = null, ?bool $hasMore = null): void {
        if ($hasMore === null && $total !== null) {
            $hasMore = ($page * $limit) < $total;
        }

        $meta = [
            'page'     => $page,
            'limit'    => $limit,
            'has_more' => (bool)$hasMore
        ];

        if ($total !== null) {
            $meta['total'] = $total;
            $meta['total_pages'] = (int)ceil($total / max(1, $limit));
        }

        self::json($items, 200, $meta);
    }

    /**
     * Retrieve and decode JSON input payload, falling back to $_POST
     */
    public static function getBody(): array {
        $raw = file_get_contents('php://input');
        if (!empty($raw)) {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                return $json;
            }
        }
        return $_POST;
    }
}
