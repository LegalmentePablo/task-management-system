import $ from 'jquery';

/**
 * Mounts a tiny client-side sort indicator + sort dispatcher on a Vue-rendered
 * <table>. The Vue template emits `data-sort-key` on each <th> and the caller
 * provides the callback that triggers a re-fetch with the new ordering. The
 * function returns a teardown handle so the Vue component can detach the
 * jQuery state when it unmounts.
 */
export function mountSortableTable(rootElement, onSort) {
  const $root = $(rootElement);
  const $headers = $root.find('th[data-sort-key]');

  function applyIndicators(activeKey, direction) {
    $headers.each(function applyToHeader() {
      const $header = $(this);
      const key = $header.data('sort-key');
      $header.find('.sort-indicator').remove();
      if (key === activeKey) {
        $header.append(
          `<span class="sort-indicator ml-1 text-xs">${direction === 'desc' ? '▼' : '▲'}</span>`,
        );
      }
    });
  }

  function handleClick(event) {
    const $header = $(event.currentTarget);
    const key = $header.data('sort-key');
    const previous = $header.data('sort-direction') ?? 'asc';
    const direction = previous === 'asc' ? 'desc' : 'asc';
    $header.data('sort-direction', direction);
    applyIndicators(key, direction);
    onSort({ key, direction });
  }

  $headers.on('click', handleClick).addClass('cursor-pointer select-none');

  return function teardown() {
    $headers.off('click', handleClick).removeClass('cursor-pointer select-none');
    $headers.find('.sort-indicator').remove();
  };
}
