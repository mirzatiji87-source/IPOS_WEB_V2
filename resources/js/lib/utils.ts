export const fmtIDR = (v: string | number | null | undefined): string => {
  if (v === null || v === undefined || v === '') return '0';
  const n = typeof v === 'string' ? parseFloat(v) : v;
  if (isNaN(n)) return String(v);
  return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};
export const fmtNum = (v: string | number | null | undefined): string => {
  if (v === null || v === undefined || v === '') return '0';
  const n = typeof v === 'string' ? parseFloat(v) : v;
  if (isNaN(n)) return String(v);
  return n.toLocaleString('id-ID', { maximumFractionDigits: 4 });
};
export const perm = (userPerms: string[] | undefined, name: string) =>
  !!userPerms?.includes(name) || !!userPerms?.includes('superadmin.*') || !!userPerms?.includes('*');

/** Tanggal lokal YYYY-MM-DD (bukan UTC) */
export const todayLocal = (): string => new Date().toLocaleDateString('sv-SE');
