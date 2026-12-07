import { FormEvent, useState } from "react";
import {
  ArrowRight,
  BookOpen,
  Building2,
  Check,
  CheckCircle2,
  ChevronRight,
  Clock3,
  Copy,
  Eye,
  EyeOff,
  Filter,
  Image as ImageIcon,
  Leaf,
  LockKeyhole,
  Mail,
  MapPin,
  Menu,
  Recycle,
  Scale,
  ShieldCheck,
  Trash2,
  UploadCloud,
  UserPlus,
  WalletCards,
  X,
} from "lucide-react";
import { Link, NavLink, Outlet, useNavigate } from "react-router";
import { roles, type RoleKey } from "./data";

export function Brand({
  inverted = false,
  hideIcon = false,
}: {
  inverted?: boolean;
  hideIcon?: boolean;
}) {
  return (
    <Link to="/" className="logo" aria-label="BSS UINSA - Beranda">
      {!hideIcon && (
        <span className={`logo-mark ${inverted ? "logo-mark-light" : ""}`}>
          <Recycle size={23} strokeWidth={2.2} />
        </span>
      )}
      <span>
        <strong className={inverted ? "text-white" : ""}>BSS UINSA</strong>
        <small className={inverted ? "text-white-muted" : ""}>Bank Sampah Syariah</small>
      </span>
    </Link>
  );
}

const publicNav = [
  ["Beranda", "/"],
  ["Profil", "/profil"],
  ["Cara Daftar", "/cara-daftar"],
  ["Harga Acuan", "/harga-acuan"],
  ["Kontak", "/kontak"],
];

export function PublicLayout() {
  const [open, setOpen] = useState(false);

  return (
    <div className="site-shell">
      <header className="site-header">
        <div className="container navbar">
          <Brand />
          <nav className="desktop-nav" aria-label="Navigasi utama">
            {publicNav.map(([label, path]) => (
              <NavLink key={path} to={path} end={path === "/"}>
                {label}
              </NavLink>
            ))}
          </nav>
          <div className="nav-actions">
            <Link className="button button-ghost" to="/masuk">
              Masuk
            </Link>
            <Link className="button button-primary" to="/daftar">
              Daftar Nasabah
            </Link>
          </div>
          <button
            className="icon-button menu-button"
            onClick={() => setOpen(!open)}
            aria-label="Menu"
          >
            {open ? <X size={22} /> : <Menu size={22} />}
          </button>
        </div>
        {open && (
          <div className="mobile-menu">
            {publicNav.map(([label, path]) => (
              <Link key={path} to={path} onClick={() => setOpen(false)}>
                {label}
                <ChevronRight size={17} />
              </Link>
            ))}
            <div className="mobile-actions">
              <Link className="button button-secondary" to="/masuk" onClick={() => setOpen(false)}>
                Masuk
              </Link>
              <Link className="button button-primary" to="/daftar" onClick={() => setOpen(false)}>
                Daftar Nasabah
              </Link>
            </div>
          </div>
        )}
      </header>
      <Outlet />
      <footer id="kontak">
        <div className="container footer-grid">
          <div className="footer-brand">
            <Brand inverted />
            <p>Sistem informasi Bank Sampah Syariah UIN Sunan Ampel Surabaya.</p>
          </div>
          <div>
            <h3>Informasi</h3>
            <Link to="/profil">Tentang BSS</Link>
            <Link to="/cara-daftar">Cara Daftar</Link>
            <Link to="/harga-acuan">Harga Acuan</Link>
          </div>
          <div>
            <h3>Layanan</h3>
            <Link to="/daftar">Daftar Nasabah</Link>
            <Link to="/masuk">Portal Pengguna</Link>
          </div>
          <div>
            <h3>Lokasi</h3>
            <p>
              UIN Sunan Ampel Surabaya
              <br />
              Jl. Ahmad Yani No. 117
              <br />
              Surabaya, Jawa Timur
            </p>
          </div>
        </div>
        <div className="container footer-bottom">
          <span>© {new Date().getFullYear()} BSS UINSA</span>
          <span>Dikelola dengan amanah untuk lingkungan</span>
        </div>
      </footer>
    </div>
  );
}

