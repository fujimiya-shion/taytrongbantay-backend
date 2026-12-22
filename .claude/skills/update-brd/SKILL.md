---
name: update-brd
description: Cập nhật BRD Word (docs/BRD_TayTrongBanTay_Phase1.docx) của TayTrongBanTay lên phiên bản mới bằng pandoc — đổi docx sang Markdown, sửa đúng mục (yêu cầu mới, luật, quyết định đã chốt 7.1, câu hỏi mở 7.2, lộ trình 7.3), tăng số phiên bản và ghi Lịch sử phiên bản kèm issue liên quan, rồi xuất lại docx giữ style gốc. Dùng sau plan-issues / create-issue khi nghiệp vụ thay đổi, khi một Decision được chốt, hoặc khi được yêu cầu "cập nhật BRD", "thêm vào BRD", "BRD version mới".
argument-hint: <nội dung thay đổi | đường dẫn plan.result.json> [số phiên bản nếu muốn chỉ định]
---

# Cập nhật BRD lên phiên bản mới

Tham số nhận được: `$ARGUMENTS`
Script: `B=.claude/skills/update-brd/scripts/brd_docx.py` (cần `pandoc` ≥ 3; kiểm tra `pandoc --version`).
File: `docs/BRD_TayTrongBanTay_Phase1.docx` — giữ nguyên tên file, lịch sử nằm trong git và bảng "Lịch sử phiên bản".

## 1. Chuẩn bị
1. Branch: không sửa trên `main` / `develop`. Đang ở branch của việc liên quan (vd branch plan) thì dùng tiếp; không thì
   `git switch -c docs/brd-v<phiên bản> --no-track origin/develop` (working tree phải sạch).
2. Đổi sang Markdown vào thư mục tạm (scratchpad của session):
   ```bash
   python3 $B to-md docs/BRD_TayTrongBanTay_Phase1.docx <tmp>/brd.md
   cp <tmp>/brd.md <tmp>/brd.orig.md
   ```
3. Đầu vào thay đổi: mô tả của người dùng, và/hoặc `plan.result.json` của plan-issues (key → số issue, title) + `plan.json` / `bodies/`
   để biết Story, AC, Decision nào mới.

## 2. Sửa Markdown
Chỉ sửa `<tmp>/brd.md` bằng Edit, thay đổi nhỏ nhất có thể, giữ giọng văn hiện có:
- Tiếng Việt, câu ngắn; thuật ngữ của BRD: **ACHD** (Anh Chị Hướng Dẫn), **Thiếu niên**, **Khách**, **Admin**, Hội thánh; bảng pipe; checkbox `- [ ]`.
- Không đổi số mục 1–7 đã có (issue đang tham chiếu "BRD section x"). Mục con mới thêm cuối mục cha (vd `**4.6. ...**`).

| Thay đổi | Nơi sửa |
|---|---|
| Vai trò, quyền | Mục 2 (bảng phân quyền) |
| Đăng ký, tài khoản | Mục 3 |
| Game, phòng chơi | Mục 4 |
| Màn hình quản trị Filament | Mục 5 |
| Dữ liệu, yêu cầu phi chức năng | Mục 6 |
| Quyết định PO đã chốt | 7.1: thêm dòng `\| <số tiếp> \| <vấn đề> \| <quyết định> (DEC-NN) \|`; bỏ câu hỏi tương ứng khỏi 7.2 |
| Câu hỏi mở mới (Decision mới) | 7.2: `- [ ] **<chủ đề> (DEC-NN):** <câu hỏi>` |
| Đổi lộ trình / phạm vi | 7.3 và "Trong / Ngoài phạm vi" ở mục 1 |

Yêu cầu chi tiết (AC, endpoint) nằm trong issue, không chép vào BRD. BRD ghi nghiệp vụ và luật; có thể ghi `(US-NN.MM)` cuối dòng để truy vết.
Cập nhật câu tóm tắt đầu mục 7 nếu số quyết định / câu hỏi mở thay đổi.

## 3. Phiên bản
- Đọc phiên bản hiện tại ở dòng thứ hai (`<ngày> · @<tác giả> · Phiên bản X.Y`). Chưa có → coi là `1.0`.
- Tăng: thêm/đổi yêu cầu, quyết định, câu hỏi → `X.(Y+1)`; đổi phạm vi giai đoạn hoặc viết lại lớn → `(X+1).0`.
  Người dùng chỉ định số thì dùng số đó.
- Dòng thứ hai: `<ngày hôm nay, dạng "Dec 23, 2026"> · @<tác giả gốc> · Phiên bản X.Y` (giữ tác giả gốc).
- Bảng **Lịch sử phiên bản** ngay sau dòng thứ hai, trước `## 1. Tổng quan`. Chưa có thì tạo, kèm dòng 1.0 cho bản gốc:
  ```markdown
  ## Lịch sử phiên bản

  | Phiên bản | Ngày | Người cập nhật | Nội dung thay đổi | Issue |
  |----|----|----|----|----|
  | 1.0 | Nov 23, 2026 | @Tin Y | Bản đầu tiên | – |
  | 1.1 | Dec 23, 2026 | <git config user.name> | Mục 4: thêm ...; 7.2: thêm DEC-16 | #201 (EPIC-11), #202–#205 |
  ```
  Dòng mới nhất ở cuối. "Nội dung thay đổi" liệt kê theo mục; cột Issue ghi Epic/Story/Decision (không cần liệt kê Task).

## 4. Xuất lại Word và kiểm tra
```bash
diff -u <tmp>/brd.orig.md <tmp>/brd.md                         # đưa diff này cho người dùng xem
python3 $B to-docx <tmp>/brd.md docs/BRD_TayTrongBanTay_Phase1.docx  # reference-doc = chính file cũ, giữ style
python3 $B check docs/BRD_TayTrongBanTay_Phase1.docx <tmp>/brd.md     # phải báo khớp
```
- `to-docx` giữ font/heading/khổ giấy của file cũ, bảng dùng style `TableGrid` như bản gốc. Không giữ được: comment, tracked changes,
  định dạng tay ngoài style (màu chữ riêng một ô...). File gốc có comment (`grep -c w:comment` trong `word/document.xml` > 0) → báo người dùng trước khi ghi đè.
- Ghi đè chỉ sau khi người dùng đồng ý diff (trừ khi đã nói "cập nhật luôn"). Bản cũ vẫn lấy lại được bằng `git checkout -- docs/BRD_TayTrongBanTay_Phase1.docx`.

## 5. Sau khi cập nhật
- Decision đã chốt: tick `- [x] BRD updated` trong issue DEC (`gh issue edit` body), bỏ label `needs decision` ở issue bị ảnh hưởng nếu người dùng đồng ý.
- Báo: phiên bản mới, các mục đã sửa, diff tóm tắt. Không commit nếu không được yêu cầu; commit thì
  `docs(brd): v<X.Y> – <tóm tắt> ` trên branch hiện tại.
