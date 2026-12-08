(function ($) {
  'use strict';

  if (window.bootstrap && window.bootstrap.Modal && !$.fn.modal) {
    $.fn.modal = function (command) {
      return this.each(function () {
        var instance = window.bootstrap.Modal.getOrCreateInstance(this, {
          backdrop: 'static',
          keyboard: false
        });

        if (typeof command === 'string') {
          if (instance[command]) {
            instance[command]();
          }
        } else if (command && typeof command === 'object') {
          window.bootstrap.Modal.getOrCreateInstance(this, command);
        }
      });
    };

    $.fn.modal.Constructor = {
      DEFAULTS: window.bootstrap.Modal.Default || {}
    };
  }

  if ($.fn.modal) {
    $.fn.modal.Constructor = $.fn.modal.Constructor || {};
    $.fn.modal.Constructor.DEFAULTS = $.fn.modal.Constructor.DEFAULTS || $.fn.modal.Constructor.Default || {};
    $.fn.modal.Constructor.DEFAULTS.backdrop = $.fn.modal.Constructor.DEFAULTS.backdrop || 'static';
    $.fn.modal.Constructor.DEFAULTS.keyboard = false;
  }

  window.$.AdminLTE = window.$.AdminLTE || {
    options: {
      animationSpeed: 300,
      controlSidebarOptions: {
        selector: '.control-sidebar',
        slide: true
      }
    },
    controlSidebar: {
      open: function (el) {
        $(el).show();
      },
      close: function (el) {
        $(el).hide();
      }
    }
  };

  $(document).on('click', '[data-basefw-menu-toggle]', function (event) {
    event.preventDefault();
    $('html').toggleClass('layout-menu-expanded');
  });

  $(document).on('click', '.layout-menu-expanded .layout-page', function () {
    if ($(window).width() < 1200) {
      $('html').removeClass('layout-menu-expanded');
    }
  });

  $(document).on('click', '[data-dismiss="modal"]', function () {
    var modal = $(this).closest('.modal');
    if (modal.length) {
      modal.modal('hide');
    }
  });
})(jQuery);
