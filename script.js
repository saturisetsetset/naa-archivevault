/**
 * NAA ArchiveVault by Faa
 * Vanilla JavaScript (no libraries): header + mobile nav, scroll reveal,
 * animated counters, form helpers, image upload dropzone, lightbox, toasts.
 * Everything degrades gracefully when JavaScript is disabled.
 */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function ready(fn) {
        if (document.readyState !== 'loading') { fn(); }
        else { document.addEventListener('DOMContentLoaded', fn); }
    }

    /* ---------- Toast ---------- */
    var toastTimer = null;
    function showToast(message) {
        var toast = document.getElementById('toast');
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.classList.remove('is-visible'); }, 2600);
    }

    /** Small helper: temporary inline error message after a form. */
    function showInlineMessage(form, message) {
        var next = form.nextElementSibling;
        if (next && next.classList.contains('js-inline-error')) {
            next.textContent = message;
            return;
        }
        var msg = document.createElement('p');
        msg.className = 'form-error js-inline-error';
        msg.setAttribute('role', 'alert');
        msg.textContent = message;
        form.insertAdjacentElement('afterend', msg);
    }

    function formatSize(bytes) {
        if (bytes < 1024 * 1024) { return Math.max(1, Math.round(bytes / 1024)) + ' KB'; }
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    ready(function () {

        /* ---------- Header: subtle border once the page scrolls ---------- */
        var header = document.getElementById('siteHeader');
        if (header) {
            var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        }

        /* ---------- Mobile navigation ---------- */
        var navToggle = document.getElementById('navToggle');
        var primaryNav = document.getElementById('primaryNav');
        if (navToggle && primaryNav) {
            var setNav = function (open) {
                primaryNav.classList.toggle('is-open', open);
                navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            };
            navToggle.addEventListener('click', function (e) {
                e.stopPropagation();
                setNav(!primaryNav.classList.contains('is-open'));
            });
            document.addEventListener('click', function (e) {
                if (!primaryNav.contains(e.target)) { setNav(false); }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') { setNav(false); }
            });
        }

        /* ---------- Scroll reveal ---------- */
        var revealEls = [].slice.call(document.querySelectorAll('[data-reveal]'));
        var revealNow = function (el) {
            el.classList.add('is-visible');
            var step = parseFloat(el.style.getPropertyValue('--i')) || 0;
            // Once the entrance has finished, drop the attribute so it does not
            // interfere with hover transitions on cards.
            setTimeout(function () { el.removeAttribute('data-reveal'); }, 1000 + step * 70);
        };
        if ('IntersectionObserver' in window && !reduceMotion) {
            var revealIO = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        revealNow(entry.target);
                        revealIO.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 });
            revealEls.forEach(function (el) { revealIO.observe(el); });
        } else {
            revealEls.forEach(revealNow);
        }

        /* ---------- Animated counters ---------- */
        var counters = [].slice.call(document.querySelectorAll('[data-count]'));
        var runCounter = function (el) {
            var target = parseInt(el.getAttribute('data-count'), 10) || 0;
            if (reduceMotion || target === 0) { el.textContent = target; return; }
            var duration = 1200, start = null;
            var step = function (ts) {
                if (start === null) { start = ts; }
                var p = Math.min((ts - start) / duration, 1);
                el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
                if (p < 1) { requestAnimationFrame(step); }
            };
            requestAnimationFrame(step);
        };
        if ('IntersectionObserver' in window && !reduceMotion) {
            var countIO = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        runCounter(entry.target);
                        countIO.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.4 });
            counters.forEach(function (el) { el.textContent = '0'; countIO.observe(el); });
        }

        /* ---------- Search forms: require a keyword ---------- */
        document.querySelectorAll('.search-pill').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                var input = form.querySelector('input[name="q"]');
                if (input && input.value.trim() === '') {
                    e.preventDefault();
                    input.focus();
                    form.style.animation = 'none';
                    void form.offsetWidth;
                    form.style.animation = 'shake 0.35s';
                    showInlineMessage(form, 'Please enter a keyword.');
                }
            });
        });

        /* ---------- Filters: auto-apply when a select changes ---------- */
        document.querySelectorAll('.filter-panel select, select[data-autosubmit]').forEach(function (select) {
            select.addEventListener('change', function () {
                if (select.form) { select.form.submit(); }
            });
        });

        /* ---------- Delete confirmation safety net ---------- */
        document.querySelectorAll('.confirm-actions').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (!window.confirm('Are you sure you want to delete this archive? This cannot be undone.')) {
                    e.preventDefault();
                }
            });
        });

        /* ---------- Admin record form ---------- */
        var recordForm = document.querySelector('.record-form');
        if (recordForm) {
            recordForm.addEventListener('submit', function (e) {
                var first = null;
                recordForm.querySelectorAll('[required]').forEach(function (field) {
                    var empty = field.value.trim() === '';
                    var wrap = field.closest('.field');
                    if (wrap) { wrap.classList.toggle('has-error', empty); }
                    if (empty && !first) { first = field; }
                });
                if (first) {
                    e.preventDefault();
                    first.focus();
                    first.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
                    showToast('Please fill in all required fields.');
                    return;
                }
                var btn = recordForm.querySelector('button[type="submit"]');
                if (btn) {
                    btn.setAttribute('data-label', btn.textContent);
                    btn.textContent = 'Saving…';
                    btn.style.pointerEvents = 'none';
                }
            });
            recordForm.addEventListener('input', function (e) {
                var wrap = e.target.closest ? e.target.closest('.field') : null;
                if (wrap) { wrap.classList.remove('has-error'); }
            });
            // Restore the button if the user comes back with the browser's back button.
            window.addEventListener('pageshow', function () {
                var btn = recordForm.querySelector('button[type="submit"]');
                if (btn && btn.getAttribute('data-label')) {
                    btn.textContent = btn.getAttribute('data-label');
                    btn.style.pointerEvents = '';
                }
            });
        }

        /* ---------- Character counter ---------- */
        document.querySelectorAll('textarea[data-counter]').forEach(function (area) {
            var out = document.querySelector('[data-counter-for="' + area.id + '"]');
            if (!out) return;
            var update = function () { out.textContent = area.value.length; };
            area.addEventListener('input', update);
            update();
        });

        /* ---------- Success notice: auto-dismiss ---------- */
        var notice = document.querySelector('.notice-success');
        if (notice) {
            setTimeout(function () {
                notice.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                notice.style.opacity = '0';
                notice.style.transform = 'translateY(-8px)';
                setTimeout(function () { notice.remove(); }, 450);
            }, 4200);
        }

        /* ---------- Image upload dropzone ---------- */
        document.querySelectorAll('[data-dropzone]').forEach(function (zone) {
            var input     = zone.querySelector('input[type="file"]');
            var emptyView = zone.querySelector('.dropzone-empty');
            var preview   = zone.querySelector('.dropzone-preview');
            var img       = preview.querySelector('img');
            var nameEl    = zone.querySelector('.dz-name');
            var sizeEl    = zone.querySelector('.dz-size');
            var removeBtn = zone.querySelector('.dz-remove');
            var errEl     = zone.parentNode.querySelector('.dropzone-error');
            var removeFlag = document.getElementById('removeImage');
            var current   = zone.getAttribute('data-current') || '';
            var MAX_BYTES = 5 * 1024 * 1024;
            var TYPES     = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            var mode      = 'none';   // none | current | new
            var objectUrl = null;

            function setError(msg) { errEl.textContent = msg || ''; errEl.hidden = !msg; }

            function show(nextMode, src, name, size) {
                mode = nextMode;
                if (nextMode === 'none') {
                    preview.hidden = true;
                    emptyView.hidden = false;
                    zone.classList.remove('has-file');
                    img.removeAttribute('src');
                    return;
                }
                img.src = src;
                nameEl.textContent = name;
                sizeEl.textContent = size;
                emptyView.hidden = true;
                preview.hidden = false;
                zone.classList.add('has-file');
            }

            function releaseUrl() {
                if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
            }

            function acceptFile(file) {
                setError('');
                if (TYPES.indexOf(file.type) === -1) {
                    setError('Only JPG, PNG, WebP or GIF images are allowed.');
                    input.value = '';
                    return;
                }
                if (file.size > MAX_BYTES) {
                    setError('That image is ' + formatSize(file.size) + ' — please choose a file under 5 MB.');
                    input.value = '';
                    return;
                }
                releaseUrl();
                objectUrl = URL.createObjectURL(file);
                if (removeFlag) { removeFlag.value = '0'; }
                show('new', objectUrl, file.name, formatSize(file.size));
            }

            // Existing image (edit form)
            if (current) { show('current', current, 'Current image', 'Saved with this record'); }

            input.addEventListener('change', function () {
                if (input.files && input.files[0]) { acceptFile(input.files[0]); }
            });

            removeBtn.addEventListener('click', function () {
                setError('');
                if (mode === 'new') {
                    input.value = '';
                    releaseUrl();
                    if (current && removeFlag && removeFlag.value !== '1') {
                        show('current', current, 'Current image', 'Saved with this record');
                    } else {
                        show('none');
                    }
                } else if (mode === 'current') {
                    if (removeFlag) { removeFlag.value = '1'; }
                    show('none');
                    showToast('The image will be removed when you save.');
                }
            });

            ['dragenter', 'dragover'].forEach(function (evt) {
                zone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    zone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'dragend'].forEach(function (evt) {
                zone.addEventListener(evt, function () { zone.classList.remove('is-dragover'); });
            });
            zone.addEventListener('drop', function (e) {
                e.preventDefault();
                zone.classList.remove('is-dragover');
                var files = e.dataTransfer && e.dataTransfer.files;
                if (files && files.length) {
                    try { input.files = files; } catch (err) { /* older browsers */ }
                    acceptFile(files[0]);
                }
            });
        });

        /* ---------- Detail page: lightbox ---------- */
        var lightbox = document.getElementById('lightbox');
        var openBtn  = document.getElementById('openLightbox');
        if (lightbox && openBtn) {
            var lbImg = document.getElementById('lightboxImg');
            var closeBtn = document.getElementById('closeLightbox');
            var openLightbox = function () {
                lbImg.src = openBtn.getAttribute('data-full');
                lbImg.alt = openBtn.getAttribute('data-alt') || '';
                lightbox.hidden = false;
                requestAnimationFrame(function () { lightbox.classList.add('is-open'); });
                document.body.style.overflow = 'hidden';
                closeBtn.focus();
            };
            var closeLightbox = function () {
                lightbox.classList.remove('is-open');
                setTimeout(function () { lightbox.hidden = true; document.body.style.overflow = ''; }, 300);
                openBtn.focus();
            };
            openBtn.addEventListener('click', openLightbox);
            var figImg = document.getElementById('detailImage');
            if (figImg) {
                figImg.style.cursor = 'zoom-in';
                figImg.addEventListener('click', openLightbox);
            }
            closeBtn.addEventListener('click', function (e) { e.stopPropagation(); closeLightbox(); });
            lightbox.addEventListener('click', closeLightbox);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !lightbox.hidden) { closeLightbox(); }
            });
        }

        /* ---------- Detail page: copy link ---------- */
        var copyBtn = document.getElementById('copyLink');
        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                var url = new URL(copyBtn.getAttribute('data-copy'), window.location.href).href;
                var done = function () { showToast('Link copied to clipboard'); };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(done, function () { showToast(url); });
                } else {
                    var ta = document.createElement('textarea');
                    ta.value = url;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); done(); } catch (err) { showToast(url); }
                    document.body.removeChild(ta);
                }
            });
        }

        /* ---------- Login: show / hide password ---------- */
        var pwToggle = document.getElementById('pwToggle');
        var pwInput  = document.getElementById('password');
        if (pwToggle && pwInput) {
            pwToggle.addEventListener('click', function () {
                var show = pwInput.type === 'password';
                pwInput.type = show ? 'text' : 'password';
                pwToggle.textContent = show ? 'Hide' : 'Show';
                pwToggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        }
    });
})();
