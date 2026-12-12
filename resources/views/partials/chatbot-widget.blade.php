{{-- ═══════════════════════════════════════════════════════════════
     CHATBOT RAG — LOUHAN CLUB INDONESIA (READ-ONLY ASSISTANT) v2
     Endpoint : GET /api/chatbot/ping · POST /api/chatbot/ask
     Widget ini hanya MENGIRIM pertanyaan & MENAMPILKAN jawaban.
     v2 : avatar chatbot_louhan.png, nama "Asisten LCI",
          chip saran bisa disembunyikan (muncul lagi saat refresh),
          saran kontekstual muncul saat user mengetik teks berkaitan.
     Semua class/id berprefix "lcw-" agar tidak bentrok dengan situs.
     ═══════════════════════════════════════════════════════════════ --}}
<div id="lcw-root">
    <div id="lcw-panel" role="dialog" aria-label="Asisten informasi kejuaraan">
        <div class="lcw-head">
            <div class="lcw-logo">
                <img src="{{ asset('images/chatbot_louhan.png') }}" alt="Asisten LCI" onerror="var p=this.parentNode;this.remove();p.classList.add('lcw-noimg')">
                <i class="fas fa-fish"></i>
            </div>
            <div class="lcw-ht">
                <b>Asisten LCI</b>
                <small><span class="lcw-live"></span>Louhan Club Indonesia</small>
            </div>
            <button type="button" class="lcw-clear" id="lcw-clear" aria-label="Hapus seluruh percakapan" title="Hapus percakapan"><i class="fas fa-trash-can"></i></button>
            <button type="button" class="lcw-close" id="lcw-close" aria-label="Tutup chat"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="lcw-log" id="lcw-log">
            <div id="lcw-typing" style="display:none"><span></span><span></span><span></span></div>
        </div>
        <div class="lcw-chips" id="lcw-chips"></div>
        <form id="lcw-form" autocomplete="off">
            <input id="lcw-input" type="text" maxlength="300" placeholder="Tanya seputar lomba louhan..." aria-label="Tulis pertanyaan">
            <button id="lcw-send" type="submit" aria-label="Kirim pertanyaan"><i class="fas fa-paper-plane"></i></button>
        </form>
        <div class="lcw-foot">Hanya info lomba — nilai, data peserta &amp; data pribadi tidak disampaikan</div>
    </div>
    <button type="button" id="lcw-fab" aria-label="Buka Asisten LCI">
        <img src="{{ asset('images/chatbot_louhan.png') }}" alt="" onerror="var p=this.parentNode;this.remove();p.classList.add('lcw-noimg')">
        <i class="fas fa-comments lcw-ico"></i>
        <i class="fas fa-xmark lcw-x"></i>
        <span class="lcw-dot"></span>
    </button>
</div>

<style>
/* ====== CHATBOT WIDGET (scoped: semua selector berprefix lcw) ====== */
#lcw-root{ position:fixed; right:20px; bottom:20px; z-index:120; font-family:'Plus Jakarta Sans',system-ui,sans-serif; }
#lcw-fab{ width:58px; height:58px; border-radius:50%; border:0; cursor:pointer; display:grid; place-items:center;
    background:linear-gradient(135deg,#2563EB,#06B6D4); color:#fff; font-size:22px; overflow:hidden; position:relative;
    box-shadow:0 14px 34px -10px rgba(6,182,212,.65);
    transition:transform .3s cubic-bezier(.16,1,.3,1), box-shadow .3s; }
#lcw-fab:hover{ transform:translateY(-3px) scale(1.04); box-shadow:0 20px 40px -12px rgba(6,182,212,.8); }
#lcw-fab img{ position:absolute; inset:0; width:100%; height:100%; object-fit:cover; border-radius:50%; }
#lcw-fab .lcw-ico{ display:none; }
#lcw-fab.lcw-noimg .lcw-ico{ display:block; }
#lcw-fab .lcw-x{ display:none; position:relative; z-index:2; }
#lcw-root.lcw-open #lcw-fab img{ display:none; }
#lcw-root.lcw-open #lcw-fab .lcw-ico{ display:none; }
#lcw-root.lcw-open #lcw-fab .lcw-x{ display:block; }
#lcw-fab .lcw-dot{ position:absolute; top:4px; right:4px; width:11px; height:11px; border-radius:50%; z-index:3;
    background:#22D3EE; border:2px solid #0B1220; box-shadow:0 0 8px rgba(34,211,238,.9); }

