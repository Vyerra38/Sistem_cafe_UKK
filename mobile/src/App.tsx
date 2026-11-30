import { useCallback, useEffect, useState } from 'react';
import { IonApp, IonPage, IonHeader, IonToolbar, IonTitle, IonContent, IonFooter, IonModal, IonSpinner, setupIonicReact } from '@ionic/react';

/* CSS inti Ionic */
import '@ionic/react/css/core.css';
import '@ionic/react/css/normalize.css';
import '@ionic/react/css/structure.css';
import '@ionic/react/css/typography.css';
import '@ionic/react/css/padding.css';
import '@ionic/react/css/flex-utils.css';
import '@ionic/react/css/display.css';
import './theme/variables.css';
import './theme/kedai.css';

import { api, ApiError, muatKonfigurasi, setServer, simpanSesi, hapusSesi, pasangSaatTidakSah } from './api';

setupIonicReact({ mode: 'md' });

/* ---------- tipe data dari REST API ---------- */
type MenuItem = { id: number; nama: string; kategori: string; harga: number; status: string; bisa_dipesan: boolean };
type ItemRingkas = { nama: string; jumlah: number; total: number };
type Ringkas = {
  id: number; nomor_meja: number; status: string; total: number; dipesan_pada: string; items: ItemRingkas[];
};
type Struk = {
  id: number; nomor_meja: number; status: string; metode_pembayaran: string; dipesan_pada: string;
  items: { nama: string; harga: number; jumlah: number; total: number }[];
  subtotal: number; service: number; pajak: number; total: number;
};

