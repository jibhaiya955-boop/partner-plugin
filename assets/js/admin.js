/**
 * Partner Portal Manager - Admin JavaScript
 */
(function ($) {
  'use strict';

  $(document).ready(function () {

    $(document).on('click', '.ppm-js-export', function () {
      var $btn  = $(this);
      var type  = $btn.data('type');
      var nonce = $btn.data('nonce');

      $btn.text(ppmAdmin.i18n.exporting).prop('disabled', true);

      $.post(ppmAdmin.ajaxurl, {
        action: 'ppm_export_csv',
        export_type: type,
        ppm_nonce: nonce
      }, function (res) {
        $btn.text('Export CSV').prop('disabled', false);
        if (res.success && res.data.csv) {
          var blob = new Blob([res.data.csv], { type: 'text/csv' });
          var url  = URL.createObjectURL(blob);
          var a    = document.createElement('a');
          a.href = url;
          a.download = res.data.filename;
          document.body.appendChild(a);
          a.click();
          document.body.removeChild(a);
          URL.revokeObjectURL(url);
        } else {
          alert(res.data ? res.data.message : 'Export failed.');
        }
      }).fail(function () {
        $btn.text('Export CSV').prop('disabled', false);
        alert('Export request failed.');
      });
    });

    $(document).on('change', '.ppm-js-assign-owner', function () {
      var $sel   = $(this);
      var pid    = $sel.data('post-id');
      var nonce  = $sel.data('nonce');
      var userId = $sel.val();

      if (!userId) return;

      $.post(ppmAdmin.ajaxurl, {
        action: 'ppm_admin_assign',
        post_id: pid,
        user_id: userId,
        ppm_nonce: nonce
      }, function (res) {
        if (res.success) {
          $sel.closest('tr').css('background', '#ecfdf5');
          setTimeout(function () { $sel.closest('tr').css('background', ''); }, 1500);
        } else {
          alert(res.data ? res.data.message : 'Assignment failed.');
        }
      });
    });

    $(document).on('click', '.ppm-js-delete-document', function () {
      if (!confirm(ppmAdmin.i18n.confirm_delete)) return;
      var $btn = $(this);
      var pid  = $btn.data('post-id');
      var nonce = $btn.data('nonce');
      $.post(ppmAdmin.ajaxurl, {
        action: 'ppm_delete_document',
        post_id: pid,
        ppm_nonce: nonce
      }, function (res) {
        if (res.success) {
          $btn.closest('tr').fadeOut(300, function () { $(this).remove(); });
        } else {
          alert(res.data ? res.data.message : 'Delete failed.');
        }
      }).fail(function () {
        alert('Delete request failed.');
      });
    });

    $(document).on('click', '.ppm-js-convert-lead', function () {
      if (!confirm('Convert this opportunity and generate its PDF?')) return;
      var $btn = $(this);
      var leadId = $btn.data('lead-id');
      var nonce = $btn.data('nonce');
      $btn.prop('disabled', true);
      $.post(ppmAdmin.ajaxurl, {
        action: 'ppm_convert_lead',
        lead_id: leadId,
        ppm_nonce: nonce
      }, function (res) {
        $btn.prop('disabled', false);
        if (res.success) {
          window.location.reload();
        } else {
          alert(res.data ? res.data.message : 'Conversion failed.');
        }
      }).fail(function () {
        $btn.prop('disabled', false);
        alert('Conversion request failed.');
      });
    });

    $(document).on('click', '.ppm-js-reopen-lead', function () {
      if (!confirm('Reopen this converted opportunity?')) return;
      var $btn = $(this);
      var leadId = $btn.data('lead-id');
      var nonce = $btn.data('nonce');
      $btn.prop('disabled', true);
      $.post(ppmAdmin.ajaxurl, {
        action: 'ppm_reopen_lead',
        lead_id: leadId,
        ppm_nonce: nonce
      }, function (res) {
        $btn.prop('disabled', false);
        if (res.success) {
          window.location.reload();
        } else {
          alert(res.data ? res.data.message : 'Reopen failed.');
        }
      }).fail(function () {
        $btn.prop('disabled', false);
        alert('Reopen request failed.');
      });
    });

    $(document).on('change', '.ppm-js-lms-status', function () {
      var $sel = $(this);
      $.post(ppmAdmin.ajaxurl, {
        action: 'ppm_update_lms_status',
        post_id: $sel.data('post-id'),
        status: $sel.val(),
        ppm_nonce: $sel.data('nonce')
      }, function (res) {
        if (res.success) {
          $sel.closest('tr').css('background', '#ecfdf5');
          setTimeout(function () { $sel.closest('tr').css('background', ''); }, 1500);
        } else {
          alert(res.data ? res.data.message : 'Status update failed.');
        }
      });
    });

    $(document).on('click', '.ppm-js-quick-status', function () {
      var $btn = $(this);
      var pid = $btn.data('post-id');
      var status = $btn.data('status');
      var nonce = $btn.data('nonce');
      
      $btn.prop('disabled', true);
      $.post(ppmAdmin.ajaxurl, {
        action: 'ppm_update_lms_status',
        post_id: pid,
        status: status,
        ppm_nonce: nonce
      }, function (res) {
        $btn.prop('disabled', false);
        if (res.success) {
          window.location.reload();
        } else {
          alert(res.data ? res.data.message : 'Status update failed.');
        }
      }).fail(function () {
        $btn.prop('disabled', false);
        alert('Request failed.');
      });
    });

    $(document).on('click', '.ppm-js-admin-delete-lms', function () {
      if (!confirm('Are you sure you want to delete this LMS request?')) return;
      var $btn = $(this);
      var pid = $btn.data('post-id');
      var nonce = $btn.data('nonce');
      
      $btn.prop('disabled', true);
      $.post(ppmAdmin.ajaxurl, {
        action: 'ppm_delete_lms_request',
        post_id: pid,
        ppm_nonce: nonce
      }, function (res) {
        $btn.prop('disabled', false);
        if (res.success) {
          if ($('#ppm-admin-lms-edit-form').length) {
            window.location.href = 'admin.php?page=ppm-lms-requests';
          } else {
            $('#lms-request-row-' + pid).fadeOut(300, function () { $(this).remove(); });
          }
        } else {
          alert(res.data ? res.data.message : 'Delete failed.');
        }
      }).fail(function () {
        $btn.prop('disabled', false);
        alert('Delete request failed.');
      });
    });

    $(document).on('click', '.ppm-admin-add-email-row', function () {
      $('#ppm-admin-email-list').append(
        '<div class="ppm-admin-email-row" style="display:flex; gap:8px; align-items:center; margin-top:8px;">' +
        '<input type="email" name="customer_emails[]" value="" class="regular-text" placeholder="customer@example.com">' +
        '<button type="button" class="button ppm-admin-remove-email-row" style="color:#ef4444;"><i class="fa-solid fa-xmark"></i></button>' +
        '</div>'
      );
    });

    $(document).on('click', '.ppm-admin-remove-email-row', function () {
      var $rows = $('#ppm-admin-email-list .ppm-admin-email-row');
      if ($rows.length > 1) {
        $(this).closest('.ppm-admin-email-row').remove();
      } else {
        $(this).closest('.ppm-admin-email-row').find('input').val('');
      }
    });

    $('#ppm-admin-lms-edit-form').on('submit', function (e) {
      e.preventDefault();
      var $form = $(this);
      var $btn = $form.find('[type="submit"]');
      var $msg = $('#ppm-admin-lms-message');
      var data = $form.serialize();
      
      $btn.prop('disabled', true).prepend('<span class="spinner is-active" style="float:none; margin:0 5px 0 0; vertical-align:middle;"></span>');
      
      $.post(ppmAdmin.ajaxurl, data, function (res) {
        $btn.prop('disabled', false).find('.spinner').remove();
        if (res.success) {
          $msg.attr('class', 'notice notice-success is-dismissible')
              .find('p').text(res.data.message);
          $msg.show();
          $('html, body').animate({ scrollTop: 0 }, 200);
          setTimeout(function () { $msg.fadeOut(400); }, 4000);
        } else {
          $msg.attr('class', 'notice notice-error is-dismissible')
              .find('p').text(res.data ? res.data.message : 'Save failed.');
          $msg.show();
          $('html, body').animate({ scrollTop: 0 }, 200);
        }
      }).fail(function () {
        $btn.prop('disabled', false).find('.spinner').remove();
        $msg.attr('class', 'notice notice-error is-dismissible')
            .find('p').text('An error occurred. Please try again.');
        $msg.show();
        $('html, body').animate({ scrollTop: 0 }, 200);
      });
    });
  });

}(jQuery));
