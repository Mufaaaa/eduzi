<?php

namespace App\Console\Commands;

use App\Models\KnowledgeChunk;
use App\Services\EduziChatbotService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Smalot\PdfParser\Parser;

class IngestKnowledgePdf extends Command
{
    protected $signature = 'eduzi:ingest-pdf {--fresh : Hapus data chunk lama sebelum memproses ulang}';
    protected $description = 'Ekstrak teks PDF Buku KIA & PGS Kemenkes, pecah menjadi chunks, dan simpan vektor embedding ke MySQL';

    public function handle(EduziChatbotService $chatbotService): int
    {
        if ($this->option('fresh')) {
            KnowledgeChunk::truncate();
            Cache::forget('eduzi_knowledge_chunks');
            Cache::store('file')->forget('eduzi_knowledge_vectors');
            $this->warn('Tabel knowledge_chunks dikosongkan.');
        }

        $documents = [
            [
                'path' => storage_path('app/knowledge_pdfs/buku_kia_2024.pdf'),
                'source' => 'Buku KIA 2024',
                'default_category' => 'kia_umum',
            ],
            [
                'path' => storage_path('app/knowledge_pdfs/pgs_bumil_busui_2021.pdf'),
                'source' => 'PGS Bumil Busui 2021',
                'default_category' => 'gizi_seimbang',
            ],
        ];

        $parser = new Parser();

        foreach ($documents as $doc) {
            if (!file_exists($doc['path'])) {
                $this->error("File tidak ditemukan: {$doc['path']}");
                continue;
            }

            $this->info("Membaca PDF: {$doc['source']}...");
            $pdf = $parser->parseFile($doc['path']);
            $pages = $pdf->getPages();
            $totalPages = count($pages);

            $this->info("Total halaman ditemukan: {$totalPages}. Memulai ekstraksi & embedding...");
            $bar = $this->output->createProgressBar($totalPages);
            $bar->start();

            foreach ($pages as $index => $page) {
                $pageNumber = $index + 1;
                $rawText = $page->getText();

                // Bersihkan spasi berlebih, karakter aneh, dan nomor halaman kosong
                $cleanText = preg_replace('/\s+/', ' ', trim($rawText));

                // Lewati halaman sampul/kosong/daftar isi yang teksnya terlalu sedikit (< 120 karakter)
                if (mb_strlen($cleanText) < 120) {
                    $bar->advance();
                    continue;
                }

                // Deteksi kategori otomatis berdasarkan kata kunci halaman
                $category = $this->detectCategory($cleanText, $doc['default_category']);

                // Pecah per halaman jika panjang (> 1800 karakter) menjadi 2 sub-chunk dengan overlap 200 karakter
                $textChunks = $this->splitTextWithOverlap($cleanText, 1600, 200);

                foreach ($textChunks as $chunkText) {
                    $embedding = $chatbotService->getEmbedding($chunkText);

                    if (!empty($embedding)) {
                        KnowledgeChunk::create([
                            'source_document' => $doc['source'],
                            'category' => $category,
                            'page_reference' => "Hal. {$pageNumber}",
                            'content' => $chunkText,
                            'embedding' => $embedding,
                        ]);
                    }

                    // Jeda singkat 150ms agar tidak terkena rate-limit Gemini Free/Pro Tier
                    usleep(150000);
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);
        }

        Cache::forget('eduzi_knowledge_chunks');
        Cache::store('file')->forget('eduzi_knowledge_vectors');
        $this->info('Selesai! Seluruh knowledge base Kemenkes berhasil disimpan ke MySQL.');

        return self::SUCCESS;
    }

    /**
     * Pecah teks panjang menjadi potongan berukuran seragam dengan overlap agar konteks kalimat tidak terputus
     */
    private function splitTextWithOverlap(string $text, int $chunkSize = 1600, int $overlap = 200): array
    {
        $length = mb_strlen($text);
        if ($length <= $chunkSize) {
            return [$text];
        }

        $chunks = [];
        $start = 0;

        while ($start < $length) {
            $chunks[] = mb_substr($text, $start, $chunkSize);
            $start += ($chunkSize - $overlap);
        }

        return $chunks;
    }

    /**
     * Klasifikasi kategori sederhana berdasarkan kata kunci konten
     */
    private function detectCategory(string $text, string $fallback): string
    {
        $lower = mb_strtolower($text);

        if (str_contains($lower, 'tanda bahaya') || str_contains($lower, 'segera bawa ke')) {
            return 'tanda_bahaya';
        }
        if (str_contains($lower, 'mpasi') || str_contains($lower, 'makanan pendamping') || str_contains($lower, '6-8 bulan')) {
            return 'mpasi';
        }
        if (str_contains($lower, 'menyusui') || str_contains($lower, 'asi eksklusif') || str_contains($lower, 'nifas')) {
            return 'menyusui';
        }
        if (str_contains($lower, 'ibu hamil') || str_contains($lower, 'trimester') || str_contains($lower, 'tablet tambah darah')) {
            return 'kehamilan';
        }
        if (str_contains($lower, 'stunting') || str_contains($lower, 'kurva pertumbuhan') || str_contains($lower, 'berat badan')) {
            return 'pertumbuhan_anak';
        }

        return $fallback;
    }
}