const benefits = [
  [BookOpen, "Pencatatan terpusat", "Riwayat setoran tersimpan rapi dan dapat dilihat kembali."],
  [Scale, "Proses transparan", "Berat, estimasi, dan status nilai disampaikan dengan jelas."],
  [WalletCards, "Tabungan digital", "Pantau saldo dan pengajuan pencairan melalui portal nasabah."],
  [ShieldCheck, "Dikelola amanah", "Setiap proses penting memiliki status dan penanggung jawab."],
] as const;

export function HomePage() {
  return (
    <main>
      <section className="hero public-hero">
        <div className="hero-glow" />
        <div className="container hero-grid">
          <div className="hero-copy">
            <div className="pill">
              <Leaf size={15} /> Bank Sampah Syariah UINSA
            </div>
            <h1>
              Langkah kecil untuk <span>lingkungan lebih baik.</span>
            </h1>
            <p className="hero-description">
              Pilah sampah dari rumah, setorkan ke BSS UINSA, dan ikut membangun budaya kampus yang
              lebih peduli lingkungan.
            </p>
            <div className="hero-actions">
              <Link className="button button-primary button-large" to="/daftar">
                Daftar Nasabah <ArrowRight size={18} />
              </Link>
              <Link className="button button-secondary button-large" to="/cara-daftar">
                Lihat Cara Daftar
              </Link>
            </div>
          </div>
          <div className="hero-visual">
            <div className="image-frame public-image">
              <img
                src="/assets/bss-campus-recycling.png"
                alt="Mahasiswa memilah sampah daur ulang di lingkungan kampus"
              />
              <div className="image-label">
                <span className="label-icon">
                  <Recycle size={18} />
                </span>
                <span>
                  <small>Mulai dari kampus</small>
                  <strong>Pilah, setor, dan jaga lingkungan</strong>
                </span>
                <span className="status-dot" />
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="benefits-section">
        <div className="container">
          <div className="section-heading centered">
            <p className="eyebrow">Mengenal BSS UINSA</p>
            <h2>Layanan bank sampah yang mudah diikuti</h2>
            <p>Dirancang untuk membantu warga kampus mengelola sampah terpilah secara tertib.</p>
          </div>
          <div className="benefit-grid">
            {benefits.map(([Icon, title, description]) => (
              <article className="benefit-card" key={title}>
                <span className="feature-icon">
                  <Icon size={23} />
                </span>
                <h3>{title}</h3>
                <p>{description}</p>
              </article>
            ))}
          </div>
        </div>
      </section>

      <section className="process-section">
        <div className="container">
          <div className="section-heading centered">
            <p className="eyebrow">Cara sederhana untuk mulai</p>
            <h2>Tiga langkah menjadi bagian dari BSS</h2>
          </div>
          <div className="public-steps">
            {[
              ["01", "Daftar", "Lengkapi pendaftaran dan tunggu verifikasi Bendahara."],
              ["02", "Pilah & setor", "Bawa sampah terpilah ke titik layanan BSS UINSA."],
              ["03", "Pantau portal", "Lihat catatan setoran dan informasi saldo secara digital."],
            ].map(([num, title, desc]) => (
              <article key={num}>
                <span>{num}</span>
                <h3>{title}</h3>
                <p>{desc}</p>
              </article>
            ))}
          </div>
        </div>
      </section>

      <section className="cta-section public-cta">
        <div className="container">
          <div className="cta-card">
            <div className="cta-decoration one" />
            <div className="cta-decoration two" />
            <div className="cta-icon">
              <Recycle size={27} />
            </div>
            <p className="eyebrow eyebrow-light">Siap ikut berkontribusi?</p>
            <h2>Mulai pilah sampah dan daftarkan diri Anda.</h2>
            <p>Biaya pendaftaran nasabah sebesar Rp10.000.</p>
            <Link className="button button-light button-large" to="/daftar">
              Mulai Pendaftaran <ArrowRight size={18} />
            </Link>
          </div>
        </div>
      </section>
    </main>
  );
}

