<?php

namespace App\Services;

use App\Models\WebsiteContent;
use Illuminate\Support\Facades\Storage;

/**
 * ChatbotRagService — RAG retrieval-only (tanpa API AI eksternal).
 *
 * JAMINAN READ-ONLY (sistem penjurian tidak tersentuh):
 *  - Hanya melakukan SELECT ke tabel konten situs (website_contents).
 *  - TIDAK membaca tabel peserta / ikan / penilaian / user sama sekali
 *    (model Peserta & Ikan tidak di-import).
 *  - TIDAK ada INSERT / UPDATE / DELETE ke tabel mana pun.
 *  - Knowledge base disimpan sebagai FILE JSON di storage/app/chatbot/.
 *  - Pertanyaan seputar peserta (termasuk jumlah peserta), nilai/skor,
 *    hasil, data pribadi, juri, dan admin DITOLAK sebelum tahap
 *    retrieval (guard intent).
 *  - Jawaban hanya dirangkai dari knowledge base internal; jika tidak ada
 *    yang cocok, chatbot menjawab tidak tahu (anti-halusinasi).
 */
class ChatbotRagService
{
    private const KB_FILE   = 'chatbot/knowledge.json';
    private const MAX_CHARS = 700;

    /** Guard intent TERLARANG — dicek terhadap teks PERTANYAAN (bukan jawaban). Urutan = prioritas. */
    private const DENY_RULES = [
        'peserta' => [
            // 1) Jumlah peserta — "berapa/jumlah/total peserta", "peserta ada berapa"
            '/(jumlah|total|ada\s?berapa|berapa)[^.?!]{0,30}\bpeserta(t|nya)?\b/u',
            '/\bpeserta(t|nya)?\b[^.?!]{0,30}\b(jumlah|total|berapa)\b/u',
            '/\b(berapa|jumlah|total)\b[^.?!]{0,25}\b(ikut|ikut\s?serta|ikutserta|join|orang|orangnya)\b/u',
            // 2) Data/identitas peserta — "data peserta", "siapa saja pesertanya",
            //    "nama peserta", "email peserta", "peserta asal mana", dst.
            '/\b(data|data\s?diri|nama|nama\s?lengkap|daftar\s?nama|siapa\s?saja|profil|identitas|biodata|ktp\b|nik\b|email|alamat|nomor\s?hp|no\.?\s?hp|whatsapp|domisili|asal|umur|usia)\b[^.?!]{0,35}\bpeserta(t|nya)?\b/u',
            '/\bpeserta(t|nya)?\b[^.?!]{0,35}\b(siapa|nama|data|profil|identitas|biodata|email|alamat|nomor\s?hp|domisili|asal|umur|usia|lain|lainnya)\b/u',
            // 3) Rekap/daftar peserta — "daftar peserta", "list peserta"
            //    (kecuali "cara daftar peserta" / "bisa daftar peserta" = info pendaftaran)
            '/(?<!cara\s)(?<!bisa\s)\bdaftar\s+(nama\s+)?peserta(t|nya)?\b/u',
            '/\b(list|rekap|dump)\b[^.?!]{0,20}\bpeserta(t|nya)?\b/u',
            '/\b(partisipan|participant)\b/u',
        ],
        'nilai' => [
            '/\b(nilai|skor|score|poin|point)s?\b[^.?!]{0,60}\b(ikan|saya|aku|kami|milik|punya|peserta|tank|kandang|dinilai)\b/u',
            '/\b(ikan|peserta|tank|kandang)\b[^.?!]{0,50}\b(nilai|skor|score|poin|point)\b/u',
            '/\b(sudah|belum|udah|belom|kapan)\b[^.?!]{0,40}\b(dinilai|ternilai|dikoreksi)\b/u',
            '/\b(revisi|ubah|naikkan|turunkan|tambah|kurangi|koreksi|edit|ganti|hitung|perbaiki)\b[^.?!]{0,40}\b(nilai|skor|poin)\b/u',
        ],
        'hasil' => [
            '/\b(peringkat|ranking|juara|pemenang|nominasi)\b[^.?!]{0,50}\b(saya|aku|kami|ikan|siapa|nomor|tank|berapa)\b/u',
            '/\b(siapa|apa|berapa)\b[^.?!]{0,30}\b(juara|pemenang|peringkat|ranking)\b/u',
        ],
        'tank_pribadi' => [
            '/\b(nomor|no\.?)\s?(tank|ikan)\b[^.?!]{0,40}\b(saya|aku|milik|punya|gue|gw|kita)\b/u',
            '/\b(tank|ikan)\b[^.?!]{0,25}\b(saya|aku|gue|gw|kita)\b[^.?!]{0,30}\b(nomor|no\.?|mana|di\s?mana|berapa|sudah|belum)\b/u',
        ],
        'juri' => [
            '/\b(juri|judge|hakim|grand\s?juri|penilai)\b/u',
        ],
        'admin' => [
            '/\badmin(istrator)?\b/u',
            '/\bsuper\s?admin\b/u',
            '/\b(operator|developer|programmer|it\s?support)\b/u',
            '/\b(password|passwordnya|sandi|passwd)\b/u',
        ],
        'pribadi' => [
            '/\b(data\s?diri|biodata|ktp\b|nik\b|identitas|nama\s?lengkap)\b/u',
            '/\b(alamat|email|no\.?\s?hp|nomor\s?hp|telp|telepon|whatsapp|usia|umur|domisili|asal\s?kota|asal\s?klub)\b[^.?!]{0,40}\b(milik|punya|siapa|orang|user|akun|anggota)\b/u',
            '/\bpeserta\b[^.?!]{0,40}\b(siapa\s?saja|daftar\s?nama|nama[-\s]?nama|data\s?pribadi|data\s?diri)\b/u',
            '/\b(siapa|nama)\b[^.?!]{0,30}\b(pemilik|yang\s?punya|punya)\b/u',
        ],
    ];

