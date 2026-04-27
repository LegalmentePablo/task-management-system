import $ from 'jquery';

const CSV_MIME = 'text/csv;charset=utf-8;';

function escapeCsvCell(value) {
  if (value === null || value === undefined) return '';
  const str = String(value);
  if (/[",\n;]/.test(str)) {
    return `"${str.replace(/"/g, '""')}"`;
  }
  return str;
}

export function exportRowsAsCsv(rows, filename = 'export.csv') {
  if (!Array.isArray(rows) || rows.length === 0) {
    throw new Error('Nothing to export.');
  }

  const columns = Object.keys(rows[0]);
  const lines = [columns.join(',')];

  rows.forEach((row) => {
    lines.push(columns.map((column) => escapeCsvCell(row[column])).join(','));
  });

  const blob = new Blob(['﻿', lines.join('\n')], { type: CSV_MIME });
  const url = URL.createObjectURL(blob);

  const anchor = $('<a>', {
    href: url,
    download: filename,
    style: 'display:none',
  }).appendTo('body');

  anchor[0].click();

  setTimeout(() => {
    anchor.remove();
    URL.revokeObjectURL(url);
  }, 0);
}

export function flashElement(selector, type = 'success') {
  const palette = {
    success: 'bg-emerald-100 ring-emerald-300',
    error: 'bg-rose-100 ring-rose-300',
  };

  $(selector)
    .stop(true, true)
    .addClass(`ring-2 ${palette[type] ?? palette.success}`)
    .delay(800)
    .queue(function flash(next) {
      $(this).removeClass(`ring-2 ${palette[type] ?? palette.success}`);
      next();
    });
}
