#!/usr/bin/env python3
"""Ekspor data dan hasil perhitungan acuan dari workbook Excel (.xlsx) ke JSON fixture."""

from __future__ import annotations

import json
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
            for cell in sheet_root.findall(f".//{{{NS_MAIN}}}c"):
                ref = cell.attrib.get("r", "")
                match = CELL_REF_RE.match(ref)
                if not match:
                    continue
                col_idx = col_to_index(match.group(1))
                row_idx = int(match.group(2))
                cell_type = cell.attrib.get("t", "")

                value: Any = None
                if cell_type == "inlineStr":
                    is_el = cell.find(f"{{{NS_MAIN}}}is")
                    if is_el is not None:
                        text = "".join(t.text or "" for t in is_el.iter(f"{{{NS_MAIN}}}t"))
                        value = text if text != "" else None
                elif cell_type == "str":
                    v_el = cell.find(f"{{{NS_MAIN}}}v")
                    if v_el is not None and v_el.text is not None:
                        value = v_el.text
                elif cell_type == "s":
                    v_el = cell.find(f"{{{NS_MAIN}}}v")
                    if v_el is not None and v_el.text is not None:
                        value = shared_strings[int(v_el.text)]
                elif cell_type == "b":
                    v_el = cell.find(f"{{{NS_MAIN}}}v")
                    if v_el is not None and v_el.text is not None:
                        value = v_el.text == "1"
                else:
                    v_el = cell.find(f"{{{NS_MAIN}}}v")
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

    alt_sheet = sheets["Alternatif"]
    krit_sheet = sheets["Kriteria_Pedoman"]
    dp_sheet = sheets["Data_Pendukung"]
    est_sheet = sheets["Estimasi_Biaya_Waktu"]
    bobot_sheet = sheets["Input_Bobot"]
    skor_sheet = sheets["Input_Skor"]
    matriks_sheet = sheets["Matriks_Keputusan"]
    topsis_sheet = sheets["TOPSIS_Hitung"]
    prioritas_sheet = sheets["Urutan_Prioritas"]
    sens_sheet = sheets["Sensitivitas"]
    rr_sheet = sheets["Rank_Reversal"]
    saw_sheet = sheets["Banding_SAW"]
    uji_sheet = sheets["Data_Uji_Validasi"]

    # Map flag khusus admin dari Data_Pendukung!A28:E32
    khusus_admin_map: dict[str, bool] = {}
    for r in range(28, 33):
        kode_alt = cell(dp_sheet, r, "A")
        ket = str(cell(dp_sheet, r, "E") or "").lower()
        khusus_admin_map[kode_alt] = "khusus admin" in ket

    # 1. Alternatif (A5:E9)
    alternatif = []
    for idx, r in enumerate(range(5, 10), start=1):
        kode = cell(alt_sheet, r, "A")
        alternatif.append({
            "kode": kode,
            "nama": cell(alt_sheet, r, "B"),
            "masalah_dasar": cell(alt_sheet, r, "C"),
            "pengguna_utama": cell(alt_sheet, r, "D"),
            "khusus_admin": khusus_admin_map.get(kode, False),
            "catatan": cell(alt_sheet, r, "E"),
            "urutan": idx,
        })

    # 2. Kriteria + Bobot + Pedoman Skor
    pedoman_col_map = {"C1": "B", "C2": "C", "C3": "D", "C6": "E"}
    kriteria = []
    for idx, r in enumerate(range(5, 11), start=1):
        kode = cell(krit_sheet, r, "A")
        pedoman = None
        if kode in pedoman_col_map:
            p_col = pedoman_col_map[kode]
            pedoman = {str(s): cell(krit_sheet, 13 + s, p_col) for s in range(1, 6)}

        kriteria.append({
            "kode": kode,
            "nama": cell(krit_sheet, r, "B"),
            "atribut": str(cell(krit_sheet, r, "C")).lower(),
            "bentuk_data": cell(krit_sheet, r, "D"),
            "sumber_penilai": cell(krit_sheet, r, "E"),
            "bobot": float(cell(bobot_sheet, r, "D")),
            "alasan_bobot": cell(bobot_sheet, r, "E"),
            "pedoman_skor": pedoman,
            "urutan": idx,
        })

    # 3. Estimasi Biaya & Waktu
    tugas = []
    urutan_per_alt: dict[str, int] = {}
    for r in range(13, 41):
        kode_alt = cell(est_sheet, r, "A")
        urutan_per_alt[kode_alt] = urutan_per_alt.get(kode_alt, 0) + 1
        tugas.append({
            "kode_alternatif": kode_alt,
            "nama_tugas": cell(est_sheet, r, "C"),
            "jam": float(cell(est_sheet, r, "D")),
            "urutan": urutan_per_alt[kode_alt],
        })

    estimasi_ringkasan = []
    for r in range(44, 49):
        estimasi_ringkasan.append({
            "kode": cell(est_sheet, r, "A"),
            "nama": cell(est_sheet, r, "B"),
            "total_jam": float(cell(est_sheet, r, "C")),
            "biaya_sdm": float(cell(est_sheet, r, "D")),
            "biaya_non_sdm": float(cell(est_sheet, r, "E")),
            "total_biaya_c4": float(cell(est_sheet, r, "F")),
            "waktu_c5": int(cell(est_sheet, r, "G")),
        })

    estimasi = {
        "parameter": {
            "tarif_per_jam": float(cell(est_sheet, 4, "B")),
            "kapasitas_tim_per_minggu": float(cell(est_sheet, 5, "B")),
            "ump_referensi": float(cell(est_sheet, 6, "B")),
            "jam_kerja_per_bulan": int(cell(est_sheet, 7, "B")),
            "tarif_setara_ump": float(cell(est_sheet, 8, "B")),
            "rasio_ump": float(cell(est_sheet, 9, "B")),
        },
        "tugas": tugas,
        "ringkasan": estimasi_ringkasan,
    }

    # 4. Input Skor (Input_Skor!A15:E34)
    input_skor = []
    for r in range(15, 35):
        krit_text = str(cell(skor_sheet, r, "B"))
        kode_krit = krit_text.split()[0]
        input_skor.append({
            "kode_alternatif": cell(skor_sheet, r, "A"),
            "kode_kriteria": kode_krit,
            "nilai": int(cell(skor_sheet, r, "C")),
            "sumber_penilai": cell(skor_sheet, r, "D"),
            "alasan": cell(skor_sheet, r, "E"),
        })

    # 5. Matriks Keputusan (Matriks_Keputusan!A5:H9)
    krit_codes = ["C1", "C2", "C3", "C4", "C5", "C6"]
    alt_codes = ["A1", "A2", "A3", "A4", "A5"]
    krit_cols = ["C", "D", "E", "F", "G", "H"]

    matriks_keputusan: dict[str, dict[str, float]] = {}
    for r in range(5, 10):
        kode_alt = cell(matriks_sheet, r, "A")
        matriks_keputusan[kode_alt] = {
            krit_codes[i]: float(cell(matriks_sheet, r, krit_cols[i]))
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

    # 7. Urutan Prioritas
    urutan_prioritas = {
        "anggaran_ilustrasi": float(cell(prioritas_sheet, 12, "C")),
        "rekomendasi": cell(prioritas_sheet, 11, "A"),
        "baris": [
            {
                "peringkat": int(cell(prioritas_sheet, r, "A")),
                "kode": cell(prioritas_sheet, r, "B"),
                "nama": cell(prioritas_sheet, r, "C"),
                "d_plus": float(cell(prioritas_sheet, r, "D")),
                "d_minus": float(cell(prioritas_sheet, r, "E")),
                "v": float(cell(prioritas_sheet, r, "F")),
                "biaya": float(cell(prioritas_sheet, r, "G")),
                "waktu": int(cell(prioritas_sheet, r, "H")),
                "biaya_kumulatif": float(cell(prioritas_sheet, r, "I")),
                "muat_anggaran": cell(prioritas_sheet, r, "J") == "Ya",
            }
            for r in range(5, 10)
        ],
    }

    # 8. Sensitivitas
    alt_cols_sens = ["C", "D", "E", "F", "G"]
    skenario_list = []
    for idx in range(7):
        row_b = 6 + idx
        kode_sk = cell(sens_sheet, row_b, "A")
        perubahan = None
        jumlah_berubah = None
        if idx > 0:
            row_chg = 55 + idx
            perubahan = {
                alt_codes[a_i]: int(cell(sens_sheet, row_chg, alt_cols_sens[a_i]))
                for a_i in range(5)
            }
            jumlah_berubah = int(cell(sens_sheet, row_chg, "H"))

        skenario_list.append({
            "kode": kode_sk,
            "deskripsi": cell(sens_sheet, row_b, "B"),
            "bobot_map": {krit_codes[i]: int(cell(sens_sheet, row_b, krit_cols[i])) for i in range(6)},
            "d_plus": {alt_codes[i]: float(cell(sens_sheet, 16 + idx, alt_cols_sens[i])) for i in range(5)},
            "d_minus": {alt_codes[i]: float(cell(sens_sheet, 26 + idx, alt_cols_sens[i])) for i in range(5)},
            "v": {alt_codes[i]: float(cell(sens_sheet, 36 + idx, alt_cols_sens[i])) for i in range(5)},
            "peringkat": {alt_codes[i]: int(cell(sens_sheet, 46 + idx, alt_cols_sens[i])) for i in range(5)},
            "peringkat_1": cell(sens_sheet, 46 + idx, "H"),
            "perubahan": perubahan,
            "jumlah_berubah": jumlah_berubah,
        })

    oat_baris = []
    for r in range(66, 102):
        oat_baris.append({
            "kriteria": cell(sens_sheet, r, "A"),
            "delta": float(cell(sens_sheet, r, "B")),
            "w": row_krit_map(sens_sheet, r),
            "v": {
                alt_codes[i]: float(cell(sens_sheet, r, col))
                for i, col in enumerate(["I", "J", "K", "L", "M"])
            },
            "peringkat": {
                alt_codes[i]: int(cell(sens_sheet, r, col))
                for i, col in enumerate(["N", "O", "P", "Q", "R"])
            },
            "peringkat_1": cell(sens_sheet, r, "S"),
            "jumlah_berubah": int(cell(sens_sheet, r, "T")),
        })

    sensitivitas = {
        "skenario": skenario_list,
        "oat": {
            "baris": oat_baris,
            "ringkasan": {
                "uji_peringkat_1_berubah": int(cell(sens_sheet, 104, "E")),
                "uji_urutan_berubah": int(cell(sens_sheet, 105, "E")),
                "jumlah_uji": int(cell(sens_sheet, 106, "E")),
            },
        },
    }

    # 9. Rank Reversal
    rr_ringkasan = []
    for r in range(6, 11):
        rr_ringkasan.append({
            "alternatif_dihapus": cell(rr_sheet, r, "A"),
            "peringkat_baru": {
                alt_codes[i]: (None if cell(rr_sheet, r, col) == "-" else int(cell(rr_sheet, r, col)))
                for i, col in enumerate(["B", "C", "D", "E", "F"])
            },
            "acuan": {
                alt_codes[i]: (None if cell(rr_sheet, r, col) == "-" else int(cell(rr_sheet, r, col)))
                for i, col in enumerate(["H", "I", "J", "K", "L"])
            },
            "status": cell(rr_sheet, r, "N"),
        })

    rr_blok = []
    for idx, start_row in enumerate([16, 26, 36, 46, 56]):
        dihapus = alt_codes[idx]
        r_mat: dict[str, dict[str, float]] = {}
        d_plus_b: dict[str, float] = {}
        d_minus_b: dict[str, float] = {}
        v_b: dict[str, float] = {}
        peringkat_b: dict[str, int] = {}

        for offset in range(4):
            row_idx = start_row + offset
            kode_alt = cell(rr_sheet, row_idx, "A")
            r_mat[kode_alt] = row_krit_map(rr_sheet, row_idx)
            d_plus_b[kode_alt] = float(cell(rr_sheet, row_idx, "I"))
            d_minus_b[kode_alt] = float(cell(rr_sheet, row_idx, "J"))
            v_b[kode_alt] = float(cell(rr_sheet, row_idx, "K"))
            peringkat_b[kode_alt] = int(cell(rr_sheet, row_idx, "L"))

        rr_blok.append({
            "alternatif_dihapus": dihapus,
            "r": r_mat,
            "r_plus": row_krit_map(rr_sheet, start_row + 4),
            "r_minus": row_krit_map(rr_sheet, start_row + 5),
            "d_plus": d_plus_b,
            "d_minus": d_minus_b,
            "v": v_b,
            "peringkat": peringkat_b,
        })

    rank_reversal = {
        "ringkasan": rr_ringkasan,
        "blok": rr_blok,
    }

    # 10. Banding SAW
    banding_saw = {
        "normalisasi": {
            alt_codes[idx]: row_krit_map(saw_sheet, 11 + idx)
            for idx in range(5)
        },
        "perbandingan": [
            {
                "kode": cell(saw_sheet, r, "A"),
                "v_saw": float(cell(saw_sheet, r, "C")),
                "peringkat_saw": int(cell(saw_sheet, r, "D")),
                "v_topsis": float(cell(saw_sheet, r, "E")),
                "peringkat_topsis": int(cell(saw_sheet, r, "F")),
                "selisih_peringkat": int(cell(saw_sheet, r, "G")),
                "keterangan": cell(saw_sheet, r, "H"),
            }
            for r in range(19, 24)
        ],
    }

    # 11. Data Uji Validasi (24 kasus)
    uji_bobot = []
    for r in range(6, 12):
        uji_bobot.append({
            "kasus": cell(uji_sheet, r, "A"),
            "masalah": cell(uji_sheet, r, "B"),
            "bobot": {krit_codes[i]: cell(uji_sheet, r, krit_cols[i]) for i in range(6)},
            "hasil_diharapkan": cell(uji_sheet, r, "K"),
        })

    uji_nilai = []
    for r in range(16, 30):
        uji_nilai.append({
            "kasus": cell(uji_sheet, r, "A"),
            "masalah": cell(uji_sheet, r, "B"),
            "jenis": cell(uji_sheet, r, "C"),
            "nilai_input": cell(uji_sheet, r, "D"),
            "hasil_diharapkan": cell(uji_sheet, r, "F"),
        })

    uji_topsis = []
    for r in range(34, 38):
        uji_topsis.append({
            "kasus": cell(uji_sheet, r, "A"),
            "masalah": cell(uji_sheet, r, "B"),
            "nilai_kolom": [cell(uji_sheet, r, col) for col in ["C", "D", "E", "F", "G"]],
            "hasil_diharapkan": cell(uji_sheet, r, "J"),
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
        "data_uji_validasi": data_uji_validasi,
    }


def main() -> int:
    default_xlsx = Path(__file__).resolve().parents[2] / "resources" / "Perhitungan_TOPSIS_Ira_Stationery_v2.xlsx"
    xlsx_path = Path(sys.argv[1]).resolve() if len(sys.argv) > 1 else default_xlsx
    out_path = Path(__file__).resolve().parents[1] / "tests" / "Fixtures" / "workbook_v2_expected.json"

    if not xlsx_path.exists():
        print(f"File workbook tidak ditemukan: {xlsx_path}", file=sys.stderr)
        return 1

    out_path.parent.mkdir(parents=True, exist_ok=True)
    payload = export_fixture(xlsx_path)
    out_path.write_text(json.dumps(payload, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")

    print(
        f"Berhasil ekspor fixture ke {out_path} | "
        f"alt={len(payload['alternatif'])}, krit={len(payload['kriteria'])}, "
        f"tugas={len(payload['estimasi']['tugas'])}, skor={len(payload['input_skor'])}, "
        f"skenario={len(payload['sensitivitas']['skenario'])}, oat={len(payload['sensitivitas']['oat']['baris'])}, "
        f"rr_blok={len(payload['rank_reversal']['blok'])}, saw={len(payload['banding_saw']['perbandingan'])}, "
        f"uji_validasi={len(payload['data_uji_validasi']['bobot']) + len(payload['data_uji_validasi']['nilai']) + len(payload['data_uji_validasi']['topsis'])}"
    )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
