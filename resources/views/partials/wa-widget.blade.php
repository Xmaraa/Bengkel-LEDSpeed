@php
  $waNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.number', '6282334226475'));
  if (str_starts_with($waNumber, '0')) {
    $waNumber = '62'.substr($waNumber, 1);
  }
  $waCsName = config('services.whatsapp.cs_name', 'CS LED Speed');
  $waUserName = auth()->check() ? auth()->user()->name : '';
  $waGmaps = 'https://maps.app.goo.gl/5xihvaeztJssq1am6';
  $waIg = 'https://www.instagram.com/ledspeed_9th?lqvp=dHhmY2N0YW5jOGQ5';
  $waTiktok = 'https://www.tiktok.com/@ledspeed9th?_r=1&_t=ZS-9BwlkJ0EBmC';

  $botServicesUmum = [];
  $botServicesSpesial = [];
  try {
    $allSvc = \App\Models\Service::where('is_active', true)->orderBy('harga')->get(['nama', 'harga', 'kategori']);
    foreach ($allSvc as $svc) {
      $item = ['nama' => $svc->nama, 'harga' => 'Rp'.number_format((int) $svc->harga, 0, ',', '.')];
      if (($svc->kategori ?? 'umum') === 'spesial') {
        $botServicesSpesial[] = $item;
      } else {
        $botServicesUmum[] = $item;
      }
    }
  } catch (\Throwable $e) {
    // Fallback aman bila tabel belum dimigrasi
  }

  $waAiEnabled = filled(config('services.gemini.api_key'));

  $waBotConfig = [
    'number' => $waNumber,
    'csName' => $waCsName,
    'userName' => $waUserName,
    'kuota' => \App\Models\Reservation::KUOTA,
    'maxReschedule' => \App\Models\Reservation::MAX_UBAH_JADWAL,
    'aiEnabled' => $waAiEnabled,
    'chatUrl' => route('chat.ask'),
    'urls' => [
      'layanan' => route('layanan'),
      'spesial' => route('layanan').'#spesial',
      'produk' => route('produk'),
      'reservasi' => route('reservasi.create'),
      'riwayat' => route('riwayat'),
      'ulasan' => route('ulasan'),
      'akun' => route('akun.edit'),
      'gmaps' => $waGmaps,
      'instagram' => $waIg,
      'tiktok' => $waTiktok,
    ],
    'umum' => array_slice($botServicesUmum, 0, 8),
    'spesial' => array_slice($botServicesSpesial, 0, 8),
  ];
@endphp

<div class="wa-root no-print" id="waWidget" data-wa-number="{{ $waNumber }}" data-wa-user="{{ $waUserName }}">
  <section class="wa-panel" id="waPanel" role="dialog" aria-label="Chat {{ $waCsName }}" aria-hidden="true" hidden>
    <header class="wa-head">
      <div class="wa-head-info">
        <span class="wa-avatar">
          <img src="{{ asset('assets/logo.jpg') }}" alt="{{ $waCsName }}">
        </span>
        <div>
          <strong class="wa-title">{{ $waCsName }}</strong>
          <span class="wa-status"><i aria-hidden="true"></i>Siap membantu{{ $waAiEnabled ? ' · Gemini AI' : '' }}</span>
        </div>
      </div>
      <div class="wa-head-acts">
        <button class="wa-reset" id="waReset" type="button" aria-label="Mulai ulang percakapan" title="Mulai ulang chat" hidden>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.65 6.35A7.95 7.95 0 0012 4a8 8 0 108 8h-2a6 6 0 11-1.76-4.24L13 11h7V4l-2.35 2.35z"/></svg>
        </button>
        <button class="wa-close" id="waClose" type="button" aria-label="Tutup chat">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.3 5.7a1 1 0 00-1.4 0L12 10.6 7.1 5.7a1 1 0 10-1.4 1.4L10.6 12l-4.9 4.9a1 1 0 101.4 1.4l4.9-4.9 4.9 4.9a1 1 0 001.4-1.4L13.4 12l4.9-4.9a1 1 0 000-1.4z"/></svg>
        </button>
      </div>
    </header>

    <div class="wa-body" id="waBody">
      <div class="wa-empty" id="waEmpty">
        <span class="wa-bubble-ico" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M20 2H4a2 2 0 00-2 2v17l4-4h14a2 2 0 002-2V4a2 2 0 00-2-2z"/></svg>
        </span>
        <h4>Halo! Ada yang bisa kami bantu?</h4>
        <p>Tanya seputar lokasi, jam buka, layanan servis, booking, pembayaran, atau layanan khusus seperti bore-up.</p>
        <div class="wa-quick" aria-label="Pertanyaan cepat">
          <button type="button" data-wa-ask="Lokasi dan jam buka bengkel?">Lokasi &amp; jam buka</button>
          <button type="button" data-wa-ask="Daftar layanan dan harga servis?">Layanan &amp; harga</button>
          <button type="button" data-wa-ask="Bagaimana cara booking reservasi?">Cara booking</button>
          <button type="button" data-wa-ask="Metode pembayaran dan nota bagaimana?">Pembayaran &amp; nota</button>
          <button type="button" data-wa-ask="Tanya layanan khusus bore-up dan upgrade performa">Layanan khusus (Bore-up)</button>
          <button type="button" data-wa-ask="Bisa ubah jadwal atau batal reservasi?">Ubah jadwal / batal</button>
        </div>
      </div>

      <div class="wa-thread" id="waThread" aria-live="polite" hidden></div>
    </div>

    <form class="wa-foot" id="waForm">
      <label class="sr-only" for="waInput">Tulis pertanyaan kamu</label>
      <textarea
        class="wa-input"
        id="waInput"
        rows="1"
        placeholder="Tulis pertanyaan kamu di sini..."
        maxlength="500"
      ></textarea>
      <button class="wa-send" type="submit" aria-label="Kirim pesan" title="Kirim pesan">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
      </button>
    </form>
  </section>

  <button class="wa-fab" id="waToggle" type="button" aria-expanded="false" aria-controls="waPanel" aria-label="Buka chat {{ $waCsName }}" title="Chat {{ $waCsName }}">
    <img src="{{ asset('assets/logo.jpg') }}" alt="">
    <span class="wa-fab-dot" aria-hidden="true"></span>
  </button>
