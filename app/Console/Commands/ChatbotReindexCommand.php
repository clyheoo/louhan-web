<?php

namespace App\Console\Commands;

use App\Services\ChatbotRagService;
use Illuminate\Console\Command;

/**
 * php artisan chatbot:reindex
 *
 * Membangun ulang knowledge base chatbot dari konten internal situs.
 * HANYA MEMBACA database (SELECT website_contents) — tidak mengubah
 * tabel/data apa pun. Hasil disimpan sebagai file JSON di storage.
 */
class ChatbotReindexCommand extends Command
{
    protected $signature   = 'chatbot:reindex';
    protected $description = 'Membangun ulang knowledge base chatbot RAG dari konten internal situs (hanya membaca database)';

    public function handle(ChatbotRagService $rag): int
    {
        $this->info('Membaca konten internal situs (READ-ONLY) & membangun knowledge base...');

        try {
            $res = $rag->rebuild();
        } catch (\Throwable $e) {
            $this->error('Gagal: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info("Selesai. {$res['chunks']} chunk pengetahuan tersimpan ke:");
        $this->line($res['path']);
        $this->line('Database tidak diubah sama sekali.');

        return self::SUCCESS;
    }
}