<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\RiwayatChatbot;
use App\Models\Artikel;
use App\Services\EduziChatbotService;

class GeminiChatController extends Controller
{
    public function handle(Request $request, EduziChatbotService $chatbot)
    {
        $request->validate([
            'session_id' => 'nullable|string|max:100',
            'id_anak'    => 'nullable|integer',
            'messages'   => 'nullable|array',
        ]);

        $apiKey = config('services.gemini.key');
        if (!$apiKey) {
            return response()->json(['error' => 'GEMINI_API_KEY belum diset.'], 500);
        }

        // 1. SUSUN RIWAYAT PESAN DENGAN SLIDING WINDOW (8 PESAN TERAKHIR)
        // Dipindah ke atas agar $lastUserText bisa dipakai untuk pencarian RAG
        $messages = $request->input('messages', []);
        $recentMessages = array_slice($messages, -8);

        $contents = [];
        $lastUserText = '';

        foreach ($recentMessages as $m) {
            $role = ($m['role'] ?? 'user') === 'user' ? 'user' : 'model';
            $text = trim($m['text'] ?? '');
            if ($text === '') continue;

            if ($role === 'user') {
                $lastUserText = $text;
            }

            $contents[] = [
                'role'  => $role,
                'parts' => [['text' => $text]],
            ];
        }

        if (empty($contents)) {
            $contents[] = [
                'role'  => 'user',
                'parts' => [['text' => 'Halo!']],
            ];
            $lastUserText = 'Halo!';
        }

        // 2. AMBIL KONTEKS DATA ANAK & HASIL KALKULATOR
        $userId = Auth::id();
        $anakId = $request->input('id_anak');
        $childContext = $chatbot->buildChildContext($userId, $anakId);

        // 3. AMBIL REFERENSI PDF KEMENKES DARI MYSQL (RAG) + ARTIKEL EDUZI DINAMIS
        $ragContext = '';
        if ($lastUserText !== 'Halo!') {
            try {
                $chunks = $chatbot->retrieveRelevantChunks($lastUserText);
                foreach ($chunks as $item) {
                    $c = $item['chunk'];
                    $ragContext .= "[Sumber: {$c->source_document} | {$c->page_reference}]\n{$c->content}\n\n";
                }
            } catch (\Throwable $e) {
                Log::warning('RAG retrieveRelevantChunks gagal, menggunakan cadangan statis.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Cadangan teks statis jika hasil pencarian vektor kosong
        if (empty($ragContext)) {
            $knowledgePath = storage_path('app/knowledge/pedoman_gizi_kia.txt');
            $ragContext = file_exists($knowledgePath) ? file_get_contents($knowledgePath) : '';
        }

        $daftarArtikel = '';
        if (class_exists(Artikel::class)) {
            $judulList = Artikel::latest()->take(8)->pluck('judul')->implode('; ');
            if ($judulList) {
                $daftarArtikel = "\nDaftar Artikel Edukasi di Website Eduzi: [{$judulList}]. Rekomendasikan judul artikel terkait jika sesuai pertanyaan pengguna.";
            }
        }

        // 4. SYSTEM INSTRUCTION + GUARDRAILING
        $systemInstruction = "Anda adalah 'Asisten Konselor Gizi Balita Eduzi'. "
            . "Gunakan kombinasi REFERENSI UTAMA (Buku KIA Kemenkes & Pedoman Gizi Seimbang) dan DATA ANAK PENGGUNA di bawah ini untuk menjawab pertanyaan orang tua secara ramah, singkat, dan praktis.\n\n"
            . "=== PROFIL & HASIL KALKULATOR ANAK ===\n{$childContext}\n======================================\n\n"
            . "=== REFERENSI UTAMA EDUZI ===\n{$ragContext}{$daftarArtikel}\n=============================\n\n"
            . "ATURAN WAJIB:\n"
            . "1. Prioritaskan takaran, porsi, tekstur MPASI, dan panduan dari REFERENSI UTAMA di atas serta sesuaikan dengan usia bulan dan status gizi anak pada PROFIL ANAK.\n"
            . "2. Gunakan pengetahuan alami Anda untuk variasi ide menu pangan lokal atau penjelasan pendukung selama tidak bertentangan dengan pedoman Kemenkes.\n"
            . "3. GUARDRAIL KETAT: DILARANG memberikan diagnosis medis klinis, resep obat, atau tindakan medis darurat. Jika ada tanda bahaya (demam tinggi, kejang, sesak napas, perdarahan, tidak mau menyusu/makan), arahkan segera ke Posyandu/Puskesmas/RS terdekat.\n"
            . "4. Jika pengguna bertanya di luar topik gizi balita, ibu hamil/menyusui, atau pencegahan stunting, TOLAK DENGAN SOPAN menggunakan kalimat: 'Maaf, saya adalah Asisten Edukasi Gizi Eduzi dan hanya dapat menjawab pertanyaan seputar gizi balita serta pencegahan stunting. Untuk konsultasi klinis atau diagnosis penyakit anak, silakan kunjungi dokter atau Puskesmas terdekat.'";

        // 5. KONFIGURASI PAYLOAD & EKSEKUSI API GEMINI
        $payload = [
            'contents' => $contents,
            'system_instruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'generationConfig' => [
                'temperature'     => 0.2,
                'maxOutputTokens' => 1024,
            ],
        ];

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-lite:generateContent';

        try {
            $httpClient = Http::withOptions([
                'verify' => !app()->isLocal(),
                'curl'   => [
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                ],
            ])->connectTimeout(20)->timeout(45);

            $resp = $httpClient->withHeaders([
                'Content-Type' => 'application/json',
            ])->post($url . '?key=' . $apiKey, $payload);

            if (!$resp->ok()) {
                return response()->json(['error' => 'Maaf, asisten sedang sibuk. Silakan coba beberapa saat lagi.'], 500);
            }

            $data  = $resp->json();
            $reply = $data['candidates'][0]['content']['parts'][0]['text'] ?? 'Maaf, saya tidak menemukan jawaban.';

            // 6. SIMPAN RIWAYAT JIKA USER LOGIN (DENGAN AUTO-TITLE SESI)
            if (Auth::check() && $lastUserText !== 'Halo!') {
                $sessionId = $request->input('session_id') ?: 'session_' . time();

                $existingSession = RiwayatChatbot::where('user_id', Auth::id())
                    ->where('session_id', $sessionId)
                    ->first();

                $judulSesi = $existingSession
                    ? $existingSession->judul
                    : Str::limit($lastUserText, 45, '...');

                RiwayatChatbot::create([
                    'user_id'         => Auth::id(),
                    'session_id'      => $sessionId,
                    'judul'           => $judulSesi,
                    'prompt_pengguna' => $lastUserText,
                    'respon_ai'       => $reply,
                ]);
            }

            return response()->json(['text' => $reply], Response::HTTP_OK);

        } catch (\Exception $e) {
            Log::error('GeminiChatController error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Maaf, terjadi kesalahan koneksi server.'], 500);
        }
    }

    // Ambil daftar sesi untuk menu burger
    public function getSessions()
    {
        if (!Auth::check()) {
            return response()->json(['authenticated' => false, 'sessions' => []]);
        }

        $sessions = RiwayatChatbot::where('user_id', Auth::id())
            ->select('session_id')
            ->selectRaw('MAX(judul) as judul, MAX(created_at) as last_active')
            ->groupBy('session_id')
            ->orderByDesc('last_active')
            ->get();

        return response()->json([
            'authenticated' => true,
            'sessions'      => $sessions,
        ]);
    }

    // Ambil isi chat saat salah satu riwayat diklik
    public function getSessionMessages($sessionId)
    {
        if (!Auth::check()) {
            return response()->json(['messages' => []], 401);
        }

        $records = RiwayatChatbot::where('user_id', Auth::id())
            ->where('session_id', $sessionId)
            ->orderBy('created_at', 'asc')
            ->get();

        $formatted = [];
        foreach ($records as $row) {
            $formatted[] = ['role' => 'user', 'text' => $row->prompt_pengguna];
            $formatted[] = ['role' => 'ai', 'text' => $row->respon_ai];
        }

        return response()->json(['messages' => $formatted]);
    }

    // Hapus sesi riwayat tertentu
    public function deleteSession($sessionId)
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        RiwayatChatbot::where('user_id', Auth::id())
            ->where('session_id', $sessionId)
            ->delete();

        return response()->json(['status' => 'deleted']);
    }