const rupiah = (n: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(n);

// "2026-11-21 14:05:09" -> "21/11/2026 14:05"
const tanggal = (s: string) => {
  const [d, w] = (s ?? '').split(' ');
  if (!d || !w) return s ?? '';
  const [y, m, dd] = d.split('-');
  return `${dd}/${m}/${y} ${w.slice(0, 5)}`;
};

// hanya untuk PERKIRAAN, angka resmi dihitung server saat pesanan dibuat
const perkiraan = (subtotal: number) => {
  const service = Math.round(subtotal * 0.05 * 100) / 100;
  const pajak = Math.round((subtotal + service) * 0.1 * 100) / 100;
  return { service, pajak, total: subtotal + service + pajak };
};

const Banner: React.FC<{ jenis: 'danger' | 'success' | 'info'; children: React.ReactNode }> = ({ jenis, children }) => (
  <div className={`banner banner-${jenis}`} role={jenis === 'danger' ? 'alert' : 'status'}>{children}</div>
);

const Bar: React.FC<{ judul: string }> = ({ judul }) => (
  <IonHeader><IonToolbar className="bar-senja"><IonTitle>{judul}</IonTitle></IonToolbar></IonHeader>
);

const StatusChip: React.FC<{ status: string }> = ({ status }) => (
  <span className={`chip chip-aktif-${status}`}>{status}</span>
);

/* ---------- form ganti password ---------- */
const FormPassword: React.FC<{ onSukses: () => void; onBatal?: () => void; tombol?: string }> = ({ onSukses, onBatal, tombol = 'Simpan' }) => {
  const [lama, setLama] = useState('');
  const [baru, setBaru] = useState('');
  const [konfirmasi, setKonfirmasi] = useState('');
  const [galat, setGalat] = useState<string | null>(null);
  const [ok, setOk] = useState(false);
  const [loading, setLoading] = useState(false);

  const kirim = async () => {
    setGalat(null);
    if (baru.length < 8) { setGalat('Password baru minimal 8 karakter.'); return; }
    if (baru !== konfirmasi) { setGalat('Konfirmasi password baru tidak sama.'); return; }
    setLoading(true);
    try {
      await api('password', 'POST', { password_lama: lama, password_baru: baru });
      setOk(true);
      setTimeout(onSukses, 1200);
    } catch (e) {
      setGalat((e as Error).message);
    } finally { setLoading(false); }
  };

  return (
    <>
      {galat && <Banner jenis="danger">{galat}</Banner>}
      {ok && <Banner jenis="success">Password berhasil diubah.</Banner>}
      <input className="isian" type="password" placeholder="Password lama" aria-label="Password lama"
        value={lama} onChange={(e) => setLama(e.target.value)} />
      <input className="isian" type="password" placeholder="Password baru" aria-label="Password baru"
        value={baru} onChange={(e) => setBaru(e.target.value)} />
      <input className="isian" type="password" placeholder="Konfirmasi password baru" aria-label="Konfirmasi password baru"
        value={konfirmasi} onChange={(e) => setKonfirmasi(e.target.value)} />
      <button className="btn btn-isi btn-penuh" disabled={loading || ok || !lama || !baru || !konfirmasi} onClick={kirim}>
        {loading ? <IonSpinner name="dots" /> : tombol}
      </button>
      {onBatal && <button className="btn btn-garis btn-penuh" onClick={onBatal}>Batal</button>}
    </>
  );
};

/* ---------- masuk / registrasi ---------- */
const Auth: React.FC<{ server: string; onSukses: (akun: string, nama: string, wajib: boolean) => void }> = ({ server, onSukses }) => {
  const [mode, setMode] = useState<'masuk' | 'daftar'>('masuk');
  const [nama, setNama] = useState('');
  const [akun, setAkun] = useState('');
  const [password, setPassword] = useState('');
  const [alamat, setAlamat] = useState(server);
  const [tampilServer, setTampilServer] = useState(!server);
  const [galat, setGalat] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const kirim = async () => {
    setGalat(null);
    setLoading(true);
    try {
      await setServer(alamat);
      const res = await api(
        mode === 'masuk' ? 'login' : 'register', 'POST',
        mode === 'masuk' ? { akun, password } : { nama, akun, password },
      );
      await simpanSesi(res.token, res.user.akun, res.user.nama ?? '');
      onSukses(res.user.akun, res.user.nama ?? '', !!res.wajib_ganti_password);
    } catch (e) {
      setGalat((e as Error).message);
    } finally { setLoading(false); }
  };

  const ganti = (m: 'masuk' | 'daftar') => { setMode(m); setGalat(null); };

  return (
    <IonPage>
      <Bar judul={mode === 'masuk' ? 'Masuk' : 'Registrasi'} />
      <IonContent className="ion-padding">
        <div className="logo-auth">Kedai Kopi Senja</div>
        {galat && <Banner jenis="danger">{galat}</Banner>}

        {mode === 'daftar' && (
          <input className="isian" placeholder="Nama (opsional)" aria-label="Nama" autoComplete="name"
            value={nama} onChange={(e) => setNama(e.target.value)} />
        )}
        <input className="isian" placeholder="Nomor HP" aria-label="Nomor HP" inputMode="tel" autoComplete="tel"
          value={akun} onChange={(e) => setAkun(e.target.value)} />
        {mode === 'daftar' && <p className="hint">Hanya angka, 10 sampai 15 digit.</p>}
        <input className="isian" type="password" placeholder="Password" aria-label="Password"
          value={password} onChange={(e) => setPassword(e.target.value)} />
        {mode === 'daftar' && <p className="hint">Password minimal 8 karakter.</p>}

        <button className="btn btn-isi btn-penuh" disabled={loading || !akun || !password} onClick={kirim}>
          {loading ? <IonSpinner name="dots" /> : mode === 'masuk' ? 'Masuk' : 'Daftar'}
        </button>
        {mode === 'masuk' ? (
          <>
            <button className="btn btn-garis btn-penuh" onClick={() => ganti('daftar')}>Registrasi Pelanggan</button>
            <p className="hint">Lupa password? Minta Kasir untuk mereset password Anda.</p>
          </>
        ) : (
          <button className="btn btn-garis btn-penuh" onClick={() => ganti('masuk')}>Sudah punya akun? Masuk</button>
        )}

        <button className="btn-teks" onClick={() => setTampilServer(!tampilServer)}>Atur alamat server</button>
        {tampilServer && (
          <input className="isian" placeholder="http://192.168.1.10:8000" aria-label="Alamat server" inputMode="url"
            autoCapitalize="none" value={alamat} onChange={(e) => setAlamat(e.target.value)} />
        )}
      </IonContent>
    </IonPage>
  );
};

/* Tampilan wajib ganti password sementara */
const Ganti: React.FC<{ onSelesai: () => void; onKeluar: () => void }> = ({ onSelesai, onKeluar }) => (
  <IonPage>
    <Bar judul="Ganti Password" />
    <IonContent className="ion-padding">
      <Banner jenis="info">Password Anda adalah password sementara dari Kasir. Buat password baru untuk melanjutkan.</Banner>
      <FormPassword onSukses={onSelesai} tombol="Simpan" />
      <button className="btn btn-garis btn-penuh" onClick={onKeluar}>Logout</button>
    </IonContent>
  </IonPage>
);

/* Tampilan utama */
const Utama: React.FC<{ akun: string; nama: string; onKeluar: () => void; onWajibGanti: () => void }> = ({ akun, nama, onKeluar, onWajibGanti }) => {
  const [tab, setTab] = useState<'menu' | 'pesanan' | 'akun'>('menu');
  const [langkah, setLangkah] = useState<'menu' | 'meja' | 'bayar'>('menu');
  const [akunLayar, setAkunLayar] = useState<'info' | 'ganti'>('info');
  const [menu, setMenu] = useState<MenuItem[]>([]);
  const [keranjang, setKeranjang] = useState<Record<number, string>>({});
  const [pilih, setPilih] = useState<Record<number, string>>({});
  const [meja, setMeja] = useState<number | undefined>(undefined);
  const [metode, setMetode] = useState<'Tunai' | 'QRIS'>('Tunai');
  const [daftar, setDaftar] = useState<Ringkas[]>([]);
  const [struk, setStruk] = useState<Struk | null>(null);
  const [galat, setGalat] = useState<string | null>(null);
  const [sukses, setSukses] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);

  const tanganiError = useCallback((e: unknown) => {
    if (e instanceof ApiError && e.kode === 'wajib_ganti_password') { onWajibGanti(); return null; }
    return (e as Error).message;
  }, [onWajibGanti]);

  const muatMenu = useCallback(async () => {
    try {
      const daftarMenu = await api<MenuItem[]>('menu');
      setMenu(daftarMenu);
      setKeranjang((k) => {
        const baru: Record<number, string> = {};
        for (const [id, v] of Object.entries(k)) {
          if (daftarMenu.find((x) => x.id === Number(id))?.bisa_dipesan) baru[Number(id)] = v;
        }
        return baru;
      });
    } catch (e) { const m = tanganiError(e); if (m) setGalat(m); }
  }, [tanganiError]);

  const muatPesanan = useCallback(async (senyap = false) => {
    try { setDaftar(await api<Ringkas[]>('pesanan')); } catch (e) { const m = tanganiError(e); if (m && !senyap) setGalat(m); }
  }, [tanganiError]);

  useEffect(() => {
    muatMenu();
    muatPesanan();
    // status pesanan diperbarui otomatis tiap 10 detik
    const t = setInterval(() => muatPesanan(true), 10000);
    return () => clearInterval(t);
  }, [muatMenu, muatPesanan]);

  useEffect(() => {
    if (!sukses) return;
    const t = setTimeout(() => setSukses(null), 8000);
    return () => clearTimeout(t);
  }, [sukses]);

  const qty = (id: number) => parseInt(keranjang[id] ?? '0', 10) || 0;

  const jumlahPilih = (id: number) => parseInt(pilih[id] ?? '1', 10) || 0;

  // tombol - dan + mengatur jumlah yang akan ditambahkan (minimal 1)
  const ubahPilih = (id: number, d: number) => {
    setGalat(null);
    setPilih((p) => ({ ...p, [id]: String(Math.max(1, (parseInt(p[id] ?? '1', 10) || 1) + d)) }));
  };

  // jumlah diketik langsung: hanya angka
  const ketikJumlah = (id: number, mentah: string) => {
    setGalat(null);
    const angka = mentah.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
    setPilih((p) => ({ ...p, [id]: angka }));
  };

  // kolom kosong atau 0 saat selesai mengetik: kembali ke 1
  const rapikanPilih = (id: number) =>
    setPilih((p) => ((parseInt(p[id] ?? '1', 10) || 0) > 0 ? p : { ...p, [id]: '1' }));

  // tombol Tambah: jumlah yang dipilih dijumlahkan ke keranjang
  const tambah = (id: number) => {
    setGalat(null);
    const jumlah = Math.max(1, jumlahPilih(id));
    setKeranjang((k) => ({ ...k, [id]: String((parseInt(k[id] ?? '0', 10) || 0) + jumlah) }));
    setPilih((p) => ({ ...p, [id]: '1' }));
  };

  const hapus = (id: number) =>
    setKeranjang((k) => {
      const salin = { ...k };
      delete salin[id];
      return salin;
    });

  const terpilih = menu.filter((m) => qty(m.id) > 0);
  const jumlahItem = terpilih.reduce((a, m) => a + qty(m.id), 0);
  const subtotal = terpilih.reduce((a, m) => a + m.harga * qty(m.id), 0);
  const est = perkiraan(subtotal);

  const pilihTab = (t: 'menu' | 'pesanan' | 'akun') => {
    setTab(t); setGalat(null);
    if (t === 'akun') setAkunLayar('info');
    if (t === 'pesanan') muatPesanan();
    if (t === 'menu') muatMenu();
  };

  const buatPesanan = async () => {
    setGalat(null);
    setMengirim(true);
    try {
      const items = terpilih.map((m) => ({ menu_id: m.id, jumlah: qty(m.id) }));
      const s = await api<Struk>('pesanan', 'POST', { nomor_meja: meja, metode_pembayaran: metode, items });
      setKeranjang({}); setMeja(undefined); setLangkah('menu');
      setTab('pesanan');
      setSukses(`Pesanan berhasil dibuat. Nomor pesanan #${s.id}`);
      muatPesanan(); muatMenu();
    } catch (e) {
      if (e instanceof ApiError && e.kode === 'stok_habis') {
        setGalat(e.message);   // "Stok habis"
        setLangkah('menu');
      } else {
        const m = tanganiError(e);
        if (m) setGalat(m);
      }
      muatMenu();
    } finally { setMengirim(false); }
  };

  const bukaStruk = async (id: number) => {
    try { setStruk(await api<Struk>(`pesanan/${id}`)); } catch (e) { const m = tanganiError(e); if (m) setGalat(m); }
  };

  const keluar = async () => { try { await api('logout', 'POST'); } catch { /* abaikan */ } onKeluar(); };

  const judul = tab === 'menu'
    ? (langkah === 'menu' ? 'Daftar Menu' : langkah === 'meja' ? 'Pilih Meja' : 'Pembayaran')
    : tab === 'pesanan' ? 'Status Pesanan' : (akunLayar === 'ganti' ? 'Ganti Password' : 'Akun');

  return (
    <IonPage>
      <Bar judul={judul} />

      <IonContent className="ion-padding">
        {galat && <Banner jenis="danger">{galat}</Banner>}

        {/* Daftar Menu */}
        {tab === 'menu' && langkah === 'menu' && (
          <div className="grid-menu">
            {menu.map((m) => {
              const dikeranjang = qty(m.id);
              return (
                <div className="kartu" key={m.id}>
                  <div className="gambar" aria-hidden="true">{m.nama.charAt(0)}</div>
                  <strong className="nama">{m.nama}</strong>
                  <span className="harga">{rupiah(m.harga)}</span>
                  {!m.bisa_dipesan ? (
                    <button className="btn btn-habis" disabled>{m.status}</button>
                  ) : (
                    <>
                      {dikeranjang > 0 && (
                        <div className="di-keranjang">
                          <span>Di keranjang: <strong>{dikeranjang}</strong></span>
                          <button className="btn-teks" onClick={() => hapus(m.id)}>Hapus</button>
                        </div>
                      )}
                      <div className="stepper">
                        <button aria-label={`Kurangi jumlah ${m.nama}`} onClick={() => ubahPilih(m.id, -1)}>-</button>
                        <input
                          type="text" inputMode="numeric" pattern="[0-9]*" maxLength={9}
                          aria-label={`Jumlah ${m.nama}`}
                          value={pilih[m.id] ?? '1'}
                          onChange={(e) => ketikJumlah(m.id, e.target.value)}
                          onFocus={(e) => e.target.select()}
                          onBlur={() => rapikanPilih(m.id)}
                        />
                        <button aria-label={`Tambah jumlah ${m.nama}`} onClick={() => ubahPilih(m.id, 1)}>+</button>
                      </div>
                      <button className="btn btn-garis" onClick={() => tambah(m.id)}>Tambah</button>
                    </>
                  )}
                </div>
              );
            })}
            {!menu.length && <p>Belum ada menu yang bisa ditampilkan.</p>}
          </div>
        )}

        {/* pilih meja */}
        {tab === 'menu' && langkah === 'meja' && (
          <div className="grid-meja">
            {[1, 2, 3, 4, 5, 6, 7, 8, 9, 10].map((n) => (
              <button key={n} className={`meja ${meja === n ? 'aktif' : ''}`} aria-pressed={meja === n} onClick={() => setMeja(n)}>
                Meja {n}
              </button>
            ))}
          </div>
        )}

        {/* metode pembayaran */}
        {tab === 'menu' && langkah === 'bayar' && (
          <>
            <div className="panel">
              <strong>Meja {meja}</strong>
              <table className="tabel" style={{ marginTop: 6 }}>
                <thead><tr><th>Jml</th><th>Nama</th><th>Harga</th></tr></thead>
                <tbody>
                  {terpilih.map((m) => (
                    <tr key={m.id}><td>{qty(m.id)}</td><td>{m.nama}</td><td>{rupiah(m.harga * qty(m.id))}</td></tr>
                  ))}
                </tbody>
              </table>
              <div className="baris" style={{ marginTop: 8 }}><span>Subtotal</span><span>{rupiah(subtotal)}</span></div>
              <div className="baris"><span>Service 5%</span><span>{rupiah(est.service)}</span></div>
              <div className="baris"><span>Pajak 10%</span><span>{rupiah(est.pajak)}</span></div>
              <div className="baris baris-total"><span>Perkiraan total</span><span>{rupiah(est.total)}</span></div>
            </div>
            <p><strong>Metode pembayaran</strong></p>
            <div className="grid-meja">
              {(['Tunai', 'QRIS'] as const).map((mt) => (
                <button key={mt} className={`meja ${metode === mt ? 'aktif' : ''}`} aria-pressed={metode === mt} onClick={() => setMetode(mt)}>{mt}</button>
              ))}
            </div>
          </>
        )}

        {/*  Pesanan */}
        {tab === 'pesanan' && (
          <>
            {sukses && <Banner jenis="success">{sukses}</Banner>}
            {daftar.map((p) => (
              <div className="panel" key={p.id}>
                <div className="judul-kartu">
                  <strong>#{p.id} - Meja {p.nomor_meja}</strong>
                  <span style={{ fontSize: '0.8rem' }}>{tanggal(p.dipesan_pada)}</span>
                </div>
                <div className="langkah-status">
                  {p.status === 'Dibatalkan'
                    ? <StatusChip status="Dibatalkan" />
                    : ['Baru', 'Diproses', 'Selesai'].map((s) => (s === p.status ? <StatusChip key={s} status={s} /> : <span key={s} className="chip">{s}</span>))}
                </div>
                <table className="tabel">
                  <thead><tr><th>Jml</th><th>Nama</th><th>Harga</th></tr></thead>
                  <tbody>{p.items.map((i, k) => <tr key={k}><td>{i.jumlah}</td><td>{i.nama}</td><td>{rupiah(i.total)}</td></tr>)}</tbody>
                </table>
                <div className="baris baris-total"><span>Total</span><span>{rupiah(p.total)}</span></div>
                <button className="btn btn-garis btn-penuh" style={{ marginTop: 8, marginBottom: 0 }} onClick={() => bukaStruk(p.id)}>Lihat Struk</button>
              </div>
            ))}
            {!daftar.length && <p>Anda belum punya pesanan. Pilih menu di tab Menu.</p>}
          </>
        )}

        {/*  Akun */}
        {tab === 'akun' && akunLayar === 'info' && (
          <>
            <div className="panel">
              <strong>{nama || 'Pelanggan'}</strong><br />
              <span>{akun}</span>
            </div>
            <button className="btn btn-garis btn-penuh" onClick={() => setAkunLayar('ganti')}>Ganti Password</button>
            <button className="btn btn-garis btn-penuh" onClick={keluar}>Logout</button>
          </>
        )}
        {tab === 'akun' && akunLayar === 'ganti' && (
          <FormPassword onSukses={() => setAkunLayar('info')} onBatal={() => setAkunLayar('info')} />
        )}
      </IonContent>

      <IonFooter>
        {tab === 'menu' && langkah === 'menu' && (
          <div className="aksi">
            <button className="btn btn-isi" disabled={jumlahItem === 0} onClick={() => setLangkah('meja')}>
              Lanjut: Pilih Meja ({jumlahItem} item)
            </button>
          </div>
        )}
        {tab === 'menu' && langkah === 'meja' && (
          <div className="aksi">
            <button className="btn btn-garis" onClick={() => setLangkah('menu')}>Kembali</button>
            <button className="btn btn-isi" disabled={!meja} onClick={() => { setGalat(null); setLangkah('bayar'); }}>Lanjut ke Pembayaran</button>
          </div>
        )}
        {tab === 'menu' && langkah === 'bayar' && (
          <div className="aksi">
            <button className="btn btn-garis" onClick={() => { setGalat(null); setLangkah('meja'); }}>Kembali</button>
            <button className="btn btn-isi" disabled={mengirim} onClick={buatPesanan}>
              {mengirim ? <IonSpinner name="dots" /> : 'Buat Pesanan'}
            </button>
          </div>
        )}
        <div className="tabbar" role="tablist">
          {([['menu', 'Menu'], ['pesanan', 'Pesanan'], ['akun', 'Akun']] as const).map(([t, label]) => (
            <button key={t} role="tab" aria-selected={tab === t} className={tab === t ? 'aktif' : ''} onClick={() => pilihTab(t)}>{label}</button>
          ))}
        </div>
      </IonFooter>

      {/*  Struk */}
      <IonModal isOpen={!!struk} onDidDismiss={() => setStruk(null)}>
        <Bar judul="Struk Pesanan" />
        <IonContent className="ion-padding">
          {struk && (
            <>
              <div className="struk-kertas">
                <h2>Kedai Kopi Senja</h2>
                <p className="struk-meta">#{struk.id} | {tanggal(struk.dipesan_pada)} | Meja {struk.nomor_meja} | {struk.metode_pembayaran}</p>
                <table className="tabel">
                  <thead><tr><th>Jml</th><th>Nama</th><th>Harga</th></tr></thead>
                  <tbody>{struk.items.map((i, k) => <tr key={k}><td>{i.jumlah}</td><td>{i.nama}</td><td>{rupiah(i.total)}</td></tr>)}</tbody>
                </table>
                <div className="baris" style={{ marginTop: 8 }}><span>Subtotal</span><span>{rupiah(struk.subtotal)}</span></div>
                <div className="baris"><span>Service 5%</span><span>{rupiah(struk.service)}</span></div>
                <div className="baris"><span>Pajak 10%</span><span>{rupiah(struk.pajak)}</span></div>
                <div className="baris baris-total"><span>Total</span><span>{rupiah(struk.total)}</span></div>
                <div className="baris" style={{ marginTop: 6 }}><span>Status</span><StatusChip status={struk.status} /></div>
              </div>
              <button className="btn btn-garis btn-penuh" style={{ marginTop: 12 }} onClick={() => setStruk(null)}>Kembali</button>
            </>
          )}
        </IonContent>
      </IonModal>
    </IonPage>
  );
};