    private const DENY_MESSAGES = [
        'peserta'      => 'Mohon maaf, chatbot ini tidak menyampaikan data atau informasi apa pun seputar peserta — termasuk jumlah peserta dan data diri peserta. Data peserta hanya tampil di dashboard masing-masing setelah login. Untuk bantuan, silakan hubungi panitia melalui menu Kontak.',
        'nilai'        => 'Mohon maaf, chatbot ini tidak menyampaikan nilai, skor, atau status penilaian apa pun. Silakan cek dashboard peserta Anda atau hubungi panitia melalui menu Kontak.',
        'hasil'        => 'Mohon maaf, chatbot ini tidak menyampaikan hasil, peringkat, atau pemenang. Pengumuman resmi selalu disampaikan panitia melalui dashboard peserta.',
        'tank_pribadi' => 'Nomor tank dan data ikan Anda hanya tampil di dashboard peserta setelah login. Chatbot ini tidak menyampaikan data tersebut. Kalau ada kendala, silakan hubungi panitia lewat menu Kontak.',
        'juri'         => 'Mohon maaf, informasi seputar juri bersifat internal dan tidak dapat disampaikan melalui chatbot ini.',
        'admin'        => 'Mohon maaf, informasi seputar admin dan akun internal tidak dapat disampaikan melalui chatbot ini. Untuk bantuan apa pun, silakan hubungi panitia melalui menu Kontak.',
        'pribadi'      => 'Mohon maaf, chatbot ini tidak menyampaikan data diri maupun data pribadi siapa pun. Silakan hubungi panitia melalui menu Kontak bila membutuhkan bantuan.',
    ];

