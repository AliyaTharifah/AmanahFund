<section class="py-5">
  <div class="container">
    <div class="mb-5" style="max-width: 760px;">
      <span class="af-pill mb-2"><i class="bi bi-book-half"></i> Landasan Etika Islam &amp; Privacy by Design</span>
      <h1 class="h2 fw-bold mb-2">Mewujudkan Digital Amanah dalam Pengelolaan Donasi Masjid</h1>
      <p class="text-secondary mb-0">
        AmanahFund merancang setiap kontrol teknis—mulai dari autentikasi, RBAC, anonimisasi, hingga enkripsi—berlandaskan nilai syariat Islam tentang amanah, larangan tajassus, dan penjagaan kehormatan serta harta umat.
      </p>
    </div>

    <div class="row g-4 mb-5">
      <div class="col-md-6">
        <div class="af-card p-4 h-100">
          <div class="badge bg-soft-green mb-2">QS. An-Nisa: 58</div>
          <h5 class="fw-bold">Prinsip Amanah &amp; Akuntabilitas</h5>
          <p class="small text-secondary">
            Allah memerintahkan untuk menyampaikan amanah kepada yang berhak menerimanya dan menetapkan hukum dengan adil. Dalam pengelolaan data dan dana masjid, amanah berarti menjaga dana umat sekaligus menjaga data pribadi donatur agar tidak disalahgunakan.
          </p>
          <div class="p-3 rounded-3 bg-light small">
            <strong>Implementasi Teknis:</strong> Verifikasi bukti transfer wajib dilakukan admin sebelum masuk saldo sah, serta pencatatan otomatis seluruh aktivitas admin di tabel <code>audit_logs</code>.
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="af-card p-4 h-100">
          <div class="badge bg-soft-green mb-2">QS. Al-Hujurat: 12</div>
          <h5 class="fw-bold">Larangan Tajassus (Anti-Intip Data)</h5>
          <p class="small text-secondary">
            Islam melarang perilaku <em>tajassus</em> (mencari-cari atau mengintip urusan pribadi orang lain tanpa hak). Informasi donasi dan doa pribadi seseorang merupakan ranah privasi yang harus dilindungi.
          </p>
          <div class="p-3 rounded-3 bg-light small">
            <strong>Implementasi Teknis:</strong> Pembatasan kueri berbasis <code>user_id</code> sesi (proteksi IDOR), pemisahan peran <code>staff_publikasi</code> dan <code>super_admin</code>, serta penutupan akses publik terhadap bukti transfer.
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="af-card p-4 h-100">
          <div class="badge bg-soft-green mb-2">Maqashid Syariah: Hifz al-Irdh</div>
          <h5 class="fw-bold">Perlindungan Kehormatan &amp; Privasi</h5>
          <p class="small text-secondary">
            Menjaga kehormatan (<em>hifz al-irdh</em>) mencakup perlindungan identitas donatur agar niat ikhlas tidak terganggu oleh eksposur publik maupun potensi kebocoran data kontak pribadi.
          </p>
          <div class="p-3 rounded-3 bg-light small">
            <strong>Implementasi Teknis:</strong> Opsi donasi anonim (<em>Hamba Allah</em>), enkripsi catatan privat sisi klien (AES-256-GCM + RSA-OAEP-256), serta <strong>Privacy Center</strong> untuk ekspor data JSON/CSV dan anonimisasi akun.
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="af-card p-4 h-100">
          <div class="badge bg-soft-green mb-2">Maqashid Syariah: Hifz al-Mal &amp; Al-'Adl</div>
          <h5 class="fw-bold">Penjagaan Harta &amp; Keadilan Akses</h5>
          <p class="small text-secondary">
            Harta umat harus dijaga akuntabilitasnya (<em>hifz al-mal</em>) dan setiap donatur berhak atas perlakuan yang adil (<em>al-'adl</em>) tanpa diskriminasi akses terhadap riwayat maupun hak privasinya.
          </p>
          <div class="p-3 rounded-3 bg-light small">
            <strong>Implementasi Teknis:</strong> Kalkulasi saldo riil berbasis transaksi terverifikasi, pelaporan penyaluran dana secara terbuka, serta kebijakan retensi aman (saat akun dihapus, identitas dianonimkan tanpa merusak integritas kas masjid).
          </div>
        </div>
      </div>
    </div>

    <div class="af-card p-4 border-success-subtle" style="background-color: #F0FDF4;">
      <h5 class="fw-bold text-emerald mb-2"><i class="bi bi-info-circle me-1"></i> Catatan Keterbatasan &amp; Kejujuran Akademik</h5>
      <p class="small text-secondary mb-0">
        AmanahFund menerapkan nilai-nilai etika Islam sebagai prinsip perancangan sistem (<em>Privacy by Design</em>) dan tidak mengklaim bahwa perangkat lunak secara otomatis menjamin kepatuhan syariah penuh tanpa tata kelola manusia yang jujur. Selain itu, enkripsi end-to-end (E2EE) menggunakan Web Crypto API diterapkan khusus pada kolom catatan doa/pesan privat donatur; apabila Admin kehilangan Private Key lokalnya, catatan privat yang terenkripsi tidak dapat didekripsi ulang oleh server.
      </p>
    </div>
  </div>
</section>
