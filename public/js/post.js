$(document).ready(function () {
  $('#comment-form').on('submit', function (e) {
    e.preventDefault();
    $.ajax({
      url: 'service.php',
      method: 'POST',
      dataType: 'json',
      data: $(this).serialize() + '&Module=Post&option=PUBLIC&action=addComment'
    }).done(function (resp) {
      var cls = resp.success ? 'alert-success' : 'alert-warning';
      $('#comment-msg').html('<div class="alert ' + cls + '">' + resp.msg + '</div>');
      if (resp.success) {
        $('#comment-form')[0].reset();
      }
    }).fail(function () {
      $('#comment-msg').html('<div class="alert alert-danger">Komentar gagal dikirim.</div>');
    });
  });
});