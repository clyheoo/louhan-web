<?php

namespace App\Http\Controllers;

use App\Services\ChatbotRagService;
use Illuminate\Http\Request;

/**
 * ChatbotController — endpoint chatbot RAG (READ-ONLY).
 *
 * Endpoint ini TIDAK menyentuh data penjurian / user / peserta sama sekali.
 * Semua logika jawaban ada di ChatbotRagService yang hanya membaca
 * konten internal situs dan mengembalikan teks jawaban.
 */
class ChatbotController extends Controller
{
    /** Status chatbot — dipakai widget saat membuka panel. */
    public function ping(ChatbotRagService $rag)
    {
        return response()->json([
            'ok'       => true,
            'kb_ready' => $rag->kbReady(),
        ]);
    }

    /** Satu-satunya endpoint pertanyaan. Dilindungi throttle di route. */
    public function ask(Request $request, ChatbotRagService $rag)
    {
        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'min:2', 'max:300'],
        ]);

        return response()->json($rag->ask($data['pertanyaan']));
    }
}