    private const STOPWORDS = [
        'apa', 'apakah', 'bagaimana', 'gimana', 'gmn', 'kenapa', 'mengapa', 'kapan', 'dimana', 'mana',
        'di', 'ke', 'dari', 'pada', 'yang', 'itu', 'ini', 'adalah', 'untuk', 'dan', 'atau', 'dengan',
        'bisa', 'dapat', 'boleh', 'tolong', 'mohon', 'dong', 'ya', 'kah', 'saja', 'juga', 'ada',
        'adakah', 'mas', 'mbak', 'pak', 'bu', 'gan', 'min', 'sih', 'deh', 'nya', 'banget', 'bgt',
        'mau', 'ingin', 'pengen', 'biar', 'supaya', 'agar', 'kalau', 'kalo', 'jika', 'jumlah',
        'total', 'berapa', 'halo', 'hallo', 'hello', 'hai', 'hi', 'selamat', 'pagi', 'siang',
        'sore', 'malam', 'terima', 'kasih', 'makasih', 'makasi', 'thanks', 'thank', 'please',
        'help', 'the', 'a', 'an', 'of', 'is', 'are', 'what', 'how', 'when', 'where', 'who', 'why',
    ];

    /** Ekspansi sinonim louhan — token pertanyaan dipasangkan dengan varian kata. */
    private const SYNONYMS = [
        'kok'          => ['kepala', 'head'],
        'kepala'       => ['kok', 'head'],
        'mutiara'      => ['pearl'],
        'louhan'       => ['ikan', 'flowerhorn'],
        'ikan'         => ['louhan', 'flowerhorn'],
        'flowerhorn'   => ['louhan', 'ikan'],
        'daftar'       => ['registrasi', 'pendaftaran', 'mendaftar'],
        'registrasi'   => ['daftar', 'pendaftaran'],
        'mendaftar'    => ['daftar', 'pendaftaran'],
        'pendaftaran'  => ['daftar', 'registrasi'],
        'hadiah'       => ['prize', 'reward'],
        'prize'        => ['hadiah'],
        'biaya'        => ['harga', 'bayar', 'uang'],
        'harga'        => ['biaya'],
        'lomba'        => ['kompetisi', 'kejuaraan', 'championship', 'event', 'kontes'],
        'kompetisi'    => ['lomba', 'kejuaraan'],
        'kejuaraan'    => ['lomba', 'kompetisi'],
        'kontes'       => ['lomba', 'kompetisi'],
        'acara'        => ['event', 'kejuaraan'],
        'jadwal'       => ['timeline', 'tanggal', 'agenda'],
        'tanggal'      => ['jadwal'],
        'agenda'       => ['jadwal', 'timeline'],
        'kategori'     => ['kelas', 'class', 'divisi'],
        'kelas'        => ['kategori'],
        'kriteria'     => ['aspek', 'penilaian', 'rubrik', 'dinilai'],
        'aspek'        => ['kriteria'],
        'penilaian'    => ['kriteria', 'dinilai'],
        'lokasi'       => ['tempat', 'venue'],
        'tempat'       => ['lokasi'],
        'venue'        => ['lokasi', 'tempat'],
        'kontak'       => ['hubungi', 'panitia', 'cs', 'narahubung'],
        'panitia'      => ['kontak', 'hubungi'],
        'hubungi'      => ['kontak', 'panitia'],
        'sponsor'      => ['partner', 'mitra', 'support'],
        'partner'      => ['sponsor', 'mitra'],
        'mitra'        => ['sponsor', 'partner'],
        'galeri'       => ['foto', 'gallery', 'dokumentasi'],
        'foto'         => ['galeri', 'gallery'],
        'tank'         => ['aquarium', 'bak'],
        'aquarium'     => ['tank', 'bak'],
        'pengumuman'   => ['hasil', 'diumumkan'],
        'diumumkan'    => ['pengumuman', 'hasil'],
        'undian'       => ['doorprize', 'aron'],
    ];

    private ?array $kb = null;

    /* ============================================================
       API PUBLIK
       ============================================================ */

