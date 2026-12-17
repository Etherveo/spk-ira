import json
import math
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
OUT_PATH = ROOT / "tests" / "Fixtures" / "contoh_ira_5kriteria_expected.json"

ALTERNATIF = [
    {
        "kode": "A1",
        "nama": "Pengingat jadwal pengambilan",
        "catatan": "Pengingat melalui WhatsApp memakai layanan pengiriman pihak ketiga.",
        "urutan": 1,
    },
    {
        "kode": "A2",
        "nama": "Notifikasi stok menipis untuk admin",
        "catatan": "Peringatan internal di panel admin tanpa menyentuh transaksi pelanggan.",
        "urutan": 2,
    },
    {
        "kode": "A3",
        "nama": "Harga grosir (rim dan karton)",
        "catatan": "Mengubah logika perhitungan harga dan keranjang transaksi.",
        "urutan": 3,
    },
    {
        "kode": "A4",
        "nama": "Laporan penjualan otomatis",
        "catatan": "Membaca dan merangkum riwayat transaksi menjadi laporan berkala.",
        "urutan": 4,
    },
    {
        "kode": "A5",
        "nama": "Rating dan ulasan produk",
        "catatan": "Menampilkan masukan pelanggan di halaman produk dengan moderasi admin.",
        "urutan": 5,
    },
]

# Pada arah Opsi 2, semua kolom sudah bernilai 5 = paling baik dan 1 = paling buruk.
# atribut_konsep mencatat sifat konseptual (benefit/cost), sedangkan atribut hitung efektif adalah benefit
# agar tidak terjadi pembalikan cost ganda saat dihitung di TOPSIS maupun Excel.
KRITERIA = [
    {"kode": "C1", "nama": "Manfaat", "atribut": "benefit", "atribut_konsep": "benefit", "jumlah_opsi": 5, "bobot": 25.0, "urutan": 1},
    {"kode": "C2", "nama": "Urgensi", "atribut": "benefit", "atribut_konsep": "benefit", "jumlah_opsi": 5, "bobot": 30.0, "urutan": 2},
    {"kode": "C3", "nama": "Biaya", "atribut": "benefit", "atribut_konsep": "cost", "jumlah_opsi": 5, "bobot": 25.0, "urutan": 3},
    {"kode": "C4", "nama": "Waktu", "atribut": "benefit", "atribut_konsep": "cost", "jumlah_opsi": 5, "bobot": 10.0, "urutan": 4},
    {"kode": "C5", "nama": "Risiko", "atribut": "benefit", "atribut_konsep": "cost", "jumlah_opsi": 5, "bobot": 10.0, "urutan": 5},
]

MATRIKS_X = {
    "A1": {"C1": 4, "C2": 4, "C3": 4, "C4": 4, "C5": 3},
    "A2": {"C1": 4, "C2": 3, "C3": 4, "C4": 4, "C5": 4},
    "A3": {"C1": 5, "C2": 3, "C3": 3, "C4": 3, "C5": 1},
    "A4": {"C1": 3, "C2": 3, "C3": 1, "C4": 2, "C5": 4},
    "A5": {"C1": 3, "C2": 2, "C3": 3, "C4": 3, "C5": 3},
}

DELTAS = [-0.50, -0.25, -0.10, 0.10, 0.25, 0.50]


def hitung_topsis(alts, krits, x_mat):
    alt_codes = [a["kode"] for a in alts]
    sum_sq = {k["kode"]: sum(float(x_mat[a][k["kode"]]) ** 2 for a in alt_codes) for k in krits}
    divisor = {k_code: math.sqrt(val) for k_code, val in sum_sq.items()}
    r_mat = {a: {k["kode"]: float(x_mat[a][k["kode"]]) / divisor[k["kode"]] for k in krits} for a in alt_codes}
    w = {k["kode"]: float(k["bobot"]) / 100.0 for k in krits}
    y_mat = {a: {k["kode"]: w[k["kode"]] * r_mat[a][k["kode"]] for k in krits} for a in alt_codes}

    a_plus = {}
    a_minus = {}
    for k in krits:
        kc = k["kode"]
        col = [y_mat[a][kc] for a in alt_codes]
        if k["atribut"] == "benefit":
            a_plus[kc] = max(col)
            a_minus[kc] = min(col)
        else:
            a_plus[kc] = min(col)
            a_minus[kc] = max(col)

    d_plus = {}
    d_minus = {}
    v = {}
    for a in alt_codes:
        dp = math.sqrt(sum((y_mat[a][k["kode"]] - a_plus[k["kode"]]) ** 2 for k in krits))
        dm = math.sqrt(sum((y_mat[a][k["kode"]] - a_minus[k["kode"]]) ** 2 for k in krits))
        d_plus[a] = dp
        d_minus[a] = dm
        v[a] = dm / (dp + dm) if (dp + dm) > 0 else 0.0

    eps = 1e-12
    peringkat = {}
    for a in alt_codes:
        peringkat[a] = 1 + sum(1 for other in alt_codes if v[other] > v[a] + eps)

    sorted_codes = sorted(alt_codes, key=lambda a: (-v[a], next(i for i, item in enumerate(alts) if item["kode"] == a)))
    urutan_unik = {code: idx + 1 for idx, code in enumerate(sorted_codes)}

    prioritas = [
        {
            "peringkat": peringkat[code],
            "urutan_unik": idx + 1,
            "kode": code,
            "d_plus": d_plus[code],
            "d_minus": d_minus[code],
            "v": v[code],
        }
        for idx, code in enumerate(sorted_codes)
    ]

    return {
        "bobot_w": w,
        "sum_sq": sum_sq,
        "divisor": divisor,
        "r": r_mat,
        "y": y_mat,
        "a_plus": a_plus,
        "a_minus": a_minus,
        "d_plus": d_plus,
        "d_minus": d_minus,
        "v": v,
        "peringkat": peringkat,
        "urutan_unik": urutan_unik,
        "urutan_prioritas": prioritas,
    }


