jQuery(function ($) {
    $(document).on('click', '.depo-media__pick', function (e) {
        e.preventDefault();
        var box = $(this).closest('.depo-media');
        var isImage = box.data('type') === 'image';
        var frame = wp.media({
            title: isImage ? 'Выберите изображение' : 'Выберите файл',
            library: isImage ? { type: 'image' } : {},
            multiple: false
        });
        frame.on('select', function () {
            var a = frame.state().get('selection').first().toJSON();
            box.find('input[type=hidden]').val(a.id);
            var preview = isImage
                ? $('<img>').attr('src', (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url))
                : $('<a target="_blank">').attr('href', a.url).text(a.filename);
            box.find('.depo-media__preview').empty().append(preview);
        });
        frame.open();
    });
    $(document).on('click', '.depo-media__clear', function (e) {
        e.preventDefault();
        var box = $(this).closest('.depo-media');
        box.find('input[type=hidden]').val('');
        box.find('.depo-media__preview').empty();
    });
});
