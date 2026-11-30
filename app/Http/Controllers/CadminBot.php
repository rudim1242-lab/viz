<?php

namespace App\Http\Controllers;

use App\Models\MadminBot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Kelola Chatbot & Status Aktif/Nonaktif (S2-3-a & S2-3-b).
 */
class CadminBot extends Controller
{
    private function tabelTersedia(string $namaTabel): bool
    {
        try {
            return Schema::hasTable($namaTabel);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function index(Request $request)
    {
        $judul = 'Kelola Chatbot';
        $daftarFaqDb = collect();
        $statusChatbotDb = null;

        if ($this->tabelTersedia('chatbot_faq')) {
            $query = MadminBot::query();

            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('pertanyaan', 'like', '%' . $cari . '%')
                      ->orWhere('jawaban', 'like', '%' . $cari . '%');
                });
            }

            $daftarFaqDb = $query->orderBy('updated_at', 'desc')->get();
        }

        if ($this->tabelTersedia('pengaturan_chatbot')) {
            $statusChatbotDb = DB::table('pengaturan_chatbot')->first();
        }

        return view('admin.chatbot', compact('judul', 'daftarFaqDb', 'statusChatbotDb'));
    }

    public function toggleStatus()
    {
        $statusBaru = true;

        if ($this->tabelTersedia('pengaturan_chatbot')) {
            $pengaturan = DB::table('pengaturan_chatbot')->first();

            if ($pengaturan) {
                $statusBaru = !$pengaturan->is_aktif;
                DB::table('pengaturan_chatbot')->where('id', $pengaturan->id)->update([
                    'is_aktif'   => $statusBaru ? 1 : 0,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('pengaturan_chatbot')->insert([
                    'is_aktif'   => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return redirect()->route('admin.chatbot')->with('status', [
            'judul' => 'Status Chatbot Diperbarui',
            'pesan' => 'Viz3D Assistant sekarang berstatus ' . ($statusBaru ? 'Aktif' : 'Nonaktif') . '.',
            'icon'  => 'success',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'pertanyaan' => 'nullable|string|max:255',
            'jawaban'    => 'required|string|max:2000',
        ], [
            'jawaban.required' => 'Jawaban yang diinginkan wajib diisi.',
        ]);

        if ($this->tabelTersedia('chatbot_faq')) {
            MadminBot::create([
                'pertanyaan' => $request->pertanyaan ?: 'Pertanyaan Umum Layanan Viz3D',
                'jawaban'    => $request->jawaban,
            ]);
        }

        return redirect()->route('admin.chatbot')->with('status', [
            'judul' => 'Data Chatbot Disimpan',
            'pesan' => 'Data tanya jawab baru berhasil ditambahkan ke basis pengetahuan ChatBot.',
            'icon'  => 'success',
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'pertanyaan' => 'nullable|string|max:255',
            'jawaban'    => 'required|string|max:2000',
        ]);

        if ($this->tabelTersedia('chatbot_faq')) {
            $faq = MadminBot::findOrFail($id);
            $faq->update([
                'pertanyaan' => $request->pertanyaan ?: 'Pertanyaan Umum Layanan Viz3D',
                'jawaban'    => $request->jawaban,
            ]);
        }

        return redirect()->route('admin.chatbot')->with('status', [
            'judul' => 'Data Chatbot Diperbarui',
            'pesan' => 'Perubahan data tanya jawab ChatBot berhasil disimpan.',
            'icon'  => 'success',
        ]);
    }

    public function destroy($id)
    {
        if ($this->tabelTersedia('chatbot_faq')) {
            MadminBot::where('id', $id)->delete();
        }

        return redirect()->route('admin.chatbot')->with('status', [
            'judul' => 'Data Chatbot Dihapus',
            'pesan' => 'Data tanya jawab berhasil dihapus.',
            'icon'  => 'success',
        ]);
    }
}
