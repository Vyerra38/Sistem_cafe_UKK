import { Preferences } from '@capacitor/preferences';


let server = '';
let token = '';
let saatTidakSah: () => void = () => {};

export class ApiError extends Error {
  status: number;
  kode?: string;
  constructor(pesan: string, status: number, kode?: string) {
    super(pesan);
    this.status = status;
    this.kode = kode;
  }
}

export async function muatKonfigurasi() {
  server = (await Preferences.get({ key: 'server' })).value ?? '';
  token = (await Preferences.get({ key: 'token' })).value ?? '';
  const akun = (await Preferences.get({ key: 'akun' })).value ?? '';
  const nama = (await Preferences.get({ key: 'nama' })).value ?? '';
  return { server, token, akun, nama };
}

export async function setServer(url: string) {
  server = url.trim().replace(/\/+$/, '');
  await Preferences.set({ key: 'server', value: server });
}

export async function simpanSesi(t: string, akun: string, nama: string) {
  token = t;
  await Preferences.set({ key: 'token', value: t });
  await Preferences.set({ key: 'akun', value: akun });
  await Preferences.set({ key: 'nama', value: nama });
}

export async function hapusSesi() {
  token = '';
  await Preferences.remove({ key: 'token' });
  await Preferences.remove({ key: 'akun' });
  await Preferences.remove({ key: 'nama' });
}

export function pasangSaatTidakSah(fn: () => void) {
  saatTidakSah = fn;
}

export async function api<T = any>(path: string, method = 'GET', body?: unknown): Promise<T> {
  if (!server) throw new ApiError('Alamat server belum diisi.', 0);

  let res: Response;
  try {
    res = await fetch(`${server}/api/${path}`, {
      method,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: body === undefined ? undefined : JSON.stringify(body),
    });
  } catch {
    throw new ApiError('Tidak dapat terhubung ke server. Periksa alamat server dan jaringan.', 0);
  }

  const data = await res.json().catch(() => null);

  if (!res.ok) {
    if (res.status === 401 && token) saatTidakSah(); // token ditolak -> kembali ke login
    let pesan: string = data?.message ?? 'Terjadi kesalahan.';
    if (data?.errors) pesan = (Object.values(data.errors) as string[][]).flat().join(' ');
    throw new ApiError(pesan, res.status, data?.kode);
  }
  return data as T;
}
