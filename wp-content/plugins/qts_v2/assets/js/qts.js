jQuery(document).ready(function ($) {

    // Hata mesajlarını temizle
    function clearErrors() {
        $('.qts-error-message').hide();
        $('.qts-form-group input, .qts-form-group textarea').removeClass('error');
    }

    // Hata mesajı göster
    function showError(fieldId, message) {
        $('#' + fieldId + '-error').text(message).show();
        $('#' + fieldId).addClass('error');
    }

    // Form validasyonu
    function validateForm() {
        clearErrors();

        var isValid = true;
        var customerName = $('#qts-customer-name').val().trim();
        var customerPhone = $('#qts-customer-phone').val().trim();
        var customerEmail = $('#qts-customer-email').val().trim();

        // Ad Soyad kontrolü
        if (!customerName) {
            showError('qts-customer-name', 'Ad Soyad alanı zorunludur.');
            isValid = false;
        } else if (customerName.length < 2) {
            showError('qts-customer-name', 'Ad Soyad en az 2 karakter olmalıdır.');
            isValid = false;
        }

        // Telefon kontrolü
        if (!customerPhone) {
            showError('qts-customer-phone', 'Telefon alanı zorunludur.');
            isValid = false;
        } else if (customerPhone.length < 10) {
            showError('qts-customer-phone', 'Geçerli bir telefon numarası girin.');
            isValid = false;
        }

        // E-posta kontrolü (eğer girilmişse)
        if (customerEmail && !isValidEmail(customerEmail)) {
            showError('qts-customer-email', 'Geçerli bir e-posta adresi girin.');
            isValid = false;
        }

        return isValid;
    }

    // E-posta validasyon fonksiyonu
    function isValidEmail(email) {
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    // Teklif al butonuna tıklama
    $(document).on('click', '.qts-teklif-btn', function (e) {
        e.preventDefault();

        var productId = $(this).data('product-id');
        var productName = $(this).data('product-name');
        var productSku = $(this).data('product-sku');

        // Form alanlarını doldur
        $('#qts-product-id').val(productId);
        $('#qts-product-name').val(productName);
        $('#qts-product-sku').val(productSku);

        // Popup'ı göster
        $('#qts-teklif-popup').fadeIn(300);

        // Form ve mesajları sıfırla
        $('#qts-teklif-form').show();
        $('#qts-loading').hide();
        $('#qts-success-message').hide();

        // Hata mesajlarını temizle
        clearErrors();

        // Form alanlarını temizle (readonly olanlar hariç)
        $('#qts-customer-name').val('');
        $('#qts-customer-phone').val('');
        $('#qts-customer-email').val('');
        $('#qts-customer-company').val('');
        $('#qts-customer-message').val('');

        // İlk input alanına focus
        $('#qts-customer-name').focus();
    });

    // Popup kapatma
    $(document).on('click', '.qts-popup-close, .qts-cancel-btn', function () {
        $('#qts-teklif-popup').fadeOut(300);
    });

    // Popup dışına tıklayınca kapatma
    $(document).on('click', '.qts-popup-overlay', function (e) {
        if (e.target === this) {
            $('#qts-teklif-popup').fadeOut(300);
        }
    });

    // Input alanlarında hata varsa focus olduğunda hatayı temizle
    $(document).on('focus', '.qts-form-group input, .qts-form-group textarea', function () {
        var fieldId = $(this).attr('id');
        $('#' + fieldId + '-error').hide();
        $(this).removeClass('error');
    });

    // Form gönderimi
    $('#qts-teklif-form').on('submit', function (e) {
        e.preventDefault();

        // Form validasyonu
        if (!validateForm()) {
            return;
        }

        // Loading göster
        $('#qts-teklif-form').hide();
        $('#qts-loading').show();

        // AJAX ile form gönder
        $.ajax({
            type: 'POST',
            url: qts_data.admin_url,
            data: $(this).serialize(),
            success: function (response) {
                $('#qts-loading').hide();

                if (response.success) {
                    $('#qts-success-message').show();

                    // 4 saniye sonra popup'ı kapat
                    setTimeout(function () {
                        $('#qts-teklif-popup').fadeOut(300);
                    }, 4000);
                } else {
                    $('#qts-teklif-form').show();

                    // Sunucudan gelen hataya göre spesifik hata göster
                    if (response.data.includes('Ad Soyad') || response.data.includes('Gerekli alan')) {
                        showError('qts-customer-name', 'Ad Soyad alanı zorunludur.');
                    } else if (response.data.includes('Telefon')) {
                        showError('qts-customer-phone', 'Telefon alanı zorunludur.');
                    } else if (response.data.includes('e-posta') || response.data.includes('email')) {
                        showError('qts-customer-email', 'Geçerli bir e-posta adresi girin.');
                    } else {
                        // Genel hata mesajı
                        showError('qts-customer-name', response.data);
                    }
                }
            },
            error: function () {
                $('#qts-loading').hide();
                $('#qts-teklif-form').show();
                showError('qts-customer-name', 'Bağlantı hatası oluştu. Lütfen tekrar deneyin.');
            }
        });
    });

    // ESC tuşu ile popup kapatma
    $(document).keyup(function (e) {
        if (e.keyCode === 27) {
            $('#qts-teklif-popup').fadeOut(300);
        }
    });
});