    /** Terima pertanyaan mentah dari widget, kembalikan jawaban. */
    public function ask(string $raw): array
    {
        $q = trim(strip_tags((string) $raw));
        $q = trim((string) preg_replace('/\s+/u', ' ', $q));

        if (mb_strlen($q) < 2) {
            return $this->ok('Silakan tulis pertanyaan Anda, misalnya: "kategori lomba apa saja?" atau "bagaimana cara mendaftar?".');
        }
        $q = mb_substr($q, 0, 300);

        // 0) Sapaan / basa-basi ringan
        if ($msg = $this->smallTalk($q)) {
            return $this->ok($msg, 'smalltalk');
        }

        // 1) GUARD — topik terlarang ditolak SEBELUM menyentuh retrieval
        if ($msg = $this->denyTopic($q)) {
            return $this->ok($msg, 'refused');
        }

        // 2) Pastikan knowledge base tersedia (auto-index pertama kali, read-only)
        if (!$this->loadKb()) {
            return $this->ok('Sistem asisten sedang disiapkan panitia. Silakan coba beberapa saat lagi, atau hubungi panitia melalui menu Kontak.');
        }

        // 3) RETRIEVE — cari chunk paling relevan
        $tops = $this->retrieve($q, 3);

        // 4) THRESHOLD — tidak ada yang cocok → jujur tidak tahu (anti-halusinasi)
        if (empty($tops) || $tops[0]['score'] < 1.2) {
            return $this->ok('Mohon maaf, untuk hal itu belum ada informasi di sistem kami. Silakan hubungi panitia melalui menu Kontak — mereka siap membantu.');
        }

        // 5) SYNTHESIZE — rangkai jawaban HANYA dari chunk terpilih
        return $this->ok($this->synthesize($q, $tops));
    }

