#!/bin/sh
# UI 静态检查：提交前拦住两类真问题。
#   1. 用了没定义的 CSS 变量（今天 --color-text-secondary 就是这样静默失效的）
#   2. 硬编码的字号 / 圆角（皮肤改令牌时这些不会跟，只警告不拦）
# 退出码 1 = 有必须修的问题。

set -u
cd "$(dirname "$0")/.." || exit 1

CSS_DIR=public/css
ALLOW=scripts/ui-check.allow
fail=0

defined=$(grep -ho -- '--[a-zA-Z0-9_-]*[[:space:]]*:' "$CSS_DIR"/*.css 2>/dev/null | tr -d ':' | sed 's/[[:space:]]//g' | sort -u)

allow_list=""
if [ -f "$ALLOW" ]; then
    allow_list=$(grep -v '^[[:space:]]*#' "$ALLOW" | sed 's/[[:space:]]//g' | grep -v '^$' | sort -u)
fi

undefined=$(for f in "$CSS_DIR"/*.css; do
    # var(--x) 后面紧跟逗号表示有兜底值，可以放过
    grep -o -- 'var(--[a-zA-Z0-9_-]*[[:space:]]*)' "$f" 2>/dev/null | sed 's/var(//; s/[[:space:]]*)//'
done | sort -u | while read -r v; do
    [ -z "$v" ] && continue
    if ! printf '%s\n' "$defined" | grep -qx -- "$v"; then
        if [ -n "$allow_list" ] && printf '%s\n' "$allow_list" | grep -qx -- "$v"; then
            continue
        fi
        echo "$v"
    fi
done)

if [ -n "$undefined" ]; then
    echo "ui-check: 未定义的 CSS 变量（没有兜底值）:" >&2
    printf '%s\n' "$undefined" | sed 's/^/  /' >&2
    fail=1
fi

# 硬编码字号 / 圆角：只提示，不拦
hardcoded=$(grep -c 'font-size:[[:space:]]*[0-9.]*px\|border-radius:[[:space:]]*[0-9.]*px' "$CSS_DIR"/*.css 2>/dev/null | grep -v ':0$' || true)
if [ -n "$hardcoded" ]; then
    echo "ui-check: 还有硬编码的字号 / 圆角（改用 var(--text-*) / var(--radius-*)）:" >&2
    printf '%s\n' "$hardcoded" | sed 's/^/  /' >&2
fi

[ "$fail" -eq 0 ] && echo "ui-check: ok"
exit "$fail"
