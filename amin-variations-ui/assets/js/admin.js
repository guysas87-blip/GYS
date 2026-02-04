jQuery(function ($) {
  const galleryContainer = $('.amin-color-gallery-list');

  function renderThumbs($item, ids) {
    const $thumbs = $item.find('.amin-color-gallery-item__thumbs');
    $thumbs.empty();
    if (!ids.length) {
      return;
    }
    ids.forEach((id) => {
      const attachment = wp.media.attachment(id);
      attachment.fetch().then(() => {
        const url = attachment.get('sizes')?.thumbnail?.url || attachment.get('url');
        if (!url) {
          return;
        }
        $thumbs.append(`<img src="${url}" alt="" />`);
      });
    });
  }

  function parseIds(value) {
    return value
      .split(',')
      .map((id) => parseInt(id, 10))
      .filter((id) => !Number.isNaN(id));
  }

  galleryContainer.on('click', '.amin-color-gallery-select', function () {
    const $item = $(this).closest('.amin-color-gallery-item');
    const $input = $item.find('.amin-color-gallery-input');
    const frame = wp.media({
      title: 'Choose gallery images',
      button: { text: 'Use images' },
      multiple: true,
    });

    frame.on('select', function () {
      const ids = frame
        .state()
        .get('selection')
        .map((model) => model.id);
      $input.val(ids.join(','));
      renderThumbs($item, ids);
    });

    frame.open();
  });

  galleryContainer.on('click', '.amin-color-gallery-clear', function () {
    const $item = $(this).closest('.amin-color-gallery-item');
    $item.find('.amin-color-gallery-input').val('');
    $item.find('.amin-color-gallery-item__thumbs').empty();
  });

  $('.amin-color-gallery-item').each(function () {
    const $item = $(this);
    const ids = parseIds($item.find('.amin-color-gallery-input').val() || '');
    renderThumbs($item, ids);
  });
});
