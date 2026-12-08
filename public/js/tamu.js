$(document).ready(function () {
  $('#btn-cek-nohp').on('click', function (e) {
    e.preventDefault();
    $.ajax({
      url: 'service.php',
      method: 'POST',
      dataType: 'json',
      data: {
        Module: 'PublicTamu',
        option: 'PUBLIC',
        action: 'cekNomorHp',
        no_hp: $('#no_hp').val()
      }
    }).done(function (resp) {
      $('#msg-area').html('<div class="alert alert-info">' + resp.msg + '</div>');
      $('#form-tamu').removeClass('d-none');
      $('#no_hp2').val($('#no_hp').val());
      if (resp.success && resp.result) {
        $('#type_tamu').val(resp.result.id);
        $('#nama').val(resp.result.nama);
        $('#instansi').val(resp.result.instansi);
        $('#keterangan').val(resp.result.keterangan_asal);
      }
    }).fail(function () {
      $('#msg-area').html('<div class="alert alert-danger">Gagal cek nomor HP.</div>');
    });
  });

  $('#btn-reset').on('click', function (e) {
    e.preventDefault();
    $('#form-tamu')[0].reset();
    $('#type_tamu').val('new');
    $('#no_hp2').val($('#no_hp').val());
  });

  $('#btn-simpan').on('click', function (e) {
    e.preventDefault();
    $.ajax({
      url: 'service.php',
      method: 'POST',
      dataType: 'json',
      data: $('#form-tamu').serialize() + '&Module=PublicTamu&option=PUBLIC&action=saveKunjungan'
    }).done(function (resp) {
      var alertClass = resp.success ? 'alert-success' : 'alert-warning';
      $('#msg-area').html('<div class="alert ' + alertClass + '">' + resp.msg + '</div>');
    }).fail(function () {
      $('#msg-area').html('<div class="alert alert-danger">Gagal menyimpan data.</div>');
    });
  });
});