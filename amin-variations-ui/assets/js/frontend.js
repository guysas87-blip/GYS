jQuery(function ($) {
  function syncOption($wrapper, value) {
    const attributeName = $wrapper.data('attribute-name');
    const $select = $wrapper.siblings('select[name="attribute_' + attributeName + '"]');
    if (!$select.length) {
      return;
    }
    $select.val(value).trigger('change');
    $wrapper.find('.amin-variations__option').each(function () {
      const $option = $(this);
      const isSelected = $option.data('value') === value;
      $option.attr('aria-pressed', isSelected ? 'true' : 'false');
      $option.toggleClass('is-selected', isSelected);
    });
  }

  function applyGalleryHtml(html) {
    if (!html) {
      return;
    }
    const $gallery = $('.woocommerce-product-gallery');
    const $wrapper = $gallery.find('.woocommerce-product-gallery__wrapper');
    if (!$wrapper.length) {
      return;
    }
    $wrapper.html(html);
    if ($.fn.wc_product_gallery) {
      $gallery.each(function () {
        $(this).wc_product_gallery();
      });
    }
    $(document.body).trigger('amin_variations_gallery_updated');
  }

  function resolveGallery(termKey) {
    if (!window.AminVariationsGallery) {
      return;
    }
    const data = window.AminVariationsGallery;
    const gallery = data.galleries?.[termKey];
    if (gallery) {
      return gallery;
    }
    const order = data.fallbackOrder || [];
    for (const fallback of order) {
      if (fallback === 'variation_image' && data.variationImages?.[termKey]?.html) {
        return data.variationImages[termKey].html;
      }
      if (fallback === 'parent_gallery' && data.baseGallery) {
        return data.baseGallery;
      }
    }
    return null;
  }

  function handleColorChange(value) {
    if (!window.AminVariationsGallery) {
      return;
    }
    const data = window.AminVariationsGallery;
    const termId = data.colorMap?.[value];
    if (!termId) {
      return;
    }
    const termKey = 'term_id_' + termId;
    const html = resolveGallery(termKey);
    if (html) {
      applyGalleryHtml(html);
    }
  }

  $(document.body).on('click', '.amin-variations__option', function () {
    const $option = $(this);
    const $wrapper = $option.closest('.amin-variations');
    const value = $option.data('value');
    syncOption($wrapper, value);
    if ($wrapper.data('attribute-name') === 'pa_color') {
      handleColorChange(value);
    }
  });

  $(document.body).on('change', 'form.variations_form select', function () {
    const $select = $(this);
    const name = $select.attr('name');
    if (!name || !name.startsWith('attribute_')) {
      return;
    }
    const attributeName = name.replace('attribute_', '');
    const $wrapper = $('.amin-variations[data-attribute-name=\"' + attributeName + '\"]');
    if (!$wrapper.length) {
      return;
    }
    syncOption($wrapper, $select.val());
    if (attributeName === 'pa_color') {
      handleColorChange($select.val());
    }
  });

  $(document.body).on('woocommerce_update_variation_values', function () {
    $('.amin-variations').each(function () {
      const $wrapper = $(this);
      const attributeName = $wrapper.data('attribute-name');
      const $select = $wrapper.siblings('select[name="attribute_' + attributeName + '"]');
      if (!$select.length) {
        return;
      }
      const value = $select.val();
      $wrapper.find('.amin-variations__option').each(function () {
        const $option = $(this);
        const disabled = $select.find('option[value="' + $option.data('value') + '"]').is(':disabled');
        $option.prop('disabled', disabled);
      });
      if (value) {
        $wrapper.find('.amin-variations__option').removeClass('is-selected');
        $wrapper.find('.amin-variations__option[data-value="' + value + '"]').addClass('is-selected');
      }
    });
  });

  $(document.body).on('reset_data', function () {
    if (window.AminVariationsGallery?.baseGallery) {
      applyGalleryHtml(window.AminVariationsGallery.baseGallery);
    }
  });
});
