#!/usr/bin/env python3
"""Chuyển BRD Word ⇄ Markdown bằng pandoc, giữ style của file gốc.

    brd_docx.py to-md   docs/BRD_TayTrongBanTay_Phase1.docx  /tmp/brd/brd.md
    brd_docx.py to-docx /tmp/brd/brd.md  docs/BRD_TayTrongBanTay_Phase1.docx  [--reference old.docx]
    brd_docx.py check   docs/BRD_TayTrongBanTay_Phase1.docx  /tmp/brd/brd.md   # docx có khớp md không

- Markdown là GFM (bảng pipe, checkbox `- [ ]`), không ngắt dòng (--wrap=none) để diff dễ đọc.
- to-docx dùng chính file docx hiện tại làm --reference-doc (font, heading, màu, khổ giấy giữ nguyên),
  rồi đổi style bảng của pandoc ("Table") về "TableGrid" như bản gốc, và cập nhật title/revision trong docProps.
- Ghi đè file đích qua file tạm: lỗi giữa chừng thì file cũ còn nguyên.
"""

from __future__ import annotations

import argparse
import re
import shutil
import subprocess
import sys
import tempfile
import zipfile
from pathlib import Path


def pandoc(*args: str) -> None:
    if shutil.which("pandoc") is None:
        sys.exit("Không thấy pandoc. Cài: sudo dnf install pandoc | sudo apt install pandoc | brew install pandoc")
    proc = subprocess.run(["pandoc", *args], capture_output=True, text=True)
    if proc.returncode != 0:
        sys.exit(f"pandoc lỗi:\n{proc.stderr}")
    if proc.stderr.strip():
        print(proc.stderr.strip(), file=sys.stderr)


def to_md(docx: Path, md: Path) -> None:
    md.parent.mkdir(parents=True, exist_ok=True)
    pandoc(str(docx), "-f", "docx", "-t", "gfm", "--wrap=none", "-o", str(md))
    print(f"✓ {docx} → {md}")


def _patch_docx(path: Path, table_style: str, title: str | None) -> None:
    tmp = path.with_suffix(".patch.docx")
    with zipfile.ZipFile(path) as src, zipfile.ZipFile(tmp, "w", zipfile.ZIP_DEFLATED) as dst:
        styles = src.read("word/styles.xml").decode("utf-8") if "word/styles.xml" in src.namelist() else ""
        has_style = f'w:styleId="{table_style}"' in styles
        for info in src.infolist():
            data = src.read(info.filename)
            if info.filename == "word/document.xml" and has_style:
                data = data.decode("utf-8").replace('<w:tblStyle w:val="Table"', f'<w:tblStyle w:val="{table_style}"').encode()
            if info.filename == "docProps/core.xml" and title:
                xml = data.decode("utf-8")
                xml = re.sub(r"<dc:title>.*?</dc:title>", f"<dc:title>{title}</dc:title>", xml, flags=re.S)
                data = xml.encode()
            dst.writestr(info, data)
    tmp.replace(path)


def to_docx(md: Path, docx: Path, reference: Path | None, table_style: str) -> None:
    reference = reference or (docx if docx.exists() else None)
    title_match = re.search(r"^# (.+)$", md.read_text(encoding="utf-8"), re.M)
    with tempfile.TemporaryDirectory() as tmpdir:
        out = Path(tmpdir) / "out.docx"
        args = [str(md), "-f", "gfm", "-t", "docx", "-o", str(out)]
        if reference:
            # Copy reference ra chỗ khác: pandoc đọc reference trong lúc ta sắp ghi đè chính file đó.
            ref_copy = Path(tmpdir) / "reference.docx"
            shutil.copy(reference, ref_copy)
            args += ["--reference-doc", str(ref_copy)]
        pandoc(*args)
        _patch_docx(out, table_style, title_match.group(1).strip() if title_match else None)
        docx.parent.mkdir(parents=True, exist_ok=True)
        shutil.move(str(out), docx)
    print(f"✓ {md} → {docx}" + (f" (reference: {reference.name})" if reference else ""))


def check(docx: Path, md: Path) -> None:
    with tempfile.TemporaryDirectory() as tmpdir:
        back = Path(tmpdir) / "back.md"
        norm = Path(tmpdir) / "norm.md"
        pandoc(str(docx), "-f", "docx", "-t", "gfm", "--wrap=none", "-o", str(back))
        # Chuẩn hoá markdown viết tay qua pandoc (căn cột bảng, escape `#`...) để chỉ so nội dung.
        pandoc(str(md), "-f", "gfm", "-t", "gfm", "--wrap=none", "-o", str(norm))
        a = norm.read_text(encoding="utf-8").strip().splitlines()
        b = back.read_text(encoding="utf-8").strip().splitlines()
    if a == b:
        print("✓ docx khớp markdown (round-trip không mất nội dung)")
        return
    import difflib

    print("✗ docx KHÔNG khớp markdown:")
    sys.stdout.writelines(l + "\n" for l in list(difflib.unified_diff(a, b, "markdown", "docx→md", lineterm=""))[:80])
    sys.exit(1)


def main() -> None:
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = ap.add_subparsers(dest="cmd", required=True)
    a = sub.add_parser("to-md")
    a.add_argument("docx", type=Path)
    a.add_argument("md", type=Path)
    b = sub.add_parser("to-docx")
    b.add_argument("md", type=Path)
    b.add_argument("docx", type=Path)
    b.add_argument("--reference", type=Path, help="docx lấy style (mặc định: chính file đích nếu đã có)")
    b.add_argument("--table-style", default="TableGrid")
    c = sub.add_parser("check")
    c.add_argument("docx", type=Path)
    c.add_argument("md", type=Path)
    args = ap.parse_args()
    if args.cmd == "to-md":
        to_md(args.docx, args.md)
    elif args.cmd == "to-docx":
        to_docx(args.md, args.docx, args.reference, args.table_style)
    else:
        check(args.docx, args.md)


if __name__ == "__main__":
    main()
