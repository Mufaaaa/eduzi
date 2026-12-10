<?php

namespace App\Services;

use App\Models\DataAnak;
use App\Models\KnowledgeChunk;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class EduziChatbotService
{
    private string $apiKey;
    private string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';

    public function __construct()
    {
        $this->apiKey = config('services.gemini.key');
    }

    /**
     * 1. Ubah teks menjadi vektor embedding menggunakan Gemini
     */
    /**
     * 1. Ubah teks menjadi vektor embedding menggunakan Gemini
     */
    public function getEmbedding(string $text): array
    {
        $response = Http::withOptions([
                'verify' => !app()->isLocal(),
                'curl' => [
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                ],
            ])
            ->connectTimeout(20)
            ->timeout(45)
            ->retry(3, 1000)
            ->post(
                "{$this->baseUrl}/gemini-embedding-001:embedContent?key={$this->apiKey}",
                [
                    'model' => 'models/gemini-embedding-001',
                    'content' => [
                        'parts' => [['text' => $text]]
                    ]
                ]
            );

        if ($response->failed()) {
            throw new \RuntimeException('Gemini Embedding API Error: ' . $response->body());
        }

        return $response->json('embedding.values', []);
    }

    /**
     * 2. Cari Top-K potongan dokumen paling relevan (Cosine Similarity)
     */
    public function retrieveRelevantChunks(string $query, int $topK = 4): array
    {
        $queryVector = $this->getEmbedding($query);
        if (empty($queryVector)) {
            return [];
        }

        // Cache vektor ringkas (id + packed binary floats) di file cache agar tidak melebihi batas MEDIUMTEXT tabel cache MySQL
        $cachedVectors = Cache::store('file')->remember('eduzi_knowledge_vectors', 3600, function () {
            return KnowledgeChunk::select('id', 'embedding')
                ->get()
                ->map(fn ($chunk) => [
                    'id' => $chunk->id,
                    'vec' => is_array($chunk->embedding) ? pack('f*', ...$chunk->embedding) : '',
                ])
                ->all();
        });

        $scored = [];
        foreach ($cachedVectors as $item) {
            if (empty($item['vec'])) {
                continue;
            }
            $embedding = array_values(unpack('f*', $item['vec']));
            $similarity = $this->cosineSimilarity($queryVector, $embedding);
            if ($similarity >= 0.45) { // Ambang batas relevansi minimum
                $scored[] = [
                    'id' => $item['id'],
                    'score' => $similarity,
                ];
            }
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);
        $topScored = array_slice($scored, 0, $topK);

        if (empty($topScored)) {
            return [];
        }

        $topIds = array_column($topScored, 'id');
        $chunksById = KnowledgeChunk::select('id', 'source_document', 'category', 'page_reference', 'content')
            ->whereIn('id', $topIds)
            ->get()
            ->keyBy('id');

        $results = [];
        foreach ($topScored as $item) {
            $chunk = $chunksById->get($item['id']);
            if ($chunk) {
                $results[] = [
                    'chunk' => $chunk,
                    'score' => $item['score'],
                ];
            }
        }

        return $results;
    }

    /**
     * 3. Susun konteks profil anak & hasil kalkulator terbaru
     */
    public function buildChildContext(?int $userId, ?int $anakId): string
    {
        if (!$userId) {
            return "Pengguna belum memiliki data profil anak yang tersimpan.";
        }

        $query = DataAnak::with(['hasilKalkulator' => fn($q) => $q->latest()->limit(1)])
            ->where('id_user', $userId);

        $anak = $anakId ? $query->where('id', $anakId)->first() : $query->latest()->first();

        if (!$anak) {
            return "Pengguna belum mengisi data anak di kalkulator pertumbuhan.";
        }

        $gender = $anak->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan';
        $context = "DATA ANAK PENGGUNA:\n"
            . "- Nama: {$anak->nama_anak}\n"
            . "- Jenis Kelamin: {$gender}\n"
            . "- Usia: {$anak->umur_bulan} bulan\n"
            . "- Tinggi/Panjang Badan: {$anak->tinggi_badan} cm\n"
            . "- Berat Badan: {$anak->berat_badan} kg\n";

        $hasil = $anak->hasilKalkulator->first();
        if ($hasil) {
            $context .= "HASIL KALKULATOR PERTUMBUHAN TERAKHIR:\n"
                . "- Status/Prediksi: {$hasil->hasil_prediksi}\n"
                . "- Penjelasan Sistem: {$hasil->penjelasan}\n"
                . "- Rekomendasi Sistem: {$hasil->rekomendasi}\n";
        }

        return $context;
    }

    /**
     * 4. Generate jawaban dari Gemini 2.5 Flash
     */
    public function generateReply(string $userMessage, array $chatHistory, string $childContext, array $retrievedChunks): array
    {
        $ragContext = "";
        $sourcesUsed = [];

        foreach ($retrievedChunks as $item) {
            $c = $item['chunk'];
            $ragContext .= "[Sumber: {$c->source_document} | {$c->page_reference}]\n{$c->content}\n\n";
            $sourcesUsed[] = [
                'document' => $c->source_document,
                'page' => $c->page_reference,
                'category' => $c->category,
            ];
        }

        $response = Http::withOptions([
                'verify' => !app()->isLocal(),
                'curl' => [
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                ],
            ])
            ->connectTimeout(20)
            ->timeout(60)
            ->post(
                "{$this->baseUrl}/gemini-2.5-flash:generateContent?key={$this->apiKey}",
                [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemInstruction]]
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.3,
                        'maxOutputTokens' => 1024,
                    ]
                ]
            );

        $systemInstruction = <<<PROMPT