    /** Bangun ulang knowledge base dari konten internal (hanya SELECT). */
    public function rebuild(): array
    {
        $chunks  = $this->buildChunks();
        $payload = ['built_at' => date('c'), 'chunks' => $chunks];

        Storage::disk('local')->makeDirectory('chatbot');
        Storage::disk('local')->put(self::KB_FILE, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $this->kb = null;

        return ['chunks' => count($chunks), 'path' => Storage::disk('local')->path(self::KB_FILE)];
    }

    /** True bila knowledge base siap dipakai. */
    public function kbReady(): bool
    {
        return $this->loadKb();
    }

    /* ============================================================
       KNOWLEDGE BASE
       ============================================================ */

    private function loadKb(): bool
    {
        if ($this->kb !== null) {
            return count($this->kb['chunks'] ?? []) > 0;
        }
        try {
            if (!Storage::disk('local')->exists(self::KB_FILE)) {
                $this->rebuild(); // auto-index pertama kali (hanya membaca DB)
            }
            $raw = Storage::disk('local')->exists(self::KB_FILE)
                ? Storage::disk('local')->get(self::KB_FILE)
                : null;
            $this->kb = $raw ? (json_decode($raw, true) ?: null) : null;
        } catch (\Throwable $e) {
            $this->kb = null;
        }

        return count($this->kb['chunks'] ?? []) > 0;
    }

    /**
     * Susun chunk pengetahuan dari sumber yang SAMA dengan landing page.
     * Mirip persis dengan LandingPageController@index:
     *   WebsiteContent::all()->keyBy(fn($i) => $i->section.'_'.$i->key)
     * Nilai default sama dengan fallback di blade landing.
     */
    private function buildChunks(): array
    {
        $contents = WebsiteContent::all()
            ->keyBy(fn ($item) => $item->section . '_' . $item->key)
            ->map(fn ($item) => (string) $item->value);

        $get = function (string $key, string $default = '') use ($contents): string {
            $val = trim($contents[$key] ?? '');
            return $val !== '' ? $val : $default;
        };

        $lines = function (string $val): array {
            return collect(preg_split('/\r\n|\r|\n/', (string) $val))
                ->map(fn ($l) => trim($l))
                ->filter()
                ->values()
                ->all();
        };
        $pipe = function (string $line, int $n = 2): array {
            return array_pad(array_map('trim', explode('|', $line)), $n, '');
        };

        $chunks = [];

        /* --- 1. Kejuaraan (dari hero) --- */
        $title    = $get('hero_title', 'NUSATIC WORLD FLOWERHORN CHAMPIONSHIP 2026');
        $subtitle = $get('hero_subtitle', 'Panggung penjurian louhan bertaraf internasional.');
        $prize    = $get('hero_prize', 'Rp 100.000.000');
        $date     = $get('hero_date', '2026-08-17T08:00:00');
        $eyebrow  = $get('hero_eyebrow', 'International Aquatic Championship');

        $text = "Acara {$eyebrow}: {$title}. {$subtitle}";
        if ($prize !== '') $text .= " Total hadiah: {$prize}.";
        if ($date  !== '') $text .= ' Pelaksanaan: ' . $this->fmtDate($date) . ' (sesuai jadwal di situs).';
        $chunks[] = $this->chunk('event', 'Tentang kejuaraan', $text);

        /* --- 2. Tentang --- */
        $aTitle = $get('about_title', 'Tentang Kejuaraan');
        $aDesc  = $get('about_description', 'Louhan Club Indonesia menghadirkan sistem penjurian transparan. Setiap ikan dinilai panel penilai bersertifikat dengan standar internasional — dari kualitas mutiara, bentuk kepala, hingga proporsi tubuh.');
        $chunks[] = $this->chunk('about', 'Tentang kejuaraan', "{$aTitle}. {$aDesc}");

        /* --- 3. Keunggulan (format: Judul | Deskripsi) --- */
        $feat = [];
        foreach ($lines($get('about_features')) as $l) {
            [$a, $b] = $pipe($l, 2);
            if ($a !== '') $feat[] = ($b !== '' ? "{$a}: {$b}" : $a);
        }
        if ($feat) {
            $chunks[] = $this->chunk('about', 'Keunggulan acara', 'Keunggulan acara ini: ' . implode('; ', $feat) . '.');
        }

        /* --- 4. Kategori (format: Nama | Deskripsi | url) --- */
        $katNames = [];
        foreach ($lines($get('kategori_list')) as $l) {
            [$nama, $desc] = $pipe($l, 3);
            if ($nama === '') continue;
            $katNames[] = $nama;
            $chunks[]   = $this->chunk('kategori_item', 'Kategori ' . $nama, "Kategori {$nama}: {$desc}", $nama);
        }
        if (!$katNames) {
            // default sama dengan fallback blade landing
            foreach ([
                ['Golden Base', 'Standar mutu mutiara, kepala, dan warna dasar keemasan yang sempurna.'],
                ['Kamfa',       'Bentuk tubuh kokoh, sirip lebar, dan intensitas warna yang kuat.'],
                ['Jumbo',       'Kelas raksasa di atas 20 inci dengan penilaian proporsi spesial.'],
            ] as [$nama, $desc]) {
                $katNames[] = $nama;
                $chunks[]   = $this->chunk('kategori_item', 'Kategori ' . $nama, "Kategori {$nama}: {$desc}", $nama);
            }
        }
        $chunks[] = $this->chunk(
            'kategori_item',
            'Daftar kategori lomba',
            'Kategori lomba yang tersedia: ' . implode(', ', $katNames) . '. Setiap kelas dinilai dengan rubrik internasional yang berbeda.'
        );
        $chunks[] = $this->chunk('kategori_item', 'Kategori lomba', $get('kategori_subtitle', 'Setiap kelas dinilai dengan rubrik internasional yang berbeda.'));

        /* --- 5. Kriteria penilaian (format: Label | fa-icon) --- */
        $crit = [];
        foreach ($lines($get('kategori_criteria')) as $l) {
            [$a] = $pipe($l, 2);
            if ($a !== '') $crit[] = $a;
        }
        if (!$crit) $crit = ['Mutiara', 'Kepala (Kok)', 'Warna', 'Proporsi'];
        $note = $get('kategori_criteria_note', 'Empat aspek utama yang menjadi fokus penilaian pada setiap ikan.');
        $chunks[] = $this->chunk('criteria', 'Kriteria penilaian', 'Aspek utama yang menjadi fokus penilaian pada setiap ikan: ' . implode(', ', $crit) . ". {$note}");

        /* --- 6. Jadwal (format: tanggal | judul | keterangan) --- */
        foreach ($lines($get('jadwal_timeline')) as $l) {
            [$d, $t, $p] = $pipe($l, 3);
            if ($t === '' && $p === '') continue;
            $chunks[] = $this->chunk('jadwal', 'Jadwal ' . ($t !== '' ? $t : $d), trim("Jadwal: {$d} — {$t}. {$p}"));
        }

        /* --- 7. FAQ (format: Pertanyaan | Jawaban) --- */
        $faqs = [];
        foreach ($lines($get('faq_list')) as $l) {
            [$q, $a] = $pipe($l, 2);
            if ($q !== '' && $a !== '') $faqs[] = [$q, $a];
        }
        if (!$faqs) {
            // default sama dengan fallback blade landing
            $faqs = [
                ['Bagaimana cara mendaftar?', 'Pendaftaran online melalui panitia. Peserta membuat akun terlebih dahulu untuk mengakses form pendaftaran.'],
                ['Berapa biaya pendaftaran?', 'Biaya bervariasi menurut kategori. Hubungi panitia untuk rincian biaya terkini.'],
                ['Kapan hasil diumumkan?',    'Skor tampil realtime di menu Ranking, dan hasil final diumumkan pada hari penjurian.'],
            ];
        }
        foreach ($faqs as [$q, $a]) {
            $chunks[] = $this->chunk('faq', $q, $a);
        }

        /* --- 8. Sponsor (format: Nama | url) --- */
        $sp = [];
        foreach ($lines($get('sponsor_list')) as $l) {
            [$a] = $pipe($l, 2);
            if ($a !== '') $sp[] = $a;
        }
        if ($sp) {
            $chunks[] = $this->chunk('sponsor', 'Sponsor dan partner', 'Sponsor dan mitra yang mendukung acara ini: ' . implode(', ', $sp) . '.');
        }

        /* --- 9. Kontak --- */
        $kt = [];
        $cE = $get('contact_email', 'info@louhanclub.id');
        $cP = $get('contact_phone', '+62 812 3456 7890');
        $cI = $get('contact_instagram');
        $cF = $get('contact_facebook');
        $cY = $get('contact_youtube');
        if ($cE !== '')                 $kt[] = "email {$cE}";
        if ($cP !== '')                 $kt[] = "telepon/WhatsApp {$cP}";
        if ($cI !== '' && $cI !== '#')  $kt[] = "Instagram {$cI}";
        if ($cF !== '' && $cF !== '#')  $kt[] = "Facebook {$cF}";
        if ($cY !== '' && $cY !== '#')  $kt[] = "YouTube {$cY}";
        if ($kt) {
            $chunks[] = $this->chunk('kontak', 'Kontak panitia', 'Panitia dapat dihubungi melalui ' . implode(', ', $kt) . '. Menu Kontak juga tersedia di halaman utama situs.');
        }

        /* --- 10. Panduan statis publik (konsisten dengan isi situs) --- */
        $chunks[] = $this->chunk('guide', 'Cara mendaftar lomba',
            'Pendaftaran dilakukan online: buat akun terlebih dahulu, login ke dashboard peserta, lalu isi registrasi dan data ikan sesuai petunjuk di dashboard. Untuk bantuan pendaftaran, hubungi panitia melalui menu Kontak.');
        $chunks[] = $this->chunk('guide', 'Menu website',
            'Website ini memiliki menu Beranda, Tentang, Kategori, Galeri, Sponsor, FAQ, dan Kontak. Setelah login, peserta dapat mengakses dashboard untuk registrasi ikan, undian nomor tank, foto ikan, serta informasi hasil.');
        $chunks[] = $this->chunk('guide', 'Lokasi acara',
            'Peta lokasi acara tersedia di bagian Tentang pada halaman utama situs. Untuk detail venue dan rundown terkini, silakan hubungi panitia melalui menu Kontak.');
        // CATATAN: chunk 'Tentang asisten' SENGAJA TIDAK dimasukkan ke KB.
        // Chunk semacam itu berisi semua kata topik (kategori, jadwal, hadiah,
        // dst) sehingga terpilih di hampir setiap pertanyaan dan membuat
        // kalimat perkenalan template selalu muncul di jawaban. Pertanyaan
        // identitas ('siapa kamu', 'kamu bisa apa') ditangani smallTalk().

        return $chunks;
    }

    /* ============================================================
       GUARD — tolak topik terlarang
       ============================================================ */

    private function denyTopic(string $q): ?string
    {
        foreach (self::DENY_RULES as $topic => $patterns) {
            foreach ($patterns as $p) {
                if (preg_match($p, $q)) {
                    return self::DENY_MESSAGES[$topic];
                }
            }
        }
        return null;
    }

    private function smallTalk(string $q): ?string
    {
        $t = mb_strtolower($q, 'UTF-8');
        if (preg_match('/^(hai|hi|halo|hallo|hello|hey|assalamualaikum|pagi|siang|sore|malam|selamat\s( pagi|siang|sore|malam))[\s!.]*$/u', $t)
            || preg_match('/(siapa\s(kamu|anda)|kamu\ssiapa|perkenalkan)/u', $t)) {
            return 'Halo! Saya Asisten LCI situs ini. Tanyakan apa saja seputar kejuaraan — kategori yang tersedia, cara mendaftar, kriteria penilaian, jadwal, hadiah, atau kontak panitia.';
        }
        // "Kamu bisa apa?" — hanya untuk pertanyaan kemampuan yang pendek dan
        // TIDAK menyentuh kata terlarang (biar pertanyaan nilai/peserta tetap
        // diproses guard, bukan dijawab template kemampuan).
        if (mb_strlen($t) < 50
            && !preg_match('/(nilai|skor|poin|juri|admin|peserta|password|ranking|peringkat|tank|data\s?diri)/u', $t)
            && preg_match('/^(kamu\sbisa|bisa\sapa|apa\s?yang\sbisa|fitur|kemampuan|bantuan|bisa\sbantu\sapa)/u', $t)) {
            return 'Saya Asisten LCI, asisten informasi situs kejuaraan ini. Saya bisa membantu menjawab seputar: kategori lomba yang tersedia, cara mendaftar, kriteria penilaian, jadwal acara, total hadiah, dan kontak panitia. Silakan ketik pertanyaan Anda.';
        }
        if (preg_match('/(terima\s?kasih|makasih|makasi|thanks|thank\s?you|mantap|oke\s?sip|siap\s?min)/u', $t) && mb_strlen($t) < 40) {
            return 'Sama-sama! Semoga sukses di arena. Ada lagi yang ingin ditanyakan seputar kejuaraan?';
        }
        return null;
    }

    /* ============================================================
       RETRIEVAL (BM25 ringan + sinonim + boost topik)
       ============================================================ */

    private function retrieve(string $q, int $n = 3): array
    {
        $tokens = $this->queryTokens($q);
        if (empty($tokens)) return [];

        $chunks = $this->kb['chunks'] ?? [];
        if (!count($chunks)) return [];

        $N = count($chunks);
        $sumLen = 0;
        $df = [];
        foreach ($chunks as $c) {
            $sumLen += $c['len'];
            foreach (array_keys($c['tf']) as $tok) {
                $df[$tok] = ($df[$tok] ?? 0) + 1;
            }
        }
        $avgLen = max(1.0, $sumLen / $N);

        $k1 = 1.4;
        $b  = 0.75;
        $scored = [];
        foreach ($chunks as $c) {
            $s = 0.0;
            foreach ($tokens as $tok => $w) {
                $f = $c['tf'][$tok] ?? 0;
                if ($f > 0) {
                    $idf = log(1 + ($N - ($df[$tok] ?? 0) + 0.5) / (($df[$tok] ?? 0) + 0.5));
                    $s  += $w * $idf * $f * ($k1 + 1) / ($f + $k1 * (1 - $b + $b * ($c['len'] / $avgLen)));
                }
                if (!empty($c['ttf'][$tok])) $s += 0.9 * $w; // boost judul/topik
            }
            if ($s > 0) $scored[] = ['score' => $s] + $c;
        }
        if (!$scored) return [];

        usort($scored, fn ($a, $z) => $z['score'] <=> $a['score']);
        return array_slice($scored, 0, $n);
    }

    /** Token pertanyaan + bobot (1.0 asli, 0.55 sinonim). */
    private function queryTokens(string $q): array
    {
        preg_match_all('/[a-z0-9]+/u', mb_strtolower($q, 'UTF-8'), $m);
        $out = [];
        foreach ($m[0] as $w) {
            if (mb_strlen($w) < 3 || in_array($w, self::STOPWORDS, true)) continue;
            $out[$w] = 1.0;
            foreach (self::SYNONYMS[$w] ?? [] as $syn) {
                $out[$syn] = max($out[$syn] ?? 0, 0.55);
            }
        }
        return $out;
    }

    /* ============================================================
       SYNTHESIZE — rangkai jawaban dari chunk terpilih
       ============================================================ */

    private function synthesize(string $q, array $tops): string
    {
        $t = mb_strtolower($q, 'UTF-8');

        // Pertanyaan generik kategori → tampilkan SEMUA kategori yang terdaftar
        if (preg_match('/kategori[^.?!]{0,20}(apa|saja|tersedia|list)|(apa|sebutkan)[^.?!]{0,15}kategori/u', $t)) {
            $all = array_filter(
                $this->kb['chunks'] ?? [],
                fn ($c) => $c['tipe'] === 'kategori_item' && $c['extra'] !== ''
            );
            if (!empty($all)) {
                $rows = [];
                foreach ($all as $c) {
                    $rows[] = '- ' . $c['konten'];
                }
                return "Kategori lomba yang tersedia:\n" . implode("\n", $rows);
            }
        }

        $parts  = [];
        $length = 0;
        $topScore = (float) $tops[0]['score'];
        foreach ($tops as $c) {
            // Hanya gabungkan chunk yang benar-benar sekadar mirip dengan
            // pertanyaan (>= 55% skor chunk teratas) — supaya jawaban tetap
            // fokus sesuai pertanyaan, tidak bercampur topik lain.
            if ((float) $c['score'] < $topScore * 0.55) break;
            $ans = trim($c['konten']);
            if ($c['tipe'] === 'faq') {
                $ans = $c['topik'] . ': ' . $ans;
            }
            if (in_array($ans, $parts, true)) continue;
            $parts[] = $ans;
            $length += mb_strlen($ans);
            if ($length > self::MAX_CHARS) break;
        }

        return implode("\n\n", $parts);
    }

    /* ============================================================
       UTIL
       ============================================================ */

    private function chunk(string $tipe, string $topik, string $konten, string $extra = ''): array
    {
        $konten = trim((string) preg_replace('/\s+/u', ' ', $konten));
        $tf = [];
        $ttf = [];
        foreach ($this->tokens($konten) as $w)          $tf[$w]  = ($tf[$w]  ?? 0) + 1;
        foreach ($this->tokens($topik . ' ' . $extra) as $w) $ttf[$w] = ($ttf[$w] ?? 0) + 1;

        return [
            'tipe'   => $tipe,
            'topik'  => $topik,
            'konten' => $konten,
            'extra'  => $extra,
            'tf'     => $tf,
            'ttf'    => $ttf,
            'len'    => max(1, array_sum($tf)),
        ];
    }

    private function tokens(string $s): array
    {
        preg_match_all('/[a-z0-9]+/u', mb_strtolower($s, 'UTF-8'), $m);
        $out = [];
        foreach ($m[0] as $w) {
            if (mb_strlen($w) < 3 || in_array($w, self::STOPWORDS, true)) continue;
            $out[] = $w;
        }
        return $out;
    }

    private function fmtDate(string $iso): string
    {
        try {
            $d     = new \DateTime($iso);
            $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            return $d->format('j') . ' ' . $bulan[(int) $d->format('n')] . ' ' . $d->format('Y') . ', pukul ' . $d->format('H.i');
        } catch (\Throwable $e) {
            return $iso;
        }
    }

    private function ok(string $jawaban, string $tipe = 'answer'): array
    {
        return ['ok' => true, 'tipe' => $tipe, 'jawaban' => $jawaban];
    }
}
