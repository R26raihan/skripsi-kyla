<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Integrasi Google AI Studio (Gemini) untuk menghasilkan insight analitik
 * berbasis data performa Instagram @papiama pada halaman Analisis.
 */
class GeminiAnalysisService
{
    public function isConfigured(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    public function model(): string
    {
        return (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
    }

    /**
     * Menghasilkan ringkasan & rekomendasi aksi berbasis AI untuk tab analisis aktif.
     *
     * @return array{
     *   ok: bool,
     *   model?: string,
     *   generated_at?: string,
     *   ringkasan?: string,
     *   temuan_utama?: list<string>,
     *   rekomendasi_aksi?: list<string>,
     *   peringatan?: string|null,
     *   error?: string
     * }
     */
    public function analyze(
        string $tab,
        int $period,
        DummyAnalyticsService $analytics,
        ?string $heatmapFormat = null,
        ?string $customQuestion = null,
    ): array {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'error' => 'API key Gemini belum diatur. Isi GEMINI_API_KEY pada file .env terlebih dahulu.',
            ];
        }

        $contextPayload = $this->buildContextPayload($tab, $period, $analytics, $heatmapFormat);
        $prompt = $this->buildPrompt($tab, $period, $contextPayload, $customQuestion);

        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $model = $this->model();
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        try {
            $response = Http::timeout((int) config('services.gemini.timeout', 30))
                ->acceptJson()
                ->withQueryParameters(['key' => config('services.gemini.api_key')])
                ->post($endpoint, [
                    'systemInstruction' => [
                        'parts' => [[
                            'text' => 'Kamu adalah analis media sosial senior untuk restoran Indonesia bernama Papiama (@papiama). '
                                .'Analisis HANYA berdasarkan angka data yang diberikan, gunakan bahasa Indonesia yang ringkas, jelas, dan langsung bisa dieksekusi tim marketing. '
                                .'Jangan mengarang angka di luar data.',
                        ]],
                    ],
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [['text' => $prompt]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'ringkasan' => ['type' => 'STRING'],
                                'temuan_utama' => [
                                    'type' => 'ARRAY',
                                    'items' => ['type' => 'STRING'],
                                ],
                                'rekomendasi_aksi' => [
                                    'type' => 'ARRAY',
                                    'items' => ['type' => 'STRING'],
                                ],
                                'peringatan' => ['type' => 'STRING', 'nullable' => true],
                            ],
                            'required' => ['ringkasan', 'temuan_utama', 'rekomendasi_aksi'],
                        ],
                    ],
                ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'error' => 'Gagal menghubungi Google AI Studio: '.$e->getMessage(),
            ];
        }

        if ($response->failed()) {
            $apiMsg = (string) data_get($response->json(), 'error.message', 'Permintaan ke Gemini API gagal.');

            return [
                'ok' => false,
                'error' => "Gemini API error (HTTP {$response->status()}): {$apiMsg}",
            ];
        }

        $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $decoded = json_decode($rawText, true);

        if (! is_array($decoded) || empty($decoded['ringkasan'])) {
            return [
                'ok' => false,
                'error' => 'Respons AI tidak sesuai format yang diharapkan. Coba ulangi beberapa saat lagi.',
            ];
        }

        return [
            'ok' => true,
            'model' => (string) data_get($response->json(), 'modelVersion', $model),
            'generated_at' => now('Asia/Jakarta')->format('d M Y, H:i').' WIB',
            'ringkasan' => trim((string) $decoded['ringkasan']),
            'temuan_utama' => array_values(array_filter(array_map('strval', (array) ($decoded['temuan_utama'] ?? [])))),
            'rekomendasi_aksi' => array_values(array_filter(array_map('strval', (array) ($decoded['rekomendasi_aksi'] ?? [])))),
            'peringatan' => isset($decoded['peringatan']) && trim((string) $decoded['peringatan']) !== ''
                ? trim((string) $decoded['peringatan'])
                : null,
        ];
    }

    private function buildContextPayload(
        string $tab,
        int $period,
        DummyAnalyticsService $analytics,
        ?string $heatmapFormat,
    ): array {
        if ($tab === 'timing') {
            $heatmap = $analytics->getPostingHeatmap($period, $heatmapFormat ?: null);

            $slots = [];
            foreach ($heatmap['series'] as $dayRow) {
                foreach ($dayRow['data'] as $cell) {
                    if ($cell['count'] > 0) {
                        $slots[] = [
                            'hari' => $dayRow['name'],
                            'jam' => $cell['x'],
                            'rata_views_7hari' => $cell['y'],
                            'jumlah_post' => $cell['count'],
                        ];
                    }
                }
            }

            usort($slots, fn ($a, $b) => $b['rata_views_7hari'] <=> $a['rata_views_7hari']);

            return [
                'dimensi' => 'Waktu Posting (Hari x Jam WIB)',
                'filter_format' => $heatmapFormat ?: 'semua format',
                'slot_terbaik' => $heatmap['best_slot'],
                'top_10_slot' => array_slice($slots, 0, 10),
                'bottom_5_slot' => array_slice(array_reverse($slots), 0, 5),
            ];
        }

        $group = $analytics->getGroupAnalysis($tab, $period);

        return [
            'dimensi' => $tab,
            'jumlah_postingan' => $group['post_count'],
            'rata_rata_umum_views_7hari' => $group['overall_avg_views'],
            'rincian' => $group['rows']->take(15)->map(fn (array $r) => [
                'label' => $r['label'],
                'jumlah_post' => $r['count'],
                'total_views' => $r['total_views'],
                'rata_views_7hari' => $r['avg_views'],
                'er_persen' => $r['avg_er'],
                'save_rate_persen' => $r['save_rate'],
                'share_rate_persen' => $r['share_rate'],
                'indeks_performa' => $r['performance_index'],
                'data_sedikit' => $r['is_low_data'],
            ])->values()->all(),
        ];
    }

    private function buildPrompt(string $tab, int $period, array $payload, ?string $customQuestion): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $extra = filled($customQuestion)
            ? "\nPertanyaan tambahan dari tim marketing yang wajib dijawab dalam ringkasan/rekomendasi: \"{$customQuestion}\"\n"
            : '';

        return <<<PROMPT
Analisis performa Instagram akun restoran @papiama untuk periode {$period} hari terakhir pada dimensi "{$tab}".

Data aktual (JSON):
{$json}
{$extra}
Kembalikan JSON dengan field:
- "ringkasan": 2-3 kalimat ringkasan eksekutif yang menyebut angka kunci dari data.
- "temuan_utama": tepat 3 poin temuan paling menonjol (singkat, berbasis angka).
- "rekomendasi_aksi": tepat 3 langkah konkret konten berikutnya untuk tim marketing Papiama.
- "peringatan": 1 kalimat catatan bila ada kelompok berlabel data_sedikit (< 3 postingan) atau potensi bias, atau null jika tidak perlu.
PROMPT;
    }
}