/* inti aplikasi */
const App: React.FC = () => {
  const [siap, setSiap] = useState(false);
  const [server, setServerState] = useState('');
  const [masuk, setMasuk] = useState(false);
  const [akun, setAkun] = useState('');
  const [nama, setNama] = useState('');
  const [wajibGanti, setWajibGanti] = useState(false);

  const keluarLokal = useCallback(async () => {
    await hapusSesi();
    setMasuk(false);
    setWajibGanti(false);
  }, []);

  useEffect(() => {
    pasangSaatTidakSah(() => { keluarLokal(); });
    (async () => {
      const k = await muatKonfigurasi();
      setServerState(k.server);
      setAkun(k.akun);
      setNama(k.nama);
      setMasuk(!!k.token);
      setSiap(true);
    })();
  }, [keluarLokal]);

  if (!siap) {
    return <IonApp><IonPage><IonContent className="ion-padding"><IonSpinner /></IonContent></IonPage></IonApp>;
  }

  return (
    <IonApp>
      {!masuk ? (
        <Auth server={server} onSukses={(a, n, wajib) => { setAkun(a); setNama(n); setWajibGanti(wajib); setMasuk(true); }} />
      ) : wajibGanti ? (
        <Ganti onSelesai={() => setWajibGanti(false)} onKeluar={keluarLokal} />
      ) : (
        <Utama akun={akun} nama={nama} onKeluar={keluarLokal} onWajibGanti={() => setWajibGanti(true)} />
      )}
    </IonApp>
  );
};

export default App;