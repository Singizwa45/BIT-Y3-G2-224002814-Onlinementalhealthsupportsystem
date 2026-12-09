<?php
declare(strict_types=1);

final class ApiController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function search(): never
    {
        require_role(['admin', 'counsellor']);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $query = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($query) < 2) {
            echo json_encode(['results' => []], JSON_THROW_ON_ERROR);
            exit;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, full_name, specialization FROM counsellors
             WHERE full_name LIKE ? OR specialization LIKE ?
             ORDER BY full_name LIMIT 10'
        );
        $term = '%' . $query . '%';
        $statement->execute([$term, $term]);
        echo json_encode(['results' => $statement->fetchAll()], JSON_THROW_ON_ERROR);
        exit;
    }
}
