/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

// Nomen 2027 皮肤自己的交互：外观菜单、星空开关、顶栏标题。2026 不加载这个文件。
(function () {
    function skyOff() {
        var root = document.documentElement;
        var sky = root.getAttribute('data-sky');
        return sky === 'off' || (!sky && root.getAttribute('data-theme') === 'light');
    }

    function sync() {
        var theme = document.documentElement.getAttribute('data-theme');
        document.querySelectorAll('[data-theme-value]').forEach(function (btn) {
            var on = btn.getAttribute('data-theme-value') === theme;
            btn.classList.toggle('active', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        document.querySelectorAll('[data-sky-toggle]').forEach(function (input) {
            input.checked = !skyOff();
        });
    }

    function setTheme(theme) {
        if (theme !== 'light' && theme !== 'dark') return;
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
        sync();
    }

    function setSky(on) {
        localStorage.setItem('sky', on ? 'on' : 'off');
        document.documentElement.setAttribute('data-sky', on ? 'on' : 'off');
        sync();
    }

    function closeMenus() {
        document.querySelectorAll('details.n-menu[open]').forEach(function (menu) {
            menu.removeAttribute('open');
        });
    }

    function headerTitle() {
        var slot = document.querySelector('[data-header-title]');
        var heading = document.querySelector('main h1');
        if (!slot || !heading) return;
        slot.textContent = heading.textContent.trim();
        if (!window.IntersectionObserver) return;
        new IntersectionObserver(function (entries) {
            document.body.classList.toggle('is-header-stuck', !entries[0].isIntersecting);
        }, { rootMargin: '-64px 0px 0px 0px' }).observe(heading);
    }

    document.addEventListener('click', function (event) {
        var themeBtn = event.target.closest('[data-theme-value]');
        if (themeBtn) setTheme(themeBtn.getAttribute('data-theme-value'));
        if (!event.target.closest('details.n-menu')) closeMenus();
    });

    document.addEventListener('change', function (event) {
        if (event.target.matches('[data-sky-toggle]')) setSky(event.target.checked);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeMenus();
    });

    document.addEventListener('DOMContentLoaded', function () {
        sync();
        headerTitle();
        window.addEventListener('nomen:app-ready', headerTitle, { once: true });
        setTimeout(headerTitle, 600);
    });
})();