    // Pindahkan riwayat chat dari cache browser (guest) ke database setelah user login
    public function syncGuestHistory(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'unauthenticated'], 401);
        }

        $validated = $request->validate([
            'session_id' => 'required|string|max:100',
            'messages'   => 'required|array|min:1',
        ]);

        $sessionId = $validated['session_id'];
        $messages  = $validated['messages'];

        $existingSession = RiwayatChatbot::where('user_id', Auth::id())
            ->where('session_id', $sessionId)
            ->first();

        $judulSesi = $existingSession?->judul ?: 'Konsultasi Gizi';
        if (!$existingSession) {
            foreach ($messages as $m) {
                if (($m['role'] ?? '') === 'user' && !empty(trim($m['text'] ?? ''))) {
                    $judulSesi = Str::limit(trim($m['text']), 45, '...');
                    break;
                }
            }
        }

        // Pasangkan pesan user & ai secara berurutan lalu simpan ke database
        $pendingUserPrompt = null;
        foreach ($messages as $m) {
            $role = $m['role'] ?? '';
            $text = trim($m['text'] ?? '');
            if ($text === '') continue;

            if ($role === 'user') {
                $pendingUserPrompt = $text;
            } elseif (($role === 'ai' || $role === 'model') && $pendingUserPrompt !== null) {
                RiwayatChatbot::create([
                    'user_id'         => Auth::id(),
                    'session_id'      => $sessionId,
                    'judul'           => $judulSesi,
                    'prompt_pengguna' => $pendingUserPrompt,
                    'respon_ai'       => $text,
                ]);
                $pendingUserPrompt = null;
            }
        }

        return response()->json(['status' => 'synced']);
    }
}