/**
 * Partner Portal Manager - Frontend JavaScript
 */
(function ($) {
  'use strict';

  var PPM = {

    init: function () {
      PPM.sidebar();
      PPM.profileMenu();
      PPM.forms();
      PPM.lmsRequestForm();
      PPM.deleteActions();
      PPM.uploadZone();
      PPM.notices();
    },

    /* ---- Sidebar toggle (mobile) ---- */
    sidebar: function () {
      var $toggle  = $('#ppm-sidebar-toggle');
      var $sidebar = $('#ppm-sidebar');
      var $backdrop = $('#ppm-sidebar-backdrop');

      $toggle.on('click', function () {
        $sidebar.toggleClass('ppm-sidebar--open');
        $backdrop.toggleClass('ppm-sidebar-backdrop--open');
      });

      // Close on outside click.
      $(document).on('click', function (e) {
        if ($sidebar.hasClass('ppm-sidebar--open') &&
            !$(e.target).closest('#ppm-sidebar, #ppm-sidebar-toggle').length) {
          $sidebar.removeClass('ppm-sidebar--open');
          $backdrop.removeClass('ppm-sidebar-backdrop--open');
        }
      });
    },

    /* ---- Profile dropdown ---- */
    profileMenu: function () {
      var $menu = $('.ppm-profile-menu');
      var $toggle = $('#ppm-profile-toggle');

      $toggle.on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var isOpen = $menu.toggleClass('ppm-profile-menu--open').hasClass('ppm-profile-menu--open');
        $toggle.attr('aria-expanded', isOpen ? 'true' : 'false');
      });

      $(document).on('click', function (e) {
        if (!$(e.target).closest('.ppm-profile-menu').length) {
          $menu.removeClass('ppm-profile-menu--open');
          $toggle.attr('aria-expanded', 'false');
        }
      });
    },

    /* ---- Auto-dismiss notices ---- */
    notices: function () {
      var $msg = $('#ppm-form-message');
      if ($msg.length) {
        setTimeout(function () { $msg.fadeOut(400); }, 5000);
      }
    },

    showMessage: function ($el, type, text) {
      $el.attr('class', 'ppm-notice ppm-notice--' + type)
         .html('<p>' + text + '</p>')
         .show();
      $('html, body').animate({ scrollTop: $el.offset().top - 80 }, 300);
      setTimeout(function () { $el.fadeOut(400); }, 5000);
    },

    /* ---- AJAX Form submissions ---- */
    forms: function () {

      // Lead form
      $('#ppm-lead-form').on('submit', function (e) {
        e.preventDefault();
        PPM.submitForm($(this), 'ppm_save_lead', '#ppm-form-message', function (res) {
          if (res.success) {
            window.location.href = ppmFrontend.dashboard_url + '&ppm_section=leads&ppm_msg=' +
              encodeURIComponent(res.data.message) + '&ppm_type=success';
          }
        });
      });

    },

    /* ---- LMS request form ---- */
    lmsRequestForm: function () {
      function reindexLmsEmails() {
        $('#ppm-lms-email-list .ppm-repeatable-row').each(function (index) {
          var num = index + 1;
          var placeholderNum = num < 10 ? '0' + num : num;
          $(this).find('input[type="email"]').attr('placeholder', 'email' + placeholderNum + '@example.com');
        });
      }

      $(document).on('click', '.ppm-lms-add-email', function () {
        $('#ppm-lms-email-list').append(
          '<div class="ppm-repeatable-row">' +
          '<input type="email" name="customer_emails[]" class="ppm-input" placeholder="email02@example.com">' +
          '<button type="button" class="ppm-action-btn ppm-action-btn--delete ppm-lms-remove-email" aria-label="Remove email"><i class="fa-solid fa-xmark"></i></button>' +
          '</div>'
        );
        reindexLmsEmails();
      });

      $(document).on('click', '.ppm-lms-remove-email', function () {
        var $rows = $('#ppm-lms-email-list .ppm-repeatable-row');
        if ($rows.length > 1) {
          $(this).closest('.ppm-repeatable-row').remove();
        } else {
          $(this).closest('.ppm-repeatable-row').find('input').val('');
        }
        reindexLmsEmails();
      });
    },

    submitForm: function ($form, action, msgSelector, cb) {
      var $btn = $form.find('[type="submit"]');
      var $msg = $(msgSelector);
      var data = $form.serialize();

      $btn.prop('disabled', true).prepend('<span class="ppm-spinner"></span> ');

      $.post(ppmFrontend.ajaxurl, data, function (res) {
        $btn.prop('disabled', false).find('.ppm-spinner').remove();
        if (res.success) {
          PPM.showMessage($msg, 'success', res.data.message);
          if (cb) cb(res);
        } else {
          PPM.showMessage($msg, 'error', res.data ? res.data.message : ppmFrontend.i18n.error);
        }
      }).fail(function () {
        $btn.prop('disabled', false);
        PPM.showMessage($msg, 'error', ppmFrontend.i18n.error);
      });
    },

    /* ---- Delete actions ---- */
    deleteActions: function () {

      // Delete Lead
      $(document).on('click', '.ppm-js-delete-lead', function () {
        if (!confirm(ppmFrontend.i18n.confirm_delete)) return;
        var $btn  = $(this);
        var pid   = $btn.data('post-id');
        var nonce = $btn.data('nonce');
        PPM.deletePost(pid, nonce, 'ppm_delete_lead', $btn.closest('tr'));
      });

      // Delete Customer
      $(document).on('click', '.ppm-js-delete-customer', function () {
        if (!confirm(ppmFrontend.i18n.confirm_delete)) return;
        var $btn  = $(this);
        var pid   = $btn.data('post-id');
        var nonce = $btn.data('nonce');
        PPM.deletePost(pid, nonce, 'ppm_delete_customer', $btn.closest('tr'));
      });

      // Delete Document
      $(document).on('click', '.ppm-js-delete-document', function () {
        if (!confirm(ppmFrontend.i18n.confirm_delete)) return;
        var $btn  = $(this);
        var pid   = $btn.data('post-id');
        var nonce = $btn.data('nonce');
        PPM.deletePost(pid, nonce, 'ppm_delete_document', $btn.closest('.ppm-doc-card'));
      });
    },

    deletePost: function (pid, nonce, action, $row) {
      $.post(ppmFrontend.ajaxurl, {
        action:   action,
        post_id:  pid,
        ppm_nonce: nonce
      }, function (res) {
        if (res.success) {
          $row.fadeOut(300, function () { $(this).remove(); });
        } else {
          alert(res.data ? res.data.message : ppmFrontend.i18n.error);
        }
      });
    },

    /* ---- Upload zone (drag & drop) ---- */
    uploadZone: function () {
      var $zone   = $('#ppm-upload-zone');
      var $input  = $('#ppm_document_file');
      var $preview= $('#ppm-file-preview');
      var $name   = $('.ppm-file-preview__name');
      var $remove = $('#ppm-file-remove');
      var $form   = $('#ppm-document-form');
      var $msg    = $('#ppm-form-message');
      var $progress = $('#ppm-upload-progress');
      var $bar    = $('#ppm-progress-bar');
      var $label  = $('#ppm-progress-label');

      if (!$zone.length) return;

      // Drag events
      $zone.on('dragover', function (e) {
        e.preventDefault();
        $zone.addClass('ppm-dragover');
      }).on('dragleave drop', function () {
        $zone.removeClass('ppm-dragover');
      }).on('drop', function (e) {
        e.preventDefault();
        var files = e.originalEvent.dataTransfer.files;
        if (files.length) {
          $input[0].files = files;
          PPM.showFilePreview(files[0], $preview, $name);
        }
      });

      $input.on('change', function () {
        if (this.files.length) {
          PPM.showFilePreview(this.files[0], $preview, $name);
        }
      });

      $remove.on('click', function () {
        $input.val('');
        $preview.hide();
        $zone.show();
      });

      // AJAX upload with XHR progress
      $form.on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.append('action', 'ppm_upload_document');

        $progress.show();
        $('#ppm-upload-submit').prop('disabled', true);

        $.ajax({
          url:         ppmFrontend.ajaxurl,
          type:        'POST',
          data:        fd,
          processData: false,
          contentType: false,
          xhr: function () {
            var xhr = new window.XMLHttpRequest();
            xhr.upload.addEventListener('progress', function (evt) {
              if (evt.lengthComputable) {
                var pct = Math.round((evt.loaded / evt.total) * 100);
                $bar.css('width', pct + '%');
                $label.text(pct + '%');
              }
            }, false);
            return xhr;
          },
          success: function (res) {
            $('#ppm-upload-submit').prop('disabled', false);
            $progress.hide(); $bar.css('width', '0'); $label.text('0%');
            if (res.success) {
              window.location.href = ppmFrontend.dashboard_url +
                '&ppm_section=documents&ppm_msg=' +
                encodeURIComponent(res.data.message) + '&ppm_type=success';
            } else {
              PPM.showMessage($msg, 'error', res.data ? res.data.message : ppmFrontend.i18n.error);
            }
          },
          error: function () {
            $('#ppm-upload-submit').prop('disabled', false);
            $progress.hide();
            PPM.showMessage($msg, 'error', ppmFrontend.i18n.error);
          }
        });
      });
    },

    showFilePreview: function (file, $preview, $name) {
      $name.text(file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)');
      $preview.show();
      $('#ppm-upload-zone').hide();
    }
  };

  $(document).ready(function () {
    PPM.init();
  });

}(jQuery));
