<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Exception;

class CbirService
{
    protected string $flaskUrl;

    public function __construct()
    {
        $this->flaskUrl = rtrim(env('FLASK_CBIR_URL', 'http://127.0.0.1:5001'), '/');
    }

    public function extractFeatures(string $realPath, ?string $originalName = null): array
    {
        if (!file_exists($realPath)) {
            throw new Exception("File sementara tidak ditemukan di path: {$realPath}");
        }

        $filename = $originalName ?: basename($realPath);
        $stream = fopen($realPath, 'r');

        try {
            $response = Http::timeout(30)
                ->attach('image', $stream, $filename)
                ->post("{$this->flaskUrl}/extract");
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if ($response->failed()) {
            throw new Exception('Gagal mengambil fitur dari Flask: ' . $response->body());
        }

        $data = $response->json();

        if (!is_array($data) || empty($data['success'])) {
            $msg = $data['message'] ?? $response->body();
            throw new Exception("Flask gagal mengekstrak fitur: {$msg}");
        }

        return $data['features'] ?? [];
    }

    /**
     * Menghitung Cosine Similarity antara dua vektor fitur.
     * Hasil 0 s.d. 1, semakin mendekati 1 semakin mirip.
     */
    public function cosineSimilarity(array $a, array $b): float
    {
        $dotProduct = 0;
        $normA = 0;
        $normB = 0;

        foreach ($a as $i => $nilaiA) {
            $nilaiB = $b[$i] ?? 0;
            $dotProduct += $nilaiA * $nilaiB;
            $normA += $nilaiA * $nilaiA;
            $normB += $nilaiB * $nilaiB;
        }

        if ($normA == 0 || $normB == 0) {
            return 0;
        }

        return $dotProduct / (sqrt($normA) * sqrt($normB));
    }
}