export function InfoPage({ type }: { type: "profil" | "cara" | "harga" | "kontak" }) {
  const [priceCategory, setPriceCategory] = useState("Semua");
  const priceRows = [
    ["A01", "Kardus", "Kertas", "Rp 1.000", "1 Juni 2025"],
    ["A04", "Kertas HVS", "Kertas", "Rp 1.500", "1 Juni 2025"],
    ["B03", "Botol PET", "Plastik", "Rp 2.500", "1 Juni 2025"],
    ["C02", "Kaleng Aluminium", "Logam", "Rp 8.000", "1 Juni 2025"],
  ];
  const visiblePrices =
    priceCategory === "Semua" ? priceRows : priceRows.filter((row) => row[2] === priceCategory);
  const content = {
    profil: {
      eyebrow: "Profil BSS",
      title: "Mengelola sampah dengan nilai amanah.",
      intro:
        "Bank Sampah Syariah UINSA hadir sebagai ruang belajar dan layanan pengelolaan sampah terpilah di lingkungan kampus.",
    },
    cara: {
      eyebrow: "Cara Pendaftaran",
      title: "Menjadi nasabah dalam beberapa langkah.",
      intro:
        "Siapkan data diri, pilih kategori nasabah, dan selesaikan biaya pendaftaran sebelum verifikasi.",
    },
    harga: {
      eyebrow: "Harga Acuan",
      title: "Referensi estimasi nilai sampah.",
      intro:
        "Harga acuan membantu memberikan estimasi awal. Nilai akhir ditetapkan setelah periode pengepulan disahkan.",
    },
    kontak: {
      eyebrow: "Kontak & Lokasi",
      title: "Temukan layanan BSS UINSA.",
      intro: "Kunjungi titik layanan kami di lingkungan UIN Sunan Ampel Surabaya.",
    },
  }[type];

  return (
    <main className="public-subpage">
      <section className="subpage-hero">
        <div className="container">
          <p className="eyebrow">{content.eyebrow}</p>
          <h1>{content.title}</h1>
          <p>{content.intro}</p>
        </div>
      </section>
      <section className="container info-content">
        {type === "profil" && (
          <div className="info-split">
            <img src="/assets/bss-campus-recycling.png" alt="Kegiatan pemilahan sampah BSS" />
            <div>
              <h2>Tertib, transparan, dan bermanfaat</h2>
              <p>
                BSS membantu pencatatan setoran, proses pengepulan, dan pengelolaan tabungan sampah
                secara terpusat. Nasabah dapat mengikuti status transaksi melalui portal pribadi.
              </p>
              <div className="mini-values">
                <span>
                  <Check size={16} /> Edukasi pemilahan
                </span>
                <span>
                  <Check size={16} /> Pencatatan digital
                </span>
                <span>
                  <Check size={16} /> Pengelolaan amanah
                </span>
              </div>
            </div>
          </div>
        )}
        {type === "cara" && (
          <div className="registration-steps">
            {[
              ["1", "Isi formulir", "Lengkapi identitas, kontak, kategori, dan informasi akun."],
              ["2", "Selesaikan biaya", "Biaya pendaftaran Rp10.000 melalui metode yang tersedia."],
              ["3", "Tunggu verifikasi", "Bendahara memeriksa data dan bukti pembayaran."],
              ["4", "Akun aktif", "Nomor rekening diterbitkan dan portal nasabah dapat digunakan."],
            ].map(([num, title, text]) => (
              <article key={num}>
                <span>{num}</span>
                <div>
                  <h3>{title}</h3>
                  <p>{text}</p>
                </div>
              </article>
            ))}
            <Link className="button button-primary button-large" to="/daftar">
              Mulai Pendaftaran <ArrowRight size={18} />
            </Link>
          </div>
        )}
        {type === "harga" && (
          <div className="public-table-card">
            <div className="inline-notice">
              Harga berikut adalah contoh data prototipe dan digunakan untuk estimasi, bukan nilai
              pasti pencairan.
            </div>
            <div className="public-price-filter">
              <div>
                <strong>Cari berdasarkan kategori</strong>
                <span>Pilih kelompok sampah untuk mempersempit daftar.</span>
              </div>
              <label>
                <Filter size={16} />
                <select
                  value={priceCategory}
                  onChange={(event) => setPriceCategory(event.target.value)}
                >
                  <option>Semua</option>
                  <option>Kertas</option>
                  <option>Plastik</option>
                  <option>Logam</option>
                </select>
              </label>
            </div>
            <table>
              <thead>
                <tr>
                  <th>Sandi</th>
                  <th>Jenis Sampah</th>
                  <th>Kategori</th>
                  <th>Harga Acuan/kg</th>
                  <th>Berlaku</th>
                </tr>
              </thead>
              <tbody>
                {visiblePrices.map((row) => (
                  <tr key={row[0]}>
                    {row.map((cell) => (
                      <td key={cell}>{cell}</td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {type === "kontak" && (
          <div className="contact-grid">
            <article>
              <MapPin size={22} />
              <h3>Lokasi</h3>
              <p>UIN Sunan Ampel Surabaya, Jl. Ahmad Yani No. 117, Surabaya.</p>
            </article>
            <article>
              <Mail size={22} />
              <h3>Kontak</h3>
              <p>Informasi kontak resmi akan ditampilkan setelah ditetapkan pengelola.</p>
            </article>
            <article>
              <Clock3 size={22} />
              <h3>Jam layanan</h3>
              <p>Jadwal layanan mengikuti informasi operasional terbaru dari pengelola BSS.</p>
            </article>
          </div>
        )}
      </section>
    </main>
  );
}

export function LoginPage() {
  const navigate = useNavigate();
  const [showPassword, setShowPassword] = useState(false);
  const [reset, setReset] = useState<null | "email" | "otp" | "done">(null);
  const [resetError, setResetError] = useState("");

  function submit(event: FormEvent) {
    event.preventDefault();
    navigate("/portal/nasabah/dashboard");
  }

  function submitReset(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    if (reset === "email") {
      setResetError("");
      setReset("otp");
      return;
    }
    if (String(form.get("password")) !== String(form.get("confirm"))) {
      setResetError("Kata sandi baru dan konfirmasi kata sandi tidak cocok.");
      return;
    }
    if (String(form.get("otp")) !== "482916") {
      setResetError("Kode OTP salah atau kedaluwarsa. Minta ulang kode OTP.");
      return;
    }
    setResetError("");
    setReset("done");
  }

  return (
    <main className="auth-page">
      <div className="auth-page-panel">
        <Link to="/" className="auth-back">
          Kembali ke beranda
        </Link>
        <div className="auth-card auth-card-wide">
          <span className="auth-icon">
            <LockKeyhole size={21} />
          </span>
          <p className="eyebrow">Portal pengguna</p>
          <h1>Masuk ke portal BSS</h1>
          <p className="auth-intro">
            Peran dan dashboard ditentukan otomatis dari akun yang terdaftar, bukan dipilih
            pengguna.
          </p>
          {reset ? (
            <form className="auth-form" onSubmit={submitReset}>
              <p className="eyebrow">Lupa kata sandi</p>
              {reset === "email" && (
                <>
                  <label>
                    Email terdaftar
                    <input required type="email" name="email" placeholder="nama@email.com" />
                  </label>
                  <button className="button button-primary button-wide" type="submit">
                    Kirim Kode OTP
                  </button>
                </>
              )}
              {reset === "otp" && (
                <>
                  <p className="auth-intro">Kode OTP dikirim ke email Anda. Kode demo: 482916</p>
                  <label>
                    Kode OTP
                    <input required name="otp" inputMode="numeric" maxLength={6} />
                  </label>
                  <label>
                    Kata sandi baru
                    <input required type="password" name="password" />
                  </label>
                  <label>
                    Konfirmasi kata sandi baru
                    <input required type="password" name="confirm" />
                  </label>
                  {resetError && <small className="field-error-text">{resetError}</small>}
                  <button className="button button-primary button-wide" type="submit">
                    Simpan Kata Sandi Baru
                  </button>
                </>
              )}
              {reset === "done" && (
                <p className="auth-intro">
                  Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.
                </p>
              )}
              <button
                className="text-action"
                type="button"
                onClick={() => {
                  setReset(null);
                  setResetError("");
                }}
              >
                Kembali ke halaman masuk
              </button>
            </form>
          ) : (
            <form className="auth-form" onSubmit={submit}>
              <label>
                Email atau username
                <input required defaultValue="alya.rahma" />
              </label>
              <label>
                Kata sandi
                <span className="password-field">
                  <input
                    required
                    type={showPassword ? "text" : "password"}
                    defaultValue="demobss"
                  />
                  <button type="button" onClick={() => setShowPassword(!showPassword)}>
                    {showPassword ? <EyeOff size={18} /> : <Eye size={18} />}
                  </button>
                </span>
              </label>
              <button className="button button-primary button-wide button-large" type="submit">
                Masuk ke Portal <ArrowRight size={18} />
              </button>
              <button className="text-action" type="button" onClick={() => setReset("email")}>
                Lupa kata sandi?
              </button>
            </form>
          )}
          <div className="demo-portals">
            <p>Pratinjau desain portal</p>
            <div>
              {(Object.entries(roles) as [RoleKey, (typeof roles)[RoleKey]][]).map(
                ([key, value]) => (
                  <Link key={key} to={`/portal/${key}/dashboard`}>
                    {value.label}
                  </Link>
                ),
              )}
            </div>
          </div>
          <p className="prototype-note">
            Tautan pratinjau hanya untuk demonstrasi desain dan bukan pemilihan peran saat login.
          </p>
        </div>
      </div>
      <div className="auth-page-visual">
        <Brand inverted />
        <div>
          <p className="eyebrow eyebrow-light">Sistem berbasis peran</p>
          <h2>Satu sistem, akses yang tepat untuk setiap tanggung jawab.</h2>
          <p>Menu dan tindakan disesuaikan dengan kewenangan pengguna.</p>
        </div>
      </div>
    </main>
  );
}

export function RegisterPage() {
  const [done, setDone] = useState(false);
  const [category, setCategory] = useState("");
  const [paymentMethod, setPaymentMethod] = useState("");
  const [showTransferModal, setShowTransferModal] = useState(false);
  const [transferProof, setTransferProof] = useState<{
    file: File;
    name: string;
    dataUrl: string;
    sizeText: string;
    type: string;
  } | null>(null);
  const [copiedAccount, setCopiedAccount] = useState(false);
  const [transferError, setTransferError] = useState("");
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [passwordError, setPasswordError] = useState("");
  const [submitError, setSubmitError] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [registrationId, setRegistrationId] = useState<number | null>(null);

  function handleFileChange(event: React.ChangeEvent<HTMLInputElement>) {
    const file = event.target.files?.[0];
    if (!file) return;
    const allowedTypes = ["image/jpeg", "image/png", "application/pdf"];
    if (!allowedTypes.includes(file.type)) {
      setTransferError("File harus berformat JPG, PNG, atau PDF.");
      return;
    }
    if (file.size > 2 * 1024 * 1024) {
      setTransferError("Ukuran file maksimal 2 MB.");
      return;
    }
    const reader = new FileReader();
    reader.onload = (e) => {
      const dataUrl = e.target?.result as string;
      const sizeKB = Math.round(file.size / 1024);
      const sizeText = sizeKB > 1024 ? `${(sizeKB / 1024).toFixed(1)} MB` : `${sizeKB} KB`;
      setTransferProof({
        file,
        name: file.name,
        dataUrl,
        sizeText,
        type: file.type,
      });
      setTransferError("");
    };
    reader.onerror = () => {
      setTransferError("Berkas bukti pembayaran tidak dapat dibaca. Silakan pilih ulang.");
    };
    reader.readAsDataURL(file);
  }

  async function submitRegistration(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (password !== confirmPassword) {
      setPasswordError("Konfirmasi kata sandi tidak cocok.");
      return;
    }
    setPasswordError("");
    if (paymentMethod === "Transfer" && !transferProof) {
      setTransferError("Silakan unggah foto bukti transfer terlebih dahulu.");
      setShowTransferModal(true);
      return;
    }

    const formData = new FormData(event.currentTarget);
    if (transferProof) {
      formData.append("bukti_bayar", transferProof.file);
    }
    setSubmitting(true);
    setSubmitError("");

    try {
      const response = await fetch("/api/v1/registrations", {
        method: "POST",
        headers: { Accept: "application/json" },
        body: formData,
      });
      const payload = (await response.json()) as {
        data?: { id?: number };
        error?: { message?: string; details?: Record<string, string[]> };
      };

      if (!response.ok) {
        const validationMessages = Object.values(payload.error?.details ?? {}).flat();
        setSubmitError(
          [payload.error?.message, ...validationMessages].filter(Boolean).join(" ") ||
            "Pendaftaran tidak dapat dikirim. Silakan periksa kembali data Anda.",
        );
        return;
      }

      if (typeof payload.data?.id !== "number") {
        setSubmitError("Pendaftaran belum dapat dikonfirmasi. Silakan coba kembali.");
        return;
      }

      setRegistrationId(payload.data.id);
      setDone(true);
    } catch {
      setSubmitError(
        "Tidak dapat menghubungi server. Periksa koneksi internet Anda lalu coba kembali.",
      );
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <main className="registration-page">
      <div className="container">
        <Link to="/" className="auth-back">
          Kembali ke beranda
        </Link>
        <div className="registration-layout">
          <div className="registration-copy">
            <p className="eyebrow">Pendaftaran Nasabah</p>
            <h1>Mulai tabungan sampah Anda.</h1>
            <p>Lengkapi informasi awal. Pendaftaran akan diverifikasi oleh Bendahara BSS.</p>
            <div className="registration-fee">
              <small>Biaya pendaftaran</small>
              <strong>Rp 10.000</strong>
              <span>Dibayarkan sesuai metode yang dipilih.</span>
            </div>
          </div>
          <div className="auth-card register-card">
            {done ? (
              <div className="success-state">
                <span className="success-icon">
                  <Check size={28} />
                </span>
                <p className="eyebrow">Pendaftaran terkirim</p>
                <h2>Menunggu verifikasi Bendahara</h2>
                <p>
                  Nomor pendaftaran <strong>{registrationId}</strong>. Simpan nomor ini untuk
                  memeriksa status pendaftaran Anda.
                </p>
                <Link className="button button-primary button-wide" to="/">
                  Kembali ke beranda
                </Link>
              </div>
            ) : (
              <form
                className="auth-form"
                onSubmit={submitRegistration}
              >
                <div className="form-section-title">
                  <span>1</span>
                  <div>
                    <h3>Data diri</h3>
                    <p>Informasi dasar calon nasabah.</p>
                  </div>
                </div>
                <div className="form-grid">
                  <label>
                    Nama lengkap
                    <input required name="nama_lengkap" placeholder="Masukkan nama lengkap" />
                  </label>
                  <label>
                    Kategori
                    <select
                      required
                      name="kategori"
                      value={category}
                      onChange={(event) => setCategory(event.target.value)}
                    >
                      <option value="" disabled>
                        Pilih kategori
                      </option>
                      <option>Mahasiswa</option>
                      <option>Dosen</option>
                      <option>Tenaga Kependidikan</option>
                      <option>Umum</option>
                    </select>
                  </label>
                  {category && (
                    <label>
                      {category === "Mahasiswa"
                        ? "NIM"
                        : category === "Umum"
                          ? "Nomor identitas"
                          : "NIP"}
                      <input
                        required
                        name="nim_nip_identitas"
                        inputMode="numeric"
                        placeholder={
                          category === "Mahasiswa"
                            ? "Masukkan NIM UINSA"
                            : category === "Umum"
                              ? "Masukkan nomor identitas"
                              : "Masukkan NIP"
                        }
                      />
                    </label>
                  )}
                  <label>
                    Email
                    <input required name="email" type="email" placeholder="nama@email.com" />
                  </label>
                  <label>
                    Nomor kontak
                    <input required name="no_hp" inputMode="tel" placeholder="08xxxxxxxxxx" />
                  </label>
                  <label>
                    Alamat
                    <textarea
                      required
                      name="alamat"
                      rows={3}
                      placeholder="Masukkan alamat lengkap"
                    />
                  </label>
                </div>
                <div className="form-section-title">
                  <span>2</span>
                  <div>
                    <h3>Kata sandi</h3>
                    <p>Siapkan akses akun dengan minimal 8 karakter.</p>
                  </div>
                </div>
                <div className="form-grid">
                  <label>
                    Kata sandi
                    <input
                      required
                      minLength={8}
                      name="password"
                      type="password"
                      placeholder="Minimal 8 karakter"
                      value={password}
                      onChange={(event) => {
                        setPassword(event.target.value);
                        setPasswordError("");
                      }}
                    />
                  </label>
                  <label>
                    Konfirmasi kata sandi
                    <input
                      required
                      minLength={8}
                      name="confirm_password"
                      type="password"
                      placeholder="Ulangi kata sandi"
                      value={confirmPassword}
                      className={passwordError ? "field-error" : ""}
                      onChange={(event) => {
                        setConfirmPassword(event.target.value);
                        setPasswordError("");
                      }}
                    />
                    {passwordError && <small className="field-error-text">{passwordError}</small>}
                  </label>
                </div>
                <div className="form-section-title">
                  <span>3</span>
                  <div>
                    <h3>Metode & bukti bayar</h3>
                    <p>Pilih Tunai di loket atau Transfer dengan bukti pembayaran.</p>
                  </div>
                </div>
                <div className="form-grid">
                  <label>
                    Metode pembayaran
                    <select
                      required
                      name="metode_pembayaran"
                      value={paymentMethod}
                      onChange={(event) => {
                        const val = event.target.value;
                        setPaymentMethod(val);
                        if (val === "Transfer") {
                          setShowTransferModal(true);
                        }
                      }}
                    >
                      <option value="" disabled>
                        Pilih metode
                      </option>
                      <option>Tunai di loket</option>
                      <option>Transfer</option>
                    </select>
                  </label>
                  {paymentMethod === "Transfer" && (
                    <div className="transfer-summary-box">
                      <div className="transfer-summary-info">
                        <div className="transfer-summary-badge">
                          {transferProof ? <CheckCircle2 size={16} /> : <Building2 size={16} />}
                          <span>
                            {transferProof
                              ? "Bukti Transfer Terlampir"
                              : "Menunggu Unggahan Bukti Transfer"}
                          </span>
                        </div>
                        <p>
                          BSI <strong>7123456789</strong> • Rp 10.000
                          {transferProof && ` • ${transferProof.name}`}
                        </p>
                      </div>
                      <button
                        type="button"
                        className="button button-secondary button-small"
                        onClick={() => setShowTransferModal(true)}
                      >
                        {transferProof ? "Lihat / Ganti Bukti" : "Unggah Bukti"}
                      </button>
                    </div>
                  )}
                </div>
                <label className="agreement">
                  <input type="checkbox" required />
                  Saya menyatakan data yang diisi benar dan siap mengikuti proses verifikasi.
                </label>
                {submitError && (
                  <p className="field-error-text" role="alert">
                    {submitError}
                  </p>
                )}
                <button
                  className="button button-primary button-large button-wide"
                  type="submit"
                  disabled={submitting}
                >
                  {submitting ? "Mengirim..." : "Kirim Pendaftaran"}{" "}
                  {!submitting && <ArrowRight size={18} />}
                </button>
              </form>
            )}
          </div>
        </div>
      </div>

      {showTransferModal && (
        <div
          className="modal-backdrop"
          role="presentation"
          onMouseDown={() => setShowTransferModal(false)}
        >
          <section
            className="auth-modal transfer-proof-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="transfer-modal-title"
            onMouseDown={(event) => event.stopPropagation()}
          >
            <button
              type="button"
              className="icon-button modal-close"
              onClick={() => setShowTransferModal(false)}
              aria-label="Tutup"
            >
              <X size={20} />
            </button>

            <div className="auth-heading">
              <span className="auth-icon">
                <Building2 size={21} />
              </span>
              <p className="eyebrow">Pembayaran Pendaftaran</p>
              <h2 id="transfer-modal-title">Transfer Rekening BSS</h2>
              <p>
                Silakan transfer biaya pendaftaran <strong>Rp 10.000</strong> ke nomor rekening BSS
                berikut:
              </p>
            </div>

            <div className="transfer-dest-card">
              <div className="dest-row">
                <div>
                  <span className="dest-bank">Bank Syariah Indonesia (BSI)</span>
                  <strong className="dest-account">7123456789</strong>
                  <small className="dest-holder">a.n. BSS UIN Sunan Ampel Surabaya</small>
                </div>
                <button
                  type="button"
                  className="button button-secondary dest-copy-button"
                  onClick={() => {
                    void navigator.clipboard?.writeText("7123456789");
                    setCopiedAccount(true);
                    setTimeout(() => setCopiedAccount(false), 2000);
                  }}
                >
                  {copiedAccount ? <CheckCircle2 size={16} /> : <Copy size={16} />}
                  {copiedAccount ? "Tersalin!" : "Salin Rekening"}
                </button>
              </div>
              <div className="dest-fee-tag">
                <span>Biaya pendaftaran:</span>
                <strong>Rp 10.000</strong>
              </div>
            </div>

            <div className="transfer-upload-section">
              <div className="transfer-upload-label">
                <strong>Unggah Bukti Transfer</strong>
                <small>Format: JPG, PNG, atau PDF (Maks. 2 MB)</small>
              </div>

              {transferProof ? (
                <div className="transfer-proof-preview">
                  {transferProof.type === "application/pdf" ? (
                    <div className="preview-image-wrap">
                      <ImageIcon size={36} />
                      <span>Dokumen PDF siap dilampirkan</span>
                    </div>
                  ) : (
                    <div className="preview-image-wrap">
                      <img src={transferProof.dataUrl} alt="Bukti Transfer" />
                    </div>
                  )}
                  <div className="preview-meta">
                    <div>
                      <strong>{transferProof.name}</strong>
                      <small>{transferProof.sizeText}</small>
                    </div>
                    <div className="preview-actions">
                      <label className="button button-secondary button-small cursor-pointer">
                        <input
                          type="file"
                          accept=".jpg,.jpeg,.png,.pdf"
                          className="hidden"
                          onChange={handleFileChange}
                        />
                        Ganti File
                      </label>
                      <button
                        type="button"
                        className="icon-button button-danger-icon"
                        onClick={() => setTransferProof(null)}
                        aria-label="Hapus foto"
                        title="Hapus foto"
                      >
                        <Trash2 size={16} />
                      </button>
                    </div>
                  </div>
                </div>
              ) : (
                <label className="transfer-dropzone cursor-pointer">
                  <input
                    type="file"
                    accept=".jpg,.jpeg,.png,.pdf"
                    className="hidden"
                    onChange={handleFileChange}
                  />
                  <span className="dropzone-icon">
                    <UploadCloud size={28} />
                  </span>
                  <strong>Pilih atau Tarik Bukti Transfer</strong>
                  <small>Ketuk untuk memilih JPG, PNG, atau PDF</small>
                </label>
              )}

              {transferError && <p className="field-error-text mt-2">{transferError}</p>}
            </div>

            <div className="modal-actions mt-5">
              <button
                type="button"
                className="button button-primary button-wide"
                onClick={() => {
                  if (!transferProof) {
                    setTransferError("Pilih atau unggah foto bukti transfer terlebih dahulu.");
                    return;
                  }
                  setTransferError("");
                  setShowTransferModal(false);
                }}
              >
                {transferProof ? "Konfirmasi Bukti Transfer" : "Tutup"}
              </button>
            </div>
          </section>
        </div>
      )}
    </main>
  );
}
