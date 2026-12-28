// ================================================================
// FILE: js/main.js
// PURPOSE: All JavaScript for Allure Capelli
// ================================================================

$(document).ready(function () {

    // ============================================================
    // 1. WEBSITE LOADED
    // ============================================================
    console.log("Allure Capelli Loaded Successfully");

    // ============================================================
    // 2. CONFIRM DELETE FUNCTION
    //    Used before deleting listings/items
    // ============================================================
    window.confirmDelete = function () {

        return confirm(
            "Are you sure you want to delete this item?\n\nThis action cannot be undone."
        );

    };

    // ============================================================
    // 3. LIVE SEARCH (OPTIONAL)
    // ============================================================
    $('#search-input').on('keyup', function () {

        let value = $(this).val().toLowerCase();

        $('.listing-card').filter(function () {

            $(this).toggle(
                $(this).text().toLowerCase().indexOf(value) > -1
            );

        });

    });

    // ============================================================
    // 4. IMAGE PREVIEW FOR UPLOADS
    // ============================================================
    $('#listing-image-input').on('change', function () {

        let file = this.files[0];

        if (!file) {
            return;
        }

        // CHECK IMAGE TYPE
        if (!file.type.startsWith('image/')) {

            alert('Please select a valid image file.');
            return;

        }

        let reader = new FileReader();

        reader.onload = function (e) {

            $('#image-preview')
                .attr('src', e.target.result)
                .removeClass('d-none');

        };

        reader.readAsDataURL(file);

    });

    // ============================================================
    // 5. AUTO HIDE ALERTS
    // ============================================================
    setTimeout(function () {

        $('.alert-danger, .alert-success')
            .fadeOut(600);

    }, 4000);

    // ============================================================
    // 6. PRODUCT IMAGE GALLERY
    // ============================================================
    $(document).on('click', '.product-thumbs img', function () {

        $('.product-thumbs img')
            .removeClass('active');

        $(this)
            .addClass('active');

        $('#main-product-img')
            .attr('src', $(this).attr('src'));

    });

    // ============================================================
    // 7. ADMIN DELETE CONFIRMATION
    // ============================================================
    $(document).on('click', '.delete-listing-btn', function () {

        let title = $(this).data('title');

        if (
            !confirm(
                'Delete this listing?\n\n"' +
                title +
                '"\n\nThis cannot be undone.'
            )
        ) {

            return false;

        }

        $(this).closest('form').submit();

    });

});