def hitung_oat(alts, krits, x_mat, base_res):
    alt_codes = [a["kode"] for a in alts]
    total_asli = sum(k["bobot"] for k in krits)
    juara_dasar = [a for a in alt_codes if base_res["peringkat"][a] == 1]
    pemenang_dasar = juara_dasar[0] if len(juara_dasar) == 1 else "seri"

    baris = []
    uji_p1 = 0
    uji_urutan = 0
    for kt in krits:
        kc_target = kt["kode"]
        b_target = kt["bobot"]
        for d in DELTAS:
            total_baru = total_asli + (b_target * d)
            krits_baru = []
            for k in krits:
                faktor = (1.0 + d) if k["kode"] == kc_target else 1.0
                b_norm = ((k["bobot"] * faktor) / total_baru) * 100.0 if total_baru > 0 else 0.0
                krits_baru.append({**k, "bobot": b_norm})
            res = hitung_topsis(alts, krits_baru, x_mat)
            juara = [a for a in alt_codes if res["peringkat"][a] == 1]
            p1 = juara[0] if len(juara) == 1 else "seri"
            jumlah_berubah = sum(1 for a in alt_codes if res["peringkat"][a] != base_res["peringkat"][a])
            if p1 != pemenang_dasar:
                uji_p1 += 1
            if jumlah_berubah > 0:
                uji_urutan += 1
            baris.append({
                "kriteria": kc_target,
                "delta": d,
                "v": res["v"],
                "peringkat": res["peringkat"],
                "peringkat_1": p1,
                "jumlah_berubah": jumlah_berubah,
            })

    return {
        "baris": baris,
        "ringkasan": {
            "jumlah_uji": len(baris),
            "uji_peringkat_1_berubah": uji_p1,
            "uji_urutan_berubah": uji_urutan,
        },
    }


def hitung_rank_reversal(alts, krits, x_mat, base_res):
    blok = []
    for dropped in alts:
        sub_alts = [a for a in alts if a["kode"] != dropped["kode"]]
        sub_x = {a["kode"]: x_mat[a["kode"]] for a in sub_alts}
        sub_res = hitung_topsis(sub_alts, krits, sub_x)
        berubah = False
        for item in sub_alts:
            kc = item["kode"]
            acuan_rank = base_res["peringkat"][kc] - (1 if base_res["peringkat"][dropped["kode"]] < base_res["peringkat"][kc] else 0)
            acuan_unik = base_res["urutan_unik"][kc] - (1 if base_res["urutan_unik"][dropped["kode"]] < base_res["urutan_unik"][kc] else 0)
            if sub_res["peringkat"][kc] != acuan_rank or sub_res["urutan_unik"][kc] != acuan_unik:
                berubah = True
        blok.append({
            "alternatif_dihapus": dropped["kode"],
            "status": "Berubah" if berubah else "Tetap",
            "v": sub_res["v"],
            "peringkat": sub_res["peringkat"],
        })
    return blok


def hitung_saw(alts, krits, x_mat, base_res):
    alt_codes = [a["kode"] for a in alts]
    norm = {a: {} for a in alt_codes}
    for k in krits:
        kc = k["kode"]
        col = [float(x_mat[a][kc]) for a in alt_codes]
        max_v = max(col)
        min_v = min(col)
        for a in alt_codes:
            xv = float(x_mat[a][kc])
            if k["atribut"] == "benefit":
                norm[a][kc] = xv / max_v if max_v > 0 else 0.0
            else:
                norm[a][kc] = min_v / xv if xv > 0 and min_v > 0 else 0.0

    v_saw = {a: sum((k["bobot"] / 100.0) * norm[a][k["kode"]] for k in krits) for a in alt_codes}
    eps = 1e-12
    rank_saw = {a: 1 + sum(1 for o in alt_codes if v_saw[o] > v_saw[a] + eps) for a in alt_codes}
    jumlah_berbeda = sum(1 for a in alt_codes if rank_saw[a] != base_res["peringkat"][a])
    return {
        "v_saw": v_saw,
        "peringkat_saw": rank_saw,
        "jumlah_berbeda": jumlah_berbeda,
    }


def main():
    base_res = hitung_topsis(ALTERNATIF, KRITERIA, MATRIKS_X)
    oat = hitung_oat(ALTERNATIF, KRITERIA, MATRIKS_X, base_res)
    rr = hitung_rank_reversal(ALTERNATIF, KRITERIA, MATRIKS_X, base_res)
    saw = hitung_saw(ALTERNATIF, KRITERIA, MATRIKS_X, base_res)

    payload = {
        "sumber": "Contoh Ira Stationery 5 Kriteria (Arah Opsi 2: Skor 5 Terbaik di Benefit & Cost, Bobot 25/30/25/10/10)",
        "alternatif": ALTERNATIF,
        "kriteria": KRITERIA,
        "matriks_x": MATRIKS_X,
        "topsis": base_res,
        "oat": oat,
        "rank_reversal": rr,
        "saw": saw,
    }
    OUT_PATH.write_text(json.dumps(payload, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print(f"Wrote {OUT_PATH}")


if __name__ == "__main__":
    main()
