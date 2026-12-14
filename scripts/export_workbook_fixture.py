#!/usr/bin/env python3
"""Ekspor data dan hasil perhitungan acuan dari workbook Excel v3 (.xlsx) ke JSON fixture."""

from __future__ import annotations

import json
import os
import re
import sys
import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path
from typing import Any

NS_MAIN = "http://schemas.openxmlformats.org/spreadsheetml/2006/main"
NS_REL = "http://schemas.openxmlformats.org/officeDocument/2006/relationships"
CELL_REF_RE = re.compile(r"^([A-Z]+)(\d+)$")


def col_to_index(col: str) -> int:
    idx = 0
    for ch in col:
        idx = idx * 26 + (ord(ch) - ord("A") + 1)
    return idx


def parse_number(raw: str) -> int | float:
    val = float(raw)
    if val.is_integer() and "." not in raw and "e" not in raw.lower():
        return int(val)
    return val


def load_workbook_sheets(xlsx_path: Path) -> dict[str, dict[tuple[int, int], Any]]:
    with zipfile.ZipFile(xlsx_path, "r") as zf:
        shared_strings: list[str] = []
        if "xl/sharedStrings.xml" in zf.namelist():
            ss_root = ET.fromstring(zf.read("xl/sharedStrings.xml"))
            for si in ss_root.findall(f"{{{NS_MAIN}}}si"):
                parts = [t.text or "" for t in si.iter(f"{{{NS_MAIN}}}t")]
                shared_strings.append("".join(parts))

        rels_root = ET.fromstring(zf.read("xl/_rels/workbook.xml.rels"))
        rel_map: dict[str, str] = {}
        for rel in rels_root:
            rid = rel.attrib["Id"]
            target = rel.attrib["Target"].lstrip("/")
            if not target.startswith("xl/"):
                target = f"xl/{target}"
            rel_map[rid] = target

        wb_root = ET.fromstring(zf.read("xl/workbook.xml"))
        sheets: dict[str, dict[tuple[int, int], Any]] = {}

        for sheet_el in wb_root.findall(f".//{{{NS_MAIN}}}sheet"):
            name = sheet_el.attrib["name"]
            rid = sheet_el.attrib[f"{{{NS_REL}}}id"]
            sheet_xml_path = rel_map[rid]
            sheet_root = ET.fromstring(zf.read(sheet_xml_path))

            cells: dict[tuple[int, int], Any] = {}
            for cell_el in sheet_root.findall(f".//{{{NS_MAIN}}}c"):
                ref = cell_el.attrib.get("r", "")
                match = CELL_REF_RE.match(ref)
                if not match:
                    continue
                col_idx = col_to_index(match.group(1))
                row_idx = int(match.group(2))
                cell_type = cell_el.attrib.get("t", "")

                value: Any = None
                if cell_type == "inlineStr":
                    is_el = cell_el.find(f"{{{NS_MAIN}}}is")
                    if is_el is not None:
                        text = "".join(t.text or "" for t in is_el.iter(f"{{{NS_MAIN}}}t"))
                        value = text if text != "" else None
                elif cell_type == "str":
                    v_el = cell_el.find(f"{{{NS_MAIN}}}v")
                    if v_el is not None and v_el.text is not None:
                        value = v_el.text
                elif cell_type == "s":
                    v_el = cell_el.find(f"{{{NS_MAIN}}}v")
                    if v_el is not None and v_el.text is not None:
                        value = shared_strings[int(v_el.text)]
                elif cell_type == "b":
                    v_el = cell_el.find(f"{{{NS_MAIN}}}v")
                    if v_el is not None and v_el.text is not None:
                        value = v_el.text == "1"
                else:
                    v_el = cell_el.find(f"{{{NS_MAIN}}}v")
                    if v_el is not None and v_el.text is not None:
                        value = parse_number(v_el.text)

                if value is not None:
                    cells[(row_idx, col_idx)] = value

            sheets[name] = cells

        return sheets


def cell(sheet: dict[tuple[int, int], Any], row: int, col: int | str) -> Any:
    col_idx = col_to_index(col) if isinstance(col, str) else col
    return sheet.get((row, col_idx))