#lcw-panel{ position:absolute; right:0; bottom:72px; width:min(380px,calc(100vw - 32px)); height:min(540px,calc(100vh - 130px));
    display:flex; flex-direction:column; background:rgba(14,23,41,.93); backdrop-filter:blur(18px); -webkit-backdrop-filter:blur(18px);
    border:1px solid rgba(255,255,255,.10); border-radius:18px; overflow:hidden;
    box-shadow:0 40px 80px -30px rgba(0,0,0,.85);
    opacity:0; transform:translateY(14px) scale(.98); pointer-events:none;
    transition:opacity .35s cubic-bezier(.16,1,.3,1), transform .35s cubic-bezier(.16,1,.3,1); }
#lcw-panel.lcw-show{ opacity:1; transform:none; pointer-events:auto; }

.lcw-head{ display:flex; align-items:center; gap:12px; padding:14px 16px; flex:none;
    background:linear-gradient(135deg,rgba(37,99,235,.28),rgba(6,182,212,.15)); border-bottom:1px solid rgba(255,255,255,.08); }
.lcw-logo{ width:40px; height:40px; border-radius:50%; display:grid; place-items:center; flex:none; overflow:hidden; position:relative;
    background:linear-gradient(135deg,#2563EB,#06B6D4); color:#fff; font-size:16px;
    box-shadow:0 8px 18px -8px rgba(6,182,212,.7); border:1px solid rgba(103,232,249,.45); }
.lcw-logo img{ position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
.lcw-logo i{ display:none; }
.lcw-logo.lcw-noimg i{ display:block; }
.lcw-ht b{ color:#F8FAFC; font-size:14px; display:block; line-height:1.25; }
.lcw-ht small{ color:#94A3B8; font-size:10px; letter-spacing:.1em; text-transform:uppercase; font-weight:700;
    display:flex; align-items:center; gap:6px; margin-top:2px; }
.lcw-ht small .lcw-live{ width:6px; height:6px; border-radius:50%; background:#22D3EE; display:inline-block;
    box-shadow:0 0 6px rgba(34,211,238,.9); }
.lcw-clear{ margin-left:auto; flex:none; width:32px; height:32px; border-radius:9px; cursor:pointer;
    background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.10); color:#E2E8F0; font-size:12px;
    transition:all .25s; }
.lcw-clear:hover{ background:rgba(248,113,113,.15); border-color:rgba(248,113,113,.4); color:#FCA5A5; }
.lcw-clear.lcw-arm{ background:rgba(248,113,113,.28); border-color:rgba(248,113,113,.65); color:#FECACA; }
.lcw-close{ flex:none; width:32px; height:32px; border-radius:9px; cursor:pointer;
    background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.10); color:#E2E8F0; font-size:13px;
    transition:all .25s; }
.lcw-close:hover{ background:rgba(34,211,238,.18); border-color:rgba(34,211,238,.4); color:#67E8F9; }

.lcw-log{ flex:1; overflow-y:auto; padding:16px 14px; display:flex; flex-direction:column; gap:10px; }
.lcw-log::-webkit-scrollbar{ width:6px; } .lcw-log::-webkit-scrollbar-thumb{ background:rgba(255,255,255,.12); border-radius:3px; }
.lcw-msg{ max-width:86%; padding:10px 13px; border-radius:14px; font-size:13.5px; line-height:1.55;
    color:#E2E8F0; word-wrap:break-word; animation:lcwIn .3s ease; }
.lcw-bot{ align-self:flex-start; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.08); border-top-left-radius:4px; }
.lcw-user{ align-self:flex-end; background:linear-gradient(135deg,#2563EB,#06B6D4); color:#fff; border-top-right-radius:4px; }
@keyframes lcwIn{ from{ opacity:0; transform:translateY(6px); } to{ opacity:1; transform:none; } }

#lcw-typing{ display:none; gap:5px; align-self:flex-start; padding:12px 14px;
    background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.08); border-radius:14px; border-top-left-radius:4px; }
#lcw-typing span{ width:6px; height:6px; border-radius:50%; background:#67E8F9; animation:lcwBlink 1.2s infinite; }
#lcw-typing span:nth-child(2){ animation-delay:.2s; } #lcw-typing span:nth-child(3){ animation-delay:.4s; }
@keyframes lcwBlink{ 0%,80%,100%{ opacity:.25; transform:translateY(0); } 40%{ opacity:1; transform:translateY(-3px); } }

.lcw-chips{ display:flex; gap:7px; padding:10px 12px 4px; flex-wrap:wrap; flex:none; align-items:center; }
.lcw-chips.lcw-hide{ display:none; }
.lcw-chip{ font-size:11.5px; font-weight:600; color:#67E8F9; background:rgba(34,211,238,.08);
    border:1px solid rgba(34,211,238,.25); border-radius:999px; padding:6px 11px; cursor:pointer;
    font-family:inherit; transition:all .25s; }
.lcw-chip:hover{ background:rgba(34,211,238,.18); border-color:rgba(34,211,238,.5); }
.lcw-chips-x{ margin-left:auto; flex:none; width:22px; height:22px; border-radius:50%; cursor:pointer;
    display:grid; place-items:center; font-size:9px; color:#94A3B8;
    background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.12); transition:all .25s; }
.lcw-chips-x:hover{ color:#FCA5A5; background:rgba(248,113,113,.12); border-color:rgba(248,113,113,.4); }

#lcw-form{ display:flex; gap:8px; padding:12px; border-top:1px solid rgba(255,255,255,.08); flex:none; }
#lcw-input{ flex:1; min-width:0; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.12);
    color:#F8FAFC; border-radius:12px; padding:11px 13px; font-size:13.5px; outline:none; font-family:inherit;
    transition:border-color .25s; }
#lcw-input:focus{ border-color:rgba(34,211,238,.5); }
#lcw-input::placeholder{ color:#64748B; }
#lcw-send{ flex:none; width:42px; border:0; border-radius:12px; cursor:pointer; font-size:15px;
    background:linear-gradient(135deg,#2563EB,#06B6D4); color:#fff; transition:transform .25s, opacity .25s; }
#lcw-send:hover{ transform:scale(1.06); } #lcw-send:disabled{ opacity:.5; cursor:wait; transform:none; }

.lcw-foot{ padding:0 12px 10px; font-size:9.5px; color:#64748B; text-align:center; letter-spacing:.04em; flex:none; }

@media (max-width:480px){
    #lcw-root{ right:14px; bottom:14px; }
    #lcw-panel{ width:calc(100vw - 28px); height:calc(100vh - 110px); }
}
@media (prefers-reduced-motion:reduce){
    #lcw-panel,.lcw-msg,#lcw-typing span{ animation:none !important; transition:none !important; }
}
</style>

<script>
(function(){
    'use strict';
    var root   = document.getElementById('lcw-root');
    if(!root) return;
    var meta   = document.querySelector('meta[name="csrf-token"]');
    var csrf   = meta ? meta.getAttribute('content') : '';
    var panel  = document.getElementById('lcw-panel');
    var fab    = document.getElementById('lcw-fab');
    var log    = document.getElementById('lcw-log');
    var form   = document.getElementById('lcw-form');
    var input  = document.getElementById('lcw-input');
    var send   = document.getElementById('lcw-send');
    var closeB = document.getElementById('lcw-close');
    var chipsBox = document.getElementById('lcw-chips');
    var clearB  = document.getElementById('lcw-clear');
    var typ    = document.getElementById('lcw-typing');
    var opened = false, busy = false;

    /* ---------- HAPUS PERCAKAPAN ----------
       - Manual    : tombol tempah sampah di header (konfirmasi 2 langkah).
       - Otomatis  : percakapan dihapus bila 10 menit tidak ada aktivitas
                     (mengetik / mengirim / klik chip).
       Percakapan memang tidak pernah disimpan di server; ini hanya
       membersihkan tampilan halaman. */
    var IDLE_MS = 10 * 60 * 1000; // 10 menit
    var idleT = null, armT = null;
    var WELCOME = 'Halo! Saya Asisten LCI situs ini. Saya hanya menjawab seputar kejuaraan louhan — kategori yang tersedia, kriteria penilaian, jadwal, hadiah, cara mendaftar, dan kontak panitia.\n\nSaya tidak menyampaikan nilai, jumlah peserta, data pribadi peserta, maupun info juri/admin. Silakan pilih topik cepat di bawah atau ketik pertanyaan Anda.';

    /* ---------- SARAN TOPIK (chip) ----------
       - default   : 5 chip tampil.
       - dihapus   : tombol x menyembunyikan chip (hanya selama halaman
                     ini terbuka; refresh halaman => chip muncul lagi).
       - kontekstual : saat user mengetik teks yang berkaitan, chip yang
                       cocok muncul kembali sebagai saran yang bisa dipilih. */
    var CHIPS = [
        { t:'Kategori Lomba',     q:'Kategori lomba apa saja yang tersedia?',      k:['kategori','kelas','jenis','divisi','class','kategori apa'] },
        { t:'Cara Daftar',        q:'Bagaimana cara mendaftar?',                   k:['daftar','registrasi','pendaftaran','mendaftar','gabung','ikut','join','member'] },
        { t:'Kriteria Penilaian', q:'Apa saja aspek kriteria penilaian?',          k:['kriteria','penilaian','dinilai','aspek','rubrik','penjurian','aduan','mutiara','kok'] },
        { t:'Total Hadiah',       q:'Berapa total hadiahnya?',                     k:['hadiah','prize','reward','rupiah','piala','trophy'] },
        { t:'Kontak Panitia',     q:'Bagaimana cara menghubungi panitia?',         k:['kontak','panitia','hubungi','narahubung','cs','whatsapp','wa','instagram'] }
    ];
    var dismissed = false; // status sembunyikan chip — sengaja TIDAK disimpan,
                           // jadi setelah refresh halaman chip otomatis muncul lagi.

    function esc(s){
        var d = document.createElement('div');
        d.textContent = (s == null) ? '' : String(s);
        return d.innerHTML;
    }
    function addMsg(text, who){
        var d = document.createElement('div');
        d.className = 'lcw-msg lcw-' + who;
        d.innerHTML = esc(text).replace(/\n/g, '<br>');
        log.appendChild(d);
        log.scrollTop = log.scrollHeight;
    }
    function typing(on){
        if(!typ) return;
        if(on){ log.appendChild(typ); typ.style.display = 'flex'; log.scrollTop = log.scrollHeight; }
        else { typ.style.display = 'none'; }
    }
    function ask(q){
        if(busy) return;
        busy = true; send.disabled = true;
        resetIdle();
        addMsg(q, 'user'); typing(true);
        fetch('/api/chatbot/ask', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ pertanyaan: q })
        })
        .then(function(r){ return r.json(); })
        .then(function(d){
            typing(false);
            addMsg(d && d.jawaban ? d.jawaban : 'Maaf, terjadi kendala sesaat. Silakan coba lagi.', 'bot');
        })
        .catch(function(){
            typing(false);
            addMsg('Koneksi bermasalah. Periksa koneksi internet Anda lalu coba lagi.', 'bot');
        })
        .then(function(){ busy = false; send.disabled = false; input.focus(); });
    }

    /* ---------- RENDER CHIP ---------- */
    function chipMatch(c, txt){
        for(var i = 0; i < c.k.length; i++){
            if(txt.indexOf(c.k[i]) !== -1) return true;
        }
        return false;
    }
    function drawChips(list, allowHide){
        chipsBox.classList.remove('lcw-hide');
        chipsBox.innerHTML = '';
        Array.prototype.forEach.call(list, function(c){
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'lcw-chip';
            b.textContent = c.t;
            b.title = c.q;
            b.addEventListener('click', function(){ ask(c.q); });
            chipsBox.appendChild(b);
        });
        if(allowHide){
            var x = document.createElement('button');
            x.type = 'button';
            x.className = 'lcw-chips-x';
            x.setAttribute('aria-label', 'Sembunyikan saran topik');
            x.title = 'Sembunyikan saran';
            x.innerHTML = '<i class="fas fa-xmark"></i>';
            x.addEventListener('click', function(){ dismissed = true; renderChips(); });
            chipsBox.appendChild(x);
        }
    }
    function renderChips(){
        var raw = (input.value || '').trim();
        var list = [];
        if(raw.length >= 3){
            var txt = ' ' + raw.toLowerCase() + ' ';
            list = CHIPS.filter(function(c){ return chipMatch(c, txt); });
        }
        if(list.length){
            drawChips(list, false);            // saran kontekstual (tanpa tombol x)
        } else if(dismissed){
            chipsBox.classList.add('lcw-hide'); // user sengaja menyembunyikan
            chipsBox.innerHTML = '';
        } else {
            drawChips(CHIPS, true);             // default: 5 chip + tombol x
        }
    }

    /* ---------- RESET & HAPUS PERCAKAPAN ---------- */
    function resetIdle(){
        if(idleT) clearTimeout(idleT);
        idleT = setTimeout(clearConversation, IDLE_MS);
    }
    function clearConversation(){
        Array.prototype.forEach.call(log.querySelectorAll('.lcw-msg'), function(m){
            if(m.parentNode) m.parentNode.removeChild(m);
        });
        if(typ){ typ.style.display = 'none'; log.appendChild(typ); }
        addMsg(WELCOME, 'bot');
        renderChips();
        resetIdle();
    }
    clearB.addEventListener('click', function(){
        // Konfirmasi 2 langkah: klik pertama menandai tombol merah (3,5 dtk),
        // klik kedua baru benar-benar menghapus.
        if(clearB.classList.contains('lcw-arm')){
            clearB.classList.remove('lcw-arm');
            if(armT){ clearTimeout(armT); armT = null; }
            clearConversation();
            input.focus();
        } else {
            clearB.classList.add('lcw-arm');
            if(armT) clearTimeout(armT);
            armT = setTimeout(function(){ clearB.classList.remove('lcw-arm'); armT = null; }, 3500);
        }
    });

    function openPanel(){
        panel.classList.add('lcw-show');
        root.classList.add('lcw-open');
        input.focus();
        resetIdle();
        if(opened) return;
        opened = true;
        addMsg(WELCOME, 'bot');
        fetch('/api/chatbot/ping')
            .then(function(r){ return r.json(); })
            .then(function(d){
                if(d && d.kb_ready === false){
                    addMsg('Catatan: basis pengetahuan asisten belum dibangun panitia. Silakan hubungi panitia melalui menu Kontak.', 'bot');
                }
            })
            .catch(function(){});
    }
    function closePanel(){
        panel.classList.remove('lcw-show');
        root.classList.remove('lcw-open');
    }

    fab.addEventListener('click', function(){
        if(panel.classList.contains('lcw-show')) closePanel(); else openPanel();
    });
    closeB.addEventListener('click', closePanel);
    document.addEventListener('keydown', function(e){
        if(e.key === 'Escape' && panel.classList.contains('lcw-show')) closePanel();
    });
    form.addEventListener('submit', function(e){
        e.preventDefault();
        var q = (input.value || '').trim();
        if(!q || busy) return;
        input.value = '';
        renderChips();
        ask(q);
    });
    input.addEventListener('input', function(){ renderChips(); resetIdle(); });
    renderChips();
})();
</script>
