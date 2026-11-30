<?php

namespace App\Http\Controllers;

use App\Models\Massistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Controller Modul #3 — Viz3D Assistant (ChatBot Layanan & Rekomendasi Paket)
 * - S5-2-a / S4-4-a : Bertanya ke ChatBot (Gemini API terkunci ke docs/chatbot-rules.md + DB Admin)
 */
class Cassistant extends Controller
{
    public function index(Request $request)
    {
        $massistant = new Massistant();

        $judul = 'Viz3D Assistant — ChatBot Layanan';
        $chatbotAktif = $massistant->statusOperasional();
        $daftarFaq = $massistant->daftarFaq();
        $tanyaAwal = (string) $request->query('tanya', '');

        return view('publik.assistant', compact('judul', 'chatbotAktif', 'daftarFaq', 'tanyaAwal'));
    }

    public function kirimPesan(Request $request)
    {
        $massistant = new Massistant();

        // 1. Cek status operasional ChatBot di database sebelum memproses pesan
        if (!$massistant->statusOperasional()) {
            return response()->json([
                'aktif'       => false,
                'jawaban'     => 'Layanan Viz3D Assistant sedang dinonaktifkan sementara oleh Admin. Silakan coba kembali beberapa saat lagi.',
                'rekomendasi' => [],
            ]);
        }

        $validated = $request->validate([
            'pesan'   => 'required|string|max:1000',
            'cakupan' => 'nullable|string|max:60',
        ], [
            'pesan.required' => 'Ketikkan pertanyaan Anda terlebih dahulu.',
        ]);

        $pesan = trim($validated['pesan']);
        $cakupan = $validated['cakupan'] ?? 'Semua Layanan';

        // 2. Panggil Google AI Studio (Gemini API) jika GEMINI_API_KEY tersedia
        $apiKey = trim((string) (config('services.gemini.key') ?: env('GEMINI_API_KEY', '')));
        $model = trim((string) (config('services.gemini.model') ?: env('GEMINI_MODEL', 'gemini-2.5-flash'))) ?: 'gemini-2.5-flash';

        if ($apiKey === '') {
            if (config('app.debug')) {
                Log::error('Gemini API dilewati karena GEMINI_API_KEY kosong di .env / config/services.php.');
            }
        } else {
            try {
                $systemPrompt = $massistant->bangunSystemInstruction($cakupan);
                $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
                    . urlencode($model)
                    . ':generateContent?key='
                    . urlencode($apiKey);

                $respons = Http::withoutVerifying()
                    ->timeout(15)
                    ->acceptJson()
                    ->post($endpoint, [
                        'system_instruction' => [
                            'parts' => [
                                ['text' => $systemPrompt],
                            ],
                        ],
                        'contents' => [
                            [
                                'role'  => 'user',
                                'parts' => [
                                    ['text' => $pesan],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.2,
                        ],
                    ]);

                if ($respons->successful()) {
                    $teksAi = trim((string) data_get($respons->json(), 'candidates.0.content.parts.0.text', ''));

                    if ($teksAi !== '') {
                        return response()->json([
                            'aktif'       => true,
                            'jawaban'     => $teksAi,
                            'rekomendasi' => $massistant->rekomendasiLayananRelevan($pesan, $cakupan),
                            'sumber'      => 'gemini',
                        ]);
                    }

                    Log::error('Gemini API merespons 200 tetapi candidates[0].content.parts[0].text kosong.', [
                        'model' => $model,
                        'body'  => $respons->body(),
                    ]);
                } else {
                    Log::error('Gemini API gagal merespons (HTTP ' . $respons->status() . ').', [
                        'model'         => $model,
                        'status'        => $respons->status(),
                        'body'          => $respons->body(),
                        'catatan_debug' => config('app.debug')
                            ? 'Pastikan GEMINI_API_KEY berasal dari Google AI Studio (diawali AIza...) dan kuota aktif.'
                            : null,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error('Exception saat menghubungi Gemini API: ' . $e->getMessage(), [
                    'model' => $model,
                ]);
            }
        }

        // 3. Fallback otomatis ke pencocokan kata kunci lokal (termasuk sapaan ramah) bila API offline / gagal
        $hasilFallback = $massistant->prosesPertanyaan($pesan, $cakupan);

        return response()->json($hasilFallback);
    }
}
