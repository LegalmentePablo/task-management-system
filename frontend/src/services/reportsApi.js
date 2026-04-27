import { http } from './http';

export function fetchReport(filters) {
  return http.get('/reports', { params: filters }).then((r) => r.data);
}

export function downloadCsvReport(filters) {
  return http.get('/reports', {
    params: { ...filters, format: 'csv' },
    responseType: 'blob',
  });
}

export function downloadPdfReport(filters) {
  return http.get('/reports', {
    params: { ...filters, format: 'pdf' },
    responseType: 'blob',
  });
}

export function fetchDailyReport(date) {
  return http.get(`/reports/daily/${date}`).then((r) => r.data);
}
