/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

// 天空背景不进 HTML：等页面 load 之后再取静态片段，插到 body 最前面。
(function () {
    'use strict';

    var current = document.currentScript;
    var source = (current && current.getAttribute('data-src')) || '/assets/site-sky.html';
    var requested = false;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function inject() {
        if (requested || !document.body || document.querySelector('.site-sky')) {
            return;
        }
        requested = true;

        if (!window.fetch) {
            return;
        }

        window.fetch(source, { credentials: 'same-origin' }).then(function (response) {
            return response.ok ? response.text() : '';
        }).then(function (html) {
            if (!html || document.querySelector('.site-sky')) {
                return;
            }

            var template = document.createElement('template');
            template.innerHTML = html.trim();
            var node = template.content.firstElementChild;
            if (!node) {
                return;
            }

            if (!reduceMotion) {
                node.style.opacity = '0';
                node.style.transition = 'opacity .5s ease';
            }

            document.body.insertBefore(node, document.body.firstChild);

            if (!reduceMotion) {
                window.requestAnimationFrame(function () {
                    node.style.opacity = '';
                });
            }
        }).catch(function () {
        });
    }

    function schedule() {
        if (window.requestIdleCallback) {
            window.requestIdleCallback(inject, { timeout: 1500 });
        } else {
            window.setTimeout(inject, 120);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', schedule, { once: true });
    } else {
        schedule();
    }
})();