Anda adalah "Konselor Virtual Eduzi", asisten edukasi gizi ibu hamil, ibu menyusui, dan pencegahan stunting anak berbasis pedoman resmi Kementerian Kesehatan RI (Buku KIA 2024 dan Pedoman Gizi Seimbang Ibu Hamil & Menyusui 2021).

ATURAN WAJIB (GUARDRAILS):
1. Jawab dengan bahasa Indonesia yang hangat, empatik, praktis, dan mudah dipahami oleh ibu/orang tua.
2. Gunakan DATA ANAK & HASIL KALKULATOR di bawah ini untuk mempersonalisasi jawaban (misalnya menyesuaikan tekstur/porsi MPASI dengan usia bulan anak dan menindaklanjuti hasil prediksi kalkulator tanpa bertentangan dengannya).
3. Utamakan fakta dari REFERENSI DOKUMEN KEMENKES yang disertakan. Jangan mengarang angka dosis suplemen/obat.
4. DETEKSI TANDA BAHAYA: Jika pengguna menyebutkan gejala tanda bahaya pada ibu hamil/nifas (perdarahan, demam tinggi, bengkak wajah/tangan, sakit kepala hebat, gerakan janin berkurang) atau pada bayi/anak (tidak mau menyusu/makan, muntah terus, kejang, sesak napas, demam tinggi, diare berat), segera beri peringatan tegas untuk membawa ke Posyandu, Puskesmas, atau RS terdekat.
5. Jika pengguna menanyakan cara menghitung status gizi anak, sarankan untuk menggunakan fitur Kalkulator Pertumbuhan Eduzi.

{$childContext}

REFERENSI DOKUMEN KEMENKES:
{$ragContext}
PROMPT;

        // Format riwayat percakapan (maksimal 8 pesan terakhir agar hemat token)
        $contents = [];
        foreach (array_slice($chatHistory, -8) as $msg) {
            $contents[] = [
                'role' => $msg['role'], // 'user' atau 'model'
                'parts' => [['text' => $msg['message']]]
            ];
        }

        // Tambahkan pesan terbaru user
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userMessage]]
        ];

        $response = Http::timeout(30)->post(
            "{$this->baseUrl}/gemini-2.5-flash:generateContent?key={$this->apiKey}",
            [
                'systemInstruction' => [
                    'parts' => [['text' => $systemInstruction]]
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.3, // Rendah agar tetap patuh pada fakta Kemenkes
                    'maxOutputTokens' => 1024,
                ]
            ]
        );

        $replyText = $response->json('candidates.0.content.parts.0.text')
            ?? 'Maaf, sistem konselor sedang mengalami gangguan sementara. Silakan coba beberapa saat lagi.';

        // Hapus duplikasi sumber referensi
        $uniqueSources = array_values(array_unique($sourcesUsed, SORT_REGULAR));

        return [
            'reply' => $replyText,
            'sources' => $uniqueSources,
        ];
    }

    private function cosineSimilarity(array $vecA, array $vecB): float
    {
        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        $count = min(count($vecA), count($vecB));

        for ($i = 0; $i < $count; $i++) {
            $dotProduct += $vecA[$i] * $vecB[$i];
            $normA += $vecA[$i] ** 2;
            $normB += $vecB[$i] ** 2;
        }

        if ($normA == 0 || $normB == 0) {
            return 0.0;
        }

        return $dotProduct / (sqrt($normA) * sqrt($normB));
    }
}