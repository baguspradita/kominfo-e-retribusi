<div class="container py-5" style="max-width: 760px;">
  <div class="card shadow-sm text-start">
    <div class="card-body">
      <h3 class="mb-4">Contoh Form Publik</h3>

      <div id="step-nohp">
        <label class="form-label">Nomor HP</label>
        <div class="input-group">
          <input type="text" class="form-control" id="no_hp" placeholder="Masukkan nomor HP">
          <button class="btn btn-primary" id="btn-cek-nohp">Cek</button>
        </div>
      </div>

      <form id="form-tamu" class="mt-4 d-none">
        <input type="hidden" name="type_tamu" id="type_tamu" value="new">
        <input type="hidden" name="opd" id="opd" value="<?= htmlspecialchars($opd['kode_unit_kerja'] ?? '') ?>">
        <input type="hidden" name="path-ktp" id="path-ktp" value="">
        <input type="hidden" name="path-wajah" id="path-wajah" value="">

        <div class="mb-3">
          <label class="form-label">Nomor HP</label>
          <input type="text" class="form-control" name="no_hp2" id="no_hp2" readonly>
        </div>
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input type="text" class="form-control" name="nama" id="nama">
        </div>
        <div class="mb-3">
          <label class="form-label">Asal</label>
          <select class="form-select" name="instansi" id="instansi">
            <option value="">Silahkan Pilih</option>
            <option value="Instansi Pemerintah">Instansi Pemerintah</option>
            <option value="Pegawai Swasta">Pegawai Swasta</option>
            <option value="Akademisi">Akademisi</option>
            <option value="Komunitas/LSM">Komunitas/LSM</option>
            <option value="Masyarakat">Masyarakat</option>
            <option value="Lainnya">Lainnya</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Keterangan Asal</label>
          <input type="text" class="form-control" name="keterangan" id="keterangan">
        </div>
        <div class="mb-3">
          <label class="form-label">Keperluan</label>
          <select class="form-select" name="keperluan" id="keperluan">
            <option value="">Silahkan Pilih</option>
            <option value="Konsultasi">Konsultasi</option>
            <option value="Permohonan Informasi">Permohonan Informasi</option>
            <option value="Menyampaikan Surat/Proposal/Laporan">Menyampaikan Surat/Proposal/Laporan</option>
            <option value="Janji Temu">Janji Temu</option>
            <option value="Lainnya">Lainnya</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Catatan</label>
          <textarea class="form-control" name="catatan" id="catatan"></textarea>
        </div>
        <div class="mb-3 row">
          <div class="col-4">
            <label class="form-label">Jumlah</label>
            <input type="number" class="form-control" name="grupnb" id="grupnb" value="1" min="1">
          </div>
        </div>
        <button class="btn btn-outline-secondary" id="btn-reset">Data Baru</button>
        <button class="btn btn-primary" id="btn-simpan">Simpan</button>
      </form>

      <div class="mt-3" id="msg-area"></div>
    </div>
  </div>
</div>