def export_fixture(xlsx_path: Path) -> dict[str, Any]:
    sheets = load_workbook_sheets(xlsx_path)

    required_sheets = ["Panduan", "Data", "Kriteria", "Alternatif", "TOPSIS", "Hasil", "Uji", "Validasi"]
    missing = [s for s in required_sheets if s not in sheets]
    if missing:
        raise ValueError(f"Workbook tidak memiliki sheet v3 lengkap. Hilang: {', '.join(missing)}")

    data_sheet = sheets["Data"]
    krit_sheet = sheets["Kriteria"]
    alt_sheet = sheets["Alternatif"]
    topsis_sheet = sheets["TOPSIS"]
    hasil_sheet = sheets["Hasil"]
    uji_sheet = sheets["Uji"]
    val_sheet = sheets["Validasi"]

    # Map flag khusus admin dari Data!A34:E38
    khusus_admin_map: dict[str, bool] = {}
    for r in range(34, 39):
        kode_alt = cell(data_sheet, r, "A")
        ket = str(cell(data_sheet, r, "E") or "").lower()
        khusus_admin_map[kode_alt] = "khusus admin" in ket

    # 1. Alternatif (Alternatif!A6:J10)
    alternatif = []
    for idx, r in enumerate(range(6, 11), start=1):
        kode = cell(alt_sheet, r, "A")
        alternatif.append({
            "kode": kode,
            "nama": cell(alt_sheet, r, "B"),
            "masalah_dasar": cell(alt_sheet, r, "C"),
            "pengguna_utama": cell(alt_sheet, r, "I"),
            "khusus_admin": khusus_admin_map.get(kode, False),
            "catatan": cell(alt_sheet, r, "J"),
            "urutan": idx,
        })

    # 2. Kriteria + Bobot + Pedoman Skor (Kriteria!A6:G11 & B17:G21)
    pedoman_col_map = {"C1": "B", "C2": "C", "C3": "E", "C6": "G"}
    kriteria = []
    for idx, r in enumerate(range(6, 12), start=1):
        kode = cell(krit_sheet, r, "A")
        pedoman = None
        if kode in pedoman_col_map:
            p_col = pedoman_col_map[kode]
            pedoman = {str(s): cell(krit_sheet, 16 + s, p_col) for s in range(1, 6)}

        kriteria.append({
            "kode": kode,
            "nama": cell(krit_sheet, r, "B"),
            "atribut": str(cell(krit_sheet, r, "C")).lower(),
            "bentuk_data": cell(krit_sheet, r, "D"),
            "sumber_penilai": cell(krit_sheet, r, "F"),
            "bobot": float(cell(krit_sheet, r, "E")),
            "alasan_bobot": cell(krit_sheet, r, "G"),
            "pedoman_skor": pedoman,
            "urutan": idx,
        })

    # 3. Estimasi Biaya & Waktu (Alternatif!C23:C28, A32:G36, A42:H69)
    tugas = []
    urutan_per_alt: dict[str, int] = {}
    for r in range(42, 70):
        kode_alt = cell(alt_sheet, r, "A")
        urutan_per_alt[kode_alt] = urutan_per_alt.get(kode_alt, 0) + 1
        tugas.append({
            "kode_alternatif": kode_alt,
            "nama_tugas": cell(alt_sheet, r, "C"),
            "jam": float(cell(alt_sheet, r, "H")),
            "urutan": urutan_per_alt[kode_alt],
        })

    estimasi_ringkasan = []
    for r in range(32, 37):
        estimasi_ringkasan.append({
            "kode": cell(alt_sheet, r, "A"),
            "nama": cell(alt_sheet, r, "B"),
            "total_jam": float(cell(alt_sheet, r, "C")),
            "biaya_sdm": float(cell(alt_sheet, r, "D")),
            "biaya_non_sdm": float(cell(alt_sheet, r, "E")),
            "total_biaya_c4": float(cell(alt_sheet, r, "F")),
            "waktu_c5": int(cell(alt_sheet, r, "G")),
        })

    estimasi = {
        "parameter": {
            "tarif_per_jam": float(cell(alt_sheet, 23, "C")),
            "kapasitas_tim_per_minggu": float(cell(alt_sheet, 24, "C")),
            "ump_referensi": float(cell(alt_sheet, 25, "C")),
            "jam_kerja_per_bulan": int(cell(alt_sheet, 26, "C")),
            "tarif_setara_ump": float(cell(alt_sheet, 27, "C")),
            "rasio_ump": float(cell(alt_sheet, 28, "C")),
        },
        "tugas": tugas,
        "ringkasan": estimasi_ringkasan,
    }

    # 4. Input Skor (Alternatif!A73:F92)
    input_skor = []
    for r in range(73, 93):
        krit_text = str(cell(alt_sheet, r, "B"))
        kode_krit = krit_text.split()[0]
        input_skor.append({
            "kode_alternatif": cell(alt_sheet, r, "A"),
            "kode_kriteria": kode_krit,
            "nilai": int(cell(alt_sheet, r, "C")),
            "sumber_penilai": cell(alt_sheet, r, "D"),
            "alasan": cell(alt_sheet, r, "F"),
        })

    # 5. Matriks Keputusan (TOPSIS!A11:H15)
    krit_codes = ["C1", "C2", "C3", "C4", "C5", "C6"]
    alt_codes = ["A1", "A2", "A3", "A4", "A5"]
    krit_cols = ["C", "D", "E", "F", "G", "H"]

    matriks_keputusan: dict[str, dict[str, float]] = {}
    for r in range(11, 16):
        kode_alt = cell(topsis_sheet, r, "A")
        matriks_keputusan[kode_alt] = {
            krit_codes[i]: float(cell(topsis_sheet, r, krit_cols[i]))
            for i in range(6)
        }

    # 6. TOPSIS Hitung
    def row_krit_map(sheet: dict[tuple[int, int], Any], row: int) -> dict[str, float]:
        return {krit_codes[i]: float(cell(sheet, row, krit_cols[i])) for i in range(6)}

    topsis = {
        "bobot_w": row_krit_map(topsis_sheet, 6),
        "sum_sq": row_krit_map(topsis_sheet, 16),
        "divisor": row_krit_map(topsis_sheet, 17),
        "r": {alt_codes[idx]: row_krit_map(topsis_sheet, 21 + idx) for idx in range(5)},
        "y": {alt_codes[idx]: row_krit_map(topsis_sheet, 29 + idx) for idx in range(5)},
        "a_plus": row_krit_map(topsis_sheet, 37),
        "a_minus": row_krit_map(topsis_sheet, 38),
        "sq_diff_plus": {
            alt_codes[idx]: {
                **row_krit_map(topsis_sheet, 42 + idx),
                "total": float(cell(topsis_sheet, 42 + idx, "I")),
            }
            for idx in range(5)
        },
        "sq_diff_minus": {
            alt_codes[idx]: {
                **row_krit_map(topsis_sheet, 50 + idx),
                "total": float(cell(topsis_sheet, 50 + idx, "I")),
            }
            for idx in range(5)
        },
        "d_plus": {alt_codes[idx]: float(cell(topsis_sheet, 58 + idx, "C")) for idx in range(5)},
        "d_minus": {alt_codes[idx]: float(cell(topsis_sheet, 58 + idx, "D")) for idx in range(5)},
        "v": {alt_codes[idx]: float(cell(topsis_sheet, 58 + idx, "E")) for idx in range(5)},
        "peringkat": {alt_codes[idx]: int(cell(topsis_sheet, 58 + idx, "F")) for idx in range(5)},
        "urutan_unik": {alt_codes[idx]: int(cell(topsis_sheet, 58 + idx, "G")) for idx in range(5)},
        "r_plus": row_krit_map(topsis_sheet, 67),
        "r_minus": row_krit_map(topsis_sheet, 68),
    }

    # 7. Hasil Urutan Prioritas (Hasil!A5:J9, A11, C12)
    urutan_prioritas = {
        "anggaran_ilustrasi": float(cell(hasil_sheet, 12, "C")),
        "rekomendasi": cell(hasil_sheet, 11, "A"),
        "baris": [
            {
                "peringkat": int(cell(hasil_sheet, r, "A")),
                "kode": cell(hasil_sheet, r, "B"),
                "nama": cell(hasil_sheet, r, "C"),
                "d_plus": float(cell(hasil_sheet, r, "D")),
                "d_minus": float(cell(hasil_sheet, r, "E")),
                "v": float(cell(hasil_sheet, r, "F")),
                "biaya": float(cell(hasil_sheet, r, "G")),
                "waktu": int(cell(hasil_sheet, r, "H")),
                "biaya_kumulatif": float(cell(hasil_sheet, r, "I")),
                "muat_anggaran": cell(hasil_sheet, r, "J") == "Ya",
            }
            for r in range(5, 10)
        ],
    }

    # 8. Uji Sensitivitas (Uji!A6:H12 & Uji!A16:N22 & Uji!A27:T62)
    v_cols_uji = ["C", "D", "E", "F", "G"]
    rank_cols_uji = ["I", "J", "K", "L", "M"]
    skenario_list = []
    for idx in range(7):
        row_b = 6 + idx
        row_res = 16 + idx
        kode_sk = cell(uji_sheet, row_b, "A")
        jumlah_berubah = int(cell(uji_sheet, row_res, "N")) if idx > 0 else None

        skenario_list.append({
            "kode": kode_sk,
            "deskripsi": cell(uji_sheet, row_b, "B"),
            "bobot_map": {krit_codes[i]: int(cell(uji_sheet, row_b, krit_cols[i])) for i in range(6)},
            "d_plus": None,
            "d_minus": None,
            "v": {alt_codes[i]: float(cell(uji_sheet, row_res, v_cols_uji[i])) for i in range(5)},
            "peringkat": {alt_codes[i]: int(cell(uji_sheet, row_res, rank_cols_uji[i])) for i in range(5)},
            "peringkat_1": cell(uji_sheet, row_res, "H"),
            "perubahan": None,
            "jumlah_berubah": jumlah_berubah,
        })

    oat_baris = []
    for r in range(27, 63):
        oat_baris.append({
            "kriteria": cell(uji_sheet, r, "A"),
            "delta": float(cell(uji_sheet, r, "B")),
            "w": row_krit_map(uji_sheet, r),
            "v": {
                alt_codes[i]: float(cell(uji_sheet, r, col))
                for i, col in enumerate(["I", "J", "K", "L", "M"])
            },
            "peringkat": {
                alt_codes[i]: int(cell(uji_sheet, r, col))
                for i, col in enumerate(["N", "O", "P", "Q", "R"])
            },
            "peringkat_1": cell(uji_sheet, r, "S"),
            "jumlah_berubah": int(cell(uji_sheet, r, "T")),
        })

    sensitivitas = {
        "skenario": skenario_list,
        "oat": {
            "baris": oat_baris,
            "ringkasan": {
                "uji_peringkat_1_berubah": int(cell(uji_sheet, 65, "E")),
                "uji_urutan_berubah": int(cell(uji_sheet, 66, "E")),
                "jumlah_uji": int(cell(uji_sheet, 67, "E")),
            },
        },
    }

    # 9. Banding SAW (Uji!A71:H75 & Uji!A79:H83)
    banding_saw = {
        "normalisasi": {
            alt_codes[idx]: row_krit_map(uji_sheet, 71 + idx)
            for idx in range(5)
        },
        "perbandingan": [
            {
                "kode": cell(uji_sheet, r, "A"),
                "v_saw": float(cell(uji_sheet, r, "C")),
                "peringkat_saw": int(cell(uji_sheet, r, "D")),
                "v_topsis": float(cell(uji_sheet, r, "E")),
                "peringkat_topsis": int(cell(uji_sheet, r, "F")),
                "selisih_peringkat": int(cell(uji_sheet, r, "G")),
                "keterangan": cell(uji_sheet, r, "H"),
            }
            for r in range(79, 84)
        ],
    }

    # 10. Rank Reversal (Uji!A88:N92 & 5 blok mulai baris 97, 107, 117, 127, 137)
    rr_ringkasan = []
    for r in range(88, 93):
        rr_ringkasan.append({
            "alternatif_dihapus": cell(uji_sheet, r, "A"),
            "peringkat_baru": {
                alt_codes[i]: (None if cell(uji_sheet, r, col) == "-" else int(cell(uji_sheet, r, col)))
                for i, col in enumerate(["B", "C", "D", "E", "F"])
            },
            "acuan": {
                alt_codes[i]: (None if cell(uji_sheet, r, col) == "-" else int(cell(uji_sheet, r, col)))
                for i, col in enumerate(["H", "I", "J", "K", "L"])
            },
            "status": cell(uji_sheet, r, "N"),
        })

    rr_blok = []
    for idx, start_row in enumerate([97, 107, 117, 127, 137]):
        dihapus = alt_codes[idx]
        r_mat: dict[str, dict[str, float]] = {}
        d_plus_b: dict[str, float] = {}
        d_minus_b: dict[str, float] = {}
        v_b: dict[str, float] = {}
        peringkat_b: dict[str, int] = {}

        for offset in range(4):
            row_idx = start_row + offset
            kode_alt = cell(uji_sheet, row_idx, "A")
            r_mat[kode_alt] = row_krit_map(uji_sheet, row_idx)
            d_plus_b[kode_alt] = float(cell(uji_sheet, row_idx, "I"))
            d_minus_b[kode_alt] = float(cell(uji_sheet, row_idx, "J"))
            v_b[kode_alt] = float(cell(uji_sheet, row_idx, "K"))
            peringkat_b[kode_alt] = int(cell(uji_sheet, row_idx, "L"))

        rr_blok.append({
            "alternatif_dihapus": dihapus,
            "r": r_mat,
            "r_plus": row_krit_map(uji_sheet, start_row + 4),
            "r_minus": row_krit_map(uji_sheet, start_row + 5),
            "d_plus": d_plus_b,
            "d_minus": d_minus_b,
            "v": v_b,
            "peringkat": peringkat_b,
        })

    rank_reversal = {
        "ringkasan": rr_ringkasan,
        "blok": rr_blok,
    }

    # 11. Validasi (12 pemeriksaan di A6:C17 & 24 kasus uji bermasalah)
    validasi_pemeriksaan = [
        {
            "no": int(cell(val_sheet, r, "A")),
            "pemeriksaan": cell(val_sheet, r, "B"),
            "status": cell(val_sheet, r, "C"),
        }
        for r in range(6, 18)
    ]

    uji_bobot = []
    for r in range(24, 30):
        uji_bobot.append({
            "kasus": cell(val_sheet, r, "A"),
            "masalah": cell(val_sheet, r, "B"),
            "bobot": {krit_codes[i]: cell(val_sheet, r, krit_cols[i]) for i in range(6)},
            "hasil_diharapkan": cell(val_sheet, r, "K"),
        })

    uji_nilai = []
    for r in range(34, 48):
        uji_nilai.append({
            "kasus": cell(val_sheet, r, "A"),
            "masalah": cell(val_sheet, r, "B"),
            "jenis": cell(val_sheet, r, "C"),
            "nilai_input": cell(val_sheet, r, "D"),
            "hasil_diharapkan": cell(val_sheet, r, "J"),
        })

    uji_topsis = []
    for r in range(52, 56):
        uji_topsis.append({
            "kasus": cell(val_sheet, r, "A"),
            "masalah": cell(val_sheet, r, "B"),
            "nilai_kolom": [cell(val_sheet, r, col) for col in ["C", "D", "E", "F", "G"]],
            "hasil_diharapkan": cell(val_sheet, r, "J"),
        })

    data_uji_validasi = {
        "bobot": uji_bobot,
        "nilai": uji_nilai,
        "topsis": uji_topsis,
    }

    return {
        "sumber_workbook": xlsx_path.name,
        "alternatif": alternatif,
        "kriteria": kriteria,
        "estimasi": estimasi,
        "input_skor": input_skor,
        "matriks_keputusan": matriks_keputusan,
        "topsis": topsis,
        "urutan_prioritas": urutan_prioritas,
        "sensitivitas": sensitivitas,
        "rank_reversal": rank_reversal,
        "banding_saw": banding_saw,
        "validasi_pemeriksaan": validasi_pemeriksaan,
        "data_uji_validasi": data_uji_validasi,
    }


def main() -> int:
    raw_path = sys.argv[1] if len(sys.argv) > 1 else os.environ.get("SPK_WORKBOOK_PATH", "")
    if not raw_path.strip():
        print(
            "Penggunaan: python scripts/export_workbook_fixture.py <path-ke-workbook.xlsx> [output.json]\n"
            "Atau isi variabel lingkungan SPK_WORKBOOK_PATH.",
            file=sys.stderr,
        )
        return 1

    xlsx_path = Path(raw_path).expanduser().resolve()
    if not xlsx_path.is_file():
        print(f"Berkas workbook tidak ditemukan: {xlsx_path}", file=sys.stderr)
        return 1

    out_path = (
        Path(sys.argv[2]).expanduser().resolve()
        if len(sys.argv) > 2
        else Path(__file__).resolve().parents[1] / "tests" / "Fixtures" / "workbook_v3_expected.json"
    )

    out_path.parent.mkdir(parents=True, exist_ok=True)
    payload = export_fixture(xlsx_path)
    out_path.write_text(json.dumps(payload, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")

    print(
        f"Berhasil ekspor fixture v3 ke {out_path} | "
        f"alt={len(payload['alternatif'])}, krit={len(payload['kriteria'])}, "
        f"tugas={len(payload['estimasi']['tugas'])}, skor={len(payload['input_skor'])}, "
        f"skenario={len(payload['sensitivitas']['skenario'])}, oat={len(payload['sensitivitas']['oat']['baris'])}, "
        f"rr_blok={len(payload['rank_reversal']['blok'])}, saw={len(payload['banding_saw']['perbandingan'])}, "
        f"validasi_checks={len(payload['validasi_pemeriksaan'])}, "
        f"uji_validasi={len(payload['data_uji_validasi']['bobot']) + len(payload['data_uji_validasi']['nilai']) + len(payload['data_uji_validasi']['topsis'])}"
    )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