</div>

<script id="waBotData" type="application/json">@json($waBotConfig)</script>
<script>
(function () {
  var root = document.getElementById('waWidget');
  var cfgEl = document.getElementById('waBotData');
  if (!root || !cfgEl) return;

  var cfg = {};
  try { cfg = JSON.parse(cfgEl.textContent || '{}'); } catch (e) { cfg = {}; }

  var panel = document.getElementById('waPanel');
  var toggle = document.getElementById('waToggle');
  var closeBtn = document.getElementById('waClose');
  var resetBtn = document.getElementById('waReset');
  var bodyEl = document.getElementById('waBody');
  var emptyEl = document.getElementById('waEmpty');
  var threadEl = document.getElementById('waThread');
  var form = document.getElementById('waForm');
  var input = document.getElementById('waInput');

  var waNumber = cfg.number || root.dataset.waNumber || '6282334226475';
  var waUser = cfg.userName || root.dataset.waUser || '';
  var urls = cfg.urls || {};
  var chatUrl = cfg.chatUrl || '';
  var aiEnabled = !!cfg.aiEnabled;
  var csrfToken = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var sendBtn = form ? form.querySelector('.wa-send') : null;
  var chatHistory = [];
  var isSending = false;

  function buildWaUrl(text) {
    var msg = (text || 'Halo CS LED Speed, saya ingin berkonsultasi.').trim();
    if (waUser && msg.toLowerCase().indexOf('dikirim oleh:') === -1) {
      msg += '\n\n(Dikirim oleh: ' + waUser + ')';
    }
    return 'https://wa.me/' + encodeURIComponent(waNumber) + '?text=' + encodeURIComponent(msg);
  }

  function hasAny(text, words) {
    for (var i = 0; i < words.length; i++) {
      if (text.indexOf(words[i]) !== -1) return true;
    }
    return false;
  }

  function formatServiceList(list) {
    if (!Array.isArray(list) || !list.length) return '';
    return list.map(function (s) { return '• ' + s.nama + ' (' + s.harga + ')'; }).join('\n');
  }

  function getBotReply(rawMsg) {
    var q = rawMsg.toLowerCase().trim();
    var kuota = cfg.kuota || 2;
    var maxReschedule = cfg.maxReschedule || 3;

    // 1. Layanan khusus (bore-up, porting, remap, upgrade CVT, dll.) -> jawaban singkat lalu arahkan ke WA
    if (hasAny(q, [
      'bore up', 'bore-up', 'boreup', 'porting', 'polish', 'remap', 'ecu',
      'upgrade cvt', 'kirian', 'cvt', 'noken', 'stroke', 'racing', 'balap',
      'layanan khusus', 'layanan spesial', 'spesial', 'khusus', 'upgrade mesin',
      'upgrade performa', 'performa', 'modif', 'touring'
    ])) {
      var spesialList = formatServiceList(cfg.spesial);
      var teksSpesial = 'LED Speed #9thGarage melayani pengerjaan performa khusus seperti Tune Up performa, Upgrade CVT, Porting & Polish, Remap ECU, hingga Bore Up harian & touring.';
      if (spesialList) {
        teksSpesial += '\n\nEstimasi layanan spesial:\n' + spesialList;
      }
      teksSpesial += '\n\nKarena spesifikasi part & estimasi biaya perlu disesuaikan dengan tipe dan kondisi motor kamu, yuk konsultasi langsung dengan mekanik kami di WhatsApp!';
      return {
        text: teksSpesial,
        actions: [
          { label: 'Konsultasi di WhatsApp', href: buildWaUrl('Halo CS LED Speed, saya ingin konsultasi layanan khusus: ' + rawMsg), kind: 'wa' },
          { label: 'Lihat Layanan Spesial', href: urls.spesial || '/layanan#spesial', kind: 'link' }
        ]
      };
    }

    // 2. Lokasi & Jam buka
    if (hasAny(q, [
      'lokasi', 'alamat', 'dimana', 'di mana', 'maps', 'map', 'google maps', 'peta',
      'jam buka', 'jam operasional', 'buka jam', 'tutup', 'minggu', 'sabtu', 'hari apa', 'operasional'
    ])) {
      return {
        text: 'Jam operasional LED Speed #9thGarage:\n• Senin–Sabtu: 08.00–16.00 WIB\n• Minggu: Tutup\n\nUntuk rute tercepat ke bengkel, kamu bisa langsung buka titik lokasi kami di Google Maps.',
        actions: [
          { label: 'Buka Google Maps', href: urls.gmaps || '#', external: true, kind: 'link' },
          { label: 'Reservasi Sekarang', href: urls.reservasi || '/reservasi', kind: 'link' }
        ]
      };
    }

    // 3. Ubah jadwal / batal reservasi
    if (hasAny(q, ['ubah jadwal', 'ganti jadwal', 'reschedule', 'pindah jam', 'batal', 'cancel', 'batalkan'])) {
      return {
        text: 'Kamu bisa mengubah jadwal (maksimal ' + maxReschedule + ' kali) atau membatalkan reservasi melalui halaman Riwayat selama status masih "Menunggu" (belum dikonfirmasi/dikerjakan).',
        actions: [
          { label: 'Buka Halaman Riwayat', href: urls.riwayat || '/riwayat', kind: 'link' }
        ]
      };
    }

    // 4. Pembayaran / QRIS / Cash / Nota
    if (hasAny(q, ['bayar', 'pembayaran', 'qris', 'midtrans', 'cash', 'tunai', 'transfer', 'nota', 'struk', 'kwitansi', 'lunas', 'expired', 'kedaluwarsa'])) {
      return {
        text: 'Metode pembayaran di LED Speed #9thGarage:\n• QRIS online (via Midtrans) dari halaman Riwayat\n• Cash / Tunai langsung di bengkel\n\nJika QRIS kedaluwarsa, kamu bisa klik "Buat pembayaran baru" di Riwayat. Setelah status Lunas, Nota digital otomatis tersedia dan bisa dicetak.',
        actions: [
          { label: 'Cek Riwayat & Bayar', href: urls.riwayat || '/riwayat', kind: 'link' }
        ]
      };
    }

    // 5. Cara booking / reservasi / kuota / antre
    if (hasAny(q, ['booking', 'reservasi', 'daftar servis', 'pesan', 'antre', 'antri', 'kuota', 'slot', 'jadwal'])) {
      return {
        text: 'Cara booking servis online:\n1. Masuk/Daftar akun (Email, Username, atau Google).\n2. Pilih kategori & jenis layanan servis.\n3. Pilih tanggal (Senin–Sabtu) dan slot jam yang masih tersedia.\n\nKuota bengkel adalah ' + kuota + ' motor per jam agar pengerjaan teliti tanpa antre lama.',
        actions: [
          { label: 'Buat Reservasi', href: urls.reservasi || '/reservasi', kind: 'link' }
        ]
      };
    }

    // 6. Produk / sparepart / ban / oli / merek
    if (hasAny(q, ['produk', 'sparepart', 'ban', 'oli', 'merek', 'merk', 'shell', 'motul', 'castrol', 'michelin', 'fdr', 'kampas', 'aki'])) {
      return {
        text: 'Kami menyediakan katalog Ban, Oli, dan Sparepart lengkap dari berbagai merek (Motul, Shell, Castrol, Michelin, FDR, Aspira, NGK, dll.) dengan harga transparan.',
        actions: [
          { label: 'Lihat Katalog Produk', href: urls.produk || '/produk', kind: 'link' }
        ]
      };
    }

    // 7. Layanan umum & harga
    if (hasAny(q, ['layanan', 'servis', 'service', 'harga', 'biaya', 'tarif', 'paket', 'tune up', 'rem', 'berkala'])) {
      var umumList = formatServiceList(cfg.umum);
      var teksLayanan = 'Berikut estimasi layanan umum di LED Speed #9thGarage:';
      if (umumList) {
        teksLayanan += '\n' + umumList;
      } else {
        teksLayanan += '\n• Ganti oli, Servis berkala, Tune up, Ganti kampas rem, dan lainnya.';
      }
      teksLayanan += '\n\nHarga di web adalah estimasi standar bengkel. Untuk layanan performa khusus (bore-up, porting, remap), ketik "bore-up" atau konsultasi via WA.';
      return {
        text: teksLayanan,
        actions: [
          { label: 'Lihat Semua Layanan', href: urls.layanan || '/layanan', kind: 'link' },
          { label: 'Booking Servis', href: urls.reservasi || '/reservasi', kind: 'link' }
        ]
      };
    }

    // 8. Akun / username / password / login
    if (hasAny(q, ['akun', 'username', 'password', 'sandi', 'profil', 'profile', 'login', 'masuk', 'daftar', 'google'])) {
      return {
        text: 'Kamu bisa masuk menggunakan Email, Username, atau akun Google.\n\nUntuk mengganti username, nama, nomor HP, atau password, silakan buka menu Akun setelah login.',
        actions: [
          { label: 'Pengaturan Akun', href: urls.akun || '/akun', kind: 'link' }
        ]
      };
    }

    // 9. Ulasan / review / rating
    if (hasAny(q, ['ulasan', 'review', 'rating', 'testimoni', 'komentar'])) {
      return {
        text: 'Pelanggan yang servisnya sudah berstatus Selesai bisa mengirim rating, ulasan, dan foto bukti melalui halaman Ulasan atau Riwayat.',
        actions: [
          { label: 'Lihat Halaman Ulasan', href: urls.ulasan || '/ulasan', kind: 'link' }
        ]
      };
    }

    // 10. Kontak langsung / sosial media
    if (hasAny(q, ['wa', 'whatsapp', 'hubungi', 'kontak', 'admin', 'cs', 'telepon', 'telp', 'nomor', 'ig', 'instagram', 'tiktok'])) {
      return {
        text: 'Kamu bisa langsung terhubung dengan CS LED Speed #9thGarage lewat WhatsApp, atau cek update bengkel kami di Instagram & TikTok.',
        actions: [
          { label: 'Chat di WhatsApp', href: buildWaUrl('Halo CS LED Speed, saya ingin bertanya.'), kind: 'wa' },
          { label: 'Instagram', href: urls.instagram || '#', external: true, kind: 'link' }
        ]
      };
    }

    // 11. Sapaan singkat
    if (/^(halo|hai|hi|hello|p|tes|test|pagi|siang|sore|malam|permisi|assalamualaikum|assalamu'alaikum)[\s!?.]*$/.test(q)) {
      return {
        text: 'Halo! Selamat datang di LED Speed #9thGarage 👋\nKamu bisa tanya tentang lokasi & jam buka, daftar layanan & harga, cara booking, pembayaran, atau konsultasi layanan khusus seperti bore-up.',
        suggestions: ['Lokasi & jam buka', 'Daftar layanan & harga', 'Layanan khusus bore-up', 'Cara booking']
      };
    }

    // 12. Fallback -> tidak bisa dijawab otomatis, arahkan ke WhatsApp
    return {
      text: 'Maaf, pertanyaan ini belum bisa saya jawab secara otomatis. Supaya dapat info yang akurat dari mekanik/CS kami, lanjutkan pertanyaan kamu langsung lewat WhatsApp ya!',
      actions: [
        { label: 'Lanjut ke WhatsApp', href: buildWaUrl('Halo CS LED Speed, saya ingin bertanya: ' + rawMsg), kind: 'wa' }
      ]
    };
  }

  function showThreadMode() {
    emptyEl.hidden = true;
    threadEl.hidden = false;
    resetBtn.hidden = false;
    bodyEl.classList.add('has-chat');
  }

  function scrollToBottom() {
    bodyEl.scrollTop = bodyEl.scrollHeight;
  }

  function appendMessage(role, payload) {
    showThreadMode();
    var wrap = document.createElement('div');
    wrap.className = 'wa-msg wa-msg-' + role;

    var bubble = document.createElement('div');
    bubble.className = 'wa-bubble';
    bubble.textContent = typeof payload === 'string' ? payload : payload.text;
    wrap.appendChild(bubble);

    if (typeof payload === 'object' && Array.isArray(payload.actions) && payload.actions.length) {
      var actRow = document.createElement('div');
      actRow.className = 'wa-msg-acts';
      payload.actions.forEach(function (act) {
        var a = document.createElement('a');
        a.href = act.href;
        a.textContent = act.label;
        a.className = 'wa-act-btn ' + (act.kind === 'wa' ? 'wa-act-wa' : 'wa-act-link');
        if (act.kind === 'wa' || act.external) {
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
        }
        actRow.appendChild(a);
      });
      wrap.appendChild(actRow);
    }

    if (typeof payload === 'object' && Array.isArray(payload.suggestions) && payload.suggestions.length) {
      var sugRow = document.createElement('div');
      sugRow.className = 'wa-msg-sugs';
      payload.suggestions.forEach(function (txt) {
        var b = document.createElement('button');
        b.type = 'button';
        b.textContent = txt;
        b.addEventListener('click', function () { handleAsk(txt); });
        sugRow.appendChild(b);
      });
      wrap.appendChild(sugRow);
    }

    threadEl.appendChild(wrap);
    scrollToBottom();
  }

  function showTyping() {
    showThreadMode();
    var wrap = document.createElement('div');
    wrap.className = 'wa-msg wa-msg-bot wa-typing';
    wrap.innerHTML = '<div class="wa-bubble"><span></span><span></span><span></span></div>';
    threadEl.appendChild(wrap);
    scrollToBottom();
    return wrap;
  }

  function setSendingState(busy) {
    isSending = busy;
    if (sendBtn) sendBtn.disabled = busy;
  }

  function recordBotReply(userMsg, replyObj) {
    var botText = typeof replyObj === 'string' ? replyObj : (replyObj && replyObj.text ? replyObj.text : '');
    chatHistory.push({ role: 'user', text: userMsg });
    if (botText) {
      chatHistory.push({ role: 'model', text: botText });
    }
    if (chatHistory.length > 8) {
      chatHistory = chatHistory.slice(-8);
    }
  }

  function handleAsk(rawMsg) {
    var msg = (rawMsg || '').trim();
    if (!msg || isSending) return;
    appendMessage('user', msg);

    if (!aiEnabled || !chatUrl || typeof fetch !== 'function') {
      var localReply = getBotReply(msg);
      setTimeout(function () {
        appendMessage('bot', localReply);
        recordBotReply(msg, localReply);
      }, 180);
      return;
    }

    setSendingState(true);
    var typingEl = showTyping();

    fetch(chatUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      body: JSON.stringify({
        message: msg,
        history: chatHistory.slice(-6)
      })
    })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      })
      .then(function (data) {
        if (typingEl && typingEl.parentNode) typingEl.parentNode.removeChild(typingEl);
        if (data && data.ok && data.reply) {
          var aiReply = {
            text: data.reply,
            actions: Array.isArray(data.actions) ? data.actions : []
          };
          appendMessage('bot', aiReply);
          recordBotReply(msg, aiReply);
        } else {
          var fallbackReply = getBotReply(msg);
          appendMessage('bot', fallbackReply);
          recordBotReply(msg, fallbackReply);
        }
      })
      .catch(function () {
        if (typingEl && typingEl.parentNode) typingEl.parentNode.removeChild(typingEl);
        var fallbackReply = getBotReply(msg);
        appendMessage('bot', fallbackReply);
        recordBotReply(msg, fallbackReply);
      })
      .finally(function () {
        setSendingState(false);
      });
  }

  function setOpen(open) {
    panel.hidden = !open;
    panel.setAttribute('aria-hidden', open ? 'false' : 'true');
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    root.classList.toggle('is-open', open);
    if (open) {
      setTimeout(function () { input.focus(); }, 40);
    }
  }

  toggle.addEventListener('click', function () { setOpen(panel.hidden); });
  closeBtn.addEventListener('click', function () { setOpen(false); });
  resetBtn.addEventListener('click', function () {
    threadEl.innerHTML = '';
    threadEl.hidden = true;
    emptyEl.hidden = false;
    resetBtn.hidden = true;
    bodyEl.classList.remove('has-chat');
    chatHistory = [];
    input.focus();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panel.hidden) setOpen(false);
  });

  root.querySelectorAll('[data-wa-ask]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      handleAsk(btn.getAttribute('data-wa-ask') || '');
    });
  });

  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true }));
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var msg = input.value.trim();
    if (!msg) return;
    input.value = '';
    handleAsk(msg);
  });
})();
</script>
