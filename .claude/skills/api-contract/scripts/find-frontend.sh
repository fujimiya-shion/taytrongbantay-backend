#!/usr/bin/env bash
# In ra đường dẫn tuyệt đối của repo frontend (taytrongbantay-frontend) trên máy này.
# Không tìm thấy: exit 1, in lý do ra stderr.
#
#   FE=$(bash .claude/skills/api-contract/scripts/find-frontend.sh) || echo "không có FE"
#
# Thứ tự tìm:
#   1. Biến môi trường TTBT_FRONTEND_DIR (đặt khi repo nằm chỗ lạ)
#   2. <repo backend>/../../NextJS/taytrongbantay-frontend   (bố cục máy gốc: Workspace/{Laravel,NextJS}/...)
#   3. <repo backend>/../taytrongbantay-frontend             (hai repo nằm cạnh nhau)
#   4. Tìm thư mục tên taytrongbantay-frontend trong $HOME (sâu tối đa 6 cấp, bỏ qua node_modules, vendor, .cache...)
# Thư mục hợp lệ: có package.json với "name": "taytrongbantay-frontend", hoặc git remote trỏ tới repo taytrongbantay-frontend.

set -u
NAME="taytrongbantay-frontend"

is_frontend() {
    local dir="$1"
    [ -d "$dir" ] || return 1
    if [ -f "$dir/package.json" ] && grep -q "\"name\"[[:space:]]*:[[:space:]]*\"$NAME\"" "$dir/package.json"; then
        return 0
    fi
    git -C "$dir" remote -v 2>/dev/null | grep -q "/$NAME\(\.git\)\?[[:space:]]"
}

found() {
    (cd "$1" && pwd -P)
    exit 0
}

if [ -n "${TTBT_FRONTEND_DIR:-}" ]; then
    if is_frontend "$TTBT_FRONTEND_DIR"; then found "$TTBT_FRONTEND_DIR"; fi
    echo "TTBT_FRONTEND_DIR=$TTBT_FRONTEND_DIR không phải repo $NAME, tìm tiếp..." >&2
fi

ROOT=$(git -C "$(dirname "$0")" rev-parse --show-toplevel 2>/dev/null || pwd)
for candidate in "$ROOT/../../NextJS/$NAME" "$ROOT/../$NAME"; do
    if is_frontend "$candidate"; then found "$candidate"; fi
done

while IFS= read -r dir; do
    if is_frontend "$dir"; then found "$dir"; fi
done < <(find "$HOME" -maxdepth 6 \
    \( -name node_modules -o -name vendor -o -name .cache -o -name .git -o -name Library -o -name .Trash -o -name snap \) -prune \
    -o -type d -name "$NAME" -print 2>/dev/null)

echo "Không tìm thấy repo $NAME trên máy này (đặt TTBT_FRONTEND_DIR=<đường dẫn> nếu repo nằm ngoài \$HOME)." >&2